<?php
/**
 * Forwarding Config Check (v1.6.1-p42, asked by K1AJD).
 *
 * Read-only checks of the BBS forwarding set-up, from the copy of linmail.cfg's
 * routing lists the daily Forwarding Review saves in data/forwarding-review.json
 * (routes, radio, bbs; it runs as root, so the web server never reads linmail.cfg
 * and never sees BBSUsers or passwords). Used by admin/forwarding-check.php and
 * System Audit's "forwarding-config" finding.
 *
 * Checks (level · what):
 *   error  a routing list with an empty part or spaces around a part ("CT.USA.NOAM |")
 *   error  "@" in TO or AT calls ("@KA3VSP": BPQ wants the plain name)
 *   error  a connect-script frequency outside the FCC 97.221(b) automatic-control
 *          segments (dial + 1.5 kHz, 500 Hz wide; 50 MHz and up has no limit)
 *   warn   the same personal route (HRoutesP) on two enabled partners
 *   warn   a switched-off partner that still holds routes
 *   warn   Request Reverse off and no connect from the partner in 30 days
 *   info   the catch-all partners (USA.NOAM, CAN.NOAM, NOAM, WW ...)
 *   info   Request Reverse on with a poll interval under an hour
 */
declare(strict_types=1);

const FC_SEGMENTS = [[3.585, 3.600], [7.100, 7.105], [10.140, 10.150], [14.0950, 14.0995], [14.1005, 14.112],
                     [18.105, 18.110], [21.090, 21.100], [24.925, 24.930], [28.120, 28.189]];
const FC_CATCHALL = ['USA.NOAM', 'CAN.NOAM', 'NOAM', 'USA', 'WW', 'WWW', 'EURO', 'EU', 'SOAM'];

/** true / false for an HF dial frequency in MHz; null when it can't be judged. */
function fc_in_segment(float $dial): ?bool {
    if ($dial <= 0) return null;
    if ($dial >= 50) return true;
    $c = $dial + 0.0015;
    foreach (FC_SEGMENTS as [$a, $b]) {
        if ($c - 0.00025 >= $a - 1e-9 && $c + 0.00025 <= $b + 1e-9) return true;
    }
    return false;
}

function fc_load(): array {
    $f = dirname(__DIR__) . '/data/forwarding-review.json';
    $j = @json_decode((string)@file_get_contents($f), true);
    if (!is_array($j)) {
        return ['ok' => false, 'error' => 'No Forwarding Review yet (data/forwarding-review.json). It runs daily at 04:20, or: sudo python3 '
            . dirname(__DIR__) . '/scripts/forwarding-review.py'];
    }
    if (!isset($j['routes']) || !is_array($j['routes'])) {
        return ['ok' => false, 'error' => 'The Forwarding Review is from before patch 1.6.1-p37; run it again: sudo python3 '
            . dirname(__DIR__) . '/scripts/forwarding-review.py'];
    }
    $rows30 = [];
    foreach ((array)($j['windows']['30']['rows'] ?? $j['windows']['7']['rows'] ?? []) as $r) {
        if (is_array($r) && isset($r['name'])) $rows30[strtoupper((string)$r['name'])] = $r;
    }
    return ['ok' => true, 'generated_at' => (string)($j['generated_at'] ?? ''), 'routes' => $j['routes'],
            'radio' => (array)($j['radio'] ?? []), 'bbs' => (array)($j['bbs'] ?? []), 'has_bbs' => isset($j['bbs']),
            'times' => (array)($j['times'] ?? []),   // p50
            'rows' => $rows30, 'linmail_changed' => $j['linmail_changed'] ?? null, 'station' => (array)($j['station'] ?? [])];
}

/**
 * p50: a connect script's TIMES windows ("0000-1219", end minute included,
 * may cross midnight) on a 24-hour day: the minutes no window covers (gaps:
 * BPQ starts a session then, finds no line for the time and ends it at once,
 * so no mail moves) and minutes more than one covers (overlaps).
 * Returns ['gaps' => [[from, to], ...], 'overlaps' => [[from, to], ...], 'cover' => [[from, to, i], ...]] in minutes.
 */
