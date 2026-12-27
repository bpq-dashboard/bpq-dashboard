<?php
/**
 * includes/station-status.php — v1.6.1-p21: the live station checks shared by
 * public-status.php (the public summary) and scripts/station-watch.php (phone
 * alerts). Moved out of public-status.php unchanged.
 *
 * Returns only names, yes/no states, frequencies, bands and session times /
 * calls / results: never addresses, ports, passwords, paths or error texts.
 * /includes/ is 403 on the web; PHP require only.
 */
require_once __DIR__ . '/station-config.php';
require_once __DIR__ . '/bpq-radio.php';

function ps_build(array $cfg): array {
    $st   = bpq_station();
    $call = strtoupper(trim((string)($st['callsign'] ?? '')));
    $socks = ps_sockets();

    return [
        'ok'           => true,
        'generated_at' => gmdate('Y-m-d\TH:i:s\Z'),
        'station'      => [
            'callsign' => ($call !== '' && $call !== 'YOURCALL') ? $call : null,
            'node'     => isset($st['node']) ? strtoupper(trim((string)$st['node'])) : null,
            'grid'     => ($g = strtoupper(trim((string)($st['grid'] ?? '')))) !== '' ? $g : null,
        ],
        'on_air'       => ps_on_air($socks),
        'scanning'     => ps_scanning(),
        'activity'     => ps_activity(max(1, min(12, (int)($cfg['sessions'] ?? 6)))),
        'weather'      => ps_weather(),
        'hf_aprs'      => ps_hf_aprs(),      // p69
    ];
}

/**
 * p69: HF APRS reach for the station web site (7 days): how many stations were
 * heard on VARA HF and how many iGates heard this station's HF call, farthest
 * of each, US states of those iGates, and the iGates themselves (call, miles,
 * state). All of it is public on APRS-IS already. null when HF APRS is not used.
 */
function ps_hf_aprs(): ?array {
    $f = dirname(__DIR__) . '/cache/aprs/hf-reach.json';
    if (!is_readable($f)) return null;
    require_once __DIR__ . '/hf-reach.php';
    $r = hf_reach_summary(7);
    if (!$r['heard'] && !$r['heard_by'] && !$r['beacons']) return null;
    $pick = fn($h) => $h ? ['call' => $h['call'], 'mi' => $h['mi']] : null;
    $by = array_map(fn($h) => ['call' => $h['call'], 'mi' => $h['mi'] ?? null, 'state' => $h['state'] ?? null, 'n' => $h['n']], $r['heard_by']);
    usort($by, fn($a, $b) => ($b['mi'] ?? -1) <=> ($a['mi'] ?? -1));
    return [
        'call' => $r['call'] !== '' ? $r['call'] : null, 'days' => 7,
        'heard' => count($r['heard']), 'heard_by' => count($r['heard_by']), 'beacons' => $r['beacons'],
        'farthest_heard' => $pick($r['farthest_heard']), 'farthest_by' => $pick($r['farthest_by']),
        'states' => $r['states_by'], 'igates' => array_slice($by, 0, 8),
        'last_heard_by' => $r['last_heard_by'] ? gmdate('Y-m-d\TH:i:s\Z', $r['last_heard_by']) : null,
    ];
}

/** Sockets from /proc/net/tcp{,6}: [lport, rport, state] (0A listen, 01 established); null if unreadable. */
function ps_sockets(): ?array {
    $out = []; $any = false;
    foreach (['/proc/net/tcp', '/proc/net/tcp6'] as $f) {
        $lines = @file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!$lines) continue;
        $any = true;
        array_shift($lines);
        foreach ($lines as $l) {
            $c = preg_split('/\s+/', trim($l));
            if (count($c) < 4) continue;
            $out[] = ['l' => hexdec(substr($c[1], strrpos($c[1], ':') + 1)),
                      'r' => hexdec(substr($c[2], strrpos($c[2], ':') + 1)),
                      's' => $c[3]];
        }
    }
    return $any ? $out : null;
}
function ps_listening(?array $s, int $port): ?bool {
    if ($s === null || $port <= 0) return null;
    foreach ($s as $x) if ($x['s'] === '0A' && $x['l'] === $port) return true;
    return false;
}
function ps_linked(?array $s, int $port): ?bool {      // something (LinBPQ) holds a connection to $port
    if ($s === null || $port <= 0) return null;
    foreach ($s as $x) if ($x['s'] === '01' && ($x['r'] === $port || $x['l'] === $port)) return true;
    return false;
}

