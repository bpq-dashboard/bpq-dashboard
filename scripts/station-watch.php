<?php
/**
 * scripts/station-watch.php — v1.6.1-p21: problem alerts to the sysop's phone (ntfy)
 *
 * Run every 2 minutes by station-watch.timer (as the web user). Checks:
 *   node      LinBPQ's service running and its telnet port listening
 *   modems    each radio modem LinBPQ uses (VARA HF, Data2G, Mercury, VHF packet) connected
 *   radio     flrig answering (the rig-history poller's readings fresh)
 *   partners  forwarding partners paused by the Connect Watchdog
 *   disk      free space on the dashboard's and LinBPQ's disks
 *   database  the dashboard's database answering
 *   devices   (p23) a USB sound card or USB serial port (CAT, PTT) the station
 *             had in the last 7 days is gone, e.g. a Digirig unplugged
 *   vhf_heard (p23) a VHF/UHF packet port has heard no station for
 *             notify.vhf_silent_hours (default 12; 0 = off)
 *   hf_aprs   (p69) VARA HF APRS beacon on: no beacon has gone out for
 *             3 beacon periods (held: radio off the APRS frequency, BBS
 *             sessions ...), or beacons went out for notify.hf_unheard_hours
 *             (default 12; 0 = off) and no iGate passed one to APRS-IS
 *   netrom    (1.6.2-p3) a NET/ROM neighbour listed in notify.netrom_watch has
 *             not been linked for notify.netrom_down_minutes (default 30), from
 *             netrom-history.timer's 10-minute checks (empty list = off)
 * A problem has to last config.php notify.grace_minutes (default 10; disk and
 * paused partners at once) before a message is sent, then one more message
 * when it clears. Nothing is repeated while a problem lasts.
 *
 *   php station-watch.php            check and send (what the timer runs)
 *   php station-watch.php --dry-run  show the checks; send nothing, change nothing
 *   php station-watch.php --test     send a test message
 *
 * State: cache/station-watch.json (the checks' state, for the Maintenance page).
 */
if (php_sapi_name() !== 'cli') { http_response_code(403); exit; }
$ROOT = dirname(__DIR__);
require_once $ROOT . '/includes/station-status.php';
require_once $ROOT . '/includes/notify.php';

$args = array_slice($argv, 1);
$DRY  = in_array('--dry-run', $args, true);
$TEST = in_array('--test', $args, true);
$S    = bpq_notify_settings();
$call = strtoupper(trim((string)(bpq_station()['callsign'] ?? ''))) ?: 'Station';

if ($TEST) {
    $r = bpq_notify_send("$call: test from BPQ Dashboard",
        "Phone alerts work. You'll get a message when LinBPQ, a modem, the radio, a USB sound card or serial port, a partner, the disk or the database has a problem, and another when it clears.",
        3, ['white_check_mark']);
    echo $r['ok'] ? "Sent to " . bpq_notify_topic_hint($S['topic']) . "\n" : "Not sent: {$r['error']}\n";
    exit($r['ok'] ? 0 : 1);
}
if (!$S['enabled'] && !$DRY) exit(0);

// ── the checks: key => [bad bool|null (null = can't tell), title, detail, immediate bool, priority] ──
$checks = [];
$w = $S['watch'];

