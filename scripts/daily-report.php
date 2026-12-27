<?php
/**
 * scripts/daily-report.php — v1.6.1-p45: the daily sysop report (asked by N3MEL).
 *
 * Once a day (daily-report.timer, as the web user) one private BBS message to
 * the sysop with what needs attention, gathered from the dashboard's own
 * checks, so the sysop doesn't have to visit every page:
 *   - System Audit: critical and warning findings (with the fix);
 *   - the station: LinBPQ starts and Node Debug's "needs attention" (24 h);
 *   - phone-alert checks that are failing now (station-watch);
 *   - RF forwarding partners: connects in 24 h, partners that never got through;
 *   - forwarding: messages in/out in 24 h and duplicates offered by RF;
 *   - Stalled Mail (replaces its own daily summary when fold_stalled is on);
 *   - Forwarding Check errors and warnings;
 *   - White Pages records that look wrong and go out in tonight's update.
 * What is fine gets one "OK" line, so a good day is a short message.
 *
 * config.php 'daily_report' => [
 *     'enabled'      => true,     // false: no report
 *     'to'           => '',       // BBS call; '' = stalled_mail.notify_to, else station.callsign
 *     'ntfy'         => false,    // also a two-line summary to the phone (config 'notify')
 *     'fold_stalled' => true,     // Stalled Mail's own daily message is left out (it's in here)
 * ]
 *   php daily-report.php             build and send (what the timer runs)
 *   php daily-report.php --dry-run   print the report, send nothing
 * State: cache/daily-report.json (last run). Log: /var/log/bpq-dashboard/daily-report.log
 */
if (php_sapi_name() !== 'cli') { http_response_code(403); exit; }
$webRoot = dirname(__DIR__);
chdir($webRoot);
$DRY = in_array('--dry-run', array_slice($argv, 1), true);
require_once $webRoot . '/includes/station-config.php';

$cfg = (array)(bpq_config_all()['daily_report'] ?? []);
$S = ['enabled' => (bool)($cfg['enabled'] ?? true), 'to' => strtoupper(trim((string)($cfg['to'] ?? ''))),
      'ntfy' => (bool)($cfg['ntfy'] ?? false), 'fold_stalled' => (bool)($cfg['fold_stalled'] ?? true)];
if (!$S['enabled'] && !$DRY) { echo "daily_report.enabled is false: nothing to do\n"; exit(0); }
$station = bpq_station();
$call = strtoupper((string)($station['callsign'] ?? ''));
if ($S['to'] === '') $S['to'] = strtoupper(trim((string)(bpq_config_all()['stalled_mail']['notify_to'] ?? ''))) ?: preg_replace('/-\d+$/', '', $call);

$attn = [];      // [section, line]
$sections = [];  // section => [lines]
$add = function (string $sec, string $line, bool $needs = false) use (&$sections, &$attn) {
    $sections[$sec][] = ($needs ? '!! ' : '   ') . $line;
    if ($needs) $attn[] = $sec;
};
// run one of the dashboard's JSON endpoints in a child php (as this user), with $_GET set
$runJson = function (string $file, array $get = []) use ($webRoot) {
    $code = '$_GET=' . var_export($get, true) . '; $_SERVER["REQUEST_METHOD"]="GET"; chdir(' . var_export(dirname($webRoot . '/' . $file), true) . '); include ' . var_export($webRoot . '/' . $file, true) . ';';
    $out = shell_exec('timeout 120 ' . escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' 2>/dev/null');
    $j = json_decode((string)$out, true);
    return is_array($j) ? $j : null;
};
$pdo = null;
try { require_once $webRoot . '/tprfn-db.php'; $pdo = tprfn_db(); } catch (Throwable $e) { $pdo = null; }

