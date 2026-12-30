<?php
declare(strict_types=1);

/* ================= Shared queries ================= */
function upcoming_events(int $limit = 6, ?string $catSlug = null): array
{
    $sql = "SELECT e.*, c.name AS category FROM events e LEFT JOIN event_categories c ON c.id = e.category_id
            WHERE e.status = 'published' AND DATE(COALESCE(e.end_at, e.start_at)) >= CURDATE()";
    $p = [];
    if ($catSlug) { $sql .= ' AND c.slug = ?'; $p[] = $catSlug; }
    $sql .= ' ORDER BY e.start_at ASC LIMIT ' . (int)$limit;
    return rows($sql, $p);
}
function find_event(string $slug, bool $publicOnly = true): ?array
{
    $sql = 'SELECT e.*, c.name AS category FROM events e LEFT JOIN event_categories c ON c.id = e.category_id WHERE e.slug = ?';
    if ($publicOnly) $sql .= " AND e.status IN ('published','cancelled')";
    return row($sql, [$slug]);
}
function event_options(int $eventId): array
{
    return rows('SELECT * FROM event_reservation_options WHERE event_id = ? ORDER BY FIELD(type,"individual","couple","group","corporate","vip","table")', [$eventId]);
}
function published_articles(int $limit = 6, ?string $catSlug = null, int $offset = 0, ?string $q = null): array
{
    $sql = "SELECT a.*, c.name AS category, c.slug AS category_slug, u.name AS author, u.organization AS author_org, u.role AS author_role FROM articles a
            LEFT JOIN article_categories c ON c.id = a.category_id LEFT JOIN users u ON u.id = a.author_id
            WHERE a.status IN ('published','scheduled') AND a.published_at <= NOW()";
    $p = [];
    if ($catSlug) { $sql .= ' AND c.slug = ?'; $p[] = $catSlug; }
    if ($q !== null && $q !== '') { $like = '%' . addcslashes($q, '%_\\') . '%'; $sql .= ' AND (a.title LIKE ? OR a.excerpt LIKE ? OR a.body LIKE ?)'; array_push($p, $like, $like, $like); }
    $sql .= ' ORDER BY a.published_at DESC LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset;
    return rows($sql, $p);
}
function gcal_link(array $e): string
{
    $fmt = fn($d) => date('Ymd\THis', strtotime($d));
    $end = $e['end_at'] ?: date('Y-m-d H:i:s', strtotime($e['start_at'] . ' +4 hours'));
    return 'https://calendar.google.com/calendar/render?' . http_build_query([
        'action' => 'TEMPLATE', 'text' => $e['title'], 'dates' => $fmt($e['start_at']) . '/' . $fmt($end),
        'ctz' => 'Africa/Kampala', 'location' => $e['venue'] . ', ' . $e['location'],
        'details' => ($e['short_desc'] ?? '') . ' ' . abs_url('events/' . $e['slug']),
    ]);
}

/** Photos for the homepage wall: featured first, then the newest, mixed so neighbours differ. Mix changes daily. */
function wall_photos(int $limit): array
{
    $rows = array_slice(gallery_existing(rows('SELECT * FROM gallery_images WHERE hidden = 0 ORDER BY featured DESC, id DESC LIMIT ' . ((int)$limit * 3))), 0, (int)$limit);
    mt_srand(crc32(date('Y-m-d'))); shuffle($rows); mt_srand();
    return $rows;
}

/** Add the countdown columns to a site that was set up before they existed. */
function events_ensure_countdown_cols(): void
{
    static $done = false; if ($done) return; $done = true;
    try {
        if (!(int)val("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events' AND COLUMN_NAME = 'countdown_at'"))
            db()->exec('ALTER TABLE events ADD COLUMN countdown_at DATETIME NULL AFTER video_url, ADD COLUMN countdown_label VARCHAR(80) NULL AFTER countdown_at');
    } catch (PDOException $e) { error_log('events_ensure_countdown_cols: ' . $e->getMessage()); }
}
/**
 * What the homepage countdown runs to: the event's own countdown time (for example the main show at 6 PM) while it is still ahead,
 * otherwise the start time. Returns [DateTimeImmutable time, label or null, true when it is the custom time].
 */
function event_countdown(?array $e, ?DateTimeImmutable $fallback = null): array
{
    $start = $e ? new DateTimeImmutable($e['start_at']) : ($fallback ?? next_first_sunday());
    if ($e && !empty($e['countdown_at'])) {
        $cd = new DateTimeImmutable($e['countdown_at']);
        if ($cd > new DateTimeImmutable('now')) return [$cd, trim((string)($e['countdown_label'] ?? '')) ?: null, true];
    }
    return [$start, null, false];
}

