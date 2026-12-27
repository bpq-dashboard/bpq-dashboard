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
 *
 * v1.6.1-p66 (asked by K1AJD): also the HF modems (VARA HF, Data2G, Mercury)
 * when the sysop leaves "show the HF modems" on: each one's state (ready / in
 * a session with CALL / not linked), the stations LinBPQ heard on its port
 * today, the radio's frequency and band, and the scan list in force (the same
 * things the public status page and the node's MH command already show).
 * Still never addresses, ports, settings, window pictures or waterfalls.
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
$showHf  = !array_key_exists('hf', $pub) || !empty($pub['hf']);   // p66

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
// p66: HF modems
$hfCache = __DIR__ . '/cache/modems-public-hf.json';
$hfOld = $showHf ? json_decode((string)@file_get_contents($hfCache), true) : null;
if ($showHf && is_array($hfOld) && ($hfOld['_ts'] ?? 0) > time() - 15) {     // built at most every 15 s (the page asks every 3 s)
    unset($hfOld['_ts']);
    $out['hf'] = $hfOld;
} elseif ($showHf) {
    require_once __DIR__ . '/includes/station-status.php';
    require_once __DIR__ . '/includes/mercury-status.php';
    require_once __DIR__ . '/includes/data2g-status.php';
    $hf = ['modems' => [], 'radio' => null, 'scan' => null];
    try {
        $socks = ps_sockets();
        $air = ps_on_air($socks);
        $states = [];
        foreach ($air['modems'] as $m) $states[$m['name']] = $m['state'];
        $ports = ps_hf_ports();
        $pdo = null;
        if (is_file(__DIR__ . '/tprfn-db.php')) {
            try { require_once __DIR__ . '/tprfn-db.php'; $pdo = tprfn_db(); } catch (Throwable $e) { $pdo = null; }
        }
        $sess = [];
        $cache = __DIR__ . '/cache';
        try { $m = bpq_mercury_status($cache); if (!empty($m['enabled']) && !empty($m['session']['peer'])) $sess['Mercury'] = $m['session']; } catch (Throwable $e) {}
        try { $g = bpq_data2g_status($cache); if (!empty($g['enabled']) && !empty($g['session']['peer'])) $sess['Data2G'] = $g['session']; } catch (Throwable $e) {}
        $callOk = fn($c) => (bool)preg_match('/^[A-Z0-9]{1,7}(-[0-9]{1,2})?$/', (string)$c);
        foreach (['VARA HF', 'Data2G', 'Mercury'] as $name) {
            if (empty($ports[$name])) continue;
            $o = ['name' => $name, 'state' => $states[$name] ?? 'unknown', 'session' => null, 'last' => null, 'heard' => []];
            if (isset($sess[$name]) && $callOk(strtoupper((string)$sess[$name]['peer']))) {
                $o['session'] = ['call' => strtoupper((string)$sess[$name]['peer']), 'since' => mb_substr((string)($sess[$name]['since'] ?? ''), 0, 25)];
            }
            if ($pdo) {
                $in = implode(',', array_fill(0, count($ports[$name]), '?'));
                $q = $pdo->prepare("SELECT callsign, MAX(heard_at) AS at, MAX(status = 'connected') AS conn FROM net_mheard
                                    WHERE port IN ($in) AND heard_at >= ? GROUP BY callsign ORDER BY at DESC LIMIT 30");
                $q->execute(array_merge($ports[$name], [gmdate('Y-m-d 00:00:00')]));
                foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    if ($callOk($r['callsign'])) $o['heard'][] = ['call' => $r['callsign'], 'at' => $r['at'], 'connected' => (bool)$r['conn']];
                }
                $q = $pdo->prepare("SELECT callsign, heard_at FROM net_mheard WHERE port IN ($in) ORDER BY heard_at DESC LIMIT 1");
                $q->execute($ports[$name]);
                if (($r = $q->fetch(PDO::FETCH_ASSOC)) && $callOk($r['callsign'])) $o['last'] = ['call' => $r['callsign'], 'at' => $r['heard_at']];
            }
            $hf['modems'][] = $o;
        }
        $hf['radio'] = $air['radio'] ?? null;
        $sc = ps_scanning();
        $hf['scan'] = $sc ? ['now' => $sc['now'], 'next' => $sc['next'], 'utc' => $sc['utc']] : null;
    } catch (Throwable $e) {
        $hf['error'] = 'HF modem status unavailable right now';
    }
    $out['hf'] = $hf;
    @file_put_contents($hfCache . '.tmp', json_encode($hf + ['_ts' => time()]));
    @rename($hfCache . '.tmp', $hfCache);
}
echo json_encode($out);
