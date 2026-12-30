<?php
/**
 * Instant deploy: GitHub calls this page on every push to main (repo Settings > Webhooks).
 * It checks GitHub's signature with DEPLOY_SECRET from .env, downloads the latest code from GitHub
 * and writes the changed files. It never touches .env, storage/app.key, logs or uploaded photos.
 */
declare(strict_types=1);
const DH_REPO = 'komabono1998/chillandbite';
const DH_BRANCH = 'main';
$root = __DIR__;

function dh_env(string $root, string $key): string
{
    foreach (@file($root . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        if (trim($k) === $key) return trim($v, " \t\"'");
    }
    return '';
}
function dh_log(string $root, string $msg): void
{
    @mkdir($root . '/storage/logs', 0755, true);
    @file_put_contents($root . '/storage/logs/deploy.log', '[' . date('Y-m-d H:i:s') . '] ' . $msg . "\n", FILE_APPEND);
}
function dh_out(int $code, string $msg): void
{
    http_response_code($code);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo $msg;
}

$secret = dh_env($root, 'DEPLOY_SECRET');
if (strlen($secret) < 16) { dh_out(503, "Deploy is switched off: add DEPLOY_SECRET (16+ characters) to .env.\n"); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { dh_out(405, "Use POST (GitHub webhook).\n"); exit; }
$body = (string)file_get_contents('php://input');
$sig = (string)($_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '');
if (!hash_equals('sha256=' . hash_hmac('sha256', $body, $secret), $sig)) { sleep(1); dh_out(403, "Bad signature.\n"); exit; }

$event = (string)($_SERVER['HTTP_X_GITHUB_EVENT'] ?? '');
if ($event === 'ping') { dh_out(200, "pong\n"); exit; }
$payload = json_decode($body, true) ?: [];
if ($event !== 'push' || ($payload['ref'] ?? '') !== 'refs/heads/' . DH_BRANCH) { dh_out(202, "Ignored ($event " . ($payload['ref'] ?? '') . ").\n"); exit; }
$commit = substr((string)($payload['after'] ?? ''), 0, 7) . ' ' . mb_substr((string)($payload['head_commit']['message'] ?? ''), 0, 80);

// Answer GitHub straight away (it waits only 10 seconds), then deploy in the background.
ignore_user_abort(true);
@set_time_limit(300);
dh_out(202, "Deploy started: $commit\n");
if (function_exists('litespeed_finish_request')) litespeed_finish_request();
elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
else { @ob_end_flush(); @flush(); }

$lock = @fopen($root . '/storage/deploy.lock', 'c');
if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) { dh_log($root, "Skipped $commit: another deploy is running."); exit; }
$zipFile = $root . '/storage/deploy-' . bin2hex(random_bytes(4)) . '.zip';
try {
    $sha = preg_match('/^[a-f0-9]{40}$/', (string)($payload['after'] ?? '')) ? $payload['after'] : DH_BRANCH;
    $fh = fopen($zipFile, 'wb');
    $ch = curl_init('https://codeload.github.com/' . DH_REPO . '/zip/' . $sha);
    curl_setopt_array($ch, [CURLOPT_FILE => $fh, CURLOPT_FOLLOWLOCATION => true, CURLOPT_CONNECTTIMEOUT => 20, CURLOPT_TIMEOUT => 240, CURLOPT_USERAGENT => 'chillandbite-deploy', CURLOPT_FAILONERROR => true]);
    $ok = curl_exec($ch); $err = curl_error($ch); curl_close($ch); fclose($fh);
    if (!$ok) throw new RuntimeException('Download failed: ' . $err);

    $zip = new ZipArchive();
    if ($zip->open($zipFile) !== true) throw new RuntimeException('Could not open the downloaded zip.');
    $written = 0; $same = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string)$zip->getNameIndex($i);
        $rel = preg_replace('#^[^/]+/#', '', $name, 1);              // strip "chillandbite-<sha>/"
        if ($rel === '' || str_ends_with($rel, '/') || str_contains($rel, '..')) continue;
        if (preg_match('#^(\.env$|storage/app\.key$|storage/logs/|storage/purged/|uploads/(?!\.htaccess$))#', $rel)) continue;
        $data = $zip->getFromIndex($i);
        if ($data === false) continue;
        $dest = $root . '/' . $rel;
        if (is_file($dest) && hash_file('sha1', $dest) === sha1($data)) { $same++; continue; }
        @mkdir(dirname($dest), 0755, true);
        $tmp = $dest . '.deploy-tmp';
        if (file_put_contents($tmp, $data) === false || !rename($tmp, $dest)) { @unlink($tmp); throw new RuntimeException('Could not write ' . $rel); }
        $written++;
    }
    $zip->close();
    if (function_exists('opcache_reset')) @opcache_reset();
    dh_log($root, "Deployed $commit: $written file(s) updated, $same unchanged.");
} catch (Throwable $e) {
    dh_log($root, "FAILED $commit: " . $e->getMessage());
} finally {
    @unlink($zipFile);
    if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
}
