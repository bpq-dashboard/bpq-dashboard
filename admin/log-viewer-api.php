<?php
/**
 * log-viewer-api.php — Log file reader API
 * Version: 1.3.1 (2026-10-30) — JSON output survives non-UTF-8 bytes in logs
 *   (BBS dialogue in message-bodies / bbs-messages / dashboard logs made
 *   json_encode fail and the page saw an empty reply)
 * Version: 1.3.0 (2026-10-25) — catalogue covers the dashboard's own logs, the
 *   parsers and BPQ's dated logs; nws-monitor removed; VARA log from logs.vara_file
 */

header('Content-Type: application/json');
header('Cache-Control: no-store');

// 2026-10-05: auth and paths fixed.
// - This file lives in admin/, so __DIR__ . '/config.php' never existed:
//   config was always empty, the BBS-password check never ran, and the
//   web root and log folder resolved to admin/. Now read through
//   includes/station-config.php (web root = parent folder).
// - The page used to send the BBS password in the URL (?password=), which
//   ends up in web-server logs. Dropped: /admin/ is behind the admin login,
//   and the PHP checks that login itself (includes/web-login.php).
require_once dirname(__DIR__) . '/includes/web-login.php';
bpq_require_web_login('The Log Viewer');

$cfg        = bpq_config_all();
$WEB_ROOT   = rtrim($cfg['paths']['web_root'] ?? dirname(__DIR__), '/');
$LOG_DIR    = rtrim($cfg['paths']['logs']     ?? $WEB_ROOT . '/logs', '/');
$SCRIPTS    = $cfg['paths']['scripts']   ?? $WEB_ROOT . '/scripts';
$CALL       = strtolower($cfg['station']['callsign'] ?? 'bpq');

// The dashboard's own logs (v1.5.19): /var/log/bpq-dashboard (bpq_app_log_dir),
// else where older versions wrote them (logs/, i.e. LinBPQ's logs folder).
// The newer of the two copies is shown, so history from before the update
// stays visible until the new file has something in it.
$APP_DIR = bpq_app_log_dir();
$appLog = function (string $file) use ($APP_DIR, $LOG_DIR): string {
    $new = "$APP_DIR/$file"; $old = "$LOG_DIR/$file";
    if ($APP_DIR === $LOG_DIR || !file_exists($old)) return $new;
    if (!file_exists($new) || filesize($new) === 0) return $old;
    return $new;
};

// Web server error log: the installer's own file first
$webserverLog = '/var/log/nginx/error.log';
foreach (['/var/log/nginx/bpq-dashboard.error.log', '/var/log/nginx/error.log',
          '/var/log/apache2/bpq-error.log', '/var/log/apache2/error.log'] as $c) {
    if (file_exists($c)) { $webserverLog = $c; break; }
}

// Log parser output: wherever /etc/cron.d/bpq-dashboard sends it (installer:
// /var/log/bpq-dashboard/), older installs /var/log/parse-*.log
$parserLog = function (string $name): string {
    $cron = (string)@file_get_contents('/etc/cron.d/bpq-dashboard');
    if (preg_match('/^[^#\n]*' . preg_quote($name, '/') . '\.py[^\n]*>>\s*(\S+)/m', $cron, $m)) return $m[1];
    foreach (["/var/log/bpq-dashboard/$name.log", "/var/log/$name.log"] as $c) if (file_exists($c)) return $c;
    return "/var/log/bpq-dashboard/$name.log";
};

$VARA_FILE = trim((string)($cfg['logs']['vara_file'] ?? ''));
if ($VARA_FILE === '') $VARA_FILE = $CALL . '.vara';
$VARA_PATH = $VARA_FILE[0] === '/' ? $VARA_FILE : $LOG_DIR . '/' . $VARA_FILE;

