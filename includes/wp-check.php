<?php
/**
 * includes/wp-check.php — v1.6.1-p38: White Pages record check.
 *
 * LinBPQ's White Pages (WP.cfg in the LinBPQ folder) is the BBS's directory of
 * stations and their home BBS. The BBS sends records it has changed to its
 * forwarding partners in the nightly WP update, so one bad record learned
 * from someone else's update is passed on to every partner (K1AJD, 13 Dec
 * 2026: VA2CAT's home BBS was "VA2CAT@VA2RIZ.#LAN.QC.CAN.NOAM"). This reads
 * WP.cfg and lists the records that look wrong, marking those that will go
 * out in the next update (ch = 1), so the sysop can fix them first.
 *
 * A record (one field per line):
 *   R155 : { c = "VA2RIZ"; n = "Jonathan"; T = 85; ch = 0; s = 19;
 *            h = "VA2RIZ.#LAN.QC.CAN.NOAM"; sh = "..."; z, sz, q, sq;
 *            m = 1797120000L; ls = 1797120000L; };
 *   c callsign · n name · T how it was learned (85 'U' the user told a BBS,
 *   73 'I' from a message header, 71 'G' guessed) · ch changed (goes out in
 *   the next WP update) · h / sh home BBS (first, second) · z zip · q QTH ·
 *   m last changed · ls last seen (Unix times).
 * Read-only: nothing here changes WP.cfg (fixes are made in BPQ's web
 * Mail Mgmt → White Pages).
 */
declare(strict_types=1);

require_once __DIR__ . '/station-config.php';

function wpc_path(): string {
    $dir = rtrim((string)(bpq_config_section('paths')['linbpq'] ?? ''), '/');
    return $dir !== '' ? "$dir/WP.cfg" : '';
}

/** WP.cfg's records, each a map of its fields, plus '_r' (the R number). */
function wpc_parse(string $txt): array {
    $out = [];
    if (!preg_match_all('/R(\d+)\s*:\s*\{([^}]*)\}/s', $txt, $mm, PREG_SET_ORDER)) return $out;
    foreach ($mm as $m) {
        $r = ['_r' => (int)$m[1]];
        if (preg_match_all('/(\w+)\s*=\s*"([^"]*)"/', $m[2], $kv, PREG_SET_ORDER)) foreach ($kv as $x) $r[$x[1]] = $x[2];
        if (preg_match_all('/(\w+)\s*=\s*(-?\d+)L?\s*;/', $m[2], $kv, PREG_SET_ORDER)) foreach ($kv as $x) if (!isset($r[$x[1]])) $r[$x[1]] = (int)$x[2];
        $out[] = $r;
    }
    return $out;
}

// 4-letter continent codes, and the 2-letter ones some BBSes use (p39, G4IDX's
// home BBS ZL2BAU.#79.NZL.OC was wrongly flagged)
const WPC_CONTINENTS = ['NOAM', 'SOAM', 'CEAM', 'EURO', 'ASIA', 'AFRI', 'OCEA', 'AUNZ', 'MEDR', 'ANTR', 'INDI', 'CARB', 'ATLA', 'PACI', 'WW', 'WWW',
                        'NA', 'SA', 'EU', 'AS', 'AF', 'OC', 'AN'];

function wpc_is_call(string $c): bool {
    return (bool)preg_match('/^(?:[A-Z]{1,2}|[0-9][A-Z]|[A-Z][0-9])[0-9][A-Z0-9]{0,4}[A-Z](?:-\d{1,2})?$/', $c);
}

