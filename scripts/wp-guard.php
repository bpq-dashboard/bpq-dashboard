<?php
/**
 * scripts/wp-guard.php — White Pages guard (v1.6.2-p6). Run every 15 minutes
 * by wp-guard.timer, as the web user. When wp_guard.enabled is on it makes the
 * safe White Pages corrections through BPQ's own editor (includes/wp-guard.php);
 * when off it only keeps a preview of what it would do, shown on Admin >
 * White Pages Check.
 *
 *   php wp-guard.php            what the timer runs
 *   php wp-guard.php --preview  list what it would change; changes nothing
 *   php wp-guard.php --apply    apply once even while the guard is switched off
 */
if (php_sapi_name() !== 'cli') { http_response_code(403); exit; }
require_once dirname(__DIR__) . '/includes/wp-guard.php';
$args = array_slice($argv, 1);
$S = wpg_settings();
if (in_array('--preview', $args, true)) {
    $p = wpg_plan($S);
    if (!$p['ok']) { fwrite(STDERR, $p['error'] . "\n"); exit(1); }
    echo "White Pages guard is " . ($S['enabled'] ? 'ON' : 'off (preview only)') . "; {$p['total']} records\n";
    echo count($p['actions']) . " change(s) it would make" . (count($p['actions']) > $S['max'] ? " ({$S['max']} a run)" : '') . ":\n";
    foreach ($p['actions'] as [$k, $c, $w, $to, $why, $pend]) printf("  %-6s %-10s %s%s%s\n", $k, $c, $why, $to !== '' ? " -> $to" : ($k === 'qth' ? ' -> cleared' : ''), $pend ? '  [going out tonight]' : '');
    echo count($p['left']) . " record(s) with problems it leaves for you (Admin > White Pages Check)\n";
    exit(0);
}
$apply = $S['enabled'] || in_array('--apply', $args, true);
$r = wpg_run($apply);
if (!$r['ok']) { fwrite(STDERR, 'WP guard: ' . $r['error'] . "\n"); exit(1); }
if ($apply) {
    echo "WP guard: {$r['done']} change(s) made, {$r['failed']} failed, {$r['left']} record(s) left for the sysop\n";
    foreach ($r['results'] as [$k, $c, $ok, $err]) echo "  $k $c " . ($ok ? 'ok' : "FAILED: $err") . "\n";
} else {
    echo "WP guard off: {$r['planned']} change(s) it would make (preview kept for Admin > White Pages Check)\n";
}
