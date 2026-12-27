<?php
/**
 * NWS active alerts for the Weather page, fetched by this server
 * (v1.6.1-p50, asked by N3MEL: "Failed to fetch alerts" in his browser).
 *
 *   GET nws-alerts-proxy.php
 *
 * The Weather page used to have each browser ask api.weather.gov itself.
 * A browser can refuse that request (Firefox sends a preflight for the
 * page's extra header; privacy and ad blockers filter api.weather.gov), so
 * the page failed there while the same station's server, which posts the
 * weather bulletins, could reach NWS fine. Now this server fetches the
 * nationwide list once a minute at most, keeps a copy in cache/, and every
 * viewer reads that copy.
 *
 * Returns the NWS GeoJSON (features[] with id and properties; the large
 * polygon geometry and zone-URL lists the page never uses are dropped)
 * plus "bpq": {fetched_at, age_s, stale, error}. If NWS does not answer,
 * the last good copy is returned with stale=true and the error, so the
 * page shows the last list and its time instead of nothing.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/station-config.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
bpq_cors_headers('GET');

const NWS_URL     = 'https://api.weather.gov/alerts/active?status=actual&message_type=alert';
const FRESH_S     = 60;     // fetch at most once a minute, however many viewers
const FAIL_WAIT_S = 30;     // after a failed fetch, wait this long before trying again

$cfg   = bpq_config_all();
$root  = rtrim((string)($cfg['paths']['web_root'] ?? __DIR__), '/');
$dir   = is_dir("$root/cache") ? "$root/cache" : __DIR__ . '/cache';
$cache = "$dir/nws-alerts-all.json";
$meta  = "$dir/nws-alerts-all.meta.json";

function nap_meta(string $f): array { $m = @json_decode((string)@file_get_contents($f), true); return is_array($m) ? $m : []; }
function nap_send(string $cache, array $m, bool $stale, string $err = ''): void {
    $raw = @file_get_contents($cache);
    $j = $raw !== false ? json_decode($raw, true) : null;
    if (!is_array($j)) {
        http_response_code(502);
        echo json_encode(['features' => [], 'bpq' => ['fetched_at' => null, 'age_s' => null, 'stale' => true,
            'error' => $err ?: 'No copy of the NWS alerts yet']]);
        exit;
    }
    $at = (int)($m['fetched_at'] ?? 0);
    $j['bpq'] = ['fetched_at' => $at ? gmdate('c', $at) : null, 'age_s' => $at ? time() - $at : null,
                 'stale' => $stale, 'error' => $err ?: null];
    echo json_encode($j, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$m = nap_meta($meta);
$age = time() - (int)($m['fetched_at'] ?? 0);
if (is_file($cache) && $age < FRESH_S) nap_send($cache, $m, false);
if (is_file($cache) && time() - (int)($m['failed_at'] ?? 0) < FAIL_WAIT_S) nap_send($cache, $m, true, (string)($m['error'] ?? ''));

// One fetch at a time: other viewers get the current copy meanwhile.
$lk = @fopen("$dir/nws-alerts-all.lock", 'c');
if ($lk && !flock($lk, LOCK_EX | LOCK_NB)) {
    if (is_file($cache)) nap_send($cache, $m, $age >= FRESH_S);
    flock($lk, LOCK_EX);   // first viewer ever: wait for the fetch in progress
    $m = nap_meta($meta);
    if (is_file($cache)) nap_send($cache, $m, false);
}

$call = strtoupper(trim((string)($cfg['station']['callsign'] ?? '')));
$ua = 'BPQ-Dashboard Weather page' . ($call !== '' ? " ($call)" : '');
$err = '';
$raw = false; $code = 0;
if (function_exists('curl_init')) {
    $ch = curl_init(NWS_URL);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 40,
        CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_USERAGENT => $ua, CURLOPT_ENCODING => '',
        CURLOPT_HTTPHEADER => ['Accept: application/geo+json']]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($raw === false) $err = 'api.weather.gov: ' . curl_error($ch);
    curl_close($ch);
} else {
    $ctx = stream_context_create(['http' => ['method' => 'GET', 'timeout' => 40, 'ignore_errors' => true,
        'header' => "User-Agent: $ua\r\nAccept: application/geo+json\r\n"]]);
    $raw = @file_get_contents(NWS_URL, false, $ctx);
    foreach ($http_response_header ?? [] as $h) if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $mm)) $code = (int)$mm[1];
    if ($raw === false) $err = 'api.weather.gov did not answer';
}

$j = ($raw !== false && $code === 200) ? json_decode((string)$raw, true) : null;
if (!is_array($j) || !isset($j['features']) || !is_array($j['features'])) {
    if ($err === '') $err = "api.weather.gov answered HTTP $code";
    $m['failed_at'] = time(); $m['error'] = $err;
    @file_put_contents($meta, json_encode($m), LOCK_EX);
    if ($lk) { flock($lk, LOCK_UN); fclose($lk); }
    nap_send($cache, $m, true, $err);
}

// Keep what the page uses; drop the polygons and zone URL lists (most of the size).
$out = ['type' => 'FeatureCollection', 'updated' => $j['updated'] ?? null, 'features' => []];
foreach ($j['features'] as $f) {
    $p = (array)($f['properties'] ?? []);
    unset($p['affectedZones'], $p['references'], $p['@id'], $p['@type']);
    $out['features'][] = ['id' => $f['id'] ?? ($p['id'] ?? null), 'type' => 'Feature', 'properties' => $p];
}
$tmp = "$cache.tmp";
if (@file_put_contents($tmp, json_encode($out, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)) !== false) @rename($tmp, $cache);
$m = ['fetched_at' => time(), 'count' => count($out['features'])];
@file_put_contents($meta, json_encode($m), LOCK_EX);
if ($lk) { flock($lk, LOCK_UN); fclose($lk); }
if (!is_file($cache) || (int)@filemtime($cache) < $m['fetched_at'] - 5) {   // cache/ not writable: answer straight from this fetch
    $out['bpq'] = ['fetched_at' => gmdate('c'), 'age_s' => 0, 'stale' => false,
                   'error' => 'cache/ is not writable by the web server, so every viewer fetches from NWS'];
    echo json_encode($out, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
nap_send($cache, $m, false);