/** Problems with one home-BBS address: [[level, text], ...] (level error|warn). */
function wpc_home_problems(string $h): array {
    $p = [];
    if ($h === '') return $p;
    if (strpos($h, '@') !== false) {
        $p[] = ['error', 'is a whole mail address (CALL@BBS), not a home BBS'];
        return $p;
    }
    if (preg_match('/\s/', $h)) $p[] = ['error', 'contains a space'];
    if ($h !== strtoupper($h)) $p[] = ['warn', 'is not in capitals'];
    $parts = explode('.', strtoupper($h));
    if (in_array('', $parts, true)) $p[] = ['error', 'has an empty part (two dots, or a dot at the end)'];
    if (!wpc_is_call(preg_replace('/-\d+$/', '', $parts[0]))) $p[] = ['warn', 'does not start with a BBS callsign'];
    // just the BBS call (no hierarchy) is common and BPQ copes with it: not flagged
    if (count($parts) > 1 && !in_array(end($parts), WPC_CONTINENTS, true)) $p[] = ['warn', 'does not end in a continent code (NOAM, EURO, …)'];
    foreach (array_slice($parts, 1) as $x) {
        if ($x === '' || preg_match('/^#?[A-Z0-9]{1,6}$/', $x)) continue;
        // p45: a region name longer than 6 (VO1BAY's #CENTRAL) is common and BPQ routes it; some BBSes cut it
        if (preg_match('/^#?[A-Z0-9]{7,10}$/', $x)) { $p[] = ['warn', "has a part longer than 6 characters (\"$x\"); most BBSes cope, some cut it"]; break; }
        $p[] = ['error', "has an odd part \"$x\""]; break;
    }
    return $p;
}

/**
 * 1.6.2-p5 (K5DAT, 28 Dec 2026): a QTH that is a note, not a place. BPQ
 * takes whatever is in [ ] on an R: line as the BBS's QTH, so a node that
 * writes "[via AREDN Mesh]" there becomes a WP record with that as its QTH,
 * and the nightly WP update passes it on. Returns '' when it looks like a place.
 */
function wpc_qth_problem(string $q): string {
    $q = trim($q);
    if ($q === '' || $q === '?') return '';
    $u = strtoupper($q);
    if (preg_match('#https?://|WWW\.|\.(COM|NET|ORG|INFO|IO)\b#', $u)) return 'is a web address, not a place';
    if (strpos($u, '@') !== false) return 'is a mail address, not a place';
    if (preg_match('/\b(MESH|AREDN|HAMNET|44NET|AMPRNET|INTERNET|INET|TELNET|AXIP|AXUDP|TCP|UDP|VARA|ARDOP|PACTOR|PACKET|BPQ|LINBPQ|BPQ32|JNOS|XFBB|FBB|WINLINK|GATEWAY|NODE|BBS|TEST|TESTING|VERSION)\b/', $u, $m))
        return 'looks like a note ("' . $q . '"), not a place (the word ' . $m[1] . ')';
    if (preg_match('/\bV?\d+\.\d+(\.\d+)?[A-Z]?\b/', $u) && !preg_match('/[A-Z]{3,}/', preg_replace('/\bV?\d+\.\d+(\.\d+)?[A-Z]?\b/', '', $u)))
        return 'looks like a version number, not a place';
    if (wpc_is_call(preg_replace('/-\d+$/', '', $u))) return 'is a callsign, not a place';
    return '';
}

/** 1.6.2-p5: a home BBS written in the wrong order (#NNJ.N2MH.NJ.USA.NOAM): the same with the BBS call first, or ''. */
function wpc_reorder(string $s): string {
    $parts = explode('.', $s);
    if (count($parts) < 2 || wpc_is_call(preg_replace('/-\d+$/', '', $parts[0]))) return '';
    $calls = array_keys(array_filter($parts, fn($x) => wpc_is_call(preg_replace('/-\d+$/', '', $x))));
    if (count($calls) !== 1) return '';
    $c = $parts[$calls[0]]; unset($parts[$calls[0]]);
    return implode('.', array_merge([$c], array_values($parts)));
}

/**
 * p43: a corrected home BBS to type into BPQ's White Pages, or '' when none can
 * be worked out safely. Mends what is plainly a slip (a whole mail address:
 * keep what follows the last @; spaces; small letters; empty parts) and, for a
 * hierarchy without a continent, uses the full address other records give
 * that BBS ($known: BBS call => its most common full address). The result must
 * pass wpc_home_problems() with no error, or nothing is suggested.
 */
function wpc_suggest(string $h, array $known): string {
    if ($h === '') return '';
    $s = $h;
    if (strpos($s, '@') !== false) $s = substr($s, strrpos($s, '@') + 1);
    $s = strtoupper(preg_replace('/\s+/', '', $s));
    $s = trim(preg_replace('/\.{2,}/', '.', $s), '.');
    if (($ro = wpc_reorder($s)) !== '') $s = $ro;   // 1.6.2-p5: the BBS call first
    $parts = explode('.', $s);
    $bbs = preg_replace('/-\d+$/', '', $parts[0]);
    if (count($parts) > 1 && !in_array(end($parts), WPC_CONTINENTS, true) && isset($known[$bbs])) $s = $known[$bbs];
    if (count($parts) === 1 && isset($known[$bbs]) && $h !== $s) $s = $known[$bbs];
    if ($s === $h || $s === '') return '';
    foreach (wpc_home_problems($s) as [$lv]) if ($lv === 'error') return '';
    return $s;
}

