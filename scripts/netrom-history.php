<?php
/**
 * scripts/netrom-history.php — NET/ROM history for Admin > NET/ROM (v1.6.2-p3)
 *
 * Run every 10 minutes by netrom-history.timer (as the web user). One short
 * telnet login to the node (ROUTES + NODES, the bbs login in config.php),
 * then cache/netrom/history.json gets:
 *   samples  every run: each neighbour linked or not, quality, destinations
 *            through it, and the number of destinations (7 days kept)
 *   events   neighbour linked / unlinked / new / gone from ROUTES, quality
 *            changes, destinations new or gone, node not answering (7 days)
 *   seen     every destination: alias, first and last seen (30 days)
 * Read-only on the node: it changes nothing in LinBPQ.
 *
 *   php netrom-history.php            what the timer runs
 *   php netrom-history.php --show     print the latest sample and events, store nothing new
 */
if (php_sapi_name() !== 'cli') { http_response_code(403); exit; }
$ROOT = dirname(__DIR__);
require_once $ROOT . '/includes/netrom.php';

$SHOW = in_array('--show', array_slice($argv, 1), true);
$F = nr_cache_dir() . '/history.json';
$H = nr_history();
$now = time();

if ($SHOW) {
    $last = end($H['samples']) ?: null;
    if (!$last) { echo "No samples yet.\n"; exit(0); }
    echo 'Last sample ' . gmdate('Y-m-d H:i', $last['t']) . " UTC: " . count($last['r'] ?? []) . ' neighbours, '
       . count(array_filter($last['r'] ?? [], fn($x) => $x[0])) . ' linked, ' . ($last['n'] ?? 0) . " destinations\n";
    foreach (array_slice($H['events'], -15) as $e) echo '  ' . gmdate('M j H:i', $e['t']) . "  {$e['k']}  {$e['c']}  " . ($e['d'] ?? '') . "\n";
    exit(0);
}

$snap = nr_snapshot(60);
$prev = end($H['samples']) ?: null;
$ev = function (string $k, string $c, string $d = '') use (&$H, $now) { $H['events'][] = ['t' => $now, 'k' => $k, 'c' => $c, 'd' => $d]; };

if (!empty($snap['error']) && (empty($snap['ts']) || $now - (int)$snap['ts'] > 300)) {
    // no fresh answer: note it once, keep no sample (the page shows a gap)
    if (!$prev || empty($prev['err'])) $ev('node_error', '', (string)$snap['error']);
    $H['samples'][] = ['t' => $now, 'err' => 1];
    echo 'Node not answering: ' . $snap['error'] . "\n";
} else {
    $r = [];
    foreach ((array)$snap['routes'] as $c => $x) $r[$c] = [$x['linked'] ? 1 : 0, (int)$x['qual'], (int)$x['count'], (int)$x['port'], $x['locked'] ? 1 : 0];
    $nodes = (array)$snap['nodes'];
    $s = ['t' => $now, 'n' => count($nodes), 'r' => $r];

    // events against the last good sample
    $pg = null;
    for ($i = count($H['samples']) - 1; $i >= 0; $i--) if (empty($H['samples'][$i]['err'])) { $pg = $H['samples'][$i]; break; }
    if ($prev && !empty($prev['err'])) $ev('node_ok', '', 'answering again');
    if ($pg) {
        $pr = (array)$pg['r'];
        foreach ($r as $c => $x) {
            if (!isset($pr[$c]))            $ev('nb_new', $c, 'new neighbour in ROUTES (quality ' . $x[1] . ')');
            elseif ($x[0] && !$pr[$c][0])   $ev('nb_up', $c, 'linked');
            elseif (!$x[0] && $pr[$c][0])   $ev('nb_down', $c, 'no longer linked');
            if (isset($pr[$c]) && abs($x[1] - $pr[$c][1]) >= 10) $ev('nb_qual', $c, 'quality ' . $pr[$c][1] . ' → ' . $x[1]);
        }
        foreach ($pr as $c => $x) if (!isset($r[$c])) $ev('nb_gone', $c, 'gone from ROUTES');
    }
    // destinations
    $seen = (array)($H['seen'] ?? []);
    $first = !$seen;
    foreach ($nodes as $c => $a) {
        if (!isset($seen[$c])) { $seen[$c] = ['a' => $a, 'f' => $now, 'l' => $now]; if (!$first) $ev('dest_new', $c, $a); }
        else { $seen[$c]['l'] = $now; $seen[$c]['a'] = $a; if (!empty($seen[$c]['g'])) { unset($seen[$c]['g']); $ev('dest_back', $c, $a); } }
    }
    foreach ($seen as $c => &$x) {
        if (!isset($nodes[$c]) && empty($x['g']) && $pg) { $x['g'] = $now; $ev('dest_gone', $c, $x['a']); }
    }
    unset($x);
    $H['seen'] = array_filter($seen, fn($x) => $now - (int)$x['l'] < 30 * 86400);
    ksort($H['seen']);
    $H['samples'][] = $s;
    echo count($r) . ' neighbours (' . count(array_filter($r, fn($x) => $x[0])) . ' linked), ' . count($nodes) . " destinations\n";
}

$cut = $now - 7 * 86400;
$H['samples'] = array_values(array_filter($H['samples'], fn($x) => $x['t'] >= $cut));
$H['events']  = array_slice(array_values(array_filter($H['events'], fn($x) => $x['t'] >= $cut)), -3000);
$H['ts'] = $now;
$tmp = $F . '.tmp';
if (@file_put_contents($tmp, json_encode($H)) !== false) @rename($tmp, $F);
