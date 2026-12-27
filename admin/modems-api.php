<?php
/**
 * Station > Modems (v1.5.97, K1AJD): the modems' own displays, watch-only.
 *
 * GET  modems-api.php?action=overview          what this station has, and how each is doing
 * GET  modems-api.php?action=snap&d=:3&id=0x…  PNG of one modem window (VARA HF, flrig, QtSoundModem …)
 * GET  modems-api.php?action=mercury&since=N   Mercury's waterfall rows + status (from the relay)
 * GET  modems-api.php?action=data2g&since=N    Data2G's waterfall rows, link, bursts (header X-Data2G-Session)
 * POST modems-api.php?action=d2g_login         {password} -> Data2G monitor session (kept in this browser only)
 * POST modems-api.php?action=d2g_logout        {token}
 * GET  modems-api.php?action=agw               v1.6.1: the sound modem's AGW link + the last frames heard
 * POST modems-api.php?action=agw_test          {host, port} -> is it an AGW port? its version and modem ports (reads only)
 * POST modems-api.php?action=agw_save          {enabled, host, port, name, ports[]} -> data/agw-settings.json
 *      v1.6.1-p24: &src=hf = VARA HF's KISS port (APRS over VARA HF): agw / agw_test / agw_save
 *      with {enabled, host, port, name, call, tx{enabled, acks, beacon, beacon_min, messages, autoreply, igate, freq, rig}}
 *      -> data/kiss-hf-settings.json
 *
 * Nothing here can change a modem:
 * - window pictures come from the read-only root helper
 *   /usr/local/sbin/bpq-dashboard-modem-view (tools/modem-view-helper), which
 *   only reads a window's pixels;
 * - Mercury and Data2G come through bpq-modem-relay (127.0.0.1:8769), which
 *   never forwards a command to them. Their own monitor pages also take
 *   commands, so the browser is never connected to them directly.
 * The Data2G password is passed to Data2G once and not stored anywhere;
 * the session token it returns stays in the viewer's browser tab.
 */
header('Cache-Control: no-store');

require_once dirname(__DIR__) . '/includes/web-login.php';
bpq_require_web_login('Modems');
require_once dirname(__DIR__) . '/includes/station-config.php';
require_once dirname(__DIR__) . '/includes/mercury-status.php';
require_once dirname(__DIR__) . '/includes/data2g-status.php';
require_once dirname(__DIR__) . '/includes/openhf-status.php';     // p29

const HELPER = '/usr/local/sbin/bpq-dashboard-modem-view';
$RELAY_PORT = (int)(bpq_config_section('modems')['relay_port'] ?? 8769);
$CACHE = dirname(__DIR__) . '/cache';

function out(array $a, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($a);
    exit;
}

$action = (string)($_GET['action'] ?? 'overview');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST') {
    if (($_SERVER['HTTP_X_BPQ_DASHBOARD'] ?? '') !== '1') out(['ok' => false, 'error' => 'Missing request header'], 403);
    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
        out(['ok' => false, 'error' => 'Request from another site refused'], 403);
    }
}

/** The helper's answer, or why there is none. Tests: MODEMS_TEST_HELPER stands in for it. */
function helper(string $args, bool $binary = false): array {
    $test = (PHP_SAPI === 'cli' || PHP_SAPI === 'cli-server') ? (string)getenv('MODEMS_TEST_HELPER') : '';
    if ($test !== '') {
        $cmd = 'python3 ' . escapeshellarg($test) . ' ' . $args;
    } elseif (!is_file(HELPER)) {
        return [null, 'missing'];
    } else {
        $cmd = 'sudo -n ' . HELPER . ' ' . $args;
    }
    $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($p)) return [null, 'failed'];
    $o = stream_get_contents($pipes[1]); $e = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]);
    $rc = proc_close($p);
    if ($rc !== 0) {
        if (preg_match('/password is required|not allowed|may not run sudo|^sudo:/m', $e)) return [null, 'sudo_refused'];
        return [null, trim($e) !== '' ? mb_substr(trim($e), 0, 200) : "helper exit $rc"];
    }
    return [$o, ''];
}

function relay(string $path, array $headers = []): array {
    global $RELAY_PORT;
    $ctx = stream_context_create(['http' => ['timeout' => 4, 'ignore_errors' => true,
        'header' => implode("\r\n", $headers)]]);
    $raw = @file_get_contents("http://127.0.0.1:$RELAY_PORT$path", false, $ctx);
    if ($raw === false) return ['ok' => false, 'relay' => 'down',
        'error' => 'Nothing answers on 127.0.0.1:' . $RELAY_PORT . ' (bpq-modem-relay.socket): sudo systemctl enable --now bpq-modem-relay.socket'];
    $d = json_decode($raw, true);
    return is_array($d) ? $d : ['ok' => false, 'error' => 'The modem relay gave no answer'];
}

/** A small HTTP POST to Data2G's own page on 127.0.0.1 (login / logout). */
function d2g_post(int $port, string $path, array $body, string $cookie = ''): array {
    $hdr = "Content-Type: application/json\r\nHost: 127.0.0.1:$port";
    if ($cookie !== '') $hdr .= "\r\nCookie: data2g_session=$cookie";
    $ctx = stream_context_create(['http' => ['method' => 'POST', 'timeout' => 5, 'ignore_errors' => true,
        'header' => $hdr, 'content' => json_encode($body)]]);
    $raw = @file_get_contents("http://127.0.0.1:$port$path", false, $ctx);
    $code = 0; $tok = '';
    foreach ($http_response_header ?? [] as $h) {
        if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) $code = (int)$m[1];
        if (preg_match('/^Set-Cookie:\s*data2g_session=([0-9a-f]{16,128});/i', $h, $m)) $tok = $m[1];
    }
    return [$code, $tok, $raw === false ? null : json_decode((string)$raw, true)];
}

