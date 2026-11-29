<?php
/**
 * modems-public-api.php — v1.6.1 (asked by N3MEL)
 *
 * The public, read-only copy of Station → Modems (bpq-modems.html): only
 * when the sysop switched it on on the admin Modems page
 * (data/modems-public.json, off by default). Gives each AGW source's
 * status and, if allowed, its packet monitor (what was heard on the air,
 * public anyway). Never: modem addresses or ports, settings, error texts
 * (they can name addresses), window pictures, Mercury / Data2G, anything
 * that changes something. GET only.
 */
header('Content-Type: application/json');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
require_once __DIR__ . '/includes/station-config.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') { http_response_code(405); echo json_encode(['ok' => false]); exit; }

$pub = json_decode((string)@file_get_contents(__DIR__ . '/data/modems-public.json'), true);
if (!is_array($pub) || empty($pub['enabled'])) {
    echo json_encode(['ok' => false, 'off' => true, 'error' => "This station doesn't share its modem view publicly."]);
    exit;
}
$showMon = !array_key_exists('monitor', $pub) || !empty($pub['monitor']);

$SRC = [
    'main' => ['cfg' => 'agw',     'file' => 'agw-settings.json',     'cache' => 'agw',     'name' => 'Sound modem'],
    'bpq'  => ['cfg' => 'agw_bpq', 'file' => 'agw-bpq-settings.json', 'cache' => 'agw-bpq', 'name' => 'LinBPQ'],
];
$out = ['ok' => true, 'monitor' => $showMon, 'sources' => []];
foreach ($SRC as $id => $S) {
    $cfg = bpq_config_section($S['cfg']);
    $page = json_decode((string)@file_get_contents(__DIR__ . '/data/' . $S['file']), true);
    if (is_array($page)) foreach (['enabled', 'name'] as $k) if (array_key_exists($k, $page)) $cfg[$k] = $page[$k];
    if (empty($cfg['enabled'])) continue;
    $st = json_decode((string)@file_get_contents(__DIR__ . '/cache/' . $S['cache'] . '/status.json'), true);
    $fresh = is_array($st) && ($st['ts'] ?? 0) > time() - 90;
    $state = !is_array($st) ? 'none' : (!$fresh ? 'stale' : (string)($st['state'] ?? ''));
    $o = ['src' => $id, 'label' => mb_substr((string)($cfg['name'] ?? $S['name']), 0, 40),
          'state' => in_array($state, ['connected', 'connecting', 'starting', 'error', 'stale', 'none'], true) ? $state : 'none'];
    if (is_array($st)) {
        foreach (['version', 'mode', 'since', 'frames', 'aprs', 'tx_frames', 'last_call', 'last_ts'] as $k) $o[$k] = $st[$k] ?? null;
        $o['ports'] = array_map(fn($p) => ['num' => (int)($p['num'] ?? 0), 'name' => mb_substr((string)($p['name'] ?? ''), 0, 80),
                                           'queue' => isset($p['queue']) ? (int)$p['queue'] : null], (array)($st['ports'] ?? []));
        $o['listen'] = array_values(array_map('intval', (array)($st['listen'] ?? [])));
        $o['transmit'] = $id === 'main' && !empty($st['tx']['enabled']);
        if ($o['transmit']) $o['tx_sent'] = (int)($st['tx_sent'] ?? 0);
    }
    if ($showMon) {
        $m = json_decode((string)@file_get_contents(__DIR__ . '/cache/' . $S['cache'] . '/monitor.json'), true);
        $o['frames_list'] = is_array($m) ? array_map(fn($f) => [
            'ts' => (int)($f['ts'] ?? 0), 'port' => (int)($f['port'] ?? 0), 'dir' => ($f['dir'] ?? '') === 'tx' ? 'tx' : 'rx',
            'src' => (string)($f['src'] ?? ''), 'dst' => (string)($f['dst'] ?? ''), 'path' => (string)($f['path'] ?? ''),
            'type' => (string)($f['type'] ?? ''), 'aprs' => !empty($f['aprs']), 'info' => mb_substr((string)($f['info'] ?? ''), 0, 160),
        ], array_reverse(array_slice($m['frames'] ?? [], -100))) : [];
    }
    $out['sources'][] = $o;
}
echo json_encode($out);