/**
 * The check. Returns ['ok', 'error', 'path', 'total', 'pending' (ch=1),
 * 'rows' => problem records (most serious and pending first), 'counts' =>
 * ['error','warn','pending_bad'], 'mtime'].
 */
function wp_check(): array {
    $f = wpc_path();
    $out = ['ok' => true, 'error' => '', 'path' => $f, 'total' => 0, 'pending' => 0, 'rows' => [],
            'counts' => ['error' => 0, 'warn' => 0, 'pending_bad' => 0], 'mtime' => 0];
    if ($f === '' || !is_readable($f)) {
        $out['ok'] = false;
        $out['error'] = $f === '' ? 'paths.linbpq is not set in config.php' : "LinBPQ's White Pages ($f) can't be read by the web server";
        return $out;
    }
    $out['mtime'] = (int)@filemtime($f);
    $recs = wpc_parse((string)@file_get_contents($f));
    $out['total'] = count($recs);
    $now = time();
    $src = [85 => 'U', 73 => 'I', 71 => 'G'];
    // p43: the full address each BBS call has in records that look right (for suggestions)
    $tally = [];
    foreach ($recs as $r) {
        $hh = strtoupper(trim((string)($r['h'] ?? '')));
        $pp = explode('.', $hh);
        if (count($pp) > 2 && !wpc_home_problems($hh)) $tally[preg_replace('/-\d+$/', '', $pp[0])][$hh] = ($tally[preg_replace('/-\d+$/', '', $pp[0])][$hh] ?? 0) + 1;
    }
    $known = [];
    foreach ($tally as $b => $cands) { arsort($cands); $known[$b] = (string)array_key_first($cands); }
    foreach ($recs as $r) {
        $c = strtoupper(trim((string)($r['c'] ?? '')));
        $h = trim((string)($r['h'] ?? ''));
        $sh = trim((string)($r['sh'] ?? ''));
        $pending = (int)($r['ch'] ?? 0) !== 0;
        if ($pending) $out['pending']++;
        $probs = [];
        if ($c === '') $probs[] = ['error', 'no callsign'];
        elseif ($c[0] === '#') $probs[] = ['error', 'callsign "' . $c . '" is a region name, not a callsign: BPQ made this record from an R: line whose address was written in the wrong order (for example @:' . $c . '.N0CALL.…); delete it in BPQ\'s White Pages'];   // 1.6.2-p5
        elseif (!wpc_is_call(preg_replace('/-\d+$/', '', $c))) $probs[] = ['warn', 'callsign "' . $c . '" doesn\'t look like a callsign'];
        foreach (wpc_home_problems($h) as [$lv, $t]) $probs[] = [$lv, 'Home BBS ' . $t];
        if ($sh !== '' && $sh !== $h) foreach (wpc_home_problems($sh) as [$lv, $t]) $probs[] = [$lv, 'Second home BBS ' . $t];
        // 1.6.2-p5: QTHs that are notes ("via AREDN Mesh"), web or mail addresses, version numbers
        $q = trim((string)($r['q'] ?? '')); $sq = trim((string)($r['sq'] ?? ''));
        $qp = wpc_qth_problem($q); $sqp = ($sq !== '' && $sq !== $q) ? wpc_qth_problem($sq) : '';
        if ($qp !== '') $probs[] = ['warn', 'QTH ' . $qp];
        if ($sqp !== '') $probs[] = ['warn', 'Second QTH ' . $sqp];
        foreach (['m' => 'Last changed', 'ls' => 'Last seen'] as $k => $lbl)
            if ((int)($r[$k] ?? 0) > $now + 2 * 86400) $probs[] = ['warn', "$lbl date is in the future"];
        if (!$probs) continue;
        $lvl = in_array('error', array_column($probs, 0), true) ? 'error' : 'warn';
        $out['counts'][$lvl]++;
        if ($pending) $out['counts']['pending_bad']++;
        $t = $r['T'] ?? '';
        $out['rows'][] = [
            'r' => $r['_r'], 'call' => $c, 'name' => (string)($r['n'] ?? ''), 'home' => $h, 'home2' => $sh,
            // 1.6.2-p5: a "callsign" like #NNJ is deleted, not corrected
            'suggest' => ($c !== '' && $c[0] === '#') ? '' : wpc_suggest($h, $known),
            'suggest2' => ($c !== '' && $c[0] === '#') || $sh === '' || $sh === $h ? '' : wpc_suggest($sh, $known),
            'source' => is_int($t) ? ($src[$t] ?? (string)$t) : (string)$t,
            'qth' => $q, 'qth2' => $sq, 'qfix' => $qp !== '', 'qfix2' => $sqp !== '',
            'pending' => $pending, 'level' => $lvl, 'problems' => array_column($probs, 1),
            'changed' => (int)($r['m'] ?? 0) ?: null, 'seen' => (int)($r['ls'] ?? 0) ?: null,
        ];
    }
    usort($out['rows'], fn($a, $b) => [$b['level'] === 'error', $b['pending'], $a['call']] <=> [$a['level'] === 'error', $a['pending'], $b['call']]);
    return $out;
}

