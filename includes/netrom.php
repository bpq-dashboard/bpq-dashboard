<?php
/**
 * includes/netrom.php — NET/ROM neighbours and destinations from the node
 * (v1.6.2-p3, asked by K1AJD)
 *
 * One short telnet login to LinBPQ (the bbs login in config.php), then the
 * node's own commands:
 *   ROUTES  the neighbour nodes: "> 2 F1UBL-2 203 3" = linked now (>), port 2,
 *           quality 203, 3 destinations through it; "!" after the count = locked
 *   NODES   every destination as ALIAS:CALL
 *   N CALL  the routes to one destination (Admin > NET/ROM, on request)
 *
 * nr_snapshot($maxAge) returns the latest ROUTES + NODES, from
 * cache/netrom/latest.json when it is younger than $maxAge seconds, so the
 * pages that show it (Telnet page side list, Admin > NET/ROM) share one login
 * at most every couple of minutes. scripts/netrom-history.php (timer, every
 * 10 minutes) refreshes it and keeps the history.
 *
 * Moved here from bpq-nodes-api.php (login sequence confirmed on the server:
 * IAC -> user: -> password: -> BBS prompt or node -> NODE -> commands -> BYE).
 */
declare(strict_types=1);
require_once __DIR__ . '/station-config.php';

const NR_CALL_RE = '/^[A-Z0-9]{1,6}(-\d{1,2})?$/';

function nr_cache_dir(): string {
    $d = dirname(__DIR__) . '/cache/netrom';
    if (!is_dir($d)) @mkdir($d, 0775, true);
    return $d;
}

// ── telnet helpers ───────────────────────────────────────────────────────
function nr_read_until($sock, string $needle, float $timeout = 5.0): string {
    $buf = ''; $deadline = microtime(true) + $timeout;
    while (microtime(true) < $deadline) {
        $r = [$sock]; $w = []; $e = [];
        if (@stream_select($r, $w, $e, 0, 100000)) {
            $chunk = @fread($sock, 4096);
            if ($chunk === false || $chunk === '') break;
            $buf .= $chunk;
            if (strpos($buf, $needle) !== false) return $buf;
            if (strpos((string)preg_replace('/\xff[\xfb\xfc\xfd\xfe]./s', '', $buf), $needle) !== false) return $buf;
        }
    }
    return $buf;
}

// Read until the output goes quiet ($idle s after data arrived), or $max s in all.
function nr_read_quiet($sock, float $max = 8.0, float $idle = 1.2): string {
    $buf = ''; $deadline = microtime(true) + $max; $last = microtime(true);
    while (microtime(true) < $deadline) {
        $r = [$sock]; $w = []; $e = [];
        if (@stream_select($r, $w, $e, 0, 100000)) {
            $chunk = @fread($sock, 4096);
            if ($chunk === false || $chunk === '') break;
            $buf .= $chunk; $last = microtime(true);
        } elseif ($buf !== '' && microtime(true) - $last >= $idle) {
            break;
        }
    }
    return $buf;
}

function nr_clean(string $buf): string {
    $buf = (string)preg_replace('/\xff[\xfb\xfc\xfd\xfe]./s', '', $buf);
    $buf = (string)preg_replace('/\xff\xff/s', "\xff", $buf);
    $buf = (string)preg_replace('/\x1b\[[0-9;]*[A-Za-z]/s', '', $buf);
    return str_replace("\r", "\n", $buf);
}

function nr_respond_iac($sock, string $buf): void {
    $resp = '';
    for ($i = 0; $i < strlen($buf); $i++) {
        if (ord($buf[$i]) === 0xff && isset($buf[$i + 1], $buf[$i + 2])) {
            $cmd = ord($buf[$i + 1]); $opt = $buf[$i + 2];
            if ($cmd === 0xfb) { $resp .= "\xff\xfd" . $opt; $i += 2; }
            elseif ($cmd === 0xfd) { $resp .= "\xff\xfb" . $opt; $i += 2; }
        }
    }
    if ($resp !== '') @fwrite($sock, $resp);
}