/** The official 29 November 2026 edition from the flyer: created once (a setting remembers it, so deleting the event in the admin sticks), with both flyers added to the Gallery for download. */
function events_seed_nov29(): void
{
    if (setting('seed_nov29', '') === '1') { events_seed_nov29_packages(); return; }
    try {
        if (!(int)val("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events'")) return;
        $existing = val("SELECT id FROM events WHERE DATE(start_at) = '2026-11-29' ORDER BY id LIMIT 1");
        if (!$existing) {
            $cat = val("SELECT id FROM event_categories WHERE slug = 'chill-bite-meatings'");
            q("INSERT INTO events (category_id, title, slug, short_desc, description, poster, venue, location, start_at, status, booking_mode, featured)
               VALUES (?,?,?,?,?,?,?,?,?,'published','instant',1)", [
                $cat ?: null, 'Chill & Bite MEATINGS: Oldskool RnB - Soul Sing Along Edition', unique_slug('events', 'chill-bite-meatings-oldskool-rnb-soul-sing-along-edition'),
                'Sunday 29th November at Lavington Park, Lira, from 12 PM. Oldskool RnB and soul sing along. Dress code: denim jeans on white. Meat, music, fun and networking.',
                "Owakabi & The Geng present Chill & Bite MEATINGS, the Oldskool RnB - Soul Sing Along Edition.\n\nSunday 29th November 2026 at Lavington Park, Lira. Doors open at midday sharp (12 PM).\n\nMeat, music, fun and networking. Dress code: denim jeans on white.\n\nHosted by MC Kash Owakabi, with Red Carpet Shakira. Music by DJ Big Val, DJ Joelfresh, DJ Drey and DJ Shad.\n\nReservations: www.chillandbitemeating.com or call 0392554488.",
                'img/flyer-official-nov-2026.webp', 'Lavington Park', 'Lira, Uganda', '2026-11-29 12:00:00']);
        } else {
            q("UPDATE events SET poster = 'img/flyer-official-nov-2026.webp' WHERE id = ? AND (poster IS NULL OR poster = '')", [$existing]);
        }
        gallery_ensure_cols();
        $album = val("SELECT id FROM gallery_albums WHERE slug = 'event-flyers'");
        if (!$album) { q("INSERT INTO gallery_albums (name, slug) VALUES ('Event flyers', 'event-flyers')"); $album = (int)val('SELECT LAST_INSERT_ID()'); }
        foreach (['img/flyer-official-nov-2026.webp' => 'Official flyer: Sunday 29th November'] as $file => $cap)
            if (!val('SELECT id FROM gallery_images WHERE file = ?', [$file])) q('INSERT INTO gallery_images (album_id, file, caption) VALUES (?,?,?)', [$album, $file, $cap]);
        save_setting('seed_nov29', '1');
    } catch (Throwable $e) { error_log('events_seed_nov29: ' . $e->getMessage()); }
    events_seed_nov29_packages();
}
/** Venue city and the reservation packages from the rates flyer (General, Silver, Silver Pro, Gold, Gold Pro, Platinum, Platinum Pro), created once. Admin edits (Events or Ticket rates) are never overwritten. */
function events_seed_nov29_packages(): void
{
    if (setting('seed_nov29_pkgs', '') === '1') { events_seed_nov29_pkgs_v2(); return; }
    try {
        $id = (int)val("SELECT id FROM events WHERE DATE(start_at) = '2026-11-29' ORDER BY id LIMIT 1");
        if (!$id) return;
        rates_ensure_cols();
        q("UPDATE events SET location = 'Lira, Uganda', short_desc = REPLACE(short_desc, 'Lavington Park from', 'Lavington Park, Lira, from'), description = REPLACE(description, 'at Lavington Park.', 'at Lavington Park, Lira.') WHERE id = ? AND location = 'Gulu City, Uganda'", [$id]);
        if (!(int)val('SELECT COUNT(*) FROM event_packages WHERE event_id = ?', [$id])) {
            $pk = [
                ['General Package', 20000, 1, 'A stick of roasted meat + a bottle of beer'],
                ['Silver Package', 200000, 4, 'Johnnie Walker Red Label 750ml + whole chicken + 4 bottles of water'],
                ['Silver Pro Package', 300000, 4, 'Johnnie Walker Black Label 750ml + whole chicken + 10 bottles of water'],
                ['Gold Package', 400000, 6, 'Johnnie Walker Double Black 1 litre + whole chicken + 6 bottles of water'],
                ['Gold Pro Package', 500000, 6, 'Johnnie Walker Gold Reserve 750ml + whole chicken + 6 bottles of water'],
                ['Platinum Package', 1000000, 6, 'Johnnie Walker Aged 18 750ml + whole chicken + 6 bottles of water'],
            ];
            foreach ($pk as $i => [$n, $price, $ad, $perks]) q('INSERT IGNORE INTO event_packages (event_id, name, price, admits, perks, sort) VALUES (?,?,?,?,?,?)', [$id, $n, $price, $ad, $perks, $i]);
            if (!val("SELECT id FROM event_reservation_options WHERE event_id = ? AND type = 'table'", [$id]))
                q("INSERT INTO event_reservation_options (event_id, type, price_per_guest, min_guests, max_guests) VALUES (?, 'table', 0, 1, 15)", [$id]);
        }
        save_setting('seed_nov29_pkgs', '1'); save_setting('seed_nov29_pkgs2', '1');
    } catch (Throwable $e) { error_log('events_seed_nov29_packages: ' . $e->getMessage()); }
}
/** The latest official flyer replaces the earlier blue one as the event poster (once). A poster the admin chose themselves is left alone. */
function events_flyer_swap(): void
{
    if (setting('seed_flyer_official', '') === '1') return;
    try {
        if (!(int)val("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events'")) return;
        $id = (int)val("SELECT id FROM events WHERE DATE(start_at) = '2026-11-29' ORDER BY id LIMIT 1");
        if (!$id) return;
        q("UPDATE events SET poster = 'img/flyer-official-nov-2026.webp' WHERE id = ? AND (poster IS NULL OR poster = '' OR poster = 'img/flyer-nov-2026.jpg')", [$id]);
        gallery_ensure_cols();
        q("DELETE FROM gallery_images WHERE file IN ('img/flyer-nov-2026.jpg', 'img/flyer-nov-2026-story.jpg')");
        $album = (int)val("SELECT id FROM gallery_albums WHERE slug = 'event-flyers'");
        if (!$album) { q("INSERT INTO gallery_albums (name, slug) VALUES ('Event flyers', 'event-flyers')"); $album = (int)val('SELECT LAST_INSERT_ID()'); }
        if (!val("SELECT id FROM gallery_images WHERE file = 'img/flyer-official-nov-2026.webp'")) q('INSERT INTO gallery_images (album_id, file, caption) VALUES (?,?,?)', [$album, 'img/flyer-official-nov-2026.webp', 'Official flyer: Sunday 29th November']);
        save_setting('seed_flyer_official', '1');
    } catch (Throwable $e) { error_log('events_flyer_swap: ' . $e->getMessage()); }
}
/** The final rates flyer: every table package includes a whole chicken, Platinum is a table of 6, there is no Platinum Pro, and a second reservations number. Runs once, on sites that were seeded from the earlier flyers. */
function events_seed_nov29_pkgs_v2(): void
{
    if (setting('seed_nov29_pkgs2', '') === '1') return;
    try {
        $id = (int)val("SELECT id FROM events WHERE DATE(start_at) = '2026-11-29' ORDER BY id LIMIT 1");
        if (!$id) return;
        rates_ensure_cols();
        $final = ['Silver Package' => [4, 'Johnnie Walker Red Label 750ml + whole chicken + 4 bottles of water'], 'Platinum Package' => [6, 'Johnnie Walker Aged 18 750ml + whole chicken + 6 bottles of water']];
        foreach ($final as $name => [$ad, $perks]) q('UPDATE event_packages SET admits = ?, perks = ? WHERE event_id = ? AND name = ?', [$ad, $perks, $id, $name]);
        if (!(int)val('SELECT COUNT(*) FROM reservations WHERE event_id = ? AND package = ?', [$id, 'Platinum Pro Package'])) q('DELETE FROM event_packages WHERE event_id = ? AND name = ?', [$id, 'Platinum Pro Package']);
        q("DELETE FROM gallery_images WHERE file IN ('img/flyer-nov-2026-rates.jpg', 'img/flyer-nov-2026-rates-story.jpg')");    // the older rates flyers no longer match the prices
        q("UPDATE events SET description = REPLACE(description, 'call 0392554488.', 'call 0392554488 or 0768202585.') WHERE id = ? AND description NOT LIKE '%0768202585%'", [$id]);
        save_setting('seed_nov29_pkgs2', '1');
    } catch (Throwable $e) { error_log('events_seed_nov29_pkgs_v2: ' . $e->getMessage()); }
}