// ── System Audit ────────────────────────────────────────────────────────────
$sec = 'System Audit';
$au = $runJson('admin/system-audit-api.php');
if (!$au) $add($sec, 'Could not run the System Audit (open Admin > System Audit).', true);
else {
    $bad = array_values(array_filter((array)$au['findings'], fn($f) => in_array($f['status'] ?? '', ['crit', 'warn'], true)));
    usort($bad, fn($a, $b) => ($a['status'] === 'crit' ? 0 : 1) <=> ($b['status'] === 'crit' ? 0 : 1));
    if (!$bad) $add($sec, sprintf('OK: %d checks, no warnings.', count((array)$au['findings'])));
    foreach (array_slice($bad, 0, 12) as $f) {
        $add($sec, strtoupper($f['status']) . ': ' . $f['title'], true);
        if (!empty($f['recommendation'])) $sections[$sec][] = '     Fix: ' . mb_strimwidth(preg_replace('/\s+/', ' ', $f['recommendation']), 0, 150, '...');
    }
    if (count($bad) > 12) $add($sec, (count($bad) - 12) . ' more on Admin > System Audit.', true);
}

// ── Station (Node Debug, last day) ──────────────────────────────────────────
$sec = 'Station (last 24 h)';
$nd = $runJson('admin/node-debug-api.php', ['days' => '1']);
if ($nd && empty($nd['error'])) {
    $starts = (int)($nd['starts'] ?? 0);
    $add($sec, "LinBPQ started $starts time(s)" . ($starts > 3 ? ' (often: see Admin > Node Debug)' : '') . '.', $starts > 3);
    foreach (array_slice((array)($nd['problems'] ?? []), 0, 6) as $a) {       // Node Debug's Needs attention
        if (!is_array($a)) continue;
        $add($sec, ($a['title'] ?? 'Item') . (isset($a['count']) ? " ({$a['count']}x)" : '') . (!empty($a['who']) && is_array($a['who']) ? ': ' . implode(', ', array_slice(array_keys($a['who']), 0, 4)) : ''), ($a['level'] ?? '') !== 'info');
    }
} else {
    $sections[$sec][] = '   Node Debug not available.';
}
$sw = @json_decode((string)@file_get_contents($webRoot . '/cache/station-watch.json'), true);
if (is_array($sw) && !empty($sw['checks'])) {
    $now = array_filter((array)$sw['checks'], fn($c) => !empty($c['bad']));
    foreach ($now as $c) $add($sec, 'Now: ' . ($c['title'] ?? '?') . (!empty($c['since']) ? ' since ' . gmdate('Y-m-d H:i', (int)$c['since']) . 'Z' : ''), true);
    if (!$now) $add($sec, 'Phone-alert checks: all OK now.');
}

// ── RF partners and forwarding (database) ───────────────────────────────────
$partners = [];
if (is_file($webRoot . '/includes/forwarding-check.php')) {
    require_once $webRoot . '/includes/forwarding-check.php';
    $fl = fc_load();
    if ($fl['ok']) foreach ($fl['routes'] as $n => $r) if ((int)($r['Enabled'] ?? 1)) $partners[] = strtoupper((string)$n);
}
if ($pdo) {
    $sec = 'RF forwarding partners (24 h)';
    try {
        $rows = $pdo->query("SELECT base_call, SUM(status='success') ok, COUNT(*) n FROM rf_connections WHERE session_start >= UTC_TIMESTAMP() - INTERVAL 1 DAY GROUP BY base_call")->fetchAll(PDO::FETCH_ASSOC);
        $rf = [];
        foreach ($rows as $r) if (!$partners || in_array(strtoupper($r['base_call']), $partners, true)) $rf[strtoupper($r['base_call'])] = $r;
        $dead = array_filter($rf, fn($r) => (int)$r['ok'] === 0 && (int)$r['n'] >= 2);
        $okc = array_sum(array_column($rf, 'ok')); $all = array_sum(array_column($rf, 'n'));
        $add($sec, $rf ? "$okc of $all RF connects with partners got through." : 'No RF connects with partners (internet paths carried it, or nothing to send).');
        foreach ($dead as $c => $r) $add($sec, "$c: 0 of {$r['n']} RF connects got through.", true);
    } catch (Throwable $e) { $sections[$sec][] = '   (RF connections not available)'; }
    $sec = 'Forwarding (24 h)';
    try {
        $m = $pdo->query("SELECT direction, SUM(accept_status IS NULL OR accept_status<>'R') taken, SUM(accept_status='R') dup, SUM(medium IN ('VARA','DATA2G') AND accept_status='R') rfdup FROM rf_messages WHERE msg_time >= UTC_TIMESTAMP() - INTERVAL 1 DAY GROUP BY direction")->fetchAll(PDO::FETCH_ASSOC);
        $by = []; foreach ($m as $r) $by[$r['direction']] = $r;
        $in = $by['in'] ?? ['taken' => 0, 'dup' => 0, 'rfdup' => 0]; $out = $by['out'] ?? ['taken' => 0, 'dup' => 0, 'rfdup' => 0];
        $add($sec, sprintf('Received %d, sent %d messages; %d duplicate offers (%d by RF).', $in['taken'], $out['taken'], $in['dup'] + $out['dup'], $in['rfdup'] + $out['rfdup']));
        if ($in['rfdup'] + $out['rfdup'] > 20) $add($sec, 'Many duplicates by RF: see RF Connections > Forwarded Messages (Rejected, VARA).', true);
    } catch (Throwable $e) { $sections[$sec][] = '   (forwarded messages not available)'; }

    // ── Stalled Mail ────────────────────────────────────────────────────────
    $sec = 'Stalled Mail';
    try {
        require_once $webRoot . '/includes/stalled-mail.php';
        $st = stalled_mail_report($pdo);
        if ($st['ok']) {
            $c = $st['counts']; $tot = $c['forward'] + $c['pickup'] + $c['held'];
            $add($sec, $tot ? sprintf('%d to forward, %d for pickup, %d held (%d-%d days old).', $c['forward'], $c['pickup'], $c['held'], $st['settings']['min'], $st['settings']['max'])
                            : 'OK: nothing stalled.', $c['forward'] + $c['held'] > 0);
            foreach (array_slice(array_values(array_filter($st['rows'], fn($r) => ($r['band'] ?? '') === 'in')), 0, 5) as $r)
                $sections[$sec][] = sprintf('     #%s %s > %s%s, %d days', $r['number'], $r['from'], $r['to'], ($r['at'] ?? '') !== '' ? '@' . $r['at'] : '', $r['age']);
        }
    } catch (Throwable $e) { $sections[$sec][] = '   (Stalled Mail not available)'; }
}