/**
 * Log in, run each node command, log out.
 * Returns ['ok' => true, 'out' => [cmd => cleaned text]] or ['ok' => false, 'error' => text].
 */
function nr_session(array $commands): array {
    $bbs = bpq_config_section('bbs');
    $stn = bpq_station();
    $host = (string)($bbs['host'] ?? '127.0.0.1');
    if ($host === '' || $host === 'localhost') $host = '127.0.0.1';
    $port = (int)($bbs['port'] ?? 8010);
    $user = (string)($bbs['user'] ?? '');
    $pass = (string)($bbs['pass'] ?? '');
    $node = strtoupper(trim((string)($stn['node'] ?? '')));
    if ($user === '' || $pass === '' || $node === '' || in_array($user, ['SYSOPUSER', 'YOURCALL'], true)
        || $pass === 'CHANGE_THIS_PASSWORD' || str_starts_with($node, 'YOURCALL')) {
        return ['ok' => false, 'error' => 'Set bbs.user, bbs.pass and station.node in config.php'];
    }
    $sock = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 12);
    if (!$sock) return ['ok' => false, 'error' => "Cannot connect to BPQ: {$errstr}"];
    stream_set_timeout($sock, 12);

    $buf = nr_read_until($sock, 'user:', 5.0);
    nr_respond_iac($sock, $buf);
    $drain = microtime(true) + 0.4;
    while (microtime(true) < $drain) {
        $r = [$sock]; $w = []; $e = [];
        if (@stream_select($r, $w, $e, 0, 100000)) { $x = @fread($sock, 256); if ($x) nr_respond_iac($sock, $x); }
    }
    fwrite($sock, $user . "\r\n");
    nr_read_until($sock, 'password:', 5.0);
    fwrite($sock, $pass . "\r\n");

    $bbsPrompt = 'de ' . $user . '>';
    $buf = ''; $deadline = microtime(true) + 8.0;
    while (microtime(true) < $deadline) {
        $chunk = nr_read_quiet($sock, 1.5, 0.8);
        $buf .= $chunk;
        if (stripos(nr_clean($buf), $bbsPrompt) !== false) break;
        if ($chunk === '' && $buf !== '') break;
    }
    $clean = nr_clean($buf);
    $inBbs = stripos($clean, $bbsPrompt) !== false || stripos($clean, 'Connected to BBS') !== false
          || preg_match('/\[[A-Za-z0-9.\-]+\$\]/', $clean) || preg_match('/\bde [A-Za-z0-9\/\-]+>\s*$/', $clean);
    if ($inBbs && !preg_match('/>\s*$/', $clean)) {
        $deadline = microtime(true) + 10.0;
        while (microtime(true) < $deadline && !preg_match('/>\s*$/', $clean)) {
            $buf .= nr_read_quiet($sock, 1.5, 0.8); $clean = nr_clean($buf);
        }
    }
    if (!$inBbs && ($clean === '' || preg_match('/sorry|invalid|password:|user:/i', $clean))) {
        fclose($sock);
        return ['ok' => false, 'error' => 'Login failed (check bbs.user / bbs.pass in config.php)'];
    }
    if ($inBbs) {
        fwrite($sock, "NODE\r\n");
        $ret = nr_clean(nr_read_until($sock, 'Returned to Node', 6.0));
        if (strpos($ret, 'Returned to Node') === false) { fclose($sock); return ['ok' => false, 'error' => 'NODE command failed']; }
        nr_read_quiet($sock, 0.6, 0.3);
    }
    fwrite($sock, "PAGE 0\r\n");
    nr_read_quiet($sock, 3.0, 0.8);
    $out = [];
    foreach ($commands as $c) {
        fwrite($sock, $c . "\r\n");
        $out[$c] = nr_clean(nr_read_quiet($sock, 8.0, 1.2));
    }
    fwrite($sock, "BYE\r\n");
    fclose($sock);
    return ['ok' => true, 'out' => $out];
}