/** The 6 December 2026 edition from the official flyer: details, packages and open reservations. Runs once. Later admin edits are never overwritten. */
function events_seed_dec6(): void
{
    if (setting('seed_dec6', '') === '1') return;
    try {
        if (!(int)val("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events'")) return;
        rates_ensure_cols();
        $cat = val("SELECT id FROM event_categories WHERE slug = 'chill-bite-meatings'");
        $id = (int)val("SELECT id FROM events WHERE DATE(start_at) = '2026-12-06' AND status <> 'cancelled' ORDER BY (category_id <=> ?) DESC, id LIMIT 1", [$cat ?: null]);
        $short = 'Sunday 6th December at Revelation Cottages, Gulu, gates open 12 PM. Dezember 2 Remember: the 100 Johnnie Walker bottle countdown. Dress code: Black Excellence.';
        $desc = "Owakabi & The Geng present Chill & Bite MEATINGS: Dezember 2 Remember (the 100 Johnnie Walker bottle countdown).\n\nSunday 6th December 2026 at Revelation Cottages, Gulu. Gates open at 12 PM.\n\nDress code: Black Excellence.\n\nHosted by MC Kash Owakabi. Music by DJ Big Val, DJ Joelfresh and DJ Drey.\n\nReservations: www.chillandbitemeating.com or call 0768202585.";
        if (!$id) {
            q("INSERT INTO events (category_id, title, slug, short_desc, description, poster, venue, location, start_at, status, booking_mode, featured) VALUES (?,?,?,?,?,?,?,?,?,'published','instant',1)",
              [$cat ?: null, 'Chill & Bite MEATINGS: Dezember 2 Remember', unique_slug('events', 'chill-bite-meatings-december-2026'), $short, $desc, 'img/flyer-dec-6-2026.jpg', 'Revelation Cottages', 'Gulu City, Uganda', '2026-12-06 12:00:00']);
            $id = (int)val('SELECT LAST_INSERT_ID()');
        } else {
            q("UPDATE events SET title = ?, short_desc = ?, description = ?, poster = 'img/flyer-dec-6-2026.jpg', venue = 'Revelation Cottages', location = 'Gulu City, Uganda', start_at = '2026-12-06 12:00:00', end_at = '2026-12-06 20:00:00', status = 'published', featured = 1, reservation_opens = NULL, reservation_closes = NULL WHERE id = ?",
              ['Chill & Bite MEATINGS: Dezember 2 Remember', $short, $desc, $id]);
        }
        if (!(int)val('SELECT COUNT(*) FROM event_packages WHERE event_id = ?', [$id])) {
            $pk = [['Singles', 20000, 1, 'Single entry'], ['Silver Package', 200000, 4, 'Table of 4 people'], ['Silver Pro Package', 300000, 4, 'Table of 4 people'], ['Gold Package', 400000, 4, 'Table of 4 people'],
                   ['Gold Pro Package', 500000, 6, 'Table of 6 people'], ['Platinum Package', 1000000, 8, 'Table of 8 people'], ['Platinum Pro Package', 1500000, 10, 'Table of 10 people']];
            foreach ($pk as $i => [$n, $price, $ad, $perks]) q('INSERT INTO event_packages (event_id, name, price, admits, perks, sort) VALUES (?,?,?,?,?,?)', [$id, $n, $price, $ad, $perks, $i]);
        }
        if (!val("SELECT id FROM event_reservation_options WHERE event_id = ? AND type = 'table'", [$id])) q("INSERT INTO event_reservation_options (event_id, type, price_per_guest, min_guests, max_guests) VALUES (?, 'table', 0, 1, 15)", [$id]);
        save_setting('seed_dec6', '1');
    } catch (Throwable $e) { error_log('events_seed_dec6: ' . $e->getMessage()); }
}

