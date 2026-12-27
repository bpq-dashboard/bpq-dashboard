<?php
/**
 * Admin > Forwarding Review (v1.6.1-p15)
 *
 * GET forwarding-review-api.php            the last review (30 and 60 days)
 *
 * The review is made by scripts/forwarding-review.py (root, daily from
 * forwarding-review.timer) into data/forwarding-review.json, which the web
 * can't reach directly. Read-only: nothing here changes LinBPQ.
 */
header('Content-Type: application/json');
header('Cache-Control: no-store');

require_once dirname(__DIR__) . '/includes/web-login.php';
bpq_require_web_login('Forwarding Review');

$file = dirname(__DIR__) . '/data/forwarding-review.json';
$root = dirname(__DIR__);
$how = 'sudo python3 ' . $root . '/scripts/forwarding-review.py';
if (!is_file($file)) {
    echo json_encode(['success' => false, 'missing' => true,
        'error' => 'No review yet. It is made once a day (forwarding-review.timer); to make one now, run: ' . $how,
        'how' => $how]);
    exit;
}
$raw = @file_get_contents($file);
$d = $raw === false ? null : json_decode($raw, true);
if (!is_array($d)) {
    echo json_encode(['success' => false,
        'error' => "The review file can't be read by the web server. Run: " . $how . ' (it sets the file\'s group).',
        'how' => $how]);
    exit;
}
$d['success'] = true;
$d['how'] = $how;
$d['timer'] = trim((string)@shell_exec('systemctl is-enabled forwarding-review.timer 2>/dev/null')) ?: 'not installed';
echo json_encode($d);