// Log catalogue (2026-10-25: every log the dashboard and its scripts write;
// nws-monitor removed — not part of the package). 'opt' = shown as
// "not used here" rather than missing when the file doesn't exist.
$LOGS = [
    // Dashboard services and jobs
    'bpq-telnet'       => ['path' => $appLog('bpq-telnet-daemon.log'),           'label' => 'bpq-telnet daemon',   'group' => 'Dashboard services', 'color' => 'blue',   'desc' => 'Telnet Client page and YAPP transfers (passwords are redacted)'],
    'bpq-vara'         => ['path' => $appLog('bpq-vara-daemon.log'),             'label' => 'bpq-vara daemon',     'group' => 'Dashboard services', 'color' => 'blue',   'desc' => 'VARA HF Terminal sessions', 'opt' => 'Only if bpq-vara is installed'],
    'message-bodies'   => ['path' => $appLog('message-bodies.log'),              'label' => 'Message text job',    'group' => 'Dashboard services', 'color' => 'green',  'desc' => 'message-bodies.timer: BBS login and per-message results', 'opt' => 'Needs the database and message-bodies.timer'],
    'bbs-messages'     => ['path' => $appLog('bbs-messages.log'),                'label' => 'Email Client (BBS)',  'group' => 'Dashboard services', 'color' => 'green',  'desc' => 'BBS sessions made by the Email Client (bbs-messages.php)', 'opt' => 'Appears after the first Get Mail (or at config.php logging.file if set)'],
    'dashboard'        => ['path' => $appLog('dashboard.log'),                   'label' => 'Dashboard log',       'group' => 'Dashboard services', 'color' => 'green',  'desc' => 'NWS alerts posted to the BBS (nws-bbs-post.php)', 'opt' => 'Appears after the first NWS Post to BBS (or at config.php logging.file if set)'],
    'rig-control'      => ['path' => "$WEB_ROOT/cache/rig-control-log.jsonl",    'label' => 'Radio settings changes', 'group' => 'Dashboard services', 'color' => 'blue', 'desc' => 'Rig Status → Radio settings (FTdx-3000): each change made from the page, before → after, the radio\'s reading and the address (JSON, v1.5.60)', 'opt' => 'Appears after the first change made from Radio settings'],
    'bbs-mail-sync'    => ['path' => $appLog('bbs-mail-sync.log'),               'label' => 'BBS mail store copy', 'group' => 'Dashboard services', 'color' => 'green',  'desc' => 'bbs-mail-sync.timer (v1.5.68, optional): BBS mail copied into the IMAP mail store for mail apps, every 2 minutes (only runs that copied something or failed)', 'opt' => 'Only after tools/bbs-mail-setup.sh'],
    'nws-auto-post'    => ['path' => $appLog('nws-auto-post.log'),               'label' => 'NWS auto-post',       'group' => 'Dashboard services', 'color' => 'amber',  'desc' => 'nws-auto-post.timer: Warnings/Watches posted as bulletins, and the BBS dialogue', 'opt' => 'Only if nws-auto-post.timer is enabled'],
    // Log parsers (cron)
    'parse-vara-log'   => ['path' => $parserLog('parse-vara-log'),              'label' => 'RF Connections parser', 'group' => 'Log parsers',     'color' => 'cyan',   'desc' => 'parse-vara-log.py, every 5 minutes', 'opt' => 'Needs the database (install.sh step 14)'],
    'parse-traffic'    => ['path' => $parserLog('parse-traffic-report'),        'label' => 'Traffic parser',      'group' => 'Log parsers',        'color' => 'cyan',   'desc' => 'parse-traffic-report.py, every 5 minutes', 'opt' => 'Needs the database (install.sh step 14)'],
    'parse-system'     => ['path' => $parserLog('parse-system-logs'),           'label' => 'System Logs parser',  'group' => 'Log parsers',        'color' => 'cyan',   'desc' => 'parse-system-logs.py, every 5 minutes', 'opt' => 'Needs the database (install.sh step 14)'],
    // Optional forwarding tools
    'prop-scheduler'   => ['path' => $appLog('prop-scheduler.log'),              'label' => 'Prop Scheduler',      'group' => 'Forwarding tools',   'color' => 'blue',   'desc' => 'Propagation-based forwarding schedule updates', 'opt' => 'Only if prop-scheduler.py is scheduled'],
    'storm-monitor'    => ['path' => $appLog('storm-monitor.log'),               'label' => 'Storm Monitor',       'group' => 'Forwarding tools',   'color' => 'amber',  'desc' => 'Kp-based forwarding suspend / restore', 'opt' => 'Only if storm-monitor.py is scheduled'],
    'connect-watchdog' => ['path' => $appLog('connect-watchdog.log'),            'label' => 'Connect Watchdog',    'group' => 'Forwarding tools',   'color' => 'amber',  'desc' => 'Pauses an RF Forwarding Partner after 2 failed attempts in a row (default 6 h; ⚙ Dashboard Settings → Watchdog)', 'opt' => 'Only if connect-watchdog.py is scheduled'],
    'watchdog-state'   => ['path' => "$WEB_ROOT/cache/watchdog-state.json",      'label' => 'Watchdog State',      'group' => 'Forwarding tools',   'color' => 'amber',  'desc' => 'Each watched partner: status, failed attempts in a row, pause end (JSON)', 'opt' => 'Only if connect-watchdog.py is scheduled'],
    'wp-auto-clean'    => ['path' => '/var/log/wp-auto-clean.log',               'label' => 'WP Auto Clean',       'group' => 'Forwarding tools',   'color' => 'green',  'desc' => 'White Pages automatic clean-up (wp_manager.py --auto-clean)', 'opt' => 'Only if the wp_manager cron line is set up'],
    // VARA
    'vara-sessions'    => ['path' => $VARA_PATH,                                 'label' => 'VARA Sessions',       'group' => 'VARA',               'color' => 'purple', 'desc' => 'Raw VARA HF session log written by vara-logger (config.php logs.vara_file)', 'opt' => 'Only with VARA HF and vara-logger'],
    'vara-remote'      => ['path' => $appLog('vara-remote.log'),                'label' => 'VARA download',       'group' => 'VARA',               'color' => 'purple', 'desc' => 'vara-remote.timer: VARA HF log downloaded from the TPRFN server', 'opt' => 'Only if config.php vara_remote is on'],
    'vara-validator'   => ['path' => file_exists('/var/log/vara-validator.log') ? '/var/log/vara-validator.log' : $appLog('vara-validator.log'),              'label' => 'VARA Validator',      'group' => 'VARA',               'color' => 'purple', 'desc' => 'Callsign validator ACCEPTED / REJECTED lines', 'opt' => 'Only if vara-validator is installed'],
    // v1.5.50: scheduled test connects to watched stations
    'network-snapshot' => ['path' => $appLog('network-snapshot.log'),            'label' => 'Network map picture', 'group' => 'Dashboard services', 'color' => 'blue',   'desc' => 'The network map picture for a home page (img/network-snapshot.webp), redrawn every 30 minutes (patch 1.6.1-p60)', 'opt' => 'Only where the network map runs'],
    'visitor-stats'    => ['path' => $appLog('visitor-stats.log'),               'label' => 'Visitors', 'group' => 'Dashboard services', 'color' => 'blue',   'desc' => 'Web site visit counting for Admin > Visitors and the monthly DB-IP location database download (patch 1.6.1-p61)', 'opt' => 'visitor-stats.timer'],
    'hf-path-test'     => ['path' => $appLog('hf-path-test.log'),                'label' => 'HF Path Test',        'group' => 'Forwarding tools',   'color' => 'green',  'desc' => 'HF path tests to forwarding partners (Admin → Partner Link Health): what was tested, the node\'s answer, ok / busy / failed (patch 1.6.1-p55)', 'opt' => 'Only when config.php hf_path_test is enabled'],
    'settings'         => ['path' => $appLog('settings.log'),                    'label' => 'Settings changes',    'group' => 'Dashboard services', 'color' => 'amber',  'desc' => 'Admin → Settings: who changed which setting, old and new value (patch 1.6.1-p57)', 'opt' => 'Only after a change is saved on Admin → Settings'],
    'link-probe'       => ['path' => $appLog('link-probe.log'),                  'label' => 'Link Probe',          'group' => 'Forwarding tools',   'color' => 'green',  'desc' => 'Test connects to watched stations (Maintenance → Watched stations → Test connect): connected / failed / busy and seconds to answer (v1.5.50)', 'opt' => 'Only when a watched station has Test connect set'],
    // v1.5.43: Mercury HF modem (optional; config.php mercury.log)
    'mercury'          => ['path' => (string)($cfg['mercury']['log'] ?? '/var/log/mercury/mercury.log'), 'label' => 'Mercury HF',          'group' => 'VARA',               'color' => 'purple', 'desc' => 'Mercury HF modem (LinBPQ VARA-type port): calls, sessions, decoded frames and S/N, audio problems. Times in UTC with log_utc = true', 'opt' => 'Only if Mercury is installed'],
    // v1.5.56: Data2G HF modem (optional; config.php data2g.log)
    'data2g'           => ['path' => (string)($cfg['data2g']['log'] ?? '/var/log/data2g/data2g.log'), 'label' => 'Data2G HF',           'group' => 'VARA',               'color' => 'purple', 'desc' => 'Data2G HF modem (LinBPQ VARA-type port): LinBPQ commands, calls, every burst with waveform and S/N, session totals, calls turned away, audio problems. Times in UTC (the service sets TZ=UTC)', 'opt' => 'Only if Data2G is installed'],
    // LinBPQ's own logs (dated, in the logs folder)
    'bbs-today'        => ['path' => null, 'dir' => $LOG_DIR, 'fmt' => 'log_%y%m%d_BBS.txt',      'label' => 'BBS Log (Today)',     'group' => 'BPQ Node', 'color' => 'cyan', 'desc' => "Today's BPQ BBS log (UTC)", 'dynamic' => 'today'],
    'bbs-archive'      => ['path' => null, 'dir' => $LOG_DIR,                                      'label' => 'BBS Log (Archive)',   'group' => 'BPQ Node', 'color' => 'cyan', 'desc' => 'Earlier BPQ BBS logs — select a date', 'dynamic' => 'archive'],
    'tcp-today'        => ['path' => null, 'dir' => $LOG_DIR, 'fmt' => 'log_%y%m%d_TCP.txt',      'label' => 'TCP Log (Today)',     'group' => 'BPQ Node', 'color' => 'cyan', 'desc' => "Today's telnet / TCP connections (UTC)", 'dynamic' => 'today', 'opt' => 'BPQ writes it when telnet logging is on'],
    'connect-today'    => ['path' => null, 'dir' => $LOG_DIR, 'fmt' => 'ConnectLog_%y%m%d.log',   'label' => 'Connect Log (Today)', 'group' => 'BPQ Node', 'color' => 'cyan', 'desc' => "Today's incoming connects (UTC), as on the Connect Log page", 'dynamic' => 'today', 'opt' => 'BPQ writes it when connect logging is on'],
    'cms-today'        => ['path' => null, 'dir' => $LOG_DIR, 'fmt' => 'CMSAccess_%Y%m%d.log',    'label' => 'CMS Access (Today)',  'group' => 'BPQ Node', 'color' => 'cyan', 'desc' => "Today's Winlink CMS gateway sessions (UTC)", 'dynamic' => 'today', 'opt' => 'Only on a Winlink RMS gateway'],
    // v1.5.95: LinBPQ's node debug log has its own page, Admin → Node Debug (admin/node-debug.html)
    // System
    'webserver-error'  => ['path' => $webserverLog,                              'label' => 'Web Server Errors',   'group' => 'System',             'color' => 'red',    'desc' => 'nginx or Apache error log (PHP errors land here too)'],
    'auth'             => ['path' => '/var/log/auth.log',                        'label' => 'Auth Log',            'group' => 'System',             'color' => 'amber',  'desc' => 'SSH and sudo logins. Usually readable by root only: sudo tail /var/log/auth.log (systems without it log to the journal: sudo journalctl -t sshd)'],
];