/** Sound-modem programs running here: [{pid, name, args, user, since}] (from /proc, no sudo). */
function soundmodem_procs(): array {
    $out = [];
    foreach ((array)@scandir('/proc') as $pid) {
        if (!ctype_digit((string)$pid)) continue;
        $comm = trim((string)@file_get_contents("/proc/$pid/comm"));
        if (!preg_match('/^(QtSoundModem|soundmodem|direwolf|ardopc|ardop)/i', $comm)) continue;
        $args = array_values(array_filter(explode("\0", (string)@file_get_contents("/proc/$pid/cmdline")), 'strlen'));
        $start = null;
        $stat = (string)@file_get_contents("/proc/$pid/stat");
        $up = (string)@file_get_contents('/proc/uptime');
        if ($stat !== '' && $up !== '' && preg_match('/\)\s+(.*)$/s', $stat, $m)) {
            $f = preg_split('/\s+/', $m[1]);
            $ticks = (int)($f[19] ?? 0);                    // starttime, field 22
            $start = time() - (int)((float)explode(' ', $up)[0] - $ticks / 100);
        }
        $uid = @fileowner("/proc/$pid");
        $user = $uid !== false && function_exists('posix_getpwuid') ? ((posix_getpwuid($uid) ?: [])['name'] ?? (string)$uid) : '';
        $name = basename($args[0] ?? $comm);
        $out[] = ['pid' => (int)$pid, 'name' => $name, 'args' => implode(' ', array_map(fn($x) => mb_substr($x, 0, 60), array_slice($args, 1, 6))),
                  'user' => $user, 'since' => $start ? gmdate('Y-m-d H:i:s', $start) . 'Z' : null,
                  'gui' => !preg_grep('/^-?nogui$/i', array_slice($args, 1))];
    }
    return $out;
}