// ── parsers ──────────────────────────────────────────────────────────────
/** ROUTES -> [CALL => ['call','port','qual','count','linked','locked']] (every neighbour, linked or not). */
function nr_parse_routes(string $raw): array {
    $out = [];
    // one route per line; tolerant of the line breaks having been lost
    preg_match_all('/(?:^|\s)(>)?\s*(\d{1,2})\s+([A-Z0-9]{1,6}(?:-\d{1,2})?)\s+(\d{1,3})\s+(\d{1,4})(!?)(?=\s|$)/mi', $raw, $m, PREG_SET_ORDER);
    foreach ($m as $x) {
        $call = strtoupper($x[3]);
        if (!preg_match(NR_CALL_RE, $call) || isset($out[$call])) continue;
        if ((int)$x[4] > 255) continue;
        $out[$call] = ['call' => $call, 'port' => (int)$x[2], 'qual' => (int)$x[4], 'count' => (int)$x[5],
                       'linked' => $x[1] === '>', 'locked' => $x[6] === '!'];
    }
    return $out;
}

/** NODES -> [CALL => ALIAS] (this node's own entry left out). */
function nr_parse_nodes(string $raw, string $ownNode): array {
    $out = [];
    preg_match_all('/(?<![A-Z0-9])([A-Z0-9#]{1,6}):([A-Z0-9]{1,6}(?:-\d{1,2})?)(?![A-Z0-9-])/i', $raw, $m, PREG_SET_ORDER);
    foreach ($m as $x) {
        $call = strtoupper($x[2]); $alias = strtoupper($x[1]);
        if ($call === $ownNode || isset($out[$call])) continue;
        if (!preg_match(NR_CALL_RE, $call)) continue;
        $out[$call] = $alias;
    }
    ksort($out);
    return $out;
}

/** The latest ROUTES + NODES; live (and cached) when the cache is older than $maxAge s. */
function nr_snapshot(int $maxAge = 120): array {
    $f = nr_cache_dir() . '/latest.json';
    $c = is_readable($f) ? json_decode((string)@file_get_contents($f), true) : null;
    if (is_array($c) && isset($c['ts']) && time() - (int)$c['ts'] <= $maxAge) return $c + ['cached' => true];
    // one login at a time: a second caller waits briefly, then uses what the first fetched
    $lk = @fopen(nr_cache_dir() . '/latest.lock', 'c');
    if ($lk && !flock($lk, LOCK_EX | LOCK_NB)) {
        $until = microtime(true) + 20;
        while (microtime(true) < $until && !flock($lk, LOCK_EX | LOCK_NB)) usleep(250000);
        $c = is_readable($f) ? json_decode((string)@file_get_contents($f), true) : null;
        if (is_array($c) && isset($c['ts']) && time() - (int)$c['ts'] <= $maxAge + 30) { flock($lk, LOCK_UN); return $c + ['cached' => true]; }
    }
    $own = strtoupper(trim((string)(bpq_station()['node'] ?? '')));
    $s = nr_session(['NODES', 'ROUTES']);
    if (!$s['ok']) {
        if ($lk) flock($lk, LOCK_UN);
        return (is_array($c) ? $c + ['stale' => true] : []) + ['error' => $s['error']];
    }
    $snap = ['ts' => time(), 'node' => $own,
             'routes' => nr_parse_routes($s['out']['ROUTES'] ?? ''),
             'nodes' => nr_parse_nodes($s['out']['NODES'] ?? '', $own)];
    $tmp = $f . '.tmp';
    if (@file_put_contents($tmp, json_encode($snap)) !== false) @rename($tmp, $f);
    if ($lk) flock($lk, LOCK_UN);
    return $snap;
}

/** Base callsign without SSID. */
function nr_base(string $call): string { return explode('-', strtoupper($call))[0]; }

/** History kept by scripts/netrom-history.php. */
function nr_history(): array {
    $f = nr_cache_dir() . '/history.json';
    $d = is_readable($f) ? json_decode((string)@file_get_contents($f), true) : null;
    return is_array($d) ? $d : ['samples' => [], 'events' => [], 'seen' => []];
}