function get_today_path(array $meta): string {
    $now = new DateTime('now', new DateTimeZone('UTC'));
    $name = strtr($meta['fmt'] ?? 'log_%y%m%d_BBS.txt', ['%y' => $now->format('y'), '%m' => $now->format('m'), '%d' => $now->format('d'), '%Y' => $now->format('Y')]);
    return rtrim($meta['dir'], '/') . '/' . $name;
}

// v1.5.95: any dated log with a %y%m%d name (BBS log, node debug log)
function list_bbs_dates(string $dir, string $fmt = 'log_%y%m%d_BBS.txt'): array {
    $dates = [];
    $files = glob($dir . '/' . str_replace('%y%m%d', '??????', $fmt)) ?: [];
    $re = '/' . str_replace('%y%m%d', '(\d{6})', preg_quote($fmt, '/')) . '$/';
    rsort($files);
    foreach (array_slice($files, 0, 30) as $f) {
        if (preg_match($re, $f, $m)) {
            $dates[] = [
                'date'  => $m[1],
                'label' => '20' . substr($m[1],0,2) . '-' . substr($m[1],2,2) . '-' . substr($m[1],4,2),
                'size'  => filesize($f),
            ];
        }
    }
    return $dates;
}

function read_tail(string $path, int $n): array {
    if (!file_exists($path))  return ['error' => "File not found: $path"];
    if (!is_readable($path))  return ['error' => "Permission denied: $path"];
    $size = filesize($path);
    if ($size < 524288) {
        $all = array_values(array_filter(explode("\n", file_get_contents($path)), fn($l) => $l !== ''));
        $lines = array_slice($all, -$n);
    } else {
        $fp = fopen($path, 'rb'); $buf = ''; $pos = $size; $cnt = 0;
        while ($pos > 0 && $cnt < $n) {
            $read = min(65536, $pos); $pos -= $read;
            fseek($fp, $pos); $buf = fread($fp, $read) . $buf;
            $cnt = substr_count($buf, "\n");
        }
        fclose($fp);
        $all = array_values(array_filter(explode("\n", $buf), fn($l) => $l !== ''));
        $lines = array_slice($all, -$n);
    }
    return ['lines' => $lines, 'total_shown' => count($lines), 'file_size' => $size, 'path' => $path];
}

