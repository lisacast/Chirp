<?php
// Shared helpers for Chirp's private, aggregate-only usage counts.
// Counts live in chirp-data/ ABOVE public_html, one JSON file per month:
//   { "2026-11-27": { "pv:/lobby": 12, "dau": 5, ... }, ... }
// Nothing personal is stored: no IDs, IPs, cookies, names or messages.

declare(strict_types=1);

function chirpDataDir(): string
{
    $base = dirname(__DIR__, 2);
    $dir = $base . '/chirp-data';
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    if (!is_dir($dir) || !is_writable($dir)) {
        $dir = sys_get_temp_dir() . '/chirp-data';
        if (!is_dir($dir)) @mkdir($dir, 0750, true);
    }
    return $dir;
}

/** Add to daily counters. $events: [name => increment]. */
function chirpCount(array $events): void
{
    if (!$events) return;
    $tz = new DateTimeZone('America/Los_Angeles');
    $now = new DateTime('now', $tz);
    $file = chirpDataDir() . '/metrics-' . $now->format('Y-m') . '.json';
    $day = $now->format('Y-m-d');
    $fh = @fopen($file, 'c+');
    if (!$fh) return;
    if (flock($fh, LOCK_EX)) {
        $raw = stream_get_contents($fh);
        $data = $raw ? (json_decode($raw, true) ?: []) : [];
        $today = $data[$day] ?? [];
        foreach ($events as $k => $n) {
            if (!isset($today[$k]) && count($today) >= 3000) continue; // cap distinct keys per day
            $today[$k] = ($today[$k] ?? 0) + $n;
        }
        $data[$day] = $today;
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($data));
        fflush($fh);
        flock($fh, LOCK_UN);
    }
    fclose($fh);
}

/** Read all days between two Y-m-d dates (inclusive). */
function chirpReadMetrics(string $from, string $to): array
{
    $out = [];
    $start = new DateTime($from . '-01' === $from ? $from : substr($from, 0, 7) . '-01');
    $end = new DateTime(substr($to, 0, 7) . '-01');
    for ($m = clone $start; $m <= $end; $m->modify('+1 month')) {
        $file = chirpDataDir() . '/metrics-' . $m->format('Y-m') . '.json';
        if (!is_file($file)) continue;
        $data = json_decode((string) @file_get_contents($file), true) ?: [];
        foreach ($data as $day => $counts) {
            if ($day >= $from && $day <= $to) $out[$day] = $counts;
        }
    }
    ksort($out);
    return $out;
}

/** Throttle per visitor using a one-way hash that is never stored beyond a minute. */
function chirpThrottle(string $bucket, int $perMinute): bool
{
    $fwd = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    $ip = $fwd !== '' ? trim(explode(',', $fwd)[0]) : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $file = sys_get_temp_dir() . '/chirp-' . $bucket . '-' . hash('sha256', $ip . date('YmdH'));
    $now = time();
    $hits = [];
    if (is_file($file)) {
        $hits = array_filter(array_map('intval', explode(',', (string) @file_get_contents($file))), fn($t) => $now - $t < 60);
    }
    $hits[] = $now;
    @file_put_contents($file, implode(',', $hits), LOCK_EX);
    return count($hits) > $perMinute;
}

/**
 * The Claude (Anthropic) API key. A key pasted on the /admin page (saved in chirp-data/settings.php)
 * wins over the one in playchirp-config.php, so the owner never has to edit files on SiteGround.
 */
function chirpAnthropicKey(): string
{
    $f = chirpDataDir() . '/settings.php';
    if (is_file($f)) {
        $v = include $f;
        if (is_array($v) && !empty($v['anthropic_api_key']) && is_string($v['anthropic_api_key'])) return $v['anthropic_api_key'];
    }
    foreach ([dirname(__DIR__, 2), dirname(__DIR__, 3)] as $dir) {
        $file = $dir . '/playchirp-config.php';
        if (is_file($file)) {
            $s = require $file;
            if (is_array($s) && !empty($s['anthropic_api_key'])) return (string) $s['anthropic_api_key'];
            break;
        }
    }
    return (string) (getenv('ANTHROPIC_API_KEY') ?: '');
}