if ($w['node']) {
    $svc = null;                                         // [unit, state] of LinBPQ's systemd service
    $units = array_filter([(string)(bpq_config_section('notify')['bpq_service'] ?? ''), 'bpq', 'linbpq']);
    foreach (array_unique($units) as $u) {
        if (!preg_match('/^[A-Za-z0-9@._-]{1,64}$/', $u)) continue;
        $load = trim((string)@shell_exec('systemctl show -p LoadState --value ' . escapeshellarg($u) . ' 2>/dev/null'));
        if ($load !== 'loaded') continue;
        $svc = [$u, trim((string)@shell_exec('systemctl is-active ' . escapeshellarg($u) . ' 2>/dev/null')) ?: 'unknown'];
        break;
    }
    $socks = ps_sockets();
    $listen = ps_listening($socks, (int)bpq_bbs_ports()['telnet']);
    if ($svc !== null && $svc[1] !== 'active') {
        $checks['node'] = [true, 'LinBPQ is not running', "The {$svc[0]} service is {$svc[1]}.", false, 5];
    } elseif ($listen === false) {
        $checks['node'] = [true, 'LinBPQ is not answering', "LinBPQ's telnet port isn't listening.", false, 5];
    } else {
        $checks['node'] = [$listen === null && $svc === null ? null : false, 'LinBPQ', '', false, 5];
    }
} else $socks = ps_sockets();

if ($w['modems'] && (($checks['node'][0] ?? false) !== true)) {      // node down says it all
    foreach (ps_on_air($socks)['modems'] as $m) {
        if ($m['state'] === 'unknown') continue;
        $checks['modem:' . $m['name']] = [$m['state'] === 'down', "{$m['name']} is not connected",
            "LinBPQ isn't connected to {$m['name']}, so calls on it can't be made or answered.", false, 4];
    }
}

if ($w['radio'] && (bpq_config_section('radio')['enabled'] ?? true) !== false) {
    $dir  = rtrim((string)(bpq_config_section('paths')['datalog'] ?? ($ROOT . '/logs')), '/');
    $file = $dir . '/rig-history.jsonl';
    if (is_file($file)) {
        $age = time() - (int)filemtime($file);
        $checks['radio'] = [$age > 600, 'The radio is not answering',
            'No reading from flrig for ' . round($age / 60) . ' minutes: flrig, the CAT cable or the radio may be off.', false, 4];
    }
}

if ($w['partners']) {
    $f = $ROOT . '/cache/watchdog-state.json';
    $j = is_readable($f) ? json_decode((string)@file_get_contents($f), true) : null;
    if (is_array($j) && is_array($j['partners'] ?? null) && (strtotime((string)($j['updated_at'] ?? '')) ?: 0) > time() - 1800) {
        foreach ($j['partners'] as $block => $p) {
            if (!is_array($p) || !preg_match('/^[A-Z0-9-]{1,12}$/', (string)$block)) continue;
            $pc = preg_replace('/[^A-Z0-9-]/', '', strtoupper((string)($p['call'] ?? $block)));
            $res = $p['resume_at'] ?? null;
            $checks['partner:' . $block] = [!empty($p['paused']), "Forwarding to $pc paused",
                "The Connect Watchdog paused calls to $pc after " . (int)($p['fails_in_a_row'] ?? 0) . ' failed attempts'
                . (!empty($p['held']) ? ', until it contacts the BBS' : ($res ? ', until ' . gmdate('H:i', strtotime((string)$res) ?: time()) . ' UTC' : '')) . '.', true, 3];
        }
    }
}

if ($w['disk']) {
    $paths = array_unique(array_filter([$ROOT, (string)(bpq_config_section('paths')['linbpq'] ?? '')]));
    $seen = [];
    foreach ($paths as $p) {
        if (!is_dir($p)) continue;
        $free = @disk_free_space($p); $tot = @disk_total_space($p);
        if ($free === false || !$tot) continue;
        $dev = @stat($p)['dev'] ?? $p;
        if (isset($seen[$dev])) continue;
        $seen[$dev] = true;
        $gb = $free / 1073741824;
        $checks['disk:' . $dev] = [$gb < $S['disk_gb'] || $free / $tot < 0.05, 'Disk nearly full',
            sprintf('%.1f GB free (%d%%) on the disk holding %s.', $gb, (int)round(100 * $free / $tot), $p === $ROOT ? 'the dashboard' : 'LinBPQ'), true, 4];
    }
}