/* ── p44: fix one record through BPQ's own web White Pages editor ──────────────
 * LinBPQ keeps the White Pages in memory, so WP.cfg is never written here.
 * Asked from this computer (127.0.0.1), BPQ's web server hands out a Mail Mgmt
 * session without a login (K1AJD, LinBPQ 6.0.24, 21 Dec 2026); the editor then
 * works as BPQ's own page does:
 *   POST /Mail/WPDetails?<session>  body: CALL       -> the record as a form
 *   POST /Mail/WPSave?<session>     body: Name|Home1|Home2|QTH1|QTH2|ZIP1|ZIP2|
 * 1.6.2-p5: or a QTH the check flags as not a place is cleared (which 3/4).
 * Only the value the check itself suggests is ever written, only when BPQ's
 * record still holds the value the check found, and every field but that home
 * BBS goes back exactly as BPQ gave it. The result is read back to confirm.
 */
function wpc_bpq_http(string $method, string $path, string $body = ''): array {
    $port = (int)(bpq_bbs_ports()['http'] ?? 8008);
    $fp = @stream_socket_client("tcp://127.0.0.1:$port", $en, $es, 5);
    if (!$fp) return [false, "BPQ's web server (127.0.0.1:$port) didn't answer: $es"];
    stream_set_timeout($fp, 8);
    $req = "$method $path HTTP/1.0\r\nHost: 127.0.0.1:$port\r\nUser-Agent: bpq-dashboard-wpcheck\r\n";
    if ($method === 'POST') $req .= "Content-Type: text/plain;charset=UTF-8\r\nContent-Length: " . strlen($body) . "\r\n";
    fwrite($fp, $req . "Connection: close\r\n\r\n" . $body);
    $resp = '';
    while (!feof($fp)) { $chunk = fread($fp, 8192); if ($chunk === false || $chunk === '') { $m = stream_get_meta_data($fp); if (!empty($m['timed_out'])) break; } $resp .= $chunk; if (strlen($resp) > 400000) break; }
    fclose($fp);
    $p = strpos($resp, "\r\n\r\n");
    return [true, $p === false ? $resp : substr($resp, $p + 4)];
}

/** The fields of BPQ's WPDetails form: ['Call' => ..., 'Name' => ..., 'Home1' => ...]. */
function wpc_parse_details(string $html): array {
    $f = [];
    if (preg_match('/<input\s+readonly=readonly[^>]*\svalue=(?:"([^"]*)"|([^\s>]*))/i', $html, $m)) $f['Call'] = $m[1] !== '' ? $m[1] : ($m[2] ?? '');
    if (preg_match_all('/<input\b[^>]*\bname=(\w+)[^>]*?\svalue=(?:"([^"]*)"|([^\s>]*))/i', $html, $mm, PREG_SET_ORDER)) {
        foreach ($mm as $m) if (!isset($f[$m[1]])) $f[$m[1]] = ($m[2] ?? '') !== '' ? $m[2] : ($m[3] ?? '');
    }
    return $f;
}