function search_log(string $path, string $q): array {
    if (!file_exists($path))  return ['error' => "File not found: $path"];
    if (!is_readable($path))  return ['error' => "Permission denied: $path"];
    if (strlen($q) < 2)       return ['error' => 'Search term too short'];
    $all = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $results = []; $total = count($all);
    foreach ($all as $i => $line) {
        if (stripos($line, $q) !== false) {
            $start = max(0, $i-2); $end = min($total-1, $i+2);
            $snip = [];
            for ($j = $start; $j <= $end; $j++) {
                $snip[] = ['line_num' => $j+1, 'text' => $all[$j], 'match' => ($j === $i)];
            }
            $results[] = $snip;
            if (count($results) >= 100) break;
        }
    }
    return ['query' => $q, 'matches' => count($results), 'results' => $results, 'path' => $path];
}

function resolve_path(array $meta, string $date = ''): ?string {
    global $LOG_DIR;
    if (($meta['dynamic'] ?? '') === 'today')   return get_today_path($meta);
    if (($meta['dynamic'] ?? '') === 'archive') {
        if (!preg_match('/^\d{6}$/', $date)) return null;
        return $LOG_DIR . '/' . str_replace('%y%m%d', $date, $meta['fmt'] ?? 'log_%y%m%d_BBS.txt');
    }
    return $meta['path'] ?? null;
}