// ── v1.6.1-p23: USB sound cards and USB serial ports that went away ──
// Learned as they are seen (cache/station-watch.json 'devices'); one not
// seen for 7 days is forgotten. The first run only learns.
$SF0 = $ROOT . '/cache/station-watch.json';
$state0 = is_readable($SF0) ? (json_decode((string)@file_get_contents($SF0), true) ?: []) : [];
$devices = (array)($state0['devices'] ?? []);
if ($w['devices']) {
    $now0 = time(); $present = [];
    foreach (@file(getenv('BPQ_WATCH_ASOUND') ?: '/proc/asound/cards', FILE_IGNORE_NEW_LINES) ?: [] as $l) {   // env: tests only
        if (preg_match('/^\s*\d+\s+\[([^\]]+?)\s*\]:\s*USB-Audio\s*-\s*(.+)$/', $l, $m)) {
            $present['snd:' . trim($m[1])] = 'Sound card "' . trim($m[2]) . '"';
        }
    }
    foreach (@scandir(getenv('BPQ_WATCH_SERIAL') ?: '/dev/serial/by-id') ?: [] as $f) {
        if ($f === '.' || $f === '..') continue;
        $nice = preg_replace(['/^usb-/', '/-if\d+(-port\d+)?$/', '/_[0-9A-Fa-f]{8,}$/'], '', $f);
        $present['tty:' . $f] = 'USB serial port "' . str_replace('_', ' ', $nice) . '"';
    }
    $first = !isset($state0['devices']);
    foreach ($present as $k => $label) $devices[$k] = ['label' => $label, 'last_seen' => $now0];
    foreach ($devices as $k => $d) {
        if ($now0 - (int)($d['last_seen'] ?? 0) > 7 * 86400) { unset($devices[$k]); continue; }
        if ($first) continue;
        $gone = !isset($present[$k]);
        $checks['device:' . $k] = [$gone, ($d['label'] ?? $k) . ' is gone',
            ($d['label'] ?? $k) . ' is no longer connected to the station (unplugged, moved to another computer, or a USB fault). Anything using it — a sound modem, PTT or rig control — has stopped working.', false, 4];
    }
}

// ── v1.6.1-p23: a VHF/UHF packet port that has heard nobody for a long time ──
if ($w['vhf_heard'] && $S['vhf_silent_h'] > 0 && is_readable($ROOT . '/tprfn-db.php')) {
    $kiss = [];
    foreach (bpq_linbpq_ports() as $num => $p) if (($p['kind'] ?? '') === 'rf' && isset($p['kiss_port'])) $kiss[(int)$num] = (string)$p['name'];
    if ($kiss) {
        require_once $ROOT . '/tprfn-db.php';
        try {
            $st = tprfn_db()->prepare("SELECT port, MAX(heard_at) AS last FROM net_heard_history
                                       WHERE heard_at >= UTC_TIMESTAMP() - INTERVAL 30 DAY AND port IN ("
                                       . implode(',', array_fill(0, count($kiss), '?')) . ") GROUP BY port");
            $st->execute(array_keys($kiss));
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $last = strtotime($r['last'] . ' UTC') ?: time();
                $hrs  = (time() - $last) / 3600;
                $port = (int)$r['port'];
                $checks['vhf_heard:' . $port] = [$hrs >= $S['vhf_silent_h'], "VHF port $port has heard nobody",
                    "LinBPQ's port $port (" . mb_substr(preg_replace('/[^\w .()\/-]/u', '', $kiss[$port]), 0, 40) . ") last heard a station "
                    . gmdate('M j H:i', $last) . ' UTC, ' . (int)floor($hrs) . ' hours ago. Check the radio (frequency, squelch, power) and the sound modem.', true, 3];
            }
        } catch (Throwable $e) { /* the database check reports a database fault */ }
    }
}