/** The 20 December 2026 Lira edition: Captain Morgan x Chill and Bite MEATINGS, Lavington Park. Runs once. */
function events_seed_dec20(): void
{
    if (setting('seed_dec20', '') === '1') return;
    try {
        if (!(int)val("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events'")) return;
        rates_ensure_cols();
        $cat = val("SELECT id FROM event_categories WHERE slug = 'chill-bite-meatings'");
        $id = (int)val("SELECT id FROM events WHERE DATE(start_at) = '2026-12-20' AND status <> 'cancelled' ORDER BY (category_id <=> ?) DESC, id LIMIT 1", [$cat ?: null]);
        $short = 'Sunday 20th December at Lavington Park, Lira, gates open 12 PM. Dress code: All White Affairs. Sponsored by Captain Morgan.';
        $desc  = "Owakabi & The Geng present Chill & Bite MEATINGS.\n\nSunday 20th December 2026 at Lavington Park, Lira. Gates open at 12 PM.\n\nDress code: All White Affairs. Sponsored by Captain Morgan.\n\nHosted by MC Kash Owakabi.\n\nReservations: www.chillandbitemeating.com or call 0768202585.";
        if (!$id) {
            q("INSERT INTO events (category_id, title, slug, short_desc, description, poster, venue, location, start_at, status, booking_mode, featured) VALUES (?,?,?,?,?,?,?,?,?,'published','instant',1)",
              [$cat ?: null, 'Chill & Bite MEATINGS: Lira — All White Affairs', unique_slug('events', 'chill-bite-meatings-lira-dec-2026'), $short, $desc,
               'img/flyer-dec-20-2026-lira.jpg', 'Lavington Park', 'Lira, Uganda', '2026-12-20 12:00:00']);
            $id = (int)val('SELECT LAST_INSERT_ID()');
        } else {
            q("UPDATE events SET title = ?, short_desc = ?, description = ?, poster = 'img/flyer-dec-20-2026-lira.jpg', venue = 'Lavington Park', location = 'Lira, Uganda', start_at = '2026-12-20 12:00:00', status = 'published', featured = 1 WHERE id = ?",
              ['Chill & Bite MEATINGS: Lira — All White Affairs', $short, $desc, $id]);
        }
        if (!val("SELECT id FROM event_reservation_options WHERE event_id = ? AND type = 'table'", [$id]))
            q("INSERT INTO event_reservation_options (event_id, type, price_per_guest, min_guests, max_guests) VALUES (?, 'table', 0, 1, 15)", [$id]);
        save_setting('seed_dec20', '1');
    } catch (Throwable $e) { error_log('events_seed_dec20: ' . $e->getMessage()); }
}

/** The full 20 December flyer with tickets: DJ line-up, co-host Shakira and the seven ticket rates. Runs once and sets the event to match the flyer. Packages that already have bookings are never deleted. */
function events_seed_dec20_v2(): void
{
    if (setting('seed_dec20_v2', '') === '1') return;
    try {
        if (!(int)val("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events'")) return;
        $cat = val("SELECT id FROM event_categories WHERE slug = 'chill-bite-meatings'");
        $id = (int)val("SELECT id FROM events WHERE DATE(start_at) = '2026-12-20' AND status <> 'cancelled' ORDER BY (category_id <=> ?) DESC, id LIMIT 1", [$cat ?: null]);
        if (!$id) return;
        rates_ensure_cols();
        $flyer = 'img/flyer-dec-20-2026-lira-tickets.jpg';
        $short = 'Sunday 20th December at Lavington Park, Lira, from 12 PM. Dress code: All White Affairs. DJ BigVal The Captain, DJ Joelfresh, DJ Drey and DJ Shad. Hosted by MC Kash Owakabi & Shakira.';
        $desc  = "Captain Morgan presents Chill & Bite MEATINGS.\n\nSunday 20th December 2026 at Lavington Park, Lira, from 12 PM.\n\nDress code: All White Affairs.\n\nMusic by DJ BigVal The Captain, DJ Joelfresh, DJ Drey and DJ Shad.\n\nHosted by MC Kash Owakabi & Shakira.\n\nTickets: Singles 20K, Silver (4) 200K, Silver Pro (4) 300K, Gold (6) 400K, Gold Pro (6) 500K, Platinum (8) 1M, Platinum Pro (10) 1.5M.\n\nReservations: www.chillandbitemeating.com or WhatsApp 0768202585.\n\nIt's mucking delicious! Strictly 18+.";
        q("UPDATE events SET short_desc = ?, description = ?, poster = ?, venue = 'Lavington Park', location = 'Lira, Uganda', start_at = '2026-12-20 12:00:00', status = 'published', featured = 1 WHERE id = ?", [$short, $desc, $flyer, $id]);
        $pk = [['Singles', 20000, 1, 'Single entry'], ['Silver Package', 200000, 4, 'Table of 4 people'], ['Silver Pro Package', 300000, 4, 'Table of 4 people'], ['Gold Package', 400000, 6, 'Table of 6 people'],
               ['Gold Pro Package', 500000, 6, 'Table of 6 people'], ['Platinum Package', 1000000, 8, 'Table of 8 people'], ['Platinum Pro Package', 1500000, 10, 'Table of 10 people']];
        foreach ($pk as $i => [$n, $price, $ad, $perks]) {
            if (val('SELECT id FROM event_packages WHERE event_id = ? AND name = ?', [$id, $n])) q('UPDATE event_packages SET price = ?, admits = ?, perks = ?, sort = ? WHERE event_id = ? AND name = ?', [$price, $ad, $perks, $i, $id, $n]);
            else q('INSERT INTO event_packages (event_id, name, price, admits, perks, sort) VALUES (?,?,?,?,?,?)', [$id, $n, $price, $ad, $perks, $i]);
        }
        $names = array_column($pk, 0);
        foreach (rows('SELECT name FROM event_packages WHERE event_id = ?', [$id]) as $r)
            if (!in_array($r['name'], $names, true) && !(int)val('SELECT COUNT(*) FROM reservations WHERE event_id = ? AND package = ?', [$id, $r['name']])) q('DELETE FROM event_packages WHERE event_id = ? AND name = ?', [$id, $r['name']]);
        if (!val("SELECT id FROM event_reservation_options WHERE event_id = ? AND type = 'table'", [$id]))
            q("INSERT INTO event_reservation_options (event_id, type, price_per_guest, min_guests, max_guests) VALUES (?, 'table', 0, 1, 15)", [$id]);
        gallery_ensure_cols();
        $album = (int)val("SELECT id FROM gallery_albums WHERE slug = 'event-flyers'");
        if (!$album) { q("INSERT INTO gallery_albums (name, slug) VALUES ('Event flyers', 'event-flyers')"); $album = (int)val('SELECT LAST_INSERT_ID()'); }
        if (!val('SELECT id FROM gallery_images WHERE file = ?', [$flyer])) q('INSERT INTO gallery_images (album_id, file, caption) VALUES (?,?,?)', [$album, $flyer, 'Official flyer: Sunday 20th December, Lavington Park, Lira']);
        save_setting('seed_dec20_v2', '1');
    } catch (Throwable $e) { error_log('events_seed_dec20_v2: ' . $e->getMessage()); }
}

