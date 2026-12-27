<?php
/**
 * Partner link health from the BBS logs (v1.6.1-p50, asked by K1AJD).
 *
 * Every forwarding session with a partner, by kind:
 *   rf   = "Incoming Connect from CALL on Port n Freq f Mode m" (they called you over the air)
 *   net  = "Incoming Connect from CALL" with no port (internet: telnet, AXIP, NET/ROM)
 *   out  = "Connecting to BBS CALL" (you called them; RF or internet by its connect script)
 * A session "got through" when the partner's BBS answered with its SID
 * ("<CALL [BPQ-…]"): the two BBSes talked, whether or not mail was waiting.
 * One that never did connected at the radio or node but carried nothing.
 * Read-only: LinBPQ's log_YYMMDD_BBS.txt, as the Log Viewer reads them.
 */
declare(strict_types=1);

function lh_report(array $partners, string $logDir, int $days): array {
    $days = max(1, min(30, $days));
    $P = [];
    foreach ($partners as $n => $r) $P[strtoupper((string)$n)] = (int)(((array)$r)['Enabled'] ?? 1);
    $today = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $dayKeys = []; $files = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $d = $today->modify("-$i day");
        $dayKeys[] = $d->format('ymd');
        $f = rtrim($logDir, '/') . '/log_' . $d->format('ymd') . '_BBS.txt';
        if (is_file($f) && is_readable($f)) $files[] = $f;
    }
    if (!$files) return ['ok' => false, 'error' => "No readable BBS logs (log_YYMMDD_BBS.txt) for the last $days days in $logDir."];

    $blank = fn() => ['rf' => [0, 0], 'net' => [0, 0], 'out' => [0, 0]];
    $S = [];          // call => ['kinds' => blank, 'days' => [ymd => [ok, total]], 'last_ok' => '', 'last_try' => '', 'freqs' => []]
    $open = [];       // call => ['kind', 'ok', 'day', 'time', 'freq']
    $close = function (string $c) use (&$open, &$S) {
        if (!isset($open[$c])) return;
        $o = $open[$c]; unset($open[$c]);
        $s = &$S[$c];
        $s['kinds'][$o['kind']][1]++;
        $s['days'][$o['day']] ??= [0, 0];
        $s['days'][$o['day']][1]++;
        $s['kd'][$o['kind']][$o['day']] ??= [0, 0];
        $s['kd'][$o['kind']][$o['day']][1]++;
        if ($o['ok']) $s['kd'][$o['kind']][$o['day']][0]++;
        $s['last_try'] = $o['day'] . ' ' . $o['time'];
        if ($o['ok']) {
            $s['kinds'][$o['kind']][0]++; $s['days'][$o['day']][0]++;
            $s['last_ok'] = $o['day'] . ' ' . $o['time'];
        } elseif ($o['kind'] === 'rf' && $o['freq']) {
            $s['bad_freqs'][$o['freq']] = ($s['bad_freqs'][$o['freq']] ?? 0) + 1;
        }
        unset($s);
    };
    foreach ($files as $fn) {
        $fh = @fopen($fn, 'r');
        if (!$fh) continue;
        while (($line = fgets($fh)) !== false) {
            if (!preg_match('/^(\d{6})\s+(\d{2}:\d{2}:\d{2})\s+([<>|?])(\S+)\s+(.*?)\s*$/', rtrim($line, "\r\n"), $m)) continue;
            [, $day, $tm, $d, $who, $rest] = $m;
            $c = strtoupper(explode('-', $who)[0]);
            if (!isset($P[$c])) continue;
            $S[$c] ??= ['kinds' => $blank(), 'days' => [], 'kd' => [], 'last_ok' => '', 'last_try' => '', 'bad_freqs' => []];
            if ($d === '|') {
                if (preg_match('/^Incoming Connect from \S+(?: on Port \d+ Freq (\d+))?/i', $rest, $x)) {
                    $close($c);
                    $open[$c] = ['kind' => stripos($rest, ' on Port ') !== false ? 'rf' : 'net', 'ok' => false, 'day' => $day, 'time' => $tm,
                                 'freq' => isset($x[1]) && (int)$x[1] > 0 ? (int)$x[1] : 0];
                } elseif (preg_match('/^Connecting to BBS /i', $rest)) {
                    $close($c);
                    $open[$c] = ['kind' => 'out', 'ok' => false, 'day' => $day, 'time' => $tm, 'freq' => 0];
                } elseif (preg_match('/ Disconnected$/i', $rest)) {
                    $close($c);
                }
            } elseif ($d === '<' && isset($open[$c]) && str_starts_with($rest, '[')) {
                $open[$c]['ok'] = true;
            }
        }
        fclose($fh);
    }
    foreach (array_keys($open) as $c) $close($c);

    $rows = [];
    foreach ($P as $c => $en) {
        $s = $S[$c] ?? ['kinds' => $blank(), 'days' => [], 'kd' => [], 'last_ok' => '', 'last_try' => '', 'bad_freqs' => []];
        $tot = array_sum(array_map(fn($k) => $k[1], $s['kinds']));
        $ok  = array_sum(array_map(fn($k) => $k[0], $s['kinds']));
        $flags = [];
        [$rfOk, $rfN] = $s['kinds']['rf'];
        [$oOk, $oN] = $s['kinds']['out'];
        [$nOk, $nN] = $s['kinds']['net'];
        // the last two days on their own: a link that has just started failing
        $recent = array_slice($dayKeys, -2);
        $rec = fn(string $k) => array_reduce($recent, fn($a, $d) => [$a[0] + ($s['kd'][$k][$d][0] ?? 0), $a[1] + ($s['kd'][$k][$d][1] ?? 0)], [0, 0]);
        [$rrOk, $rrN] = $rec('rf');
        [$roOk, $roN] = $rec('out');
        if ($rfN >= 2 && $rfOk < $rfN / 2) $flags[] = ['bad', 'RF link one-way', "Their radio reached yours $rfN times, but only $rfOk carried anything: the modems connect, data does not get through."];
        elseif ($rrN >= 2 && $rrOk === 0) $flags[] = ['bad', 'RF link one-way', "In the last two days their radio reached yours $rrN times and none carried anything (earlier days worked): the path or a station has changed."];
        if ($oN >= 3 && $oOk < $oN / 2) $flags[] = ['bad', 'your calls failing', "You called $oN times and $oOk got through. Check the connect script (Forwarding Check) and the band at those hours."];
        elseif ($roN >= 3 && $roOk === 0) $flags[] = ['bad', 'your calls failing', "Your last $roN calls, in the last two days, all failed (earlier ones worked). Check the connect script (Forwarding Check) and the band at those hours."];
        if ($nN >= 3 && $nOk < $nN / 2) $flags[] = ['warn', 'internet link failing', "$nN internet sessions, $nOk got through."];
        if ($en && $tot === 0) $flags[] = ['warn', 'no sessions', "No session with this partner in $days days."];
        if (!$en) $flags[] = ['info', 'off', 'Switched off in linmail.cfg.'];
        arsort($s['bad_freqs']);
        $daysOut = [];
        foreach ($dayKeys as $k) $daysOut[] = ['day' => $k, 'ok' => $s['days'][$k][0] ?? 0, 'total' => $s['days'][$k][1] ?? 0];
        $rows[] = ['partner' => $c, 'enabled' => (bool)$en, 'sessions' => $tot, 'ok' => $ok,
                   'rf' => $s['kinds']['rf'], 'net' => $s['kinds']['net'], 'out' => $s['kinds']['out'],
                   'last_ok' => $s['last_ok'], 'last_try' => $s['last_try'], 'days' => $daysOut, 'flags' => $flags,
                   'bad_freq' => $s['bad_freqs'] ? array_key_first($s['bad_freqs']) : null];
    }
    $rank = fn($r) => array_reduce($r['flags'], fn($a, $f) => min($a, ['bad' => 0, 'warn' => 1, 'info' => 2][$f[0]]), 3);
    usort($rows, fn($a, $b) => [$rank($a), -$a['sessions'], $a['partner']] <=> [$rank($b), -$b['sessions'], $b['partner']]);
    return ['ok' => true, 'days' => $days, 'files' => count($files), 'day_keys' => $dayKeys, 'rows' => $rows];
}