/** v1.6.1: stations LinBPQ heard on a port: [last row or null, today's rows]. */
function port_heard(?PDO $pdo, int $num): array {
    $heard = []; $last = null;
    if (!$pdo) return [null, []];
    try {
        $st = $pdo->prepare('SELECT callsign, heard_at, status FROM net_mheard WHERE port = ? ORDER BY heard_at DESC LIMIT 1');
        $st->execute([$num]);
        $last = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        $st = $pdo->prepare('SELECT callsign, heard_at, status FROM net_mheard WHERE port = ? AND heard_at >= ? ORDER BY heard_at DESC LIMIT 40');
        $st->execute([$num, gmdate('Y-m-d 00:00:00')]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $heard[] = ['call' => $r['callsign'], 'at' => $r['heard_at'], 'connected' => $r['status'] === 'connected'];
    } catch (Throwable $e) { /* System Logs tables not there yet */ }
    return [$last, $heard];
}

function modems_pdo(): ?PDO {
    static $pdo = false;
    if ($pdo !== false) return $pdo;
    $pdo = null;
    if (is_file(dirname(__DIR__) . '/tprfn-db.php')) {
        try { require_once dirname(__DIR__) . '/tprfn-db.php'; $pdo = tprfn_db(); } catch (Throwable $e) { $pdo = null; }
    }
    return $pdo;
}

/** LinBPQ's KISS-over-TCP ports with their modem's state and the stations heard today. */
function kiss_modems(?array $socks): array {
    $ports = array_filter(bpq_linbpq_ports(), fn($p) => !empty($p['kiss_port']));
    if (!$ports) return [];
    $procs = soundmodem_procs();
    $pdo = null;
    if (is_file(dirname(__DIR__) . '/tprfn-db.php')) {
        try { require_once dirname(__DIR__) . '/tprfn-db.php'; $pdo = tprfn_db(); } catch (Throwable $e) { $pdo = null; }
    }
    $since = gmdate('Y-m-d 00:00:00');
    $out = [];
    foreach ($ports as $num => $p) {
        $kp = (int)$p['kiss_port'];
        $local = in_array(strtolower($p['kiss_host'] ?? ''), ['127.0.0.1', 'localhost', '::1'], true);
        $listening = $socks === null || !$local ? null : (bool)array_filter($socks, fn($x) => $x['state'] === '0A' && $x['lport'] === $kp);
        $linked = $socks === null ? null : (bool)array_filter($socks, fn($x) => $x['state'] === '01' && $x['rport'] === $kp);
        $status = $socks === null ? 'unknown' : ($linked ? 'up' : ($listening === false ? 'down' : ($local ? 'nolink' : 'remote')));
        $heard = []; $last = null;
        if ($pdo) {
            try {
                $st = $pdo->prepare('SELECT callsign, heard_at, status FROM net_mheard WHERE port = ? ORDER BY heard_at DESC LIMIT 1');
                $st->execute([$num]);
                $last = $st->fetch(PDO::FETCH_ASSOC) ?: null;
                $st = $pdo->prepare('SELECT callsign, heard_at, status FROM net_mheard WHERE port = ? AND heard_at >= ? ORDER BY heard_at DESC LIMIT 40');
                $st->execute([$num, $since]);
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $heard[] = ['call' => $r['callsign'], 'at' => $r['heard_at'], 'connected' => $r['status'] === 'connected'];
            } catch (Throwable $e) { /* System Logs tables not there yet */ }
        }
        $out[] = ['port' => $num, 'name' => $p['name'], 'kiss' => ($p['kiss_host'] ?? '?') . ':' . $kp, 'local' => $local,
                  'status' => $status, 'programs' => $local ? $procs : [],
                  'last_call' => $last['callsign'] ?? null, 'last_heard' => $last['heard_at'] ?? null,
                  'heard_today' => $heard, 'db' => $pdo !== null];
    }
    return $out;
}

const AGW_SETTINGS = __DIR__ . '/../data/agw-settings.json';
// v1.6.1: two AGW sources: 'main' = a sound modem (may transmit), 'bpq' = LinBPQ's
// own AGW port (AGWPORT in bpq32.cfg; a monitor of every LinBPQ port, never transmits)
const AGW_SRC = [
    'main' => ['file' => __DIR__ . '/../data/agw-settings.json',     'cfg' => 'agw',     'cache' => 'agw',     'name' => 'Sound modem', 'port' => 8000],
    'bpq'  => ['file' => __DIR__ . '/../data/agw-bpq-settings.json', 'cfg' => 'agw_bpq', 'cache' => 'agw-bpq', 'name' => 'LinBPQ',      'port' => 8000],
    // v1.6.1-p24: VARA HF's KISS port (scripts/kiss_listener.py): APRS over VARA HF
    'hf'   => ['file' => __DIR__ . '/../data/kiss-hf-settings.json', 'cfg' => 'kiss_hf', 'cache' => 'kiss-hf', 'name' => 'VARA HF',     'port' => 8100],
];
const KISS_TX_WHY = ['acks', 'beacon', 'messages', 'autoreply', 'gate'];   // p69: gate = APRS-IS messages on to HF-only stations

/** v1.6.1-p24: VARA HF KISS settings: config.php 'kiss_hf' with this page's choices on top. */
function kiss_settings(): array {
    $S = AGW_SRC['hf'];
    $cfg = bpq_config_section($S['cfg']);
    $page = json_decode((string)@file_get_contents($S['file']), true);
    if (is_array($page)) foreach (['enabled', 'host', 'port', 'name', 'call', 'tx'] as $k) if (array_key_exists($k, $page)) $cfg[$k] = $page[$k];
    $call = strtoupper(trim((string)($cfg['call'] ?? '')));
    if (!preg_match('/^[A-Z0-9]{1,6}(-([0-9]|1[0-5]))?$/', $call)) $call = '';
    return ['src' => 'hf', 'kind' => 'kiss', 'enabled' => !empty($cfg['enabled']), 'host' => (string)($cfg['host'] ?? ''),
            'port' => (int)($cfg['port'] ?? 8100) ?: 8100, 'name' => (string)($cfg['name'] ?? 'VARA HF'), 'ports' => [],
            'from_page' => is_array($page), 'login' => false, 'call' => $call,
            'tx' => kiss_tx_clean(is_array($cfg['tx'] ?? null) ? $cfg['tx'] : []), 'tx_call' => $call !== '' ? $call : agw_tx_call()];
}
function kiss_tx_clean(array $t): array {
    $o = ['enabled' => !empty($t['enabled'])];
    foreach (KISS_TX_WHY as $w) $o[$w] = array_key_exists($w, $t) ? !empty($t[$w]) : $w === 'acks';
    $m = (int)($t['beacon_min'] ?? 60);
    $o['beacon_min'] = in_array($m, [30, 60, 120, 240], true) ? $m : 60;
    $o['igate'] = in_array($t['igate'] ?? '', ['messages', 'all'], true) ? $t['igate'] : 'off';
    // v1.6.1-p61: transmit only when flrig says the radio is on this frequency (MHz, '' = no check)
    $f = trim((string)($t['freq'] ?? ''));
    $o['freq'] = (is_numeric($f) && (float)$f >= 1.8 && (float)$f <= 54) ? rtrim(rtrim(sprintf('%.6f', (float)$f), '0'), '.') : '';
    $r = trim((string)($t['rig'] ?? ''));
    $o['rig'] = preg_match('/^[A-Za-z0-9.\-]{1,64}:\d{2,5}$/', $r) ? $r : '127.0.0.1:12345';
    $o['parked'] = $o['freq'] === '' && !empty($t['parked']);   // p63: no frequency check, said so on purpose
    // p69: a beacon comment for HF only ('' = APRS > Station Info's); printable ASCII, 43 characters
    $o['comment'] = mb_substr(trim(preg_replace('/[^\x20-\x7e]/', '', (string)($t['comment'] ?? ''))), 0, 43);
    return $o;
}
const MODEMS_PUBLIC_FILE = __DIR__ . '/../data/modems-public.json';
function modems_public(): array {
    $p = json_decode((string)@file_get_contents(MODEMS_PUBLIC_FILE), true);
    return ['enabled' => is_array($p) && !empty($p['enabled']), 'monitor' => !is_array($p) || !array_key_exists('monitor', $p) || !empty($p['monitor']),
            'hf' => !is_array($p) || !array_key_exists('hf', $p) || !empty($p['hf'])];   // p66
}
function agw_src(): string { $s = (string)($_GET['src'] ?? 'main'); return isset(AGW_SRC[$s]) ? $s : 'main'; }
const AGW_KEYS = ['enabled', 'host', 'port', 'name', 'ports', 'tx'];
const AGW_TX_WHY = ['messages', 'acks', 'beacon', 'autoreply'];
// at most 2 hops; WIDE1-1 / WIDE2-n or a digi's callsign; never WIDE3+, TRACE or RELAY (as agw_listener.py)
const AGW_HOP = '(?:WIDE[12]-[12]|(?!WIDE|TRACE|RELAY)[A-Z0-9]{1,6}(?:-(?:[0-9]|1[0-5]))?)';

/** v1.6.1: config.php 'agw' with the choices made on this page on top
 *  (the APRS service reads the same two, scripts/agw_listener.py). */
function agw_settings(string $src = 'main'): array {
    if ($src === 'hf') return kiss_settings();
    $S = AGW_SRC[$src];
    $cfg = bpq_config_section($S['cfg']);
    $page = json_decode((string)@file_get_contents($S['file']), true);
    if (is_array($page)) foreach (AGW_KEYS as $k) if (array_key_exists($k, $page)) $cfg[$k] = $page[$k];
    $o = ['src' => $src, 'enabled' => !empty($cfg['enabled']), 'host' => (string)($cfg['host'] ?? '127.0.0.1'),
            'port' => (int)($cfg['port'] ?? $S['port']) ?: $S['port'], 'name' => (string)($cfg['name'] ?? $S['name']),
            'ports' => array_values(array_map('intval', is_array($cfg['ports'] ?? null) ? $cfg['ports'] : [])),
            'from_page' => is_array($page), 'login' => !empty($cfg['user']),
            'tx' => agw_tx_clean($src === 'main' && is_array($cfg['tx'] ?? null) ? $cfg['tx'] : []),
            'tx_call' => $src === 'main' ? agw_tx_call() : ''];
    if ($src !== 'main') $o['tx']['enabled'] = false;     // LinBPQ's AGW: never transmits
    return $o;
}

/** The station's APRS callsign, which RF transmissions go out under ('' if not set). */
function agw_tx_call(): string {
    $c = strtoupper(trim((string)(bpq_config_section('aprs')['callsign'] ?? '')));
    return preg_match('/^[A-Z0-9]{1,6}(-([0-9]|1[0-5]))?$/', $c) && $c !== 'YOURCALL-1' ? $c : '';
}

/** v1.6.1 transmit settings, cleaned: off unless switched on; defaults as recommended. */
function agw_tx_clean(array $t): array {
    $path = strtoupper(str_replace(' ', '', (string)($t['path'] ?? 'WIDE1-1,WIDE2-1')));
    if ($path !== '' && !preg_match('/^' . AGW_HOP . '(?:,' . AGW_HOP . ')?$/', $path)) $path = 'WIDE1-1,WIDE2-1';
    $o = ['enabled' => !empty($t['enabled']), 'port' => max(1, min(16, (int)($t['port'] ?? 1) ?: 1)), 'path' => $path];
    foreach (AGW_TX_WHY as $w) $o[$w] = array_key_exists($w, $t) ? !empty($t[$w]) : in_array($w, ['messages', 'acks'], true);
    // v1.6.1-p2: messages on RF to anyone, or only to stations heard on RF; RF only (nothing on APRS-IS)
    $o['msg_rf'] = ($t['msg_rf'] ?? '') === 'always' ? 'always' : 'heard';
    $o['rf_only'] = !empty($t['rf_only']);
    // v1.6.1-p16: beacon route: 'rf' = RF first (APRS-IS only as a fallback), 'both' = as before
    $o['beacon_route'] = ($t['beacon_route'] ?? '') === 'rf' ? 'rf' : 'both';
    // v1.6.1-p17: receive-only iGate (RF -> APRS-IS)
    $o['igate'] = !empty($t['igate']);
    // v1.6.1-p3: digipeater: off, fill-in (WIDE1-1) or wide (WIDE1-1 + WIDE2-N)
    $o['digi'] = in_array($t['digi'] ?? '', ['fillin', 'wide'], true) ? $t['digi'] : 'off';
    return $o;
}

/** The modem's address must be on this station's own network (as the listener checks). */
function agw_check_target(string $host, int $port): ?string {
    if ($host === '' || strlen($host) > 253 || !preg_match('/^[A-Za-z0-9.\-:]+$/', $host)) return 'Type the address of the computer the sound modem runs on (e.g. 192.168.1.50, or 127.0.0.1 for this one)';
    if ($port < 1 || $port > 65535) return 'The AGW port is a number from 1 to 65535 (usually 8000)';
    if (!empty(bpq_config_section('agw')['allow_public'])) return null;
    $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
    if (!$ips) return "The name $host doesn't resolve on the station";
    foreach ($ips as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false)
            return "$host is not an address on the station's own network. The dashboard only connects to a sound modem over your LAN: an AGW port open to the internet would let anyone key the radio.";
    }
    return null;
}