/** December 2026: Chill & Bite no longer operates from Revelation Cottages. The venue becomes "to be announced" and old wording is updated (once). Later admin edits are kept. */
function site_venue_tba(): void
{
    if (setting('seed_venue_tba', '') === '1') return;
    try {
        if (in_array(setting('venue', ''), ['', 'Revelation Cottages'], true)) save_setting('venue', 'Venue to be announced');
        if (in_array(setting('location', ''), ['', 'Gulu City, Uganda'], true)) save_setting('location', 'Gulu & Lira, Uganda');
        q("UPDATE site_content SET `value` = REPLACE(`value`, ' at Revelation Cottages, Gulu City.', '.') WHERE `key` = 'about.story.p1'");
        q("UPDATE site_content SET `value` = 'To be announced' WHERE `key` = 'home.panel.venue' AND `value` LIKE '%Revelation%'");
        q('UPDATE site_content SET `value` = REPLACE(REPLACE(`value`, ?, ?), ?, ?) WHERE `value` LIKE ?', ['Usually on the first Sunday of every month at Revelation Cottages, Gulu City, with special editions in Lira (for example at Lavington Park).', 'Usually on the first Sunday of every month, in Gulu or Lira. The venue for each edition is announced on our Events page and social media.', 'The monthly lifestyle and corporate networking experience at Revelation Cottages.', 'The monthly lifestyle and corporate networking experience in Gulu and Lira.', '%Revelation Cottages%']);
        save_setting('seed_venue_tba', '1');
    } catch (Throwable $e) { error_log('site_venue_tba: ' . $e->getMessage()); }
}

/** The 2027 Gulu City programme from the "Upcoming events" flyer: three monthly editions and the three-day Festival by the River. Created once; existing events on those dates and later admin edits are left alone. */
function events_seed_2027_programme(): void
{
    if (setting('seed_prog_2027', '') === '1') return;
    try {
        if (!(int)val("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events'")) return;
        rates_ensure_cols();
        $monthly = val("SELECT id FROM event_categories WHERE slug = 'chill-bite-meatings'") ?: null;
        $special = val("SELECT id FROM event_categories WHERE slug = 'special-events'") ?: $monthly;
        $flyer = 'img/flyer-gulu-2027-schedule.jpg';
        $book = "Venue: to be announced (Gulu City). Gates open at 12 PM.\n\nFor bookings: www.chillandbitemeating.com or call 0768202585.\n\nDrink responsibly. Strictly 18+.";
        $list = [
            ['2027-01-03', $monthly, 'Chill and Bite MEATINGS Gulu: January', 'chill-bite-meatings-gulu-jan-2027', 'Sunday 3rd January 2027 in Gulu City, from 12 PM. Venue to be announced.', 'The first Chill and Bite MEATINGS of 2027.'],
            ['2027-02-07', $monthly, 'Chill and Bite MEATINGS Gulu: February', 'chill-bite-meatings-gulu-feb-2027', 'Sunday 7th February 2027 in Gulu City, from 12 PM. Venue to be announced.', 'Chill and Bite MEATINGS, February edition.'],
            ['2027-03-05', $special, 'Chill and Bite Festival by the River: Day 1', 'chill-bite-festival-by-the-river-2027-day-1', 'Friday 5th March 2027: day 1 of the three-day Chill and Bite Festival by the River, Gulu City. Venue to be announced.', 'Day 1 of the Chill and Bite Festival by the River (Friday 5th to Sunday 7th March 2027).'],
            ['2027-03-06', $special, 'Chill and Bite Festival by the River: Day 2', 'chill-bite-festival-by-the-river-2027-day-2', 'Saturday 6th March 2027: day 2 of the three-day Chill and Bite Festival by the River, Gulu City. Venue to be announced.', 'Day 2 of the Chill and Bite Festival by the River (Friday 5th to Sunday 7th March 2027).'],
            ['2027-03-07', $special, 'Chill and Bite Festival by the River: Day 3', 'chill-bite-festival-by-the-river-2027-day-3', 'Sunday 7th March 2027: day 3 of the three-day Chill and Bite Festival by the River, Gulu City. Venue to be announced.', 'Day 3 of the Chill and Bite Festival by the River (Friday 5th to Sunday 7th March 2027).'],
            ['2027-04-04', $monthly, 'Chill and Bite MEATINGS Gulu: April', 'chill-bite-meatings-gulu-apr-2027', 'Sunday 4th April 2027 in Gulu City, from 12 PM. Venue to be announced.', 'Chill and Bite MEATINGS, April edition.'],
        ];
        $tpl = rates_template();
        $std = ['opt' => ['table' => ['on' => 1, 'price' => 0, 'min' => 1, 'max' => 15]],
                'packages' => "Singles | 20000 | 1 | Single entry\nSilver Package | 200000 | 4 | Table of 4 people\nSilver Pro Package | 300000 | 4 | Table of 4 people\nGold Package | 400000 | 6 | Table of 6 people\nGold Pro Package | 500000 | 6 | Table of 6 people\nPlatinum Package | 1000000 | 8 | Table of 8 people\nPlatinum Pro Package | 1500000 | 10 | Table of 10 people"];
        $rates = ($tpl && trim((string)$tpl['packages']) !== '') ? $tpl : $std;
        foreach ($list as [$date, $cat, $title, $slug, $short, $intro]) {
            if (val("SELECT id FROM events WHERE DATE(start_at) = ? AND status <> 'cancelled' LIMIT 1", [$date])) continue;
            q("INSERT INTO events (category_id, title, slug, short_desc, description, poster, venue, location, start_at, end_at, status, booking_mode, featured) VALUES (?,?,?,?,?,?,?,?,?,?,'published','instant',1)",
              [$cat, $title, unique_slug('events', $slug), $short, $intro . "\n\n" . $book, $flyer, 'To be announced', 'Gulu City, Uganda', $date . ' 12:00:00', $date . ' 22:00:00']);
            rates_apply((int)val('SELECT LAST_INSERT_ID()'), $rates);
        }
        gallery_ensure_cols();
        $album = (int)val("SELECT id FROM gallery_albums WHERE slug = 'event-flyers'");
        if (!$album) { q("INSERT INTO gallery_albums (name, slug) VALUES ('Event flyers', 'event-flyers')"); $album = (int)val('SELECT LAST_INSERT_ID()'); }
        if (!val('SELECT id FROM gallery_images WHERE file = ?', [$flyer])) q('INSERT INTO gallery_images (album_id, file, caption) VALUES (?,?,?)', [$album, $flyer, 'Upcoming events 2027, Gulu City']);
        save_setting('seed_prog_2027', '1');
    } catch (Throwable $e) { error_log('events_seed_2027_programme: ' . $e->getMessage()); }
}

