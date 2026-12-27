<?php
/**
 * public-status.php — v1.6.1-p19: live station status for the sysop's own web site
 *
 * A short, PUBLIC-SAFE summary that another site (e.g. the station's home
 * page) can show: is the node on the air, which modems are ready, what the
 * radio is scanning now, and the last few RF sessions. Off by default:
 *
 *   config.php  'public_status' => ['enabled' => true, 'sessions' => 6],
 *   and, for a page on another site that reads it from visitors' browsers:
 *   config.php  'cors' => ['allowed_origins' => ['https://www.example.net']]
 *   (a server-side copy on that site, e.g. a small PHP proxy, needs no CORS).
 *
 * Returns ONLY: callsign/node/grid, yes/no states, modem names, scan
 * frequencies and bands, session time / call / modem / band / result, and
 * (p53) counts of messages sent and received in 24 h by medium, and (p54)
 * when the node last started, RF sessions by band (24 h), messages per day
 * (7 days), HF airtime hours per week (5 weeks), and how many NWS alerts
 * are in force in the states the station posts weather bulletins for, with
 * when it last posted one (never the subjects), and (p69) HF APRS reach over
 * 7 days: stations heard on VARA HF, iGates that heard the HF call (call,
 * miles, US state), the farthest of each.
 * Never: addresses, TCP ports, passwords, file paths, error texts, message
 * contents or subjects, S/N or byte counts. GET only; the answer is built
 * at most once a minute (cache/public-status.json).
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/station-status.php';   // the checks (p21: shared with scripts/station-watch.php)

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
bpq_cors_headers('GET, OPTIONS');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'OPTIONS') { http_response_code(204); exit; }
if ($method !== 'GET') { http_response_code(405); echo json_encode(['ok' => false]); exit; }

$cfg = bpq_config_section('public_status');
if (empty($cfg['enabled'])) {
    header('Cache-Control: public, max-age=300');
    echo json_encode(['ok' => false, 'off' => true, 'error' => "This station doesn't share its live status."]);
    exit;
}
header('Cache-Control: public, max-age=60');

$CACHE = __DIR__ . '/cache/public-status.json';
$TTL   = 60;
if (is_readable($CACHE) && time() - (int)@filemtime($CACHE) < $TTL) {
    $hit = @file_get_contents($CACHE);
    if ($hit !== false && $hit !== '') { echo $hit; exit; }
}

$out = json_encode(ps_build($cfg), JSON_UNESCAPED_SLASHES);
if (is_dir(dirname($CACHE)) && is_writable(dirname($CACHE))) {
    @file_put_contents($CACHE . '.tmp', $out, LOCK_EX);
    @rename($CACHE . '.tmp', $CACHE);
}
echo $out;