function wp_fix(string $call, int $which, string $to, string $actor = ''): array {
    $call = strtoupper(trim($call)); $which = in_array($which, [2, 3, 4], true) ? $which : 1;
    $k = [1 => 'Home1', 2 => 'Home2', 3 => 'QTH1', 4 => 'QTH2'][$which];   // 1.6.2-p5: 3/4 = clear a QTH that isn't a place
    if (!preg_match('/^[A-Z0-9\-]{3,12}$/', $call)) return ['ok' => false, 'error' => 'Not a callsign'];
    // only what the check suggests right now, for a record it lists
    $rep = wp_check();
    if (!$rep['ok']) return ['ok' => false, 'error' => $rep['error']];
    $row = null;
    foreach ($rep['rows'] as $r) if ($r['call'] === $call) { $row = $r; break; }
    if (!$row) return ['ok' => false, 'error' => "$call is no longer listed as wrong in WP.cfg"];
    if ($which >= 3) {
        $from = $which === 4 ? $row['qth2'] : $row['qth'];
        if (!($which === 4 ? $row['qfix2'] : $row['qfix']) || $to !== '') return ['ok' => false, 'error' => 'That is not the fix the check suggests for this record; reload the page'];
    } else {
        $sug = $which === 2 ? $row['suggest2'] : $row['suggest'];
        $from = $which === 2 ? $row['home2'] : $row['home'];
        if ($sug === '' || $sug !== $to) return ['ok' => false, 'error' => 'That is not the fix the check suggests for this record; reload the page'];
    }
    // a session from BPQ (asked from this computer)
    [$ok, $html] = wpc_bpq_http('GET', '/Mail/Status');
    if (!$ok) return ['ok' => false, 'error' => $html];
    if (!preg_match('#/Mail/Status\?(M[0-9A-Fa-f]{4,32})#', $html, $m)) {
        return ['ok' => false, 'error' => "BPQ's web server didn't open a Mail Mgmt session for this computer (it may ask for a login on this station), so nothing was changed. Fix it in BPQ's web pages instead."];
    }
    $sess = $m[1];
    [$ok, $html] = wpc_bpq_http('POST', "/Mail/WPDetails?$sess", $call);
    if (!$ok) return ['ok' => false, 'error' => $html];
    $f = wpc_parse_details($html);
    if (($f['Call'] ?? '') !== $call || !array_key_exists($k, $f)) {
        return ['ok' => false, 'error' => stripos($html, 'Session') !== false ? "BPQ's session was refused; nothing was changed" : "BPQ didn't return the record for $call; nothing was changed"];
    }
    if ($f[$k] === $to) return ['ok' => true, 'already' => true, 'call' => $call, 'field' => $k, 'to' => $to];
    if ($f[$k] !== $from) {
        return ['ok' => false, 'error' => "BPQ's record for $call now has \"{$f[$k]}\" (WP.cfg shows \"$from\"); it was changed since. Nothing was changed: check it in BPQ's web pages."];
    }
    $f[$k] = $to;
    // 1.6.2-p5: both QTH copies the same note: clear both, or BPQ copies the second back after 30 days
    if ($which === 3 && $row['qth2'] === $row['qth'] && ($f['QTH2'] ?? null) === $from) $f['QTH2'] = '';
    // 1.6.2-p6: the same for the home BBS: both copies the same bad address, both corrected
    if ($which === 1 && $row['home2'] === $row['home'] && ($f['Home2'] ?? null) === $from) $f['Home2'] = $to;
    $body = '';
    foreach (['Name', 'Home1', 'Home2', 'QTH1', 'QTH2', 'ZIP1', 'ZIP2'] as $x) {
        $v = (string)($f[$x] ?? '');
        if (strpos($v, '|') !== false) return ['ok' => false, 'error' => "The record's $x contains |, which BPQ's editor can't save; nothing was changed"];
        $body .= $v . '|';
    }
    [$ok, $resp] = wpc_bpq_http('POST', "/Mail/WPSave?$sess", $body);
    if (!$ok) return ['ok' => false, 'error' => $resp];
    [$ok, $html] = wpc_bpq_http('POST', "/Mail/WPDetails?$sess", $call);
    $after = $ok ? wpc_parse_details($html) : [];
    $done = ($after[$k] ?? null) === $to;
    $who = $actor !== '' ? $actor : (function_exists('bpq_web_login_user') ? (bpq_web_login_user() ?: '-') : '-');
    $line = gmdate('Y-m-d H:i:s') . "Z $who $call $k \"$from\" -> \"$to\" " . ($done ? 'saved' : 'NOT CONFIRMED');
    if (function_exists('bpq_app_log')) @file_put_contents(bpq_app_log('wp-fix.log'), $line . "\n", FILE_APPEND);
    if (!$done) return ['ok' => false, 'error' => "BPQ didn't confirm the change for $call; check it in BPQ's web pages", 'call' => $call];
    return ['ok' => true, 'call' => $call, 'field' => $k, 'from' => $from, 'to' => $to];
}


