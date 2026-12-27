<?php
/**
 * scripts/stalled-mail-report.php — v1.6.1-p36: the daily Stalled Mail summary.
 *
 * Run once a day by stalled-mail.timer (as the web user). Lists the personal
 * and NTS messages still undelivered after config.php stalled_mail.min_days
 * (default 15) to max_days (default 30) — the same list as Admin > Stalled
 * Mail — and, when there are any, sends the sysop
 *   - a BBS message (stalled_mail.notify_bbs, to notify_to / station.callsign),
 *     logging in with config.php bbs.user / bbs.pass like the Email Client;
 *   - a short phone message (stalled_mail.notify_ntfy) when phone alerts
 *     (config.php 'notify', ntfy) are set up.
 * Nothing is sent when nothing is stalled (unless send_when_empty is true).
 *
 *   php stalled-mail-report.php             build and send (what the timer runs)
 *   php stalled-mail-report.php --dry-run   print the summary, send nothing
 *   php stalled-mail-report.php --force     send even when nothing is stalled
 *
 * State: cache/stalled-mail.json (last run, for the Stalled Mail page).
 */
if (php_sapi_name() !== 'cli') { http_response_code(403); exit; }
$webRoot = dirname(__DIR__);
chdir($webRoot);
$args = array_slice($argv, 1);
$DRY = in_array('--dry-run', $args, true);
$FORCE = in_array('--force', $args, true);

require_once $webRoot . '/includes/station-config.php';
require_once $webRoot . '/tprfn-db.php';
require_once $webRoot . '/includes/stalled-mail.php';

$stateFile = $webRoot . '/cache/stalled-mail.json';
$state = ['last_run' => gmdate('Y-m-d H:i') . 'Z', 'last_result' => ''];
$save = function () use (&$state, $stateFile, $DRY) {
    if (!$DRY) @file_put_contents($stateFile, json_encode($state));
};

try {
    $pdo = tprfn_db();
    $rep = stalled_mail_report($pdo);
    if ($rep['ok']) $rep = stalled_add_evidence($pdo, $rep);   // p37: why it's stuck
} catch (Throwable $e) {
    $rep = ['ok' => false, 'error' => $e->getMessage()];
}
if (!$rep['ok']) {
    fwrite(STDERR, 'ERROR: ' . $rep['error'] . "\n");
    $state['last_result'] = 'error: database';
    $save();
    exit(1);
}

$S = $rep['settings'];
$c = $rep['counts'];
$total = $c['forward'] + $c['pickup'] + $c['held'];
$text = stalled_mail_text($rep);
echo $text, "\n";

if ($total === 0 && !$S['send_when_empty'] && !$FORCE) {
    echo "\nNothing stalled: nothing sent.\n";
    $state['last_result'] = 'nothing stalled, nothing sent';
    $save();
    exit(0);
}
if ($DRY) { echo "\n(--dry-run: nothing sent)\n"; exit(0); }
// p45: the daily sysop report carries Stalled Mail; don't send it twice
$dr = (array)(bpq_config_all()['daily_report'] ?? []);
if (($dr['enabled'] ?? true) && ($dr['fold_stalled'] ?? true) && is_file($webRoot . '/scripts/daily-report.php') && !$FORCE) {
    echo "\nIn the daily sysop report (config.php daily_report.fold_stalled): not sent separately.\n";
    $state['last_result'] = sprintf('%d stalled; in the daily sysop report', $total);
    $save();
    exit(0);
}

$results = [];

// ---- BBS message ----
if ($S['notify_bbs']) {
    $to = $S['notify_to'];
    $bbs = bpq_config_section('bbs');
    $user = (string)($bbs['user'] ?? ''); $pass = (string)($bbs['pass'] ?? '');
    if ($to === '' || $user === '' || $pass === '' || in_array($user, ['SYSOPUSER', 'YOURCALL'], true) || $pass === 'CHANGE_THIS_PASSWORD') {
        $results[] = 'BBS: skipped (set bbs.user / bbs.pass and station.callsign in config.php)';
    } else {
        $_SERVER['REQUEST_METHOD'] = 'CLI';
        $_SERVER['PHP_SELF'] = $_SERVER['PHP_SELF'] ?? '/scripts/stalled-mail-report.php';
        define('BPQ_MESSAGES_LIB', true);
        require $webRoot . '/bbs-messages.php';
        $config['log_file'] = bpq_app_log('stalled-mail.log');
        $subject = sprintf('Stalled mail: %d to forward, %d for pickup, %d held', $c['forward'], $c['pickup'], $c['held']);
        $lock = bpqTelnetLock(150);
        if ($lock === false) {
            $results[] = 'BBS: skipped (the BBS was busy for 150 s)';
        } else {
            try {
                $r = sendMessage($to, 'P', $subject, $text);
            } catch (Throwable $e) {
                $r = ['success' => false, 'error' => $e->getMessage()];
            } finally {
                bpqTelnetUnlock($lock);
            }
            $results[] = !empty($r['success']) ? "BBS: sent to $to" : 'BBS: failed (' . ($r['error'] ?? 'see stalled-mail.log') . ')';
        }
    }
}

// ---- phone (ntfy) ----
if ($S['notify_ntfy'] && is_file($webRoot . '/includes/notify.php')) {
    require_once $webRoot . '/includes/notify.php';
    $ns = bpq_notify_settings();
    if (!empty($ns['enabled'])) {
        $call = $S['bbs_call'] ?: 'BBS';
        $msg = sprintf('%d waiting to forward, %d waiting for pickup, %d held (%d-%d days old).', $c['forward'], $c['pickup'], $c['held'], $S['min'], $S['max']);
        if (!empty($rep['evidence']['no_route'])) $msg .= sprintf(' %d with no route in linmail.cfg.', $rep['evidence']['no_route']);
        if (!empty($rep['evidence']['never_offered'])) $msg .= sprintf(' %d never offered.', $rep['evidence']['never_offered']);
        $top = array_slice(array_values(array_filter($rep['rows'], fn($r) => $r['band'] === 'in')), 0, 5);
        foreach ($top as $r) $msg .= sprintf(' #%s %s>%s%s %dd;', $r['number'], $r['from'], $r['to'], $r['at'] !== '' ? '@' . $r['at'] : '', $r['age']);
        $msg .= ' Admin > Stalled Mail.';
        $r = bpq_notify_send("$call: stalled mail", $msg, 3, ['mailbox_with_mail']);
        $results[] = !empty($r['ok']) ? 'phone: sent' : 'phone: failed (' . ($r['error'] ?? '') . ')';
    }
}

$state['last_result'] = sprintf('%d stalled; ', $total) . ($results ? implode('; ', $results) : 'nothing set to receive it');
$save();
echo "\n", $state['last_result'], "\n";