/** Node up, and each radio modem: 'ready' (LinBPQ connected to it), 'down', or 'unknown'. */
function ps_on_air(?array $socks): array {
    $bbs  = bpq_bbs_ports();
    $node = ps_listening($socks, (int)$bbs['telnet']);

    $special = ps_special_ports();

    $modems = [];
    foreach (bpq_linbpq_ports() as $num => $p) {
        if (($p['kind'] ?? '') !== 'rf') continue;
        if (isset($p['tnc_port'])) {
            $tp    = (int)$p['tnc_port'];
            $label = $special[$tp] ?? 'VARA HF';
            $ready = ps_ready(ps_listening($socks, $tp), ps_linked($socks, $tp));
            $modems[] = ['name' => $label, 'state' => $ready];
        } elseif (isset($p['kiss_port'])) {
            $kp   = (int)$p['kiss_port'];
            $name = preg_match('/\b(VHF|UHF|2m|70cm|220)\b/i', (string)$p['name']) ? 'VHF/UHF packet' : 'Packet';
            $modems[] = ['name' => $name, 'state' => ps_ready(ps_listening($socks, $kp), ps_linked($socks, $kp))];
        } elseif (($p['driver'] ?? '') === 'VARAFM') {
            $modems[] = ['name' => 'VARA FM', 'state' => 'unknown'];
        }
    }
    // one entry per modem name, best state wins
    $rank = ['ready' => 3, 'down' => 2, 'unknown' => 1];
    $by = [];
    foreach ($modems as $m) {
        if (!isset($by[$m['name']]) || $rank[$m['state']] > $rank[$by[$m['name']]['state']]) $by[$m['name']] = $m;
    }
    $order = ['VARA HF' => 1, 'Data2G' => 2, 'Mercury' => 3, 'VARA FM' => 4, 'VHF/UHF packet' => 5, 'Packet' => 6];
    uasort($by, fn($a, $b) => ($order[$a['name']] ?? 9) <=> ($order[$b['name']] ?? 9));

    return [
        'node'   => $node === null ? 'unknown' : ($node ? 'up' : 'down'),
        'since'  => ps_node_since(),                      // p54: when LinBPQ last started
        'modems' => array_values($by),
        'radio'  => ps_radio_now(),
    ];
}
/** Mercury / Data2G TNC ports => label, so their VARA-driver ports aren't counted as VARA HF. */
function ps_special_ports(): array {
    $special = [];
    foreach (['mercury' => 'Mercury', 'data2g' => 'Data2G'] as $key => $label) {
        $c = bpq_config_section($key);
        $p = (int)($c['tnc_port'] ?? 0);
        if ($p > 0) $special[$p] = $label;
    }
    if (is_readable('/etc/mercury/mercury.ini')
        && preg_match('/^\s*arq_tcp_base_port\s*=\s*(\d+)/mi', (string)@file_get_contents('/etc/mercury/mercury.ini'), $m)) {
        $special[(int)$m[1]] = 'Mercury';
    }
    $unit = (string)(bpq_config_section('data2g')['unit'] ?? '/etc/systemd/system/data2g.service');
    if (is_readable($unit) && preg_match('/--command-port[ =](\d+)/', (string)@file_get_contents($unit), $m)) {
        $special[(int)$m[1]] = 'Data2G';
    }
    return $special;
}

/** p66: LinBPQ port numbers of each HF modem: ['VARA HF' => [3], 'Data2G' => [5], 'Mercury' => [6]]. */
function ps_hf_ports(): array {
    $special = ps_special_ports();
    $out = [];
    foreach (bpq_linbpq_ports() as $num => $p) {
        if (($p['kind'] ?? '') !== 'rf' || !isset($p['tnc_port'])) continue;
        if (preg_match('/VARA\s*-?\s*FM/i', (string)($p['name'] ?? '')) || ($p['driver'] ?? '') === 'VARAFM') continue;
        $out[$special[(int)$p['tnc_port']] ?? 'VARA HF'][] = (int)$num;
    }
    return $out;
}

function ps_ready(?bool $listening, ?bool $linked): string {
    if ($listening === null && $linked === null) return 'unknown';
    // LinBPQ connected = ready. VARA (under Wine) takes one client and then
    // stops listening, so a connected VARA has no listening socket (p20).
    return $linked ? 'ready' : 'down';
}