/** Ask an AGW port for its version (R) and ports (G): requests that only read. */
function agw_probe(string $host, int $port): array {
    $fp = @fsockopen(filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? "[$host]" : $host, $port, $errno, $errstr, 3);
    if (!$fp) return ['ok' => false, 'error' => $errno === 111 || stripos($errstr, 'refused') !== false
        ? "Nothing answers on $host:$port. Is the sound modem running, with its AGW server on and set to port $port?"
        : "No answer from $host:$port ($errstr). Usually the firewall on the modem's computer: allow TCP $port from your network."];
    stream_set_timeout($fp, 2);
    $hdr = fn(string $k) => pack('CxxxCxCxa10a10VV', 0, ord($k), 0, '', '', 0, 0);
    fwrite($fp, $hdr('R') . $hdr('G'));
    $buf = ''; $ver = ''; $ports = null; $t0 = microtime(true);
    while (microtime(true) - $t0 < 3 && ($ver === '' || $ports === null)) {
        $chunk = fread($fp, 8192);
        if ($chunk === false || ($chunk === '' && feof($fp))) break;
        $buf .= $chunk;
        while (strlen($buf) >= 36) {
            $h = unpack('Cport/x3/Ckind/x/Cpid/x/a10from/a10to/Vlen/Vuser', substr($buf, 0, 36));
            if ($h['len'] > 65536) { $buf = ''; break 2; }
            if (strlen($buf) < 36 + $h['len']) break;
            $data = substr($buf, 36, $h['len']); $buf = substr($buf, 36 + $h['len']);
            $k = chr($h['kind']);
            if ($k === 'R' && strlen($data) >= 8) { $v = unpack('Vmaj/Vmin', $data); $ver = $v['maj'] . '.' . $v['min']; }
            if ($k === 'G') {
                $ports = [];
                foreach (array_slice(explode(';', rtrim($data, "\0")), 1) as $n => $d)
                    if (trim($d) !== '') $ports[] = ['num' => $n + 1, 'name' => mb_substr(trim($d), 0, 80)];
            }
        }
    }
    fclose($fp);
    if ($ver === '' && $ports === null) return ['ok' => false, 'error' => "$host:$port accepts a connection but doesn't answer like an AGW port. It may be the modem's KISS port: check the AGW port number in the modem's settings."];
    return ['ok' => true, 'version' => $ver, 'ports' => $ports ?? []];
}

/** v1.6.1: what the APRS service's listen-only AGW client last wrote
 *  (scripts/agw_listener.py -> cache/agw). */
function agw_status(bool $frames = false, string $src = 'main'): array {
    global $CACHE;
    $set = agw_settings($src);
    $dir = "$CACHE/" . AGW_SRC[$src]['cache'];
    if (!$set['enabled']) return ['enabled' => false, 'src' => $src, 'settings' => $set];
    $st = json_decode((string)@file_get_contents("$dir/status.json"), true);
    if (!is_array($st)) return ['enabled' => true, 'state' => 'none', 'settings' => $set, 'host' => $set['host'], 'port' => $set['port'], 'label' => $set['name'],
        'error' => 'The APRS service has not written the AGW status yet. It runs the AGW listener: sudo systemctl restart bpq-aprs, then: sudo journalctl -u bpq-aprs -n 20'];
    if (($st['ts'] ?? 0) < time() - 90) { $st['state'] = 'stale';
        $st['error'] = 'No news from the APRS service for ' . max(1, intdiv(time() - (int)($st['ts'] ?? 0), 60)) . ' min. Is bpq-aprs running? sudo systemctl status bpq-aprs'; }
    if ($frames) {
        $m = json_decode((string)@file_get_contents("$dir/monitor.json"), true);
        $st['frames_list'] = is_array($m) ? array_reverse(array_slice($m['frames'] ?? [], -100)) : [];
    }
    if ((($st['host'] ?? '') !== $set['host'] || (int)($st['port'] ?? 0) !== $set['port']) && ($st['state'] ?? '') !== 'stale')
        $st['state'] = 'starting';   // just changed on this page: the service picks it up within seconds
    $st['settings'] = $set;
    $st['src'] = $src;
    return $st;
}

