<?php
/**
 * station-info.php — PUBLIC-SAFE station identity for the web pages (2026-09-26)
 *
 * Returns callsign / node / grid square and a map position that is the
 * CENTRE OF THE GRID SQUARE — never the exact lat/lon from config.php, and
 * never the email or anything secret. Pages use it instead of hard-coding
 * "K1AJD" and coordinates.
 *
 * config.php:  'station' => ['callsign'=>..., 'node'=>..., 'grid'=>'FN31PR', ...]
 * Without a grid square, the exact lat/lon is rounded to 1 decimal (~11 km).
 *
 * Also returns the CARTO map tile key from config.php 'map' => ['carto_key']
 * (2026-10-20). That key travels in every tile URL the browser requests, so
 * it is public by design; CARTO keys are limited by web address, not secret.
 */
require_once __DIR__ . '/includes/station-config.php';

header('Content-Type: application/json');
header('Cache-Control: public, max-age=300');

$s    = bpq_station();
$call = strtoupper(trim((string)($s['callsign'] ?? '')));
$grid = strtoupper(trim((string)($s['grid'] ?? '')));
$pos  = $grid !== '' ? bpq_grid_center($grid) : null;
$carto = trim((string)(bpq_config_section('map')['carto_key'] ?? ''));
if (!preg_match('/^[A-Za-z0-9_-]{8,128}$/', $carto)) $carto = '';

if (!$pos && isset($s['lat'], $s['lon']) && ((float)$s['lat'] != 0.0 || (float)$s['lon'] != 0.0)) {
    $pos = [round((float)$s['lat'], 1), round((float)$s['lon'], 1)];
}

echo json_encode([
    'callsign' => ($call !== '' && $call !== 'YOURCALL') ? $call : null,
    'node'     => isset($s['node']) ? strtoupper(trim((string)$s['node'])) : null,
    // v1.5.100: the network this station is affiliated with (install question;
    // config.php station 'network'), shown under the menu logo
    'network'  => (($n = trim((string)($s['network'] ?? ''))) !== '' && preg_match('/^[A-Za-z0-9 ._-]{1,24}$/', $n)) ? $n : null,
    'grid'     => $grid !== '' ? $grid : null,
    'map_lat'  => $pos[0] ?? null,
    'map_lon'  => $pos[1] ?? null,
    'carto_key' => $carto !== '' ? $carto : null,
    // 2026-11-01: for the Telnet Client's Node/BBS/Chat buttons and file-transfer
    // mode. Port numbers only (they are reachable on the station anyway).
    'bpq_telnet_port' => bpq_bbs_ports()['telnet'],
    'bpq_fbb_port'    => bpq_bbs_ports()['fbb'],
    // 2026-11-02 (v1.5.19): menu keys of the optional pages switched off in
    // config.php ('pages', 'radio' => 'enabled'); the menu hides them.
    'pages_off'       => bpq_pages_off(),
    // v1.6.1: what the station runs (Node, BBS, Chat, Winlink) for the APRS map
    'roles'           => bpq_station_roles(),
    // v1.6.1: the sysop shares a read-only Modems view (Station → Modems for visitors)
    'modems_public'   => (function () { $p = json_decode((string)@file_get_contents(__DIR__ . '/data/modems-public.json'), true); return is_array($p) && !empty($p['enabled']); })(),
]);
