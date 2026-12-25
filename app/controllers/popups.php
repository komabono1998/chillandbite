<?php
declare(strict_types=1);

/* ================= Pop-ups: a picture that pops up when someone opens the website, for a set time frame. Managed under Admin > Pop-ups ================= */

function popups_ensure(): void
{
    static $done = false; if ($done) return; $done = true;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS popups (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(120) NOT NULL,
            image VARCHAR(255) NOT NULL,
            link VARCHAR(255) NULL,
            button VARCHAR(40) NOT NULL DEFAULT '',
            starts_at DATETIME NULL,
            ends_at DATETIME NULL,
            frequency VARCHAR(10) NOT NULL DEFAULT 'once',
            active TINYINT(1) NOT NULL DEFAULT 1,
            views INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_popups_active (active, starts_at, ends_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        popup_seed_christmas();
    } catch (PDOException $e) { error_log('popups_ensure: ' . $e->getMessage()); }
}
/** The Christmas 2026 greeting is the first pop-up (created once). From then on the admin owns it. */
function popup_seed_christmas(): void
{
    if (setting('seed_popup_xmas26', '') === '1') return;
    $file = 'img/popup-christmas-2026.jpg';
    if (is_file(ROOT . '/assets/' . $file) && !val('SELECT id FROM popups WHERE image = ?', [$file]))
        q("INSERT INTO popups (title, image, starts_at, ends_at, frequency) VALUES (?,?,?,?, 'once')", ['Merry Christmas from Chill & Bite MEATINGS', $file, '2026-12-24 00:00:00', '2027-01-01 00:00:00']);
    save_setting('seed_popup_xmas26', '1');
}
function popup_frequencies(): array
{
    return ['once' => 'Once per visitor', 'session' => 'Once per visit (again after the browser is closed)', 'always' => 'Every time a page opens'];
}
function popup_state(array $p): string
{
    if (!(int)$p['active']) return 'off';
    $now = date('Y-m-d H:i:s');
    if ($p['starts_at'] && $p['starts_at'] > $now) return 'scheduled';
    if ($p['ends_at'] && $p['ends_at'] <= $now) return 'expired';
    return 'running';
}
/** The pop-up running right now (newest first), or null. Times are Kampala time. */
function popup_current(): ?array
{
    popups_ensure();
    try {
        $now = date('Y-m-d H:i:s');
        $rows = rows('SELECT * FROM popups WHERE active = 1 AND (starts_at IS NULL OR starts_at <= ?) AND (ends_at IS NULL OR ends_at > ?) ORDER BY COALESCE(starts_at, created_at) DESC, id DESC LIMIT 5', [$now, $now]);
    } catch (PDOException $e) { return null; }
    foreach ($rows as $r) if (gallery_path((string)$r['image']) !== null) return $r;
    return null;
}
/** Counts a pop-up as seen (called by the pop-up itself, once per showing). */
function page_popup_seen(array $a): void
{
    popups_ensure();
    try { q('UPDATE popups SET views = views + 1 WHERE id = ? AND active = 1', [(int)$a['id']]); } catch (PDOException $e) { }
    http_response_code(204); exit;
}

/* ---------- admin ---------- */
function admin_popups(): void
{
    require_can('advertising');
    popups_ensure();
    $rows = array_map(fn($r) => $r + ['state' => popup_state($r), 'missing' => gallery_path((string)$r['image']) === null], rows('SELECT * FROM popups ORDER BY COALESCE(starts_at, created_at) DESC, id DESC'));
    admin_view('popups', ['title' => 'Pop-ups', 'popups' => $rows, 'current' => popup_current()]);
}
function admin_popups_save(): void
{
    require_can('advertising');
    popups_ensure();
    $act = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $back = 'admin/popups';
    $clean = function () use ($back): array {
        $link = post_str('link', 255);
        if ($link !== '' && !preg_match('#^https?://#i', $link) && !str_starts_with($link, '/')) { flash('The link must start with https:// (or / for a page on this website).', 'err'); redirect($back); }
        $start = dt_in($_POST['starts_at'] ?? ''); $end = dt_in($_POST['ends_at'] ?? '');
        if (!$end) { flash('Choose when the pop-up should stop showing.', 'err'); redirect($back); }
        if ($start && $end <= $start) { flash('The end time must be after the start time.', 'err'); redirect($back); }
        $freq = array_key_exists($_POST['frequency'] ?? '', popup_frequencies()) ? $_POST['frequency'] : 'once';
        return ['title' => post_str('title', 120) ?: 'Pop-up', 'link' => $link ?: null, 'button' => post_str('button', 40), 'starts_at' => $start, 'ends_at' => $end, 'frequency' => $freq];
    };
    if ($act === 'delete') {
        $img = (string)val('SELECT image FROM popups WHERE id = ?', [$id]);
        q('DELETE FROM popups WHERE id = ?', [$id]);
        if (preg_match('#^popups/[a-f0-9]+\.(jpg|png|webp|gif)$#', $img)) @unlink(ROOT . '/uploads/' . $img);
        audit('popup.delete', '#' . $id); flash('Pop-up deleted.');
    } elseif ($act === 'toggle') {
        q('UPDATE popups SET active = 1 - active WHERE id = ?', [$id]); audit('popup.toggle', '#' . $id); flash('Updated.');
    } elseif ($act === 'stop_now') {
        q('UPDATE popups SET ends_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $id]); audit('popup.stop', '#' . $id); flash('The pop-up has stopped showing.');
    } elseif ($act === 'edit') {
        $c = $clean();
        try { $img = save_upload('image', 'popups'); } catch (RuntimeException $ex) { flash($ex->getMessage(), 'err'); redirect($back); }
        q('UPDATE popups SET title=?, link=?, button=?, starts_at=?, ends_at=?, frequency=?, active=?' . ($img ? ', image=?' : '') . ' WHERE id=?',
          [...array_values($c), empty($_POST['active']) ? 0 : 1, ...($img ? [$img] : []), $id]);
        audit('popup.edit', '#' . $id); flash('Pop-up saved.');
    } else {
        $c = $clean();
        try { $img = save_upload('image', 'popups'); } catch (RuntimeException $ex) { flash($ex->getMessage(), 'err'); redirect($back); }
        if (!$img) { flash('Choose the picture to show in the pop-up.', 'err'); redirect($back); }
        q('INSERT INTO popups (title, image, link, button, starts_at, ends_at, frequency) VALUES (?,?,?,?,?,?,?)', [$c['title'], $img, $c['link'], $c['button'], $c['starts_at'], $c['ends_at'], $c['frequency']]);
        audit('popup.create', $c['title']);
        $st = popup_state(['active' => 1, 'starts_at' => $c['starts_at'], 'ends_at' => $c['ends_at']]);
        flash($st === 'running' ? 'Pop-up added. It is showing on the website now.' : 'Pop-up added. It will start showing on ' . date('j M Y, g:i A', strtotime((string)$c['starts_at'])) . '.');
    }
    redirect($back);
}