/** The radio right now, from the rig-history poller: frequency, band, transmitting. null if stale. */
function ps_radio_now(): ?array {
    $dir  = rtrim((string)(bpq_config_section('paths')['datalog'] ?? (dirname(__DIR__) . '/logs')), '/');
    $file = $dir . '/rig-history.jsonl';
    if (!is_readable($file)) return null;
    $fh = @fopen($file, 'rb');
    if (!$fh) return null;
    $size = (int)@filesize($file);
    fseek($fh, max(0, $size - 4096));
    $tail = (string)fread($fh, 4096);
    fclose($fh);
    $lines = array_values(array_filter(explode("\n", $tail)));
    $last = $lines ? json_decode((string)end($lines), true) : null;
    if (!is_array($last) || empty($last['ts'])) return null;
    $age = time() - (int)strtotime((string)$last['ts']);
    // the poller writes at least every couple of minutes while flrig answers
    if ($age > 600) return null;
    $mhz = isset($last['mhz']) && is_numeric($last['mhz']) ? round((float)$last['mhz'], 4) : null;
    return [
        'mhz'          => $mhz,
        'band'         => $mhz !== null ? ps_band($mhz) : null,
        'transmitting' => !empty($last['tx']) && $age <= 15,
        'as_of'        => gmdate('Y-m-d\TH:i:s\Z', (int)strtotime((string)$last['ts'])),
    ];
}

function ps_band(float $mhz): ?string {
    $bands = [[1.8, 2.0, '160m'], [3.5, 4.0, '80m'], [5.3, 5.41, '60m'], [7.0, 7.3, '40m'], [10.1, 10.15, '30m'],
              [14.0, 14.35, '20m'], [18.068, 18.168, '17m'], [21.0, 21.45, '15m'], [24.89, 24.99, '12m'],
              [28.0, 29.7, '10m'], [50.0, 54.0, '6m'], [144.0, 148.0, '2m'], [222.0, 225.0, '1.25m'], [420.0, 450.0, '70cm']];
    foreach ($bands as [$lo, $hi, $n]) if ($mhz >= $lo && $mhz <= $hi) return $n;
    return null;
}

/** The FLRIG radio's scan list (bpq32.cfg RADIO block): the time band in force now and the next one. */
function ps_scanning(): ?array {
    $dir  = (string)(bpq_config_section('paths')['linbpq'] ?? '');
    $file = rtrim($dir, '/') . '/bpq32.cfg';
    if ($dir === '' || !is_readable($file)) return null;
    $radio  = bpq_config_section('radio');
    $blocks = bpqRadioBlocks((string)@file_get_contents($file));
    $want   = (int)($radio['bpq_radio'] ?? 0);
    $hp     = ($radio['flrig_host'] ?? '127.0.0.1') . ':' . (int)($radio['flrig_port'] ?? 12345);
    $block  = bpqPickFlrigBlock($blocks, $want ?: null, (string)$hp);
    if (!$block) return null;
    $bands = bpqScanBands($block);
    if (!$bands) return null;

    $now = (int)gmdate('G') * 60 + (int)gmdate('i');
    $i   = bpqActiveBand($bands, $now);
    $n   = ($i + 1) % count($bands);
    $fmt = function (array $b) {
        $ch = [];
        foreach ($b['channels'] as $c) $ch[] = ['mhz' => round((float)$c['mhz'], 4), 'band' => ps_band((float)$c['mhz'])];
        return ['from' => $b['start'], 'channels' => $ch,
                'bands' => array_values(array_unique(array_filter(array_column($ch, 'band'))))];
    };
    $cur = $fmt($bands[$i]);
    $cur['until'] = count($bands) > 1 ? $bands[$n]['start'] : null;
    return [
        'now'  => $cur,
        'next' => count($bands) > 1 ? $fmt($bands[$n]) : null,
        'utc'  => gmdate('H:i'),
    ];
}