switch ($action) {

case 'overview':
    $o = ['ok' => true, 'checked_at' => gmdate('Y-m-d H:i:s') . 'Z'];
    // Windows on the station's desktop(s)
    [$raw, $err] = helper('list');
    if ($raw === null) {
        $o['windows'] = ['ok' => false, 'helper' => $err, 'error' => match ($err) {
            'missing'      => 'The read-only helper ' . HELPER . " isn't installed. Run the update again (sudo bash update.sh) and answer yes to the admin pages' sudo rules.",
            'sudo_refused' => "The web server isn't allowed to run " . HELPER . ': its sudo rule is missing. Run the update again and answer yes to the admin pages\' sudo rules.',
            default        => 'The helper failed: ' . $err,
        }];
    } else {
        $d = json_decode($raw, true);
        $o['windows'] = is_array($d) ? $d : ['ok' => false, 'error' => 'The helper gave no answer'];
    }
    // LinBPQ's VARA-type ports and whether LinBPQ is attached to each modem
    $socks = bpq_mercury_sockets();
    $m = bpq_mercury_status($CACHE);
    $g = bpq_data2g_status($CACHE);
    $mPort = !empty($m['enabled']) ? (int)$m['tnc_port'] : 0;
    $gPort = !empty($g['enabled']) ? (int)$g['tnc_port'] : 0;
    $vara = [];
    $ohfSet = bpq_openhf_settings();
    $ohfPorts = [];
    foreach (bpq_linbpq_ports() as $num => $bp) {
        if (!str_starts_with((string)($bp['driver'] ?? ''), 'VARA') || empty($bp['tnc_port'])) continue;
        $p = (int)$bp['tnc_port'];
        if ($p === $mPort || $p === $gPort) continue;      // Mercury and Data2G have their own panels
        if (bpq_openhf_is_port($bp, $ohfSet)) { $ohfPorts[$num] = $bp; continue; }   // p29: open-hf-2800 has its own
        $local = in_array(strtolower($bp['tnc_host'] ?? ''), ['127.0.0.1', 'localhost', '::1'], true);
        $vara[] = ['num' => $num, 'name' => $bp['name'], 'host' => $local ? 'this computer' : 'another computer',
            'tnc_port' => $p, 'local' => $local,
            'listening' => $socks === null || !$local ? null : (bool)array_filter($socks, fn($x) => $x['state'] === '0A' && $x['lport'] === $p),
            'attached'  => $socks === null || !$local ? null : (bool)array_filter($socks, fn($x) => $x['state'] === '01' && ($x['lport'] === $p || $x['rport'] === $p))];
    }
    $o['vara_ports'] = $vara;
    // v1.6.1: a VARA-type modem on another computer (N3MEL: VARA HF and
    // Data2G on a Windows PC) can't be pictured from here, so it gets a
    // status panel like the sound modems': LinBPQ's link to it and the
    // stations LinBPQ heard on its port today (MH).
    $remote = [];
    foreach ($vara as $v) {
        if ($v['local']) continue;
        $bp = bpq_linbpq_ports()[$v['num']] ?? [];
        [$last, $heard] = port_heard(modems_pdo(), (int)$v['num']);
        $linked = $socks === null ? null : (bool)array_filter($socks, fn($x) => $x['state'] === '01' && $x['rport'] === $v['tnc_port']);
        $remote[] = ['port' => $v['num'], 'name' => $v['name'],
            'label' => preg_match('/DATA\s*2\s*G/i', $v['name']) ? 'Data2G' : (preg_match('/MERCURY/i', $v['name']) ? 'Mercury' : (preg_match('/VARA\s*-?\s*FM/i', $v['name']) ? 'VARA FM' : 'VARA HF')),
            'addr' => ($bp['tnc_host'] ?? '?') . ':' . $v['tnc_port'],
            'status' => $linked === null ? 'unknown' : ($linked ? 'up' : 'remote'),
            'last_call' => $last['callsign'] ?? null, 'last_heard' => $last['heard_at'] ?? null,
            'heard_today' => $heard, 'db' => modems_pdo() !== null];
    }
    $o['remote_modems'] = $remote;
    // v1.6.1-p27: ARDOP ports (N3MEL: port 12 had no panel). ardopc has no
    // window the dashboard can show, so a status panel like the sound modems':
    // LinBPQ's link to it, the ardopc program when it runs here, and the
    // stations LinBPQ heard on that port today.
    $ardop = [];
    $procs = null;
    foreach (bpq_linbpq_ports() as $num => $bp) {
        if (!str_starts_with((string)($bp['driver'] ?? ''), 'ARDOP')) continue;
        $p = (int)($bp['tnc_port'] ?? 0);
        $local = $p > 0 && in_array(strtolower($bp['tnc_host'] ?? ''), ['127.0.0.1', 'localhost', '::1'], true);
        $linked = $socks === null || $p <= 0 ? null : (bool)array_filter($socks, fn($x) => $x['state'] === '01' && $x['rport'] === $p);
        $listening = $socks === null || !$local ? null : (bool)array_filter($socks, fn($x) => $x['state'] === '0A' && $x['lport'] === $p);
        if ($local && $procs === null) $procs = array_values(array_filter(soundmodem_procs(), fn($x) => preg_match('/ardop/i', $x['name'])));
        [$last, $heard] = port_heard(modems_pdo(), (int)$num);
        $ardop[] = ['port' => $num, 'name' => $bp['name'], 'label' => 'ARDOP',
            'addr' => $p > 0 ? ($bp['tnc_host'] ?? '?') . ':' . $p : 'no ADDR line', 'local' => $local,
            'status' => $linked === null ? 'unknown' : ($linked ? 'up' : ($listening === false ? 'down' : ($local ? 'nolink' : 'remote'))),
            'programs' => $local ? ($procs ?? []) : [],
            'last_call' => $last['callsign'] ?? null, 'last_heard' => $last['heard_at'] ?? null,
            'heard_today' => $heard, 'db' => modems_pdo() !== null];
    }
    $o['ardop_modems'] = $ardop;
    // p29: open-hf-2800 (NT7S): a modem without a window, LinBPQ drives it as a
    // VARA port. Status from its local API (STATUS + GET_HEARD only, read-only).
    $ohf = [];
    if ($ohfPorts) {
        $api = bpq_openhf_status($CACHE);
        foreach ($ohfPorts as $num => $bp) {
            $p = (int)$bp['tnc_port'];
            $local = in_array(strtolower($bp['tnc_host'] ?? ''), ['127.0.0.1', 'localhost', '::1'], true);
            $linked = $socks === null ? null : (bool)array_filter($socks, fn($x) => $x['state'] === '01' && $x['rport'] === $p);
            [$last, $heard] = port_heard(modems_pdo(), (int)$num);
            $ohf[] = ['port' => $num, 'name' => $bp['name'], 'addr' => ($bp['tnc_host'] ?? '?') . ':' . $p, 'local' => $local,
                'linked' => $linked, 'unit' => $ohfSet['unit_name'],
                'api' => $local ? $api : ['ok' => false, 'error' => 'runs on another computer'],
                'last_call' => $last['callsign'] ?? null, 'last_heard' => $last['heard_at'] ?? null,
                'heard_today' => $heard, 'db' => modems_pdo() !== null];
        }
    }
    $o['openhf_modems'] = $ohf;
    $ms = bpq_mercury_settings();
    $o['mercury'] = empty($m['enabled']) ? ['enabled' => false] : [
        'enabled' => true, 'status' => $m['status'], 'running' => $m['running'], 'attached' => $m['attached'],
        'bpq_port' => $m['bpq_port'], 'session' => $m['session'], 'version' => $m['version'],
        'monitor' => ['on' => (bool)$ms['ui_enabled'], 'port' => (int)$ms['ui_port']]];
    $o['data2g'] = empty($g['enabled']) ? ['enabled' => false] : [
        'enabled' => true, 'status' => $g['status'], 'running' => $g['running'], 'attached' => $g['attached'],
        'bpq_port' => $g['bpq_port'], 'session' => $g['session'] ?? null, 'version' => $g['version'] ?? '',
        'monitor' => $g['monitor']];
    // v1.5.99: sound modems on LinBPQ's KISS-over-TCP ports (QtSoundModem,
    // Dire Wolf ...): often run without a window (QtSoundModem nogui), so
    // they get a status panel: the program, LinBPQ's link, stations heard.
    $o['kiss'] = kiss_modems($socks);
    $o['agw'] = agw_status();
    $o['agw_bpq'] = agw_status(false, 'bpq');
    $o['kiss_hf'] = agw_status(false, 'hf');     // v1.6.1-p24
    $bn = json_decode((string)@file_get_contents($CACHE . '/aprs/beacon-now.json'), true);   // v1.6.1-p2
    $o['beacon_now'] = is_array($bn) ? array_intersect_key($bn, array_flip(['ts', 'done', 'ok', 'msg'])) : null;
    $bh = json_decode((string)@file_get_contents($CACHE . '/kiss-hf/beacon-now.json'), true);   // v1.6.1-p25
    $o['beacon_now_hf'] = is_array($bh) ? array_intersect_key($bh, array_flip(['ts', 'done', 'ok', 'msg'])) : null;
    $o['public'] = modems_public();
    $h = relay('/health');
    $o['relay'] = ['up' => !empty($h['ok']), 'error' => $h['error'] ?? ''];
    out($o);

case 'agw':
    out(['ok' => true] + agw_status(true, agw_src()));

case 'public_save':     // v1.6.1: the public read-only view (bpq-modems.html), off by default
    if ($method !== 'POST') out(['ok' => false, 'error' => 'POST only'], 405);
    $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
    $pub = ['enabled' => !empty($in['enabled']), 'monitor' => !array_key_exists('monitor', $in) || !empty($in['monitor']),
            'hf' => !array_key_exists('hf', $in) || !empty($in['hf']),   // p66
            'saved_at' => gmdate('Y-m-d H:i:s') . 'Z', 'saved_by' => (string)($_SERVER['REMOTE_USER'] ?? $_SERVER['PHP_AUTH_USER'] ?? '')];
    $f = MODEMS_PUBLIC_FILE; $tmp = "$f.tmp";
    if (@file_put_contents($tmp, json_encode($pub, JSON_PRETTY_PRINT)) === false || !@rename($tmp, $f))
        out(['ok' => false, 'error' => "Couldn't write data/" . basename($f) . ': the web server needs write access to the data folder']);
    out(['ok' => true, 'public' => modems_public()]);

case 'agw_test':
    if ($method !== 'POST') out(['ok' => false, 'error' => 'POST only'], 405);
    $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
    $host = trim((string)($in['host'] ?? '')); $port = (int)($in['port'] ?? 0);
    if ($e = agw_check_target($host, $port)) out(['ok' => false, 'error' => $e]);
    if (agw_src() === 'hf') {
        // v1.6.1-p24: KISS has no handshake: a TCP connection is all there is to test
        $fp = @fsockopen(filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? "[$host]" : $host, $port, $errno, $errstr, 3);
        if (!$fp) out(['ok' => false, 'error' => $errno === 111 || stripos($errstr, 'refused') !== false
            ? "Nothing answers on $host:$port. Is VARA HF running, with \"KISS Interface\" ticked in VARA Setup and its KISS port set to $port?"
            : "No answer from $host:$port ($errstr). Usually the firewall on the VARA computer: allow TCP $port from this station only."]);
        fclose($fp);
        out(['ok' => true, 'kiss' => true]);
    }
    out(agw_probe($host, $port));

case 'agw_save':
    if ($method !== 'POST') out(['ok' => false, 'error' => 'POST only'], 405);
    $src = agw_src(); $SF = AGW_SRC[$src]['file'];
    $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
    if ($src === 'hf') {
        // v1.6.1-p24: VARA HF's KISS port
        $new = ['enabled' => !empty($in['enabled']), 'host' => trim((string)($in['host'] ?? '')), 'port' => (int)($in['port'] ?? 0),
                'name' => trim(preg_replace('/[^\P{C}]+/u', '', (string)($in['name'] ?? ''))) ?: 'VARA HF',
                'call' => strtoupper(trim((string)($in['call'] ?? '')))];
        if (mb_strlen($new['name']) > 40) out(['ok' => false, 'error' => 'Keep the name to 40 characters']);
        if ($new['call'] !== '' && !preg_match('/^[A-Z0-9]{1,6}(-([0-9]|1[0-5]))?$/', $new['call'])) out(['ok' => false, 'error' => 'The HF callsign looks like N3MEL-6 (or leave it empty to use the APRS callsign)']);
        if ($new['enabled'] || $new['host'] !== '') { if ($e = agw_check_target($new['host'], $new['port'])) out(['ok' => false, 'error' => $e]); }
        $new['tx'] = kiss_tx_clean(is_array($in['tx'] ?? null) ? $in['tx'] : []);
        $txc = $new['call'] !== '' ? $new['call'] : agw_tx_call();
        if ($new['tx']['enabled']) {
            if (!$new['enabled']) out(['ok' => false, 'error' => 'Transmitting needs "Listen to VARA HF\'s KISS port" on as well']);
            if ($txc === '') out(['ok' => false, 'error' => "Set the HF callsign here, or the station's APRS callsign in config.php ('aprs' => 'callsign'): that's the call it transmits under"]);
            if (empty($in['tx_confirm'])) out(['ok' => false, 'error' => "Tick the box confirming you are the control operator for transmissions under $txc"]);
            if (!array_filter(array_intersect_key($new['tx'], array_flip(KISS_TX_WHY)))) out(['ok' => false, 'error' => 'Tick at least one kind of traffic to send on HF, or switch transmitting off']);
            if ($new['tx']['freq'] === '' && empty($new['tx']['parked'])) out(['ok' => false, 'error' => 'Type the APRS frequency in "Only when the radio is on (MHz)", e.g. 10.1482 (the grey text is only an example), or tick "this radio stays on the APRS frequency" if nothing ever moves it. Without one of them, frames would go out on whatever frequency the radio is on.']);   // p63
        }
        if ($new['tx']['igate'] !== 'off' && !$new['enabled']) out(['ok' => false, 'error' => 'The iGate needs "Listen to VARA HF\'s KISS port" on']);
        $new['saved_at'] = gmdate('Y-m-d H:i:s') . 'Z';
        $new['saved_by'] = (string)($_SERVER['REMOTE_USER'] ?? $_SERVER['PHP_AUTH_USER'] ?? '');
        if (@file_put_contents($SF . '.tmp', json_encode($new, JSON_PRETTY_PRINT)) === false || !@rename($SF . '.tmp', $SF))
            out(['ok' => false, 'error' => "Couldn't write data/" . basename($SF) . ': the web server needs write access to the data folder (sudo chown www-data: ' . realpath(dirname($SF)) . ')']);
        $d = json_decode((string)@file_get_contents($CACHE . '/aprs/aprs-daemon.json'), true);
        $running = is_array($d) && ($d['ts'] ?? 0) > time() - 60;
        out(['ok' => true, 'settings' => kiss_settings(), 'note' => $running
            ? ($new['enabled'] ? 'Saved. The APRS service connects to VARA HF\'s KISS port within a few seconds.' : 'Saved. The APRS service lets go of the KISS port within a few seconds.')
            : 'Saved, but the APRS service (bpq-aprs) isn\'t running, and it is what connects to VARA: sudo systemctl enable --now bpq-aprs']);
    }
    if ($src !== 'main') { unset($in['tx']); }        // LinBPQ's AGW: never transmits
    $new = ['enabled' => !empty($in['enabled']), 'host' => trim((string)($in['host'] ?? '')), 'port' => (int)($in['port'] ?? 0),
            'name' => trim(preg_replace('/[^\P{C}]+/u', '', (string)($in['name'] ?? ''))), 'ports' => []];
    if ($new['name'] === '') $new['name'] = AGW_SRC[$src]['name'];
    if (mb_strlen($new['name']) > 40) out(['ok' => false, 'error' => 'Keep the name to 40 characters']);
    foreach ((array)($in['ports'] ?? []) as $p) if (is_numeric($p) && (int)$p >= 1 && (int)$p <= 16) $new['ports'][] = (int)$p;
    $new['ports'] = array_values(array_unique($new['ports'])); sort($new['ports']);
    if ($new['enabled'] || $new['host'] !== '') { if ($e = agw_check_target($new['host'], $new['port'])) out(['ok' => false, 'error' => $e]); }
    // v1.6.1: transmit (off unless asked for, and only with the operator's confirmation)
    $tin = is_array($in['tx'] ?? null) ? $in['tx'] : [];
    $rawPath = strtoupper(str_replace(' ', '', (string)($tin['path'] ?? 'WIDE1-1,WIDE2-1')));
    if ($rawPath !== '' && !preg_match('/^' . AGW_HOP . '(?:,' . AGW_HOP . ')?$/', $rawPath))
        out(['ok' => false, 'error' => 'Path: at most two hops, e.g. WIDE1-1,WIDE2-1 or WIDE2-1 (no WIDE3 or higher, TRACE or RELAY), or empty for direct only']);
    $new['tx'] = agw_tx_clean($tin);
    if ($new['tx']['enabled']) {
        if (!$new['enabled']) out(['ok' => false, 'error' => 'Transmitting needs "Listen to this sound modem" on as well']);
        if (agw_tx_call() === '') out(['ok' => false, 'error' => "Set the station's APRS callsign in config.php ('aprs' => 'callsign') first: that's the call it transmits under"]);
        if (empty($in['tx_confirm'])) out(['ok' => false, 'error' => 'Tick the box confirming you are the control operator for transmissions under ' . agw_tx_call()]);
        if (!array_filter(array_intersect_key($new['tx'], array_flip(AGW_TX_WHY))) && $new['tx']['digi'] === 'off') out(['ok' => false, 'error' => 'Tick at least one kind of traffic to send on the radio (or switch the digipeater on), or switch transmitting off']);
        $was = agw_settings('main')['tx']['digi'] ?? 'off';
        if ($new['tx']['digi'] !== 'off' && ($was === 'off' || $was !== $new['tx']['digi']) && empty($in['digi_confirm']))
            out(['ok' => false, 'error' => 'Tick the digipeater box: it repeats other stations\' packets unattended, under ' . agw_tx_call() . ', so check with the local digipeater owners first']);
        if (!$new['ports'] || in_array($new['tx']['port'], $new['ports'], true)) { /* fine */ } else
            out(['ok' => false, 'error' => 'Transmit on a modem port you also listen to, so its traffic and acks are seen']);
    }
    $new['saved_at'] = gmdate('Y-m-d H:i:s') . 'Z';
    $new['saved_by'] = (string)($_SERVER['REMOTE_USER'] ?? $_SERVER['PHP_AUTH_USER'] ?? '');
    $tmp = $SF . '.tmp';
    if (@file_put_contents($tmp, json_encode($new, JSON_PRETTY_PRINT)) === false || !@rename($tmp, $SF))
        out(['ok' => false, 'error' => "Couldn't write " . basename(dirname($SF)) . '/' . basename($SF) . ': the web server needs write access to the data folder (sudo chown www-data: ' . realpath(dirname($SF)) . ')']);
    $d = json_decode((string)@file_get_contents($CACHE . '/aprs/aprs-daemon.json'), true);
    $running = is_array($d) && ($d['ts'] ?? 0) > time() - 60;
    out(['ok' => true, 'settings' => agw_settings($src), 'note' => $running
        ? ($new['enabled'] ? 'Saved. The APRS service connects with these settings within a few seconds.' : 'Saved. The APRS service lets go of the AGW port within a few seconds.')
        : 'Saved, but the APRS service (bpq-aprs) isn\'t running, and it is what connects to the modem: sudo systemctl enable --now bpq-aprs']);

case 'beacon_now':
    // v1.6.1-p2: "Beacon on RF now" (admin login, transmit on). The APRS
    // service picks the request up within ~5 s and writes the result back.
    if ($method !== 'POST') out(['ok' => false, 'error' => 'POST only'], 405);
    // v1.6.1-p25: src=hf = "Beacon on HF now" (VARA HF KISS panel), cache/kiss-hf/beacon-now.json
    $bsrc = (string)($_GET['src'] ?? 'main') === 'hf' ? 'hf' : 'main';
    $tx = agw_settings($bsrc)['tx'] ?? [];
    if (empty(agw_settings($bsrc)['enabled']) || empty($tx['enabled'])) out(['ok' => false, 'error' => 'Switch transmitting on first (⚙ Settings → Transmit)']);
    $bi = json_decode((string)@file_get_contents(dirname(__DIR__) . '/data/stations/bbs-info.json'), true);
    if (!is_array($bi) || !is_numeric($bi['lat'] ?? null) || !is_numeric($bi['lon'] ?? null) || ((float)$bi['lat'] == 0 && (float)$bi['lon'] == 0))
        out(['ok' => false, 'error' => "Set the station's position first: APRS page → 🏠 Station Info → Marker position"]);
    $f = $CACHE . ($bsrc === 'hf' ? '/kiss-hf/beacon-now.json' : '/aprs/beacon-now.json');
    if (!is_dir(dirname($f))) @mkdir(dirname($f), 0775, true);
    $prev = json_decode((string)@file_get_contents($f), true);
    if (is_array($prev) && empty($prev['done']) && ($prev['ts'] ?? 0) > time() - 30) out(['ok' => false, 'error' => 'A beacon request is already waiting']);
    $req = ['ts' => time(), 'by' => (string)($_SERVER['REMOTE_USER'] ?? $_SERVER['PHP_AUTH_USER'] ?? '')];
    if (@file_put_contents($f . '.tmp', json_encode($req)) === false || !@rename($f . '.tmp', $f))
        out(['ok' => false, 'error' => "Couldn't write cache/" . basename(dirname($f)) . "/beacon-now.json (the web server needs write access to cache/" . basename(dirname($f)) . ")"]);
    out(['ok' => true, 'note' => $bsrc === 'hf' ? 'Asked the APRS service; the beacon goes to VARA HF within a few seconds (it waits while LinBPQ has a BBS session).'
                                               : 'Asked the APRS service; the beacon goes to the modem within a few seconds.']);

case 'snap':
    $disp = (string)($_GET['d'] ?? ''); $id = strtolower((string)($_GET['id'] ?? ''));
    if (!preg_match('/^:\d{1,3}$/', $disp) || !preg_match('/^0x[0-9a-f]{1,8}$/', $id)) out(['ok' => false, 'error' => 'bad window'], 400);
    // one picture a second per window, however many people are watching
    $f = sys_get_temp_dir() . '/bpq-modem-view-' . substr($disp, 1) . '-' . $id . '.png';
    if (!is_file($f) || filemtime($f) < time() - 1 || filesize($f) === 0) {
        [$png, $err] = helper('snap ' . escapeshellarg($disp) . ' ' . escapeshellarg($id), true);
        if ($png === null || strncmp($png, "\x89PNG", 4) !== 0) {
            out(['ok' => false, 'error' => $err === 'the window is minimised' ? 'minimised' : ($err ?: 'no picture')], 502);
        }
        @file_put_contents($f . '.tmp', $png) && @rename($f . '.tmp', $f);
    } else {
        $png = (string)file_get_contents($f);
    }
    header('Content-Type: image/png');
    header('Content-Length: ' . strlen($png));
    echo $png;
    exit;

case 'mercury':
    $ms = bpq_mercury_settings();
    if (!$ms['ui_enabled']) out(['ok' => false, 'error' => 'monitor_off']);
    out(relay('/mercury?port=' . (int)$ms['ui_port'] . '&since=' . max(0, (int)($_GET['since'] ?? 0))));

case 'data2g':
    $gs = bpq_data2g_settings();
    if ($gs['web_port'] <= 0) out(['ok' => false, 'error' => 'monitor_off']);
    $tok = (string)($_SERVER['HTTP_X_DATA2G_SESSION'] ?? '');
    if (!preg_match('/^[0-9a-f]{16,128}$/', $tok)) $tok = '';
    out(relay('/data2g?port=' . (int)$gs['web_port'] . '&since=' . max(0, (int)($_GET['since'] ?? 0)),
        $tok !== '' ? ["X-Data2G-Session: $tok"] : []));

case 'd2g_login':
    if ($method !== 'POST') out(['ok' => false, 'error' => 'POST only'], 405);
    $gs = bpq_data2g_settings();
    if ($gs['web_port'] <= 0) out(['ok' => false, 'error' => 'monitor_off']);
    $in = json_decode((string)file_get_contents('php://input'), true);
    $pw = is_array($in) ? (string)($in['password'] ?? '') : '';
    if ($pw === '' || strlen($pw) > 200) out(['ok' => false, 'error' => 'Type the Data2G monitor password']);
    [$code, $tok] = d2g_post((int)$gs['web_port'], '/api/login', ['password' => $pw]);
    if ($code === 200 && $tok !== '') out(['ok' => true, 'token' => $tok]);
    out(['ok' => false, 'error' => match ($code) {
        401 => 'Wrong password (the one set with tools/data2g-monitor.sh)',
        429 => 'Wait a second and try again',
        503 => 'Data2G has no monitor password yet: sudo bash tools/data2g-monitor.sh --password',
        0   => "Data2G's monitor isn't answering on port " . (int)$gs['web_port'],
        default => "Data2G answered $code",
    }]);

case 'd2g_logout':
    if ($method !== 'POST') out(['ok' => false, 'error' => 'POST only'], 405);
    $gs = bpq_data2g_settings();
    $in = json_decode((string)file_get_contents('php://input'), true);
    $tok = is_array($in) ? (string)($in['token'] ?? '') : '';
    if ($gs['web_port'] > 0 && preg_match('/^[0-9a-f]{16,128}$/', $tok)) d2g_post((int)$gs['web_port'], '/api/logout', [], $tok);
    out(['ok' => true]);

default:
    out(['ok' => false, 'error' => 'unknown action'], 400);
}
