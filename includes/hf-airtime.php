<?php
/**
 * HF airtime from rf_connections (v1.6.1-p50, asked by K1AJD after his
 * forwarding-efficiency review): weekly totals and, for a recent window,
 * who used the airtime. HF = every modem except VHF packet, and no session
 * logged on a 2 m / 70 cm band.
 *
 * Idle = sessions that moved no data at all (tx_bytes + rx_bytes = 0): a
 * connect that never got going, or a link that came up and carried nothing.
 */
declare(strict_types=1);

const HFA_WHERE = "modem <> 'vhf' AND (band IS NULL OR band NOT IN ('2m','1.25m','70cm','23cm'))";

/** Weekly buckets counted back from today (UTC): 0 = the last 7 days. */
function hfa_weekly(PDO $pdo, int $weeks): array {
    $weeks = max(2, min(26, $weeks));
    $st = $pdo->prepare("SELECT FLOOR(DATEDIFF(UTC_DATE(), DATE(session_start)) / 7) AS wk,
            MIN(DATE(session_start)) AS first_day, COUNT(*) AS sessions,
            COALESCE(SUM(duration_sec), 0) AS secs,
            COALESCE(SUM(IF(direction = 'outgoing', duration_sec, 0)), 0) AS out_secs,
            COALESCE(SUM(IF(COALESCE(tx_bytes,0) + COALESCE(rx_bytes,0) = 0, duration_sec, 0)), 0) AS idle_secs,
            SUM(COALESCE(tx_bytes,0) + COALESCE(rx_bytes,0)) AS bytes
        FROM rf_connections
        WHERE " . HFA_WHERE . " AND session_start >= UTC_DATE() - INTERVAL ? DAY
        GROUP BY wk ORDER BY wk");
    $st->execute([$weeks * 7 - 1]);
    $by = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $by[(int)$r['wk']] = $r;
    $out = [];
    $today = new DateTimeImmutable('today', new DateTimeZone('UTC'));
    for ($w = $weeks - 1; $w >= 0; $w--) {
        $r = $by[$w] ?? ['sessions' => 0, 'secs' => 0, 'out_secs' => 0, 'idle_secs' => 0, 'bytes' => 0];
        $from = $today->modify('-' . ($w * 7 + 6) . ' days');
        $secs = (int)$r['secs'];
        $out[] = ['weeks_ago' => $w, 'from' => $from->format('Y-m-d'), 'to' => $today->modify('-' . ($w * 7) . ' days')->format('Y-m-d'),
                  'sessions' => (int)$r['sessions'], 'hours' => round($secs / 3600, 1),
                  'my_calls_hours' => round((int)$r['out_secs'] / 3600, 1), 'idle_minutes' => (int)round((int)$r['idle_secs'] / 60),
                  'kb' => (int)round((int)$r['bytes'] / 1024), 'bytes_per_s' => $secs ? round((int)$r['bytes'] / $secs, 1) : 0];
    }
    return $out;
}

/** Who used the airtime in the last $days days, by station and direction. */
function hfa_by_station(PDO $pdo, int $days, array $partners): array {
    $days = max(1, min(90, $days));
    $st = $pdo->prepare("SELECT base_call, direction, COUNT(*) AS sessions,
            COALESCE(SUM(duration_sec), 0) AS secs,
            COALESCE(SUM(IF(COALESCE(tx_bytes,0) + COALESCE(rx_bytes,0) = 0, duration_sec, 0)), 0) AS idle_secs,
            SUM(COALESCE(tx_bytes,0) + COALESCE(rx_bytes,0)) AS bytes,
            MAX(session_start) AS last_seen
        FROM rf_connections
        WHERE " . HFA_WHERE . " AND session_start >= UTC_TIMESTAMP() - INTERVAL ? DAY
        GROUP BY base_call, direction ORDER BY secs DESC");
    $st->execute([$days]);
    $P = array_flip(array_map('strtoupper', $partners));
    $rows = []; $total = 0;
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $secs = (int)$r['secs']; $total += $secs;
        $idle = (int)$r['idle_secs'];
        $call = strtoupper((string)$r['base_call']);
        $flags = [];
        if ($secs >= 600 && $idle >= $secs * 0.5) $flags[] = 'mostly idle';
        if ($r['direction'] === 'incoming' && $P && !isset($P[$call]) && $secs >= 1800) $flags[] = 'not a forwarding partner';
        if ($r['direction'] === 'outgoing' && (int)$r['sessions'] >= $days * 3) $flags[] = 'called often';
        $rows[] = ['call' => $call, 'direction' => (string)$r['direction'], 'sessions' => (int)$r['sessions'],
                   'minutes' => (int)round($secs / 60), 'idle_minutes' => (int)round($idle / 60),
                   'kb' => round((int)$r['bytes'] / 1024, 1), 'last' => (string)$r['last_seen'],
                   'partner' => isset($P[$call]), 'flags' => $flags];
    }
    foreach ($rows as &$x) $x['share'] = $total ? round($x['minutes'] * 60 / $total * 100) : 0;
    unset($x);
    return ['days' => $days, 'total_minutes' => (int)round($total / 60), 'rows' => $rows];
}