/** Last RF sessions, last good forward, and 24-hour counts, from rf_connections. */
function ps_activity(int $limit): ?array {
    if (!is_readable(dirname(__DIR__) . '/tprfn-db.php')) return null;
    require_once dirname(__DIR__) . '/tprfn-db.php';
    try {
        $pdo = tprfn_db();
        $cols = [];
        foreach ($pdo->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
                              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'rf_connections'")->fetchAll(PDO::FETCH_COLUMN) as $c) {
            $cols[$c] = true;
        }
        if (!$cols) return null;
        $modem = isset($cols['modem']) ? 'modem' : "'vara' AS modem";
        $sel = "SELECT DATE_FORMAT(session_start, '%Y-%m-%dT%H:%i:%sZ') AS at, callsign, direction, $modem,
                       band, freq_khz, status
                FROM rf_connections";
        $recent = $pdo->prepare("$sel WHERE session_start >= UTC_TIMESTAMP() - INTERVAL 7 DAY
                                 ORDER BY session_start DESC LIMIT " . (int)$limit);
        $recent->execute();
        $rows = array_map('ps_session', $recent->fetchAll(PDO::FETCH_ASSOC));

        $good = $pdo->query("$sel WHERE status = 'success' AND session_start >= UTC_TIMESTAMP() - INTERVAL 30 DAY
                             ORDER BY session_start DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);

        $cnt = $pdo->query("SELECT COUNT(*) total, SUM(status = 'success') ok FROM rf_connections
                            WHERE session_start >= UTC_TIMESTAMP() - INTERVAL 24 HOUR")->fetch(PDO::FETCH_ASSOC);
        return [
            'recent'    => $rows,
            'last_good' => $good ? ps_session($good) : null,
            'day'       => ['sessions' => (int)($cnt['total'] ?? 0), 'ok' => (int)($cnt['ok'] ?? 0)],
            'messages'  => ps_messages($pdo),
            'bands'     => ps_bands($pdo),                // p54
            'trend'     => ps_trend($pdo),                // p54
            'airtime'   => ps_airtime($pdo),              // p54
        ];
    } catch (Throwable $e) {
        return null;                                    // no database: leave the section out, say nothing about why
    }
}
/**
 * p53: messages this BBS sent and received in the last 24 hours, by the
 * medium that carried them (rf_messages: offers the other side accepted,
 * accept_status 'A'; duplicates it turned down are not counted). Counts
 * only: no calls, subjects, addresses or sizes. Null when rf_messages or
 * its accept_status column is missing.
 */
function ps_messages(PDO $pdo): ?array {
    try {
        $has = (int)$pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                                 AND TABLE_NAME = 'rf_messages' AND COLUMN_NAME IN ('medium', 'accept_status')")->fetchColumn();
        if ($has < 2) return null;
        $rows = $pdo->query("SELECT COALESCE(UPPER(medium), '') AS m, direction, COUNT(*) AS n FROM rf_messages
                             WHERE msg_time >= UTC_TIMESTAMP() - INTERVAL 24 HOUR AND accept_status = 'A'
                             GROUP BY m, direction")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return null;
    }
    $names = ['VARA' => 'VARA HF', 'DATA2G' => 'Data2G', 'MERCURY' => 'Mercury', 'VARAFM' => 'VARA FM',
              'AX.25' => 'VHF packet', 'NETROM' => 'NET/ROM', 'AXIP' => 'Internet (AXIP)', 'TELNET' => 'Internet (telnet)'];
    $rf = ['VARA', 'DATA2G', 'MERCURY', 'VARAFM', 'AX.25'];
    $by = []; $sent = 0; $recv = 0;
    foreach ($rows as $r) {
        $m = (string)$r['m'];
        $name = $names[$m] ?? 'Other';
        $by[$name] ??= ['medium' => $name, 'rf' => in_array($m, $rf, true), 'sent' => 0, 'received' => 0];
        $k = $r['direction'] === 'out' ? 'sent' : 'received';
        $by[$name][$k] += (int)$r['n'];
        if ($k === 'sent') $sent += (int)$r['n']; else $recv += (int)$r['n'];
    }
    $by = array_values($by);
    usort($by, fn($a, $b) => [$b['rf'], $a['medium'] === 'Other', $b['sent'] + $b['received']] <=> [$a['rf'], $b['medium'] === 'Other', $a['sent'] + $a['received']]);
    return ['hours' => 24, 'sent' => $sent, 'received' => $recv, 'by_medium' => $by];
}

function ps_session(array $r): array {
    $names = ['vara' => 'VARA HF', 'mercury' => 'Mercury', 'data2g' => 'Data2G', 'vhf' => 'VHF packet'];
    $band  = (string)($r['band'] ?? '');
    if (strtoupper($band) === 'WL2K') $band = 'Winlink';
    elseif (in_array(strtoupper($band), ['VHF', 'UHF'], true)) $band = strtoupper($band);
    elseif (!preg_match('/^\d+(\.\d+)?c?m$/', $band)) {
        $band = isset($r['freq_khz']) && is_numeric($r['freq_khz']) ? (string)ps_band((float)$r['freq_khz'] / 1000) : '';
    }
    $call = strtoupper((string)($r['callsign'] ?? ''));
    return [
        'at'        => (string)$r['at'],
        'call'      => preg_match('/^[A-Z0-9]{1,3}[0-9][A-Z0-9]{0,4}(-\d{1,2})?$/', $call) ? $call : null,
        'direction' => in_array($r['direction'] ?? '', ['incoming', 'outgoing'], true) ? $r['direction'] : null,
        'modem'     => $names[$r['modem'] ?? ''] ?? null,
        'band'      => $band !== '' ? $band : null,
        'ok'        => ($r['status'] ?? '') === 'success',
    ];
}

// ─── p54 (asked by K1AJD for his home page) ─────────────────────────────

/** When LinBPQ last started (ISO UTC), from /proc; null if it is not running or /proc is hidden. */
function ps_node_since(): ?string {
    $stat = @file_get_contents('/proc/stat');
    if ($stat === false || !preg_match('/^btime\s+(\d+)/m', $stat, $m)) return null;
    $boot = (int)$m[1];
    $hz = 100;                                            // USER_HZ: 100 on Linux on every common architecture
    $best = null;
    foreach (@glob('/proc/[0-9]*', GLOB_ONLYDIR) ?: [] as $d) {
        $comm = @file_get_contents("$d/comm");
        if ($comm === false || stripos(trim($comm), 'linbpq') !== 0) continue;
        $st = @file_get_contents("$d/stat");
        if ($st === false || ($r = strrpos($st, ')')) === false) continue;
        $f = preg_split('/\s+/', trim(substr($st, $r + 1)));
        if (!isset($f[19])) continue;                     // field 22 (starttime) = index 19 after "pid (comm)"
        $t = $boot + intdiv((int)$f[19], $hz);
        if ($best === null || $t < $best) $best = $t;     // the oldest linbpq process is the main one
    }
    return $best === null ? null : gmdate('Y-m-d\TH:i:s\Z', $best);
}

/** RF sessions in the last 24 h by band: sessions and how many worked, lowest band first. */
function ps_bands(PDO $pdo): ?array {
    try {
        $rows = $pdo->query("SELECT band, freq_khz, status FROM rf_connections
                             WHERE session_start >= UTC_TIMESTAMP() - INTERVAL 24 HOUR")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) { return null; }
    $order = ['160m' => 1, '80m' => 2, '60m' => 3, '40m' => 4, '30m' => 5, '20m' => 6, '17m' => 7, '15m' => 8,
              '12m' => 9, '10m' => 10, '6m' => 11, '2m' => 12, 'VHF' => 12, '1.25m' => 13, '70cm' => 14, 'UHF' => 14];
    $by = [];
    foreach ($rows as $r) {
        $b = ps_session(['at' => '', 'band' => $r['band'], 'freq_khz' => $r['freq_khz'], 'status' => $r['status']])['band'];
        if ($b === null || !isset($order[$b])) continue;   // Winlink / unknown band: not a band report
        $by[$b] ??= ['band' => $b, 'sessions' => 0, 'ok' => 0];
        $by[$b]['sessions']++;
        if (($r['status'] ?? '') === 'success') $by[$b]['ok']++;
    }
    uksort($by, fn($a, $b) => $order[$a] <=> $order[$b]);
    return array_values($by);
}

/** Messages moved per UTC day for the last 7 days (today last): radio, internet, unknown medium. */
function ps_trend(PDO $pdo): ?array {
    try {
        $has = (int)$pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                                 AND TABLE_NAME = 'rf_messages' AND COLUMN_NAME IN ('medium', 'accept_status')")->fetchColumn();
        if ($has < 2) return null;
        $rows = $pdo->query("SELECT DATE(msg_time) AS d, COALESCE(UPPER(medium), '') AS m, COUNT(*) AS n FROM rf_messages
                             WHERE msg_time >= UTC_DATE() - INTERVAL 6 DAY AND accept_status = 'A'
                             GROUP BY d, m")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) { return null; }
    $rf = ['VARA', 'DATA2G', 'MERCURY', 'VARAFM', 'AX.25'];
    $net = ['AXIP', 'TELNET', 'NETROM'];
    $days = [];
    for ($i = 6; $i >= 0; $i--) {
        $d = gmdate('Y-m-d', strtotime("-$i days", time()));
        $days[$d] = ['date' => $d, 'rf' => 0, 'internet' => 0, 'other' => 0];
    }
    foreach ($rows as $r) {
        if (!isset($days[$r['d']])) continue;
        $k = in_array($r['m'], $rf, true) ? 'rf' : (in_array($r['m'], $net, true) ? 'internet' : 'other');
        $days[$r['d']][$k] += (int)$r['n'];
    }
    return array_values($days);
}

/** HF airtime: hours on the air in each of the last 5 weeks (includes/hf-airtime.php, p50). */
function ps_airtime(PDO $pdo): ?array {
    $f = __DIR__ . '/hf-airtime.php';
    if (!is_readable($f)) return null;
    require_once $f;
    try { $w = hfa_weekly($pdo, 5); } catch (Throwable $e) { return null; }
    $weeks = array_map(fn($x) => ['from' => $x['from'], 'to' => $x['to'], 'hours' => (float)$x['hours'], 'sessions' => (int)$x['sessions']], $w);
    $last = end($weeks);
    return ['weeks' => $weeks, 'this_week' => $last ? $last['hours'] : 0.0, 'four_weeks_ago' => $weeks[0]['hours'] ?? null];
}

/**
 * NWS alerts in force in the states this station posts weather bulletins
 * for (nws.auto_post call_areas / routes / area), counted by kind, and when
 * it last posted a bulletin. Counts only. NWS is asked at most every 10
 * minutes (cache/public-status-nws.json), or the Weather page's copy is used
 * when that is fresh. Null when no weather area is set up.
 */
function ps_weather(): ?array {
    $ap = (array)(bpq_config_section('nws')['auto_post'] ?? []);
    $districts = ['1' => ['CT','ME','MA','NH','RI','VT'], '2' => ['NJ','NY'], '3' => ['DE','DC','MD','PA'],
        '4' => ['AL','FL','GA','KY','NC','SC','TN','VA'], '5' => ['AR','LA','MS','NM','OK','TX'], '6' => ['CA'],
        '7' => ['AZ','ID','MT','NV','OR','UT','WA','WY'], '8' => ['MI','OH','WV'], '9' => ['IL','IN','WI'],
        '0' => ['CO','IA','KS','MN','MO','NE','ND','SD']];
    $states = []; $areas = [];
    foreach ((array)($ap['call_areas'] ?? []) as $n) {
        $n = (string)$n;
        if (isset($districts[$n])) { $states = array_merge($states, $districts[$n]); $areas[] = $n; }
    }
    foreach ((array)($ap['routes'] ?? []) as $r) foreach ((array)($r['states'] ?? []) as $x) $states[] = strtoupper(trim((string)$x));
    if (!$states && preg_match('/^[A-Z]{2}$/', $a = strtoupper(trim((string)($ap['area'] ?? ''))))) $states[] = $a;
    $states = array_values(array_unique(array_filter($states, fn($x) => preg_match('/^[A-Z]{2}$/', $x))));
    if (!$states) return null;
    sort($states);

    $root  = dirname(__DIR__);
    $own   = "$root/cache/public-status-nws.json";
    $page  = "$root/cache/nws-alerts-all.json";
    $feats = null; $at = null;
    $pm = @json_decode((string)@file_get_contents("$root/cache/nws-alerts-all.meta.json"), true);
    if (is_file($page) && is_array($pm) && time() - (int)($pm['fetched_at'] ?? 0) < 600) {
        $j = @json_decode((string)@file_get_contents($page), true);
        if (is_array($j['features'] ?? null)) { $feats = $j['features']; $at = (int)$pm['fetched_at']; }
    }
    if ($feats === null && is_file($own) && time() - (int)@filemtime($own) < 600) {
        $j = @json_decode((string)@file_get_contents($own), true);
        if (is_array($j['features'] ?? null)) { $feats = $j['features']; $at = (int)@filemtime($own); }
    }
    $failStamp = "$root/cache/public-status-nws.failed";
    if ($feats === null && is_file($failStamp) && time() - (int)@filemtime($failStamp) < 300) {
        $j = is_file($own) ? @json_decode((string)@file_get_contents($own), true) : null;   // NWS failed lately: don't wait on it again yet
        if (is_array($j['features'] ?? null) && time() - (int)@filemtime($own) < 3600) { $feats = $j['features']; $at = (int)@filemtime($own); }
        else $feats = false;
    }
    if ($feats === false) $feats = null;
    elseif ($feats === null) {
        $call = strtoupper(trim((string)(bpq_station()['callsign'] ?? '')));
        $url  = 'https://api.weather.gov/alerts/active?status=actual&area=' . implode(',', $states);
        $ctx  = stream_context_create(['http' => ['method' => 'GET', 'timeout' => 10, 'ignore_errors' => true,
                 'header' => 'User-Agent: BPQ-Dashboard public status' . ($call !== '' ? " ($call)" : '') . "\r\nAccept: application/geo+json\r\n"]]);
        $raw  = @file_get_contents($url, false, $ctx);
        $j    = $raw !== false ? json_decode($raw, true) : null;
        if (is_array($j['features'] ?? null)) {
            $slim = ['features' => array_map(fn($f) => ['id' => $f['id'] ?? null, 'properties' => [
                        'event' => $f['properties']['event'] ?? '', 'geocode' => ['UGC' => $f['properties']['geocode']['UGC'] ?? []],
                        'ends' => $f['properties']['ends'] ?? null, 'expires' => $f['properties']['expires'] ?? null]], $j['features'])];
            $feats = $slim['features']; $at = time();
            if (is_writable(dirname($own))) { @file_put_contents("$own.tmp", json_encode($slim)); @rename("$own.tmp", $own); }
        } else {
            if (is_writable(dirname($failStamp))) @touch($failStamp);
            if (is_file($own) && time() - (int)@filemtime($own) < 3600) {     // NWS slow: last copy, up to an hour
            $j = @json_decode((string)@file_get_contents($own), true);
                $feats = (array)($j['features'] ?? []); $at = (int)@filemtime($own);
            }
        }
    }

    $out = ['states' => $states, 'call_areas' => $areas, 'alerts' => null, 'warnings' => null, 'watches' => null,
            'events' => [], 'checked_at' => $at ? gmdate('Y-m-d\TH:i:s\Z', $at) : null];
    if ($feats !== null) {
        $want = array_flip($states); $ev = []; $seen = []; $warn = 0; $watch = 0;
        foreach ($feats as $f) {
            $p = (array)($f['properties'] ?? []);
            $end = strtotime((string)($p['ends'] ?? $p['expires'] ?? '')) ?: PHP_INT_MAX;
            if ($end < time()) continue;
            $hit = false;
            foreach ((array)($p['geocode']['UGC'] ?? []) as $u) if (isset($want[substr((string)$u, 0, 2)])) { $hit = true; break; }
            if (!$hit) continue;
            $id = (string)($f['id'] ?? $p['id'] ?? md5(json_encode($p)));
            if (isset($seen[$id])) continue;
            $seen[$id] = true;
            $e = preg_replace('/[^A-Za-z0-9 \/\-]/', '', (string)($p['event'] ?? 'Alert'));
            $ev[$e] = ($ev[$e] ?? 0) + 1;
            if (preg_match('/Warning$/', $e)) $warn++; elseif (preg_match('/Watch$/', $e)) $watch++;
        }
        arsort($ev);
        $out['alerts'] = count($seen); $out['warnings'] = $warn; $out['watches'] = $watch;
        foreach (array_slice($ev, 0, 6, true) as $e => $n) $out['events'][] = ['event' => $e, 'count' => $n];
    }

    // when this station last posted a weather bulletin (nws-auto-post state; never the subjects)
    $last = null; $lastDigest = null;
    $sj = @json_decode((string)@file_get_contents("$root/cache/nws-auto-post-state.json"), true);
    foreach ((array)($sj['posted'] ?? []) as $e) {
        if (!empty($e['seeded']) || empty($e['at'])) continue;
        $t = (int)$e['at'];
        if ($last === null || $t > $last) $last = $t;
        if (empty($e['ids']) && ($lastDigest === null || $t > $lastDigest)) $lastDigest = $t;
    }
    $out['last_bulletin_at'] = $last ? gmdate('Y-m-d\TH:i:s\Z', $last) : null;
    $out['last_digest_at']   = $lastDigest ? gmdate('Y-m-d\TH:i:s\Z', $lastDigest) : null;
    return $out;
}