/** 1.6.2-p6: a Mail Mgmt session from BPQ's web server (asked from this computer), or [false, error]. */
function wpc_bpq_session(): array {
    [$ok, $html] = wpc_bpq_http('GET', '/Mail/Status');
    if (!$ok) return [false, $html];
    if (!preg_match('#/Mail/Status\?(M[0-9A-Fa-f]{4,32})#', $html, $m))
        return [false, "BPQ's web server didn't open a Mail Mgmt session for this computer (it may ask for a login on this station), so nothing was changed."];
    return [true, $m[1]];
}

/**
 * 1.6.2-p6: delete one record, only one the check lists with a region name as
 * its callsign (#NNJ). BPQ's editor deletes the record the session last looked
 * up (POST /Mail/WPDetails CALL, then POST /Mail/WPSave "Delete"); a lookup
 * that finds nothing selects nothing, and the callsign BPQ returns is checked
 * before Delete is sent. Read back to confirm.
 */
function wp_delete(string $call, string $actor = ''): array {
    $call = strtoupper(trim($call));
    if (!preg_match('/^#[A-Z0-9]{1,8}$/', $call)) return ['ok' => false, 'error' => 'Only records named after a region (#NNJ) are deleted here'];
    $rep = wp_check();
    if (!$rep['ok']) return ['ok' => false, 'error' => $rep['error']];
    if (!in_array($call, array_column($rep['rows'], 'call'), true)) return ['ok' => false, 'error' => "$call is no longer in WP.cfg"];
    [$ok, $sess] = wpc_bpq_session();
    if (!$ok) return ['ok' => false, 'error' => $sess];
    [$ok, $html] = wpc_bpq_http('POST', "/Mail/WPDetails?$sess", $call);
    if (!$ok) return ['ok' => false, 'error' => $html];
    $f = wpc_parse_details($html);
    if (($f['Call'] ?? '') !== $call) return ['ok' => false, 'error' => "BPQ didn't return the record for $call; nothing was deleted"];
    [$ok, $resp] = wpc_bpq_http('POST', "/Mail/WPSave?$sess", 'Delete');
    if (!$ok) return ['ok' => false, 'error' => $resp];
    [$ok, $html] = wpc_bpq_http('POST', "/Mail/WPDetails?$sess", $call);
    $gone = $ok && (wpc_parse_details($html)['Call'] ?? '') !== $call;
    $who = $actor !== '' ? $actor : (function_exists('bpq_web_login_user') ? (bpq_web_login_user() ?: '-') : '-');
    if (function_exists('bpq_app_log')) @file_put_contents(bpq_app_log('wp-fix.log'), gmdate('Y-m-d H:i:s') . "Z $who $call DELETED " . ($gone ? 'confirmed' : 'NOT CONFIRMED') . "\n", FILE_APPEND);
    return $gone ? ['ok' => true, 'call' => $call, 'deleted' => true] : ['ok' => false, 'error' => "BPQ didn't confirm deleting $call; check it in BPQ's web pages"];
}

/**
 * 1.6.2-p6: what kind of change a suggested home BBS is.
 *   mailaddr  a whole mail address (CALL@BBS): keep what follows the last @
 *   reorder   the BBS call was further along (#NNJ.N0CALL...): put it first
 *   slip      spaces, small letters, empty parts only
 *   lookup    completed from the address other records give that BBS
 */
function wpc_suggest_kind(string $h, string $s): string {
    if ($s === '') return '';
    if (strpos($h, '@') !== false) return 'mailaddr';
    $clean = trim(preg_replace('/\.{2,}/', '.', strtoupper(preg_replace('/\s+/', '', $h))), '.');
    if (wpc_reorder($clean) === $s) return 'reorder';
    if ($clean === $s) return 'slip';
    return 'lookup';
}