/** Checks a Claude key with a free models-list call. Returns 'ok', 'rejected' or 'unreachable'. */
function chirpCheckAnthropicKey(string $key): string
{
    if ($key === '' || !function_exists('curl_init')) return 'unreachable';
    $ch = curl_init('https://api.anthropic.com/v1/models?limit=1');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_HTTPHEADER => ['x-api-key: ' . $key, 'anthropic-version: 2023-06-01']]);
    curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $code === 200 ? 'ok' : (in_array($code, [401, 403], true) ? 'rejected' : 'unreachable');
}

// ---------- Sign-up sources (which pages a visit saw before signing up) ----------
// Only page groups and a referrer category (e.g. "faq", "google") are kept, linked to the
// account number so trials that later pay can be traced back to the pages that helped.
// No URLs with personal details, IP addresses or device IDs. File: chirp-data/signup-sources.json

/** Keep only safe, short page-group words from the visit info the browser sent. */
function chirpCleanVisit($v): ?array
{
    if (!is_array($v)) return null;
    $w = fn($s) => is_string($s) && preg_match('/^[a-z0-9][a-z0-9.\-]{0,39}$/', $s) ? $s : '';
    $seen = [];
    foreach (array_slice(is_array($v['seen'] ?? null) ? $v['seen'] : [], 0, 20) as $s) if ($w($s) !== '') $seen[] = $w($s);
    $land = $w($v['land'] ?? '');
    if ($land === '') return null;
    return ['land' => $land, 'src' => $w($v['src'] ?? '') ?: 'direct', 'dev' => in_array($v['dev'] ?? '', ['phone', 'tablet', 'desktop'], true) ? $v['dev'] : '', 'seen' => array_values(array_unique($seen))];
}

function chirpSignupSources(): array
{
    $f = chirpDataDir() . '/signup-sources.json';
    return is_file($f) ? (json_decode((string) @file_get_contents($f), true) ?: []) : [];
}

function chirpSaveSignupSource(int $uid, array $v): void
{
    $f = chirpDataDir() . '/signup-sources.json';
    $fh = @fopen($f, 'c+');
    if (!$fh) return;
    if (flock($fh, LOCK_EX)) {
        $raw = stream_get_contents($fh);
        $all = $raw ? (json_decode($raw, true) ?: []) : [];
        $all[(string) $uid] = $v + ['t' => time()];
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($all));
        fflush($fh);
        flock($fh, LOCK_UN);
    }
    fclose($fh);
    @chmod($f, 0600);
}

/** The same page groups /chirp-t.js uses, for a path like "/faq" or "/learn/wise-mind". */
function chirpPathGroup(string $path): string
{
    $p = strtolower(rtrim(strtok($path, '?') ?: '/', '/'));
    $seg = explode('/', $p)[1] ?? '';
    if (in_array($seg, ['lobby', 'chat', 'tools', 'skills', 'meditate', 'mood', 'progress', 'settings', 'joy', 'listen', 'mindful'], true)) return 'app';
    if ($seg === 'learn' && substr_count($p, '/') >= 2) return 'article';
    $map = ['' => 'home', 'start' => 'how-it-works', 'faq' => 'faq', 'about' => 'about', 'learn' => 'articles', 'practice' => 'tips',
        'guide' => 'guide', 'help' => 'help', 'join' => 'signup', 'login' => 'login', 'gift' => 'gift', 'sponsor' => 'gift', 'groups' => 'groups',
        'redeem' => 'redeem', 'pro' => 'pro', 'plus' => 'plus', 'newsroom' => 'newsroom', 'press' => 'press', 'contact' => 'contact',
        'terms' => 'legal', 'privacy' => 'legal', 'health-plans' => 'health-plans', 'ambassadors' => 'ambassadors',
        'clinicians' => 'clinicians', 'programs' => 'programs', 'families' => 'families', 'education' => 'education',
        'frontline' => 'frontline', 'work' => 'work', 'campus' => 'campus'];
    return $map[$seg] ?? 'other';
}