// ── Forwarding Check ────────────────────────────────────────────────────────
if (function_exists('fc_check')) {
    $sec = 'Forwarding Check';
    $fc = fc_check();
    if ($fc['ok']) {
        $k = $fc['counts'];
        if (!$k['error'] && !$k['warn']) $add($sec, 'OK: no errors or warnings.');
        foreach (array_slice(array_filter($fc['findings'], fn($f) => $f['level'] !== 'info'), 0, 6) as $f)
            $add($sec, strtoupper($f['level']) . ' ' . $f['partner'] . ': ' . mb_strimwidth($f['what'], 0, 140, '...'), $f['level'] === 'error');
    }
    else $sections[$sec][] = '   ' . $fc['error'];
}

// ── White Pages ─────────────────────────────────────────────────────────────
if (is_file($webRoot . '/includes/wp-check.php')) {
    require_once $webRoot . '/includes/wp-check.php';
    $sec = 'White Pages';
    $wp = wp_check();
    if ($wp['ok']) {
        $pend = array_filter($wp['rows'], fn($r) => !empty($r['pending']));
        $add($sec, $pend ? count($pend) . ' wrong record(s) go out in tonight\'s WP update:' : sprintf('OK: none of tonight\'s %d changed records look wrong.', (int)$wp['pending']), (bool)$pend);
        foreach (array_slice($pend, 0, 6) as $r) $sections[$sec][] = '     ' . $r['call'] . ' "' . $r['home'] . '"' . ($r['suggest'] ? ' -> ' . $r['suggest'] . ' (Fix on the page)' : '');
    }
    else $sections[$sec][] = '   White Pages not readable (' . $wp['error'] . ').';
}

