<?php
/**
 * bpq-nodes-api.php - Live BPQ NetROM nodes and routes (Telnet page side list)
 * BPQ Dashboard v1.6.3
 *
 * 1.6.2-p3: the telnet login and the NODES / ROUTES parsing moved to
 * includes/netrom.php, shared with Admin > NET/ROM and the netrom-history
 * timer. Answers come from cache/netrom/latest.json when it is under two
 * minutes old, so the Telnet page (every 30 s) no longer logs in to the node
 * each time. Output unchanged: {nodes:[{alias,call,active,qual,node_count}],
 * routes:[{call,qual,node_count}] (linked neighbours only), ts}.
 */

header('Content-Type: application/json');
header('Cache-Control: no-cache');

require_once __DIR__ . '/includes/netrom.php';

$snap = nr_snapshot(120);
if (empty($snap['routes']) && empty($snap['nodes']) && !empty($snap['error'])) {
    http_response_code(503);
    echo json_encode(['error' => $snap['error']]);
    exit;
}

$routes = [];
foreach ((array)($snap['routes'] ?? []) as $r) {
    if (!empty($r['linked'])) $routes[] = ['call' => $r['call'], 'qual' => $r['qual'], 'node_count' => $r['count']];
}
$linked = array_column($routes, null, 'call');
$nodes = [];
foreach ((array)($snap['nodes'] ?? []) as $call => $alias) {
    $r = $linked[$call] ?? null;
    $nodes[] = ['alias' => $alias, 'call' => $call, 'active' => (bool)$r,
                'qual' => $r ? $r['qual'] : 0, 'node_count' => $r ? $r['node_count'] : 0];
}

echo json_encode(['nodes' => $nodes, 'routes' => $routes, 'ts' => (int)($snap['ts'] ?? time())], JSON_PRETTY_PRINT);