// ── v1.6.1-p69: the VARA HF APRS beacon goes out, and somebody hears it ──
if ($w['hf_aprs']) {
    $ks = json_decode((string)@file_get_contents($ROOT . '/cache/kiss-hf/status.json'), true) ?: [];
    $tx = (array)($ks['tx'] ?? []);
    if (!empty($ks['enabled']) && !empty($tx['enabled']) && !empty($tx['beacon']) && !empty($tx['call'])) {
        require_once $ROOT . '/includes/hf-reach.php';
        $raw = hf_reach_raw();
        $hfc = preg_replace('/[^A-Z0-9-]/', '', strtoupper((string)$tx['call']));
        $every = max(30, (int)($tx['beacon_min'] ?? 60)) * 60;
        $lastB = 0; foreach ((array)($raw['beacons'] ?? []) as $e) $lastB = max($lastB, (int)($e['t'] ?? 0));
        $fresh = (time() - (int)($ks['ts'] ?? 0)) < 900;       // the daemon writes its status every few seconds
        $since = filemtime($ROOT . '/cache/aprs/hf-reach.json') ?: 0;
        // p69 starts counting beacons now: give it 3 periods before judging
        $known = $lastB > 0 || (time() - (int)($raw['beacons_since'] ?? $since)) > 3 * $every;
        $held = trim((string)($ks['held_now'] ?? ''));
        $checks['hf_aprs_sent'] = [$fresh && $known ? (time() - $lastB > 3 * $every) : null,
            'The HF APRS beacon is not going out',
            "$hfc has sent no beacon on VARA HF since " . ($lastB ? gmdate('M j H:i', $lastB) . ' UTC' : 'this check started')
            . ($held !== '' ? " (now: $held)" : '') . '. Check the APRS frequency and the scan list on Station > Modems > VARA HF APRS.', true, 3];
        $H = $S['hf_unheard_h'];
        if ($H > 0) {
            $d = json_decode((string)@file_get_contents($ROOT . '/cache/aprs/aprs-daemon.json'), true) ?: [];
            $isOk = !empty($d['connected']) && (time() - (int)($d['ts'] ?? 0)) < 300;
            $cut = time() - (int)($H * 3600);
            $nb = 0; foreach ((array)($raw['beacons'] ?? []) as $e) if ((int)($e['t'] ?? 0) >= $cut) $nb++;
            $lastBy = 0; foreach ((array)($raw['heard_by'] ?? []) as $e) $lastBy = max($lastBy, (int)($e['t'] ?? 0));
            $need = max(2, min(6, (int)floor($H * 3600 / $every)));
            $bad = !$isOk ? null : ($lastBy >= $cut ? false : ($nb >= $need ? true : null));
            $checks['hf_aprs_heard'] = [$bad, 'The HF APRS beacon is not heard',
                "$nb beacons from $hfc on VARA HF in the last " . rtrim(rtrim(number_format($H, 1), '0'), '.') . ' hours and no iGate passed one to APRS-IS'
                . ($lastBy ? ' (last heard by an iGate ' . gmdate('M j H:i', $lastBy) . ' UTC)' : '')
                . '. Check the transmit audio level, the antenna and tuner, and that the radio is on the APRS frequency; aprs.fi shows the raw packets for ' . $hfc . '.', true, 3];
        }
    }
}

if ($S['netrom_watch']) {   // 1.6.2-p3
    require_once $ROOT . '/includes/netrom.php';
    $NH = nr_history();
    $good = array_values(array_filter((array)$NH['samples'], fn($x) => empty($x['err'])));
    $newest = $good ? (int)end($good)['t'] : 0;
    $fresh = $newest && time() - $newest < 1800;
    foreach ($S['netrom_watch'] as $nc) {
        $lastUp = 0; foreach ($good as $x) if (!empty($x['r'][$nc][0])) $lastUp = (int)$x['t'];
        $from = $lastUp ?: ($good ? (int)$good[0]['t'] : time());
        $mins = (int)floor(($newest - $from) / 60);
        $known = false; foreach (array_reverse($good) as $x) { $known = isset($x['r'][$nc]); break; }
        $checks['netrom_' . $nc] = [$fresh ? ($mins >= $S['netrom_down_m'] && ($lastUp || $newest - (int)$good[0]['t'] >= $S['netrom_down_m'] * 60)) : null,
            "NET/ROM neighbour $nc is not connected",
            ($lastUp ? "Last linked " . gmdate('M j H:i', $lastUp) . ' UTC' : 'Not linked since the NET/ROM history started')
            . ($known ? '' : "; it is not in the node's ROUTES list at all") . '. Admin > NET/ROM shows the neighbours; check the link (AXIP, radio port) and that the partner node is up.', true, 3];
    }
}