function fc_time_cover(array $wins): array {
    $n = array_fill(0, 1440, 0);
    $cover = [];
    foreach (array_values($wins) as $i => $w) {
        if (!preg_match('/^(\d{2})(\d{2})-(\d{2})(\d{2})$/', (string)$w, $m)) continue;
        $a = min(1439, (int)$m[1] * 60 + (int)$m[2]); $b = min(1439, (int)$m[3] * 60 + (int)$m[4]);
        $segs = $a <= $b ? [[$a, $b]] : [[$a, 1439], [0, $b]];
        foreach ($segs as [$x, $y]) { for ($t = $x; $t <= $y; $t++) $n[$t]++; $cover[] = [$x, $y, $i]; }
    }
    $runs = function (callable $f) use ($n) {
        $out = []; $start = null;
        for ($t = 0; $t <= 1440; $t++) {
            $on = $t < 1440 && $f($n[$t]);
            if ($on && $start === null) $start = $t;
            if (!$on && $start !== null) { $out[] = [$start, $t - 1]; $start = null; }
        }
        return $out;
    };
    return ['gaps' => $runs(fn($c) => $c === 0), 'overlaps' => $runs(fn($c) => $c > 1), 'cover' => $cover];
}

/** 615 -> "1015" */
function fc_hhmm(int $min): string { return sprintf('%02d%02d', intdiv($min, 60), $min % 60); }

/** Parts of a routing list, raw (spaces kept) so stray ones can be reported. */
function fc_parts(string $v): array {
    return $v === '' ? [] : explode('|', $v);
}