/** Footer credit: BONO TECHNOLOGIES with its phone number only (December 2026, once). Later edits in Admin > Settings are kept. */
function site_credit_bono(): void
{
    if (setting('seed_credit_bono', '') === '1') return;
    try { save_setting('credit_org', 'BONO TECHNOLOGIES | +256779712990'); save_setting('seed_credit_bono', '1'); }
    catch (Throwable $e) { error_log('site_credit_bono: ' . $e->getMessage()); }
}

/** The 2027 rate card from the Millennials Special flyer: table packages only (no free reservation types). Packages that already have bookings are kept. */
function events_apply_2027_rates(int $id): void
{
    $pk = [['Singles', 20000, 1, 'Single entry'], ['Silver Package', 200000, 4, 'Table of 4 people'], ['Silver Pro Package', 300000, 4, 'Table of 4 people'], ['Gold Package', 400000, 4, 'Table of 4 people'],
           ['Gold Pro Package', 500000, 6, 'Table of 6 people'], ['Platinum Package', 1000000, 8, 'Table of 8 people'], ['Platinum Pro Package', 1500000, 10, 'Table of 10 people']];
    foreach ($pk as $i => [$n, $price, $ad, $perks]) {
        if (val('SELECT id FROM event_packages WHERE event_id = ? AND name = ?', [$id, $n])) q('UPDATE event_packages SET price = ?, admits = ?, perks = ?, sort = ? WHERE event_id = ? AND name = ?', [$price, $ad, $perks, $i, $id, $n]);
        else q('INSERT INTO event_packages (event_id, name, price, admits, perks, sort) VALUES (?,?,?,?,?,?)', [$id, $n, $price, $ad, $perks, $i]);
    }
    $names = array_column($pk, 0);
    foreach (rows('SELECT name FROM event_packages WHERE event_id = ?', [$id]) as $r)
        if (!in_array($r['name'], $names, true) && !(int)val('SELECT COUNT(*) FROM reservations WHERE event_id = ? AND package = ?', [$id, $r['name']])) q('DELETE FROM event_packages WHERE event_id = ? AND name = ?', [$id, $r['name']]);
    q("DELETE FROM event_reservation_options WHERE event_id = ? AND type <> 'table'", [$id]);
    if (!val("SELECT id FROM event_reservation_options WHERE event_id = ? AND type = 'table'", [$id]))
        q("INSERT INTO event_reservation_options (event_id, type, price_per_guest, min_guests, max_guests) VALUES (?, 'table', 0, 1, 15)", [$id]);
    q("UPDATE events SET status = 'published', reservation_opens = NULL, reservation_closes = NULL WHERE id = ?", [$id]);
}
/** 3 January 2027: the Millennials Special at Forest Hill Manor (Senior Quarters, Gulu) from the official flyer, and the flyer's rates on every 2027 Gulu programme date. Runs once. */
function events_seed_jan3_millennials(): void
{
    if (setting('seed_jan3_2027', '') === '1') return;
    try {
        if (!(int)val("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'events'")) return;
        events_seed_2027_programme();
        rates_ensure_cols();
        $id = (int)val("SELECT id FROM events WHERE DATE(start_at) = '2027-01-03' AND status <> 'cancelled' ORDER BY id LIMIT 1");
        if (!$id) return;
        $flyer = 'img/flyer-jan-3-2027-millennials.jpg';
        $short = 'Sunday 3rd January 2027 at Forest Hill Manor (Senior Quarters), Gulu. Gates open 12 PM. Dress code: ripped jeans (damage) with white tops.';
        $desc  = "Johnnie Walker presents Chill and Bite MEATINGS: Millennials Special.\n\nSunday 3rd January 2027 at Forest Hill Manor, located in Senior Quarters, Gulu City. Gates open at 12 PM.\n\nDress code: ripped jeans (damage) with white tops.\n\nTickets: Singles 20K, Silver (table of 4) 200K, Silver Pro (table of 4) 300K, Gold (table of 4) 400K, Gold Pro (table of 6) 500K, Platinum (table of 8) 1M, Platinum Pro (table of 10) 1.5M.\n\nFor bookings: www.chillandbitemeating.com or call 0768202585.\n\nDrink responsibly. Strictly 18+.";
        q("UPDATE events SET title = ?, short_desc = ?, description = ?, poster = ?, venue = 'Forest Hill Manor', location = 'Senior Quarters, Gulu City', start_at = '2027-01-03 12:00:00', featured = 1 WHERE id = ?",
          ['Chill and Bite MEATINGS: Millennials Special', $short, $desc, $flyer, $id]);
        foreach (rows("SELECT id FROM events WHERE start_at >= '2027-01-01' AND start_at < '2027-05-01' AND status <> 'cancelled' AND (slug LIKE 'chill-bite-meatings-gulu-%' OR slug LIKE 'chill-bite-festival-by-the-river-%')") as $r) events_apply_2027_rates((int)$r['id']);
        gallery_ensure_cols();
        $album = (int)val("SELECT id FROM gallery_albums WHERE slug = 'event-flyers'");
        if (!$album) { q("INSERT INTO gallery_albums (name, slug) VALUES ('Event flyers', 'event-flyers')"); $album = (int)val('SELECT LAST_INSERT_ID()'); }
        if (!val('SELECT id FROM gallery_images WHERE file = ?', [$flyer])) q('INSERT INTO gallery_images (album_id, file, caption) VALUES (?,?,?)', [$album, $flyer, 'Official flyer: Millennials Special, Sunday 3rd January 2027, Forest Hill Manor']);
        save_setting('seed_jan3_2027', '1');
    } catch (Throwable $e) { error_log('events_seed_jan3_millennials: ' . $e->getMessage()); }
}