if ($w['database'] && is_readable($ROOT . '/tprfn-db.php')) {
    require_once $ROOT . '/tprfn-db.php';
    $ok = false;
    try { $ok = (int)tprfn_db()->query('SELECT 1')->fetchColumn() === 1; } catch (Throwable $e) { $ok = false; }
    $checks['database'] = [!$ok, 'The database is not answering', 'Pages and log parsers that store data will fail until it is back.', false, 4];
}

// ── compare with last time, send what changed ──
$SF = $ROOT . '/cache/station-watch.json';
$state = is_readable($SF) ? (json_decode((string)@file_get_contents($SF), true) ?: []) : [];
$prev = (array)($state['checks'] ?? []);
$now = time(); $out = [];
foreach ($checks as $k => [$bad, $title, $detail, $immediate, $prio]) {
    $p = (array)($prev[$k] ?? []);
    $row = ['bad' => $bad, 'title' => $title, 'detail' => $detail,
            'since' => $p['since'] ?? null, 'notified' => !empty($p['notified'])];
    if ($bad === true) {
        if (empty($p['bad'])) $row['since'] = $now;
        $due = $immediate || $now - (int)$row['since'] >= $S['grace'] * 60;
        if ($due && !$row['notified']) {
            $msg = $detail . ' Since ' . gmdate('H:i', (int)$row['since']) . ' UTC.';
            if ($DRY) echo "WOULD SEND [$prio] $call: $title — $msg\n";
            else {
                $r = bpq_notify_send("$call: $title", $msg, $prio, ['warning']);
                $row['notified'] = $r['ok'];
                if (!$r['ok']) fwrite(STDERR, "station-watch: not sent ($title): {$r['error']}\n");
            }
        }
    } elseif ($bad === false) {
        if (!empty($p['bad']) && !empty($p['notified'])) {
            $okTitle = preg_replace('/ (is not running|is not answering|is not connected|paused|nearly full|is gone|has heard nobody|is not going out|is not heard)$/', '', $title);
            $msg = "$okTitle is OK again (problem from " . gmdate('H:i', (int)($p['since'] ?? $now)) . ' to ' . gmdate('H:i', $now) . ' UTC).';
            if ($DRY) echo "WOULD SEND [3] $call: $okTitle is OK again — $msg\n";
            else bpq_notify_send("$call: $okTitle is OK again", $msg, 3, ['white_check_mark']);
        }
        $row['since'] = null; $row['notified'] = false;
    } else {                                             // can't tell: keep what we had
        $row = $p ?: $row;
    }
    $out[$k] = $row;
}
// a check that vanished (modem removed, partner unpaused and gone): drop it quietly
if ($DRY) {
    foreach ($out as $k => $r) printf("%-22s %s%s\n", $k, $r['bad'] === null ? 'unknown' : ($r['bad'] ? 'PROBLEM' : 'ok'), $r['bad'] ? ' — ' . $r['detail'] : '');
    echo $S['enabled'] ? "Alerts on, to " . bpq_notify_topic_hint($S['topic']) . "\n" : "Alerts are off (config.php 'notify').\n";
    exit(0);
}
$tmp = $SF . '.tmp';
if (@file_put_contents($tmp, json_encode(['updated_at' => gmdate('Y-m-d\TH:i:s\Z'), 'checks' => $out, 'devices' => (object)$devices], JSON_PRETTY_PRINT)) !== false) @rename($tmp, $SF);