function fc_check(?array $d = null): array {
    $d = $d ?? fc_load();
    if (!$d['ok']) return $d + ['findings' => [], 'counts' => ['error' => 0, 'warn' => 0, 'info' => 0]];
    $F = [];
    $add = function (string $lvl, string $partner, string $what, string $fix = '') use (&$F) {
        $F[] = ['level' => $lvl, 'partner' => $partner, 'what' => $what, 'fix' => $fix];
    };
    $owners = [];   // HRoutesP route => [enabled partners]
    foreach ($d['routes'] as $name => $r) {
        $name = (string)$name;
        $en = (int)($r['Enabled'] ?? 1) !== 0;
        $hasRoutes = false;
        foreach (['TOCalls' => 'TO calls', 'ATCalls' => 'AT calls', 'HRoutes' => 'HRoutes (bulletins)', 'HRoutesP' => 'HRoutes P (personal)'] as $k => $label) {
            $v = (string)($r[$k] ?? '');
            $parts = fc_parts($v);
            $bad = []; $empty = false;
            foreach ($parts as $p) {
                if (trim($p) === '') { $empty = true; continue; }
                if ($p !== trim($p) || preg_match('/\s/', trim($p))) $bad[] = '"' . $p . '"';
                $t = strtoupper(trim($p));
                if (($k === 'ATCalls' || $k === 'TOCalls') && str_contains($t, '@')) {
                    $add('error', $name, "$label has \"$t\": BPQ wants the plain name, without @.", "Change it to " . ltrim($t, '@') . " in Mail Mgmt → Forwarding → $name.");
                }
                if ($k === 'HRoutesP' && $en) $owners[$t][] = $name;
                if ($k !== 'TOCalls' || $t !== $name) $hasRoutes = true;
            }
            if ($bad) $add('error', $name, "$label: spaces around " . implode(', ', $bad) . '. BPQ may treat the route with a space as a different one, so mail for it is not matched.',
                'Remove the spaces in Mail Mgmt → Forwarding → ' . $name . ' (the web box hides them), or edit linmail.cfg with LinBPQ stopped.');
            if ($empty && count($parts) > 1) $add('error', $name, "$label has an empty part (\"||\" or a \"|\" at the end).", 'Remove the extra | in Mail Mgmt → Forwarding → ' . $name . '.');
        }
        if (!$en && $hasRoutes) {
            $add('warn', $name, 'Switched off (Enabled = 0) but still holds routes. Mail matched to it waits here instead of going another way.',
                'Move its routes to another partner, or clear them, in Mail Mgmt → Forwarding → ' . $name . '.');
        }
        foreach ((array)($d['radio'][$name] ?? []) as $w) {
            foreach ((array)($w['freqs'] ?? []) as $f) {
                if (fc_in_segment((float)$f) === false) {
                    $add('error', $name, sprintf('Connect script (%s) uses %.4f MHz, outside the FCC §97.221(b) automatic-control segments. Unattended BBS-to-BBS forwarding there is not allowed (97.221(c) covers only replies to a manually controlled station, 500 Hz max).', $w['times'] ?: 'all day', $f),
                        'Use a channel inside the segment, e.g. TPRFN 7.103200 (40 m) or 3.596000 (80 m), in the RADIO line of ' . $name . "'s connect script.");
                }
            }
        }
        // p50: TIMES windows that leave part of the day uncovered
        $tw = (array)($d['times'][strtoupper($name)] ?? []);
        if ($en && $tw) {
            $tc = fc_time_cover($tw);
            if ($tc['gaps']) {
                $g = implode(', ', array_map(fn($r) => fc_hhmm($r[0]) . '-' . fc_hhmm($r[1]), $tc['gaps']));
                $mins = array_sum(array_map(fn($r) => $r[1] - $r[0] + 1, $tc['gaps']));
                $add('warn', $name, "Connect script has no TIMES block for $g UTC (" . round($mins / 60, 1) . ' h a day). A forward due then starts, finds nothing to do and ends at once, so mail for ' . $name . ' waits until the next window.',
                    'If ' . $name . ' can be reached then, stretch a neighbouring TIMES block over the gap (for example an 80 m block until the next one starts) in Mail Mgmt → Forwarding → ' . $name . '. Check with its sysop which band its radio is on at those hours.');
            }
            if ($tc['overlaps']) {
                $o = implode(', ', array_map(fn($r) => fc_hhmm($r[0]) . '-' . fc_hhmm($r[1]), $tc['overlaps']));
                $add('info', $name, "Connect script TIMES blocks overlap at $o UTC; BPQ uses the first block that matches, so the later one never runs then.",
                    'Make the blocks meet end to start (e.g. 0000-1219 then 1220-1459).');
            }
        }
        $row = $d['rows'][strtoupper($name)] ?? null;
        $set = (array)($row['settings'] ?? []);
        if ($en && $row !== null) {
            $rr = (int)($set['RequestReverse'] ?? 0);
            $iv = (int)($set['RevFWDInterval'] ?? 0);
            if (!$rr && (int)($row['connects_in'] ?? 0) === 0 && ((int)($row['connects_out'] ?? 0) > 0 || (int)($row['out_offers'] ?? 0) > 0)) {
                $add('warn', $name, 'Never connected to you in the last 30 days, and Request Reverse is off: mail it holds for you moves only when you happen to have mail for it.',
                    'Ask its sysop whether it forwards to you; or tick Request Reverse with a long interval (4–8 h, 14400–28800 s), best with an internet path first in the connect script.');
            }
            if ($rr && $iv > 0 && $iv < 3600) {
                $add('info', $name, 'Request Reverse polls every ' . round($iv / 60) . ' minutes. Over RF that is a lot of connects to say "nothing to send".', 'An interval of 4–8 hours is usually enough.');
            }
        }
    }
    foreach ($owners as $route => $names) {
        $names = array_values(array_unique($names));
        if (count($names) > 1) {
            $add('warn', implode(', ', $names), "Personal route $route is on " . count($names) . ' enabled partners. BPQ uses the first it finds, so which one gets the mail is not up to you.',
                'Keep it on the partner that should carry it.');
        }
    }
    foreach ($owners as $route => $names) {
        if (in_array($route, FC_CATCHALL, true)) {
            $add('info', implode(', ', array_unique($names)), "Catch-all: personal mail for any area under $route without a more specific route goes here.",
                'Areas a closer partner serves better can get their own route on that partner (the longest match wins).');
        }
    }
    $rank = ['error' => 0, 'warn' => 1, 'info' => 2];
    usort($F, fn($a, $b) => ($rank[$a['level']] <=> $rank[$b['level']]) ?: strcmp($a['partner'], $b['partner']));
    $c = ['error' => 0, 'warn' => 0, 'info' => 0];
    foreach ($F as $x) $c[$x['level']]++;
    return $d + ['findings' => $F, 'counts' => $c];
}