/* ================= Pages ================= */
function page_home(): void
{
    events_seed_nov29();
    events_seed_dec6();
    events_seed_dec20();
    events_seed_dec20_v2();
    site_venue_tba();
    events_seed_2027_programme();
    events_seed_jan3_millennials();
    site_credit_bono();
    events_flyer_swap();
    // Hero/featured card is the next monthly Chill & Bite; other upcoming events (any category) follow it.
    $events = upcoming_events(8);
    $monthly = upcoming_events(1, 'chill-bite-meatings')[0] ?? ($events[0] ?? null);
    $next = $monthly;
    $events = $next ? array_merge([$next], array_values(array_filter($events, fn($e) => $e['id'] !== $next['id']))) : [];
    $events = array_slice($events, 0, 4);
    render('site/home', [
        'title' => 'Chill & Bite MEATINGS | Monthly Event in Gulu & Lira by MC Kash Owakabi',
        'desc' => 'Chill & Bite MEATINGS is the monthly food, music, comedy and networking event for Gulu and Lira, hosted by MC Kash Owakabi and organized by Owakabi & The Geng. Reserve your table today.',
        'next' => $next, 'og_image' => $next['poster'] ?? null,
        'next_date' => $next ? new DateTimeImmutable($next['start_at']) : next_first_sunday(),
        'cd' => event_countdown($next),
        'others' => array_slice($events, 1),
        'video' => row('SELECT * FROM videos ORDER BY featured DESC, id DESC LIMIT 1'),
        'sponsors' => rows('SELECT * FROM sponsors WHERE active = 1 ORDER BY FIELD(tier,"title","gold","silver","partner"), name'),
        'gallery' => wall_photos(36),
        'gallery_total' => count(gallery_existing(rows('SELECT file FROM gallery_images WHERE hidden = 0'))),
        'advert' => [],   // "Now showing" carousel switched off (it still advertised the past 6 December event). Restore with advert_slides().
        'hero_photos' => array_slice(array_column(gallery_existing(rows('SELECT file FROM gallery_images WHERE hero = 1 AND hidden = 0 ORDER BY id DESC LIMIT 15')), 'file'), 0, 5),
        'comedy_events' => upcoming_events(2, 'laugh-with-owakabi-comedy-shows'),
    ]);
}
function page_about(): void
{
    $next = upcoming_events(1, 'chill-bite-meatings')[0] ?? (upcoming_events(1)[0] ?? null);
    render('site/about', [
        'title' => 'About Chill & Bite MEATINGS | MC Kash Owakabi & The Geng, Gulu',
        'desc' => 'The story of Chill & Bite MEATINGS, the monthly lifestyle and networking experience in Gulu City, Uganda, hosted by MC Kash Owakabi and organized by Owakabi & The Geng.',
        'desc' => 'The story, mission, team and partners behind Chill & Bite MEATINGS, the monthly lifestyle and corporate networking experience in Gulu City.',
        'sponsors' => approved_partners(),
        'next' => $next,
    ]);
}
function page_events(): void
{
    events_seed_2027_programme();
    events_seed_jan3_millennials();
    $cat = preg_match('/^[a-z0-9-]+$/', $_GET['cat'] ?? '') ? $_GET['cat'] : null;
    $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_GET['month'] ?? '') ? $_GET['month'] : date('Y-m');
    $view = ($_GET['view'] ?? 'list') === 'calendar' ? 'calendar' : 'list';
    $from = $month . '-01 00:00:00';
    $to = date('Y-m-d 23:59:59', strtotime("$month-01 +1 month -1 day"));
    $sql = "SELECT e.*, c.name AS category FROM events e LEFT JOIN event_categories c ON c.id = e.category_id
            WHERE e.status IN ('published','cancelled') AND e.start_at BETWEEN ? AND ?";
    $p = [$from, $to];
    if ($cat) { $sql .= ' AND c.slug = ?'; $p[] = $cat; }
    $events = rows($sql . ' ORDER BY e.start_at', $p);
    render('site/events', [
        'title' => 'Events in Gulu & Lira | Chill & Bite MEATINGS Calendar & Reservations',
        'desc' => 'See upcoming Chill & Bite MEATINGS and Laugh with Owakabi events in Gulu and Lira, Uganda, and reserve your table or tickets online.', 'events' => $events, 'month' => $month, 'cat' => $cat, 'view' => $view,
        'categories' => rows('SELECT * FROM event_categories ORDER BY id'),
        'upcoming' => $view === 'list' && !isset($_GET['month']) ? upcoming_events(12, $cat) : null,
    ]);
}
function page_event(array $a): void
{
    events_seed_jan3_millennials();
    $e = find_event($a['slug']) ?? not_found();
    render('site/event', [
        'title' => $e['title'] . ' | Chill & Bite MEATINGS', 'desc' => $e['short_desc'], 'e' => $e,
        'options' => event_options((int)$e['id']), 'packages' => event_packages((int)$e['id']), 'open' => event_open_for_booking($e), 'remaining' => event_remaining($e),
        'sponsors' => rows('SELECT * FROM sponsors WHERE active = 1 ORDER BY FIELD(tier,"title","gold","silver","partner") LIMIT 8'),
    ]);
}
function page_laugh(): void
{
    render('site/laugh', [
        'title' => 'Laugh with Owakabi | Comedy Shows & Videos by MC Kash Owakabi',
        'desc' => 'Life is better with a little humour! Comedy shows, videos and performance bookings with MC Kash Owakabi.',
        'videos' => rows('SELECT * FROM videos ORDER BY featured DESC, id DESC'),
        'shows' => upcoming_events(6, 'laugh-with-owakabi-comedy-shows'),
    ]);
}
function page_advertise(): void
{
    render('site/advertise', [
        'title' => 'Advertise & Sponsor | Chill & Bite MEATINGS Gulu, Uganda',
        'desc' => 'Advertise your business or sponsor Chill & Bite MEATINGS and Laugh with Owakabi events in Gulu. Banner ads, sponsored articles, brand activations and annual partnerships.',
        'sponsors' => rows('SELECT * FROM sponsors WHERE active = 1 ORDER BY FIELD(tier,"title","gold","silver","partner"), name'),
        'adverts' => adverts_running('all', 30),
    ]);
}
function page_contact(): void { render('site/contact', ['title' => 'Contact Chill & Bite MEATINGS | Owakabi & The Geng, Gulu', 'desc' => 'Contact Chill & Bite MEATINGS and Owakabi & The Geng in Gulu City, Uganda for bookings, partnerships and enquiries.']); }
function page_privacy(): void { render('site/privacy', ['title' => 'Privacy & Cookies | Chill & Bite MEATINGS']); }
function page_robots(): void
{
    header('Content-Type: text/plain');
    echo "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /app\nDisallow: /booking/\nDisallow: /ticket/\nDisallow: /track\nDisallow: /setup\nSitemap: " . abs_url('sitemap.xml') . "\n";
}
function page_sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $pri = ['' => ['1.0', 'weekly'], 'events' => ['0.9', 'daily'], 'about' => ['0.8', 'monthly'], 'laugh' => ['0.8', 'weekly'], 'djs' => ['0.7', 'weekly'], 'advertise' => ['0.6', 'monthly'],
            'partner' => ['0.5', 'monthly'], 'gallery' => ['0.6', 'weekly'], 'contact' => ['0.6', 'yearly'], 'privacy' => ['0.2', 'yearly']];
    $u = [];
    foreach ($pri as $p => [$prio, $freq]) $u[] = [abs_url($p), null, $prio, $freq];
    foreach (rows("SELECT slug, updated_at FROM events WHERE status = 'published' ORDER BY start_at DESC") as $r)
        $u[] = [abs_url('events/' . $r['slug']), date('c', strtotime((string)$r['updated_at'])), '0.8', 'weekly'];
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($u as [$l, $mod, $prio, $freq]) echo '<url><loc>' . h($l) . '</loc>' . ($mod ? '<lastmod>' . $mod . '</lastmod>' : '') . '<changefreq>' . $freq . '</changefreq><priority>' . $prio . '</priority></url>';
    echo '</urlset>';
}

