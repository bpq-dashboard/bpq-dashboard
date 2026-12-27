<?php
/**
 * Bulletin rejects (v1.6.1-p47, asked by K1AJD): which forwarding partners
 * reject (already have) what this BBS offers them, and which routing box sends
 * each rejected address. The same logic as scripts/bulletin-rejects.py.
 *
 * Read-only. Reads LinBPQ's BBS logs (log_YYMMDD_BBS.txt, readable by the web
 * server, as for the Log Viewer) and the partners' routing lists from the daily
 * Forwarding Review (data/forwarding-review.json), never linmail.cfg itself.
 */
declare(strict_types=1);

const BR_EMERGENCY = ['SITREP', 'TPRFN', 'TTP', 'ARES', 'RACES', 'EMCOMM', 'ICS', 'NTS', 'SHARES', 'SKYWARN'];

/** "A|B | C" -> ['A','B','C'] */
function br_list(string $v): array {
    return array_values(array_filter(array_map(fn($x) => strtoupper(trim($x)), preg_split('/[|,\s]+/', $v) ?: []), 'strlen'));
}

/** Which box sends a TO@AT bulletin to a partner. */
function br_why(string $dest, array $r): string {
    [$to, $at] = array_pad(explode('@', $dest, 2), 2, '');
    $atParts = $at === '' ? [] : explode('.', $at);
    $at0 = $atParts[0] ?? '';
    if (in_array($to, br_list((string)($r['TOCalls'] ?? '')), true)) return "TO box: $to";
    $ats = br_list((string)($r['ATCalls'] ?? ''));
    if (in_array($at0, $ats, true) || in_array($at, $ats, true)) return "AT box: $at0";
    $hr = br_list((string)($r['HRoutes'] ?? ''));
    if ($hr) {
        $hit = array_values(array_filter($hr, fn($h) => $h === 'WW' || in_array($h, $atParts, true)));
        return 'Flood HR box: ' . implode('/', $hit ?: $hr);
    }
    return 'personal HR or alias';
}

/**
 * @param array  $routes   name => [TOCalls, ATCalls, HRoutes, HRoutesP, Enabled] (strings)
 * @param string $partner  '' = all partners
 * @param bool   $incoming false: what partners reject from this BBS; true: what this BBS rejects from them
 */
