<?php
/**
 * includes/hf-reach.php — v1.6.1-p69: HF APRS reach, summarised
 *
 * Reads cache/aprs/hf-reach.json (written by scripts/bpq-aprs-daemon.py, p68):
 *   heard     [{t, call, lat?, lon?}]  frames heard on VARA HF APRS
 *   heard_by  [{t, igate}]             this station's HF call came back from APRS-IS via that iGate (qAR)
 *   beacons   [{t}]                    HF beacons actually sent (p69)
 *   gated     [{t, to, from}]          APRS-IS messages sent on to HF-only stations (p69)
 *
 * Positions: the frame's own, else the APRS map's stations.json, else the
 * callsign lookup cache (QRZ / callook.info, home address: 'looked' => true).
 * Distances from the station's grid-square centre, in miles.
 *
 * Used by bpq-aprs.php (action=hf_reach), scripts/daily-report.php,
 * scripts/station-watch.php and public-status.php. PHP require only.
 */
require_once __DIR__ . '/station-config.php';

function hf_reach_raw(): array {
    $f = dirname(__DIR__) . '/cache/aprs/hf-reach.json';
    $d = is_readable($f) ? json_decode((string)@file_get_contents($f), true) : null;
    return is_array($d) ? $d : [];
}

/** [lat, lon] of the station (grid-square centre, else rounded config lat/lon), or null. */
function hf_reach_home(): ?array {
    $s = bpq_station();
    $grid = strtoupper(trim((string)($s['grid'] ?? '')));
    $pos = ($grid !== '' && function_exists('bpq_grid_center')) ? bpq_grid_center($grid) : null;
    if (!$pos && isset($s['lat'], $s['lon']) && ((float)$s['lat'] != 0.0 || (float)$s['lon'] != 0.0)) {
        $pos = [round((float)$s['lat'], 1), round((float)$s['lon'], 1)];
    }
    return $pos ? [(float)$pos[0], (float)$pos[1]] : null;
}

function hf_reach_miles(array $a, float $lat, float $lon): float {
    $r = M_PI / 180;
    $h = sin(($lat - $a[0]) * $r / 2) ** 2 + cos($a[0] * $r) * cos($lat * $r) * sin(($lon - $a[1]) * $r / 2) ** 2;
    return 2 * 3958.8 * asin(min(1, sqrt($h)));
}

/**
 * Summary for the last $days days (1, 7 or 30).
 * $opt['positions'] false = skip the position lookups (faster).
 */
function hf_reach_summary(int $days = 7, array $opt = []): array {
    $now = (int)($opt['now'] ?? time());
    $d = $opt['raw'] ?? hf_reach_raw();
    $cut = $now - $days * 86400;
    $callOk = fn($c) => (bool)preg_match('/^[A-Z0-9]{1,7}(-[A-Z0-9]{1,2})?$/', (string)$c);
    $hours = ['heard' => array_fill(0, 24, 0), 'heard_by' => array_fill(0, 24, 0), 'beacons' => array_fill(0, 24, 0)];
    $group = function (array $list, string $key, string $hk) use ($cut, $callOk, &$hours) {
        $out = [];
        foreach ($list as $e) {
            $t = (int)($e['t'] ?? 0);
            $c = strtoupper((string)($e[$key] ?? ''));
            if ($t < $cut || !$callOk($c)) continue;
            $hours[$hk][(int)gmdate('G', $t)]++;
            $h = $out[$c] ?? ['call' => $c, 'n' => 0, 'first' => $t, 'last' => 0, 'lat' => null, 'lon' => null];
            $h['n']++;
            $h['last'] = max($h['last'], $t);
            $h['first'] = min($h['first'], $t);
            if (isset($e['lat'], $e['lon'])) { $h['lat'] = (float)$e['lat']; $h['lon'] = (float)$e['lon']; }
            $out[$c] = $h;
        }
        return $out;
    };
    $heard = $group((array)($d['heard'] ?? []), 'call', 'heard');
    $by    = $group((array)($d['heard_by'] ?? []), 'igate', 'heard_by');
    $beacons = 0; $lastBeacon = 0;
    foreach ((array)($d['beacons'] ?? []) as $e) {
        $t = (int)($e['t'] ?? 0);
        if ($t < $cut) continue;
        $beacons++; $lastBeacon = max($lastBeacon, $t);
        $hours['beacons'][(int)gmdate('G', $t)]++;
    }
    $gated = 0;
    foreach ((array)($d['gated'] ?? []) as $e) if ((int)($e['t'] ?? 0) >= $cut) $gated++;

    $home = hf_reach_home();
    if (($opt['positions'] ?? true) !== false) {
        $root = dirname(__DIR__);
        $st = json_decode((string)@file_get_contents($root . '/cache/aprs/stations.json'), true) ?: [];
        $qc = json_decode((string)@file_get_contents($root . '/callsign-cache.json'), true) ?: [];
        foreach ([&$heard, &$by] as &$set) {
            foreach ($set as $c => &$h) {
                $base = explode('-', $c)[0];
                if ($h['lat'] === null && isset($st[$c]['lat'], $st[$c]['lon'])) {
                    $h['lat'] = (float)$st[$c]['lat']; $h['lon'] = (float)$st[$c]['lon'];
                }
                $q = is_array($qc[$base] ?? null) ? $qc[$base] : (is_array($qc[$c] ?? null) ? $qc[$c] : []);
                if ($h['lat'] === null && isset($q['lat'], $q['lon']) && ($q['source'] ?? '') !== 'prefix-fallback') {
                    $h['lat'] = (float)$q['lat']; $h['lon'] = (float)$q['lon']; $h['looked'] = true;
                }
                $state = trim((string)($q['state'] ?? ''));
                $country = trim((string)($q['country'] ?? ''));
                if ($state !== '' && preg_match('/^[A-Za-z .]{2,30}$/', $state)) $h['state'] = $state;
                if ($country !== '' && preg_match('/^[A-Za-z .\'-]{2,40}$/', $country)) $h['country'] = $country;
                $h['mi'] = ($home && $h['lat'] !== null) ? round(hf_reach_miles($home, $h['lat'], $h['lon'])) : null;
            }
            unset($h);
        }
        unset($set);
    }
    $sort = fn($a, $b) => $b['last'] <=> $a['last'];
    $heard = array_values($heard); usort($heard, $sort);
    $by = array_values($by); usort($by, $sort);
    $far = function (array $l) { $m = null; foreach ($l as $h) if (($h['mi'] ?? null) !== null && ($m === null || $h['mi'] > $m['mi'])) $m = $h; return $m; };
    $states = [];
    foreach ($by as $h) if (!empty($h['state']) && in_array($h['country'] ?? 'United States', ['United States', 'USA', 'US'], true)) $states[$h['state']] = 1;
    $lastBy = 0; foreach ($by as $h) $lastBy = max($lastBy, $h['last']);
    return [
        'call' => (string)($d['call'] ?? ''), 'days' => $days, 'since' => $cut,
        'heard' => $heard, 'heard_by' => $by,
        'beacons' => $beacons, 'last_beacon' => $lastBeacon ?: null, 'last_heard_by' => $lastBy ?: null,
        'gated' => $gated, 'hours' => $hours,
        'farthest_heard' => $far($heard), 'farthest_by' => $far($by),
        'states_by' => array_keys($states),
    ];
}