/* ================= Public forms (contact / performance / advertising) ================= */
function form_guard(string $bucket, string $back): array
{
    if (!empty($_POST['website'])) { flash('Thank you!'); redirect($back); } // honeypot
    if (rate_limited($bucket, 5, 3600)) { flash('Too many submissions from your connection. Please try again later.', 'err'); redirect($back); }
    $d = [];
    foreach ($_POST as $k => $v) if (is_string($v)) $d[$k] = trim($v);
    return $d;
}
function form_fail(array $errors, array $data, string $back): never
{
    keep_old($data);
    foreach ($errors as $e) flash($e, 'err');
    redirect($back);
}
function valid_phone(string $p): bool { return (bool)preg_match('/^\+?[0-9][0-9 \-]{7,18}$/', $p); }

function post_contact(): void
{
    $d = form_guard('contact', 'contact');
    $err = [];
    if (mb_strlen($d['name'] ?? '') < 2) $err[] = 'Please enter your name.';
    if (!valid_phone($d['phone'] ?? '') && !filter_var($d['email'] ?? '', FILTER_VALIDATE_EMAIL)) $err[] = 'Please give a valid phone number or email so we can reply.';
    if (mb_strlen($d['message'] ?? '') < 5) $err[] = 'Please write a message.';
    if ($err) form_fail($err, $d, 'contact');
    q('INSERT INTO inquiries (type, name, phone, email, subject, message) VALUES ("contact",?,?,?,?,?)',
        [$d['name'], $d['phone'] ?? null, ($d['email'] ?? '') ?: null, mb_substr($d['subject'] ?? '', 0, 190), mb_substr($d['message'], 0, 5000)]);
    clear_old();
    flash('Thank you! Your message has been received and the team will get back to you.');
    redirect('contact');
}
function post_performance(): void
{
    $d = form_guard('performance', 'laugh#book');
    $err = [];
    if (mb_strlen($d['name'] ?? '') < 2) $err[] = 'Please enter your name.';
    if (!valid_phone($d['phone'] ?? '')) $err[] = 'Please enter a valid phone number.';
    if (($d['email'] ?? '') !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Email address looks invalid.';
    if (empty($d['event_date']) || !strtotime($d['event_date'])) $err[] = 'Please choose the event date.';
    if (mb_strlen($d['location'] ?? '') < 2) $err[] = 'Please tell us the event location.';
    if ($err) form_fail($err, $d, 'laugh#book');
    $details = json_encode(array_intersect_key($d, array_flip(['event_date', 'location', 'event_type', 'audience'])), JSON_UNESCAPED_UNICODE);
    q('INSERT INTO inquiries (type, name, organization, phone, email, subject, message, details) VALUES ("performance",?,?,?,?,?,?,?)',
        [$d['name'], $d['organization'] ?? null, $d['phone'], ($d['email'] ?? '') ?: null, 'Comedy performance booking', mb_substr($d['message'] ?? '', 0, 5000), $details]);
    clear_old();
    flash('Thank you! Your performance request was sent. We will contact you shortly.');
    redirect('laugh');
}
function post_advertise(): void
{
    $d = form_guard('advertise', 'advertise#proposal');
    $err = [];
    if (mb_strlen($d['organization'] ?? '') < 2) $err[] = 'Please enter your business or organization name.';
    if (mb_strlen($d['name'] ?? '') < 2) $err[] = 'Please enter the contact person.';
    if (!valid_phone($d['phone'] ?? '')) $err[] = 'Please enter a valid phone number.';
    if (!filter_var($d['email'] ?? '', FILTER_VALIDATE_EMAIL)) $err[] = 'Please enter a valid email address.';
    if (empty($d['service'])) $err[] = 'Please choose the advertising service you need.';
    if ($err) form_fail($err, $d, 'advertise#proposal');
    $details = json_encode(array_intersect_key($d, array_flip(['industry', 'service', 'dates', 'budget'])), JSON_UNESCAPED_UNICODE);
    q('INSERT INTO inquiries (type, name, organization, phone, email, subject, message, details) VALUES ("advertising",?,?,?,?,?,?,?)',
        [$d['name'], $d['organization'], $d['phone'], $d['email'], mb_substr($d['service'], 0, 190), mb_substr($d['message'] ?? '', 0, 5000), $details]);
    clear_old();
    flash('Thank you! Our partnerships team will send you a proposal soon.');
    redirect('advertise');
}