// ── p69: HF APRS (VARA HF KISS), last 24 h ──────────────────────────────────
if (is_readable($webRoot . '/cache/aprs/hf-reach.json')) {
    require_once $webRoot . '/includes/hf-reach.php';
    $sec = 'HF APRS (24 h)';
    $r = hf_reach_summary(1);
    $hc = $r['call'] !== '' ? $r['call'] : 'the HF call';
    $fh = $r['farthest_heard']; $fb = $r['farthest_by'];
    if ($r['heard'] || $r['heard_by'] || $r['beacons']) {
        $add($sec, sprintf('Heard %d station%s on HF%s; %s heard by %d iGate%s%s; %d beacon%s sent%s.',
            count($r['heard']), count($r['heard']) === 1 ? '' : 's', $fh && $fh['mi'] !== null ? " (farthest {$fh['call']}, " . number_format($fh['mi']) . ' mi)' : '',
            $hc, count($r['heard_by']), count($r['heard_by']) === 1 ? '' : 's', $fb && $fb['mi'] !== null ? " (farthest {$fb['call']}, " . number_format($fb['mi']) . ' mi)' : '',
            $r['beacons'], $r['beacons'] === 1 ? '' : 's', $r['gated'] ? ", {$r['gated']} message(s) gated to HF" : ''));
        if ($r['beacons'] >= 3 && !$r['heard_by']) $add($sec, 'No iGate passed on any HF beacon: check audio level, antenna and the APRS frequency.', true);
    } else {
        $sections[$sec][] = '   Nothing heard or sent on HF APRS.';
    }
}

// ── The message ─────────────────────────────────────────────────────────────
$nAttn = count(array_unique($attn));
$when = gmdate('Y-m-d H:i') . 'Z';
$lines = ["Daily report for $call, $when.",
          $nAttn ? "$nAttn area(s) need attention (marked !!)." : 'All clear: nothing needs attention.', ''];
foreach ($sections as $sec => $ls) { $lines[] = strtoupper($sec); foreach ($ls as $l) $lines[] = $l; $lines[] = ''; }
$lines[] = 'Details: the dashboard\'s Admin pages. This report: config.php daily_report.';
$text = implode("\n", array_map(fn($l) => wordwrap($l, 79, "\n     ", true), $lines));
$text = preg_replace('#^\s*/ex\s*$#mi', ' /EX', str_replace("\x1A", '', $text));
$subject = $nAttn ? "Daily report: $nAttn area(s) need attention" : 'Daily report: all clear';
echo "To: {$S['to']}\nTitle: $subject\n\n$text\n";
if ($DRY) { echo "\n(--dry-run: nothing sent)\n"; exit(0); }

$results = [];
$bbs = bpq_config_section('bbs');
$user = (string)($bbs['user'] ?? ''); $pass = (string)($bbs['pass'] ?? '');
if ($S['to'] === '' || $user === '' || $pass === '' || in_array($user, ['SYSOPUSER', 'YOURCALL'], true) || $pass === 'CHANGE_THIS_PASSWORD') {
    $results[] = 'BBS: skipped (set bbs.user / bbs.pass and station.callsign in config.php)';
} else {
    $_SERVER['REQUEST_METHOD'] = 'CLI';
    $_SERVER['PHP_SELF'] = $_SERVER['PHP_SELF'] ?? '/scripts/daily-report.php';
    define('BPQ_MESSAGES_LIB', true);
    require $webRoot . '/bbs-messages.php';
    $config['log_file'] = bpq_app_log('daily-report.log');
    $lock = bpqTelnetLock(150);
    if ($lock === false) $results[] = 'BBS: skipped (the BBS was busy for 150 s)';
    else {
        try { $r = sendMessage($S['to'], 'P', $subject, $text); }
        catch (Throwable $e) { $r = ['success' => false, 'error' => $e->getMessage()]; }
        finally { bpqTelnetUnlock($lock); }
        $results[] = !empty($r['success']) ? "BBS: sent to {$S['to']}" : 'BBS: failed (' . ($r['error'] ?? 'see daily-report.log') . ')';
    }
}
if ($S['ntfy'] && is_file($webRoot . '/includes/notify.php')) {
    require_once $webRoot . '/includes/notify.php';
    if (!empty(bpq_notify_settings()['enabled'])) {
        $r = bpq_notify_send("$call: $subject", $nAttn ? 'Needs attention: ' . implode(', ', array_unique($attn)) . '. Full report in your BBS mail.' : 'Nothing needs attention. Full report in your BBS mail.', $nAttn ? 3 : 2, ['clipboard']);
        $results[] = !empty($r['ok']) ? 'phone: sent' : 'phone: failed';
    }
}
@file_put_contents($webRoot . '/cache/daily-report.json', json_encode(['last_run' => $when, 'attention' => $nAttn, 'result' => implode('; ', $results)]));
echo "\n", implode('; ', $results), "\n";