function br_report(array $routes, string $logDir, int $days, string $partner = '', bool $incoming = false): array {
    $days = max(1, min(60, $days));
    $R = [];
    foreach ($routes as $n => $r) $R[strtoupper((string)$n)] = (array)$r;
    $want = $partner === '' ? '' : strtoupper(explode('-', trim($partner))[0]);
    if ($want !== '' && !preg_match('/^[A-Z0-9]{1,12}$/', $want)) return ['ok' => false, 'error' => 'Not a callsign: ' . $partner];

    $files = [];
    $today = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    for ($i = $days - 1; $i >= 0; $i--) {
        $f = rtrim($logDir, '/') . '/log_' . $today->modify("-$i day")->format('ymd') . '_BBS.txt';
        if (is_file($f) && is_readable($f)) $files[] = $f;
    }
    if (!$files) return ['ok' => false, 'error' => "No readable BBS logs (log_YYMMDD_BBS.txt) for the last $days days in $logDir."];

    [$offerDir, $answerDir] = $incoming ? ['<', '>'] : ['>', '<'];
    $pending = [];
    $S = [];
    foreach ($files as $fn) {
        $fh = @fopen($fn, 'r');
        if (!$fh) continue;
        while (($line = fgets($fh)) !== false) {
            if (!preg_match('/^(\d{6})\s+(\d{2}:\d{2}:\d{2})\s+([<>|?])(\S+)\s+(.*?)\s*$/', rtrim($line, "\r\n"), $m)) continue;
            [, $day, $tm, $d, $who, $rest] = $m;
            $p = strtoupper(explode('-', $who)[0]);
            if (!isset($R[$p]) || ($want !== '' && $p !== $want)) continue;
            if ($d === $offerDir) {
                if (preg_match('/^FC\s+[EC]M\s+(\S+)\s+\d+\s+\d+\s+(\S+)\s+(\S+)\s+(\S+)\s+[BPT]\b/i', $rest, $f)) {
                    $pending[$p][] = [$f[1], strtoupper($f[2]), strtoupper($f[4] . '@' . $f[3])]; continue;
                }
                if (preg_match('/^F[AB]\s+[BPT]\s+(\S+)\s+(\S+)\s+(\S+)\s+(\S+)\s+\d+/i', $rest, $f)) {
                    $pending[$p][] = [$f[4], strtoupper($f[1]), strtoupper($f[3] . '@' . $f[2])]; continue;
                }
            }
            if ($d === $answerDir && !empty($pending[$p]) && preg_match('/^FS\s+(\S+)/i', $rest, $f)) {
                $codes = array_values(array_filter(str_split($f[1]), fn($c) => !ctype_digit($c)));
                $S[$p] ??= ['off' => 0, 'rej' => 0, 'by' => [], 'rows' => []];
                foreach ($pending[$p] as $k => [$bid, $frm, $dest]) {
                    if (!isset($codes[$k])) break;
                    $S[$p]['off']++;
                    if (in_array(strtoupper($codes[$k]), ['-', 'N', 'R'], true)) {
                        $S[$p]['rej']++;
                        $key = $dest . '|' . $frm;
                        $S[$p]['by'][$key] = ($S[$p]['by'][$key] ?? 0) + 1;
                        if (count($S[$p]['rows']) < 2000) $S[$p]['rows'][] = [$day, $tm, $bid, $dest, $frm];
                    }
                }
                $pending[$p] = [];
            }
        }
        fclose($fh);
    }

    $rows = [];
    foreach ($R as $p => $r) {
        if ($want !== '' && $p !== $want) continue;
        $s = $S[$p] ?? ['off' => 0, 'rej' => 0, 'by' => [], 'rows' => []];
        $rate = $s['off'] ? 100 * $s['rej'] / $s['off'] : 0;
        $verdict = !$s['off'] ? 'none' : (($s['off'] >= 50 && $rate >= 90) ? 'trim' : (($s['off'] >= 20 && $rate >= 60) ? 'review' : 'keep'));
        arsort($s['by']);
        $top = []; $boxes = []; $emerg = []; $trim = [];
        foreach ($s['by'] as $key => $n) {
            [$dest, $frm] = explode('|', $key, 2);
            $w = br_why($dest, $r);
            $boxes[$w] = ($boxes[$w] ?? 0) + $n;
            if (count($top) < 12) $top[] = ['dest' => $dest, 'from' => $frm, 'n' => $n, 'box' => $w];
            $to = explode('@', $dest)[0];
            if (in_array($to, BR_EMERGENCY, true)) $emerg[$to] = true;
            else $trim[$w] = ($trim[$w] ?? 0) + $n;   // what to remove: not the emergency/net traffic
        }
        arsort($boxes); arsort($trim);
        $rows[] = ['partner' => $p, 'enabled' => (int)($r['Enabled'] ?? 1) !== 0, 'offered' => $s['off'], 'rejected' => $s['rej'],
                   'rate' => round($rate), 'verdict' => $verdict, 'top' => $top, 'boxes' => $boxes, 'trim' => $trim,
                   'emergency' => array_keys($emerg), 'list' => $s['rows'],
                   'flood' => (string)($r['HRoutes'] ?? '')];
    }
    usort($rows, fn($a, $b) => [$b['offered'], $a['partner']] <=> [$a['offered'], $b['partner']]);

    $wwWarn = false;
    if (!$incoming && $want === '') {
        $ww = array_filter($rows, fn($x) => $x['enabled'] && in_array('WW', br_list($x['flood']), true));
        $wwWarn = $ww && !array_filter($ww, fn($x) => !in_array($x['verdict'], ['trim', 'review'], true));
    }
    return ['ok' => true, 'days' => $days, 'files' => count($files), 'incoming' => $incoming, 'partner' => $want,
            'rows' => $rows, 'ww_warning' => $wwWarn];
}