// 2026-10-30: BBS logs carry raw bytes (Latin-1, CP437, control codes) and a
// tail can start mid-character. Plain json_encode() returns false on any
// invalid UTF-8, so the page got an empty body ("JSON.parse: unexpected end
// of data"). Substitute bad bytes with U+FFFD and never send an empty reply.
function out(array $data): void {
    $flags = JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR;
    $json  = json_encode($data, $flags);
    if ($json === false) {
        http_response_code(500);
        $json = json_encode(['error' => 'Could not encode log as JSON: ' . json_last_error_msg()]);
    }
    echo $json;
}

$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    $out = [];
    foreach ($LOGS as $key => $meta) {
        $path = resolve_path($meta);
        $e = ['key'=>$key,'label'=>$meta['label'],'group'=>$meta['group'],'color'=>$meta['color'],'desc'=>$meta['desc'],'opt'=>$meta['opt'] ?? ''];
        if (($meta['dynamic'] ?? '') === 'archive') {
            $e['exists'] = true; $e['dynamic'] = 'archive';
            $e['dates']  = list_bbs_dates($meta['dir'], $meta['fmt'] ?? 'log_%y%m%d_BBS.txt');
        } elseif ($path && file_exists($path)) {
            $e['exists'] = true; $e['readable'] = is_readable($path); $e['size'] = filesize($path);
            $e['modified'] = filemtime($path); $e['path'] = $path;
        } else {
            $e['exists'] = false; $e['path'] = $path ?? '(dynamic)';
        }
        $out[] = $e;
    }
    out(['logs' => $out, 'generated_at' => gmdate('Y-m-d H:i:s').' UTC']);
    exit;
}

if ($action === 'read') {
    $key   = $_GET['log'] ?? '';
    $lines = min(1000, max(50, (int)($_GET['lines'] ?? 200)));
    $date  = preg_replace('/[^0-9]/', '', $_GET['date'] ?? '');
    if (!isset($LOGS[$key])) { http_response_code(400); out(['error'=>"Unknown log: $key"]); exit; }
    $path = resolve_path($LOGS[$key], $date);
    if (!$path) { out(['error'=>'Date required for archive log (YYMMDD)']); exit; }
    $result = read_tail($path, $lines);
    $result['log_key'] = $key; $result['log_label'] = $LOGS[$key]['label'];
    $result['lines_requested'] = $lines;
    out($result);
    exit;
}

if ($action === 'search') {
    $key  = $_GET['log'] ?? '';
    $q    = trim($_GET['q'] ?? '');
    $date = preg_replace('/[^0-9]/', '', $_GET['date'] ?? '');
    if (!isset($LOGS[$key])) { http_response_code(400); out(['error'=>"Unknown log: $key"]); exit; }
    $path = resolve_path($LOGS[$key], $date);
    if (!$path) { out(['error'=>'Date required for archive search']); exit; }
    $result = search_log($path, $q);
    $result['log_key'] = $key; $result['log_label'] = $LOGS[$key]['label'];
    out($result);
    exit;
}

if ($action === 'dates') {
    global $LOG_DIR;
    $dm = $LOGS[(string)($_GET['log'] ?? '')] ?? null;
    out(['dates' => list_bbs_dates($LOG_DIR, ($dm['fmt'] ?? null) ?: 'log_%y%m%d_BBS.txt')]);
    exit;
}

http_response_code(400);
out(['error' => "Unknown action: $action"]);
