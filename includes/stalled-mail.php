<?php
/**
 * includes/stalled-mail.php — v1.6.1-p36: personal and NTS messages that
 * are still undelivered on this BBS after a number of days.
 *
 * Asked for by N3MEL (TPRFN): BPQ sends a non-delivery notice when a message
 * has gone unread for its housekeeping limit, but gives the sysop no list
 * of what is stalling before that. This reads what the dashboard already
 * keeps: bpq_messages.bbs_status, BPQ's own status letters as last listed
 * by the message-text job (scripts/fetch-message-bodies.php), and, from p36,
 * bpq_messages.bbs_at, the @BBS the message is addressed to.
 *
 * A message is stalled when
 *   - it is personal (P) or NTS traffic (T),
 *   - BPQ still shows it N (not yet read or forwarded) or H (held),
 *   - it is between min_days and max_days old (BPQ's date, else first seen),
 *   - and it was in the BBS's last full listing (so it is still on the BBS).
 * It is sorted into
 *   forward  addressed @ another BBS (or NTS): it hasn't been forwarded yet;
 *   pickup   addressed to someone on this BBS who hasn't read it yet;
 *   held     BPQ is holding it (H): the sysop has to release or kill it.
 *
 * Settings (all optional), config.php:
 *   'stalled_mail' => [
 *       'min_days'    => 15,      // younger messages are not counted
 *       'max_days'    => 30,      // older ones are counted apart ("older")
 *       'bbs_call'    => '',      // this BBS's call, default station.callsign
 *       'notify_bbs'  => true,    // daily summary as a BBS message
 *       'notify_to'   => '',      // to whom, default station.callsign
 *       'notify_ntfy' => true,    // and to the phone (needs 'notify' ntfy set up)
 *       'send_when_empty' => false,
 *       'ignore_to'   => [],      // TO calls never listed, e.g. ['SYSOP']
 *   ]
 */
declare(strict_types=1);

require_once __DIR__ . '/station-config.php';

function stalled_settings(): array {
    $c = bpq_config_section('stalled_mail');
    $min = max(1, min(365, (int)($c['min_days'] ?? 15)));
    $max = max($min, min(3650, (int)($c['max_days'] ?? 30)));
    $st  = bpq_station();
    $own = strtoupper(trim((string)($c['bbs_call'] ?? '')) ?: trim((string)($st['callsign'] ?? '')));
    $own = preg_replace('/-\d+$/', '', $own);
    // p38: White Pages updates (TO WP) are BBS housekeeping, not mail anyone
    // waits for: ignored by default. 'ignore_to' => [] in config.php lists them again.
    $ign = array_values(array_filter(array_map(fn($x) => strtoupper(trim((string)$x)), (array)($c['ignore_to'] ?? ['WP']))));
    return [
        'min_days'        => $min,
        'max_days'        => $max,
        'bbs_call'        => $own,
        'notify_bbs'      => (bool)($c['notify_bbs'] ?? true),
        'notify_to'       => strtoupper(trim((string)($c['notify_to'] ?? '')) ?: $own),
        'notify_ntfy'     => (bool)($c['notify_ntfy'] ?? true),
        'send_when_empty' => (bool)($c['send_when_empty'] ?? false),
        'ignore_to'       => $ign,
    ];
}

/** Adds bpq_messages.bbs_at when it is missing (p36). True when the column is there. */
function stalled_ensure_columns(PDO $pdo): bool {
    static $done = null;
    if ($done !== null) return $done;
    try {
        $n = (int)$pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bpq_messages'
                                 AND COLUMN_NAME = 'bbs_at'")->fetchColumn();
        if ($n === 0) {
            $pdo->exec("ALTER TABLE bpq_messages ADD COLUMN bbs_at VARCHAR(80) NULL
                        COMMENT 'The @BBS of the message as last listed (v1.6.1-p36)' AFTER to_call");
        }
        return $done = true;
    } catch (Throwable $e) {
        return $done = false;
    }
}

/** The message-text job's listing state: when the last full LP/LT pass finished. */
function stalled_listing_state(): array {
    $f = dirname(__DIR__) . '/cache/message-bodies-listing.json';
    $s = @json_decode((string)@file_get_contents($f), true) ?: [];
    $hours = 24;
    if (function_exists('bpq_config_section')) {
        $m = bpq_config_section('messages');
        $hours = max(1, min(168, (int)($m['bulletin_full_list_hours'] ?? 24)));
    }
    return [
        'last_full_pt' => (int)($s['last_full_pt'] ?? 0),
        'last_full_lb' => (int)($s['last_full_lb'] ?? 0),
        'full_hours'   => $hours,
    ];
}

/** BPQ's listing date ("15-Nov") as a time, in the past year; null when unreadable. */
function stalled_bpq_date(?string $d, int $now): ?int {
    if (!$d || !preg_match('/^(\d{1,2})-([A-Za-z]{3})$/', trim($d), $m)) return null;
    $y = (int)gmdate('Y', $now);
    foreach ([$y, $y - 1] as $yy) {
        $t = strtotime(sprintf('%d %s %d 12:00 UTC', (int)$m[1], $m[2], $yy));
        if ($t !== false && $t <= $now + 86400) return $t;
    }
    return null;
}

/**
 * The stalled messages and counts.
 * Returns ['ok', 'error', 'rows' => [...], 'counts' => [forward, pickup, held, older, younger],
 *          'settings', 'listing' => [...], 'has_at' => bool]
 */
function stalled_mail_report(PDO $pdo, ?int $minDays = null, ?int $maxDays = null): array {
    $S = stalled_settings();
    $min = $minDays ?? $S['min_days'];
    $max = max($min, $maxDays ?? $S['max_days']);
    $L = stalled_listing_state();
    $hasAt = stalled_ensure_columns($pdo);
    $now = time();
    $out = ['ok' => true, 'error' => '', 'rows' => [], 'settings' => $S + ['min' => $min, 'max' => $max],
            'counts' => ['forward' => 0, 'pickup' => 0, 'held' => 0, 'older' => 0, 'younger' => 0],
            'listing' => $L, 'has_at' => $hasAt, 'generated' => gmdate('Y-m-d H:i') . 'Z'];

    // "still on the BBS": seen in a listing since the last full LP/LT pass started
    // (fetch-message-bodies.php stamps bbs_status_at on every listed message).
    $freshSince = $L['last_full_pt'] > 0 ? $L['last_full_pt'] - 600 : $now - ($L['full_hours'] + 3) * 3600;
    $out['listing']['fresh_since'] = gmdate('Y-m-d H:i', $freshSince) . 'Z';

    $atCol = $hasAt ? 'bbs_at' : "NULL AS bbs_at";
    try {
        $st = $pdo->prepare("SELECT id, bbs_number, msg_type, bbs_status, bbs_status_at, msg_date,
                                    from_call, to_call, $atCol, subject, first_seen_at,
                                    TIMESTAMPDIFF(SECOND, first_seen_at, NOW()) AS seen_secs
                             FROM bpq_messages
                             WHERE msg_type IN ('P','T')
                               AND bbs_status IS NOT NULL
                               AND (SUBSTRING(bbs_status, 2, 1) IN ('N','H') OR bbs_status IN ('N','H'))
                               AND bbs_status_at >= FROM_UNIXTIME(?)
                             ORDER BY first_seen_at ASC
                             LIMIT 2000");
        $st->execute([$freshSince]);   // FROM_UNIXTIME: the database's own clock, like NOW()
        $cand = $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $out['ok'] = false;
        $out['error'] = 'The message database could not be read: ' . $e->getMessage();
        return $out;
    }

    $own = $S['bbs_call'];
    foreach ($cand as $r) {
        $to = strtoupper(trim((string)$r['to_call']));
        $toBase = preg_replace('/[@\s].*$/', '', $to);
        if ($toBase !== '' && in_array($toBase, $S['ignore_to'], true)) continue;

        // age: BPQ's own date when it reads, else when the dashboard first saw it
        $seen = $now - max(0, (int)$r['seen_secs']);
        $bd = stalled_bpq_date($r['msg_date'] ?? null, $now);
        $born = ($bd !== null && $bd <= $seen + 86400) ? min($bd, $seen) : $seen;
        $age = (int)floor(($now - $born) / 86400);

        $code = strtoupper((string)$r['bbs_status']);
        $letter = strlen($code) >= 2 ? $code[1] : $code;
        $at = strtoupper(ltrim(trim((string)($r['bbs_at'] ?? '')), '@'));
        if ($at === '' && strpos($to, '@') !== false) $at = substr($to, strpos($to, '@') + 1);
        $atBase = preg_replace('/[.\s].*$/', '', $at);
        $atBase = preg_replace('/-\d+$/', '', (string)$atBase);

        if ($letter === 'H') $kind = 'held';
        elseif ($r['msg_type'] === 'T' && $at !== '' && $atBase !== $own) $kind = 'forward';
        elseif ($at !== '' && $own !== '' && $atBase !== $own) $kind = 'forward';
        elseif ($at === '' && ($r['bbs_at'] ?? null) === null) $kind = 'unknown';   // route not listed yet
        else $kind = 'pickup';

        if ($age < $min) { $out['counts']['younger']++; continue; }
        if ($age > $max) { $out['counts']['older']++; $band = 'older'; }
        else $band = 'in';

        if ($band === 'in') {
            $out['counts'][$kind === 'unknown' ? 'pickup' : $kind]++;
        }
        $out['rows'][] = [
            'id' => (int)$r['id'], 'number' => (string)$r['bbs_number'], 'type' => $r['msg_type'],
            'status' => $code, 'kind' => $kind, 'band' => $band, 'age' => $age,
            'date' => (string)($r['msg_date'] ?? ''), 'first_seen' => substr((string)$r['first_seen_at'], 0, 16),
            'from' => (string)$r['from_call'], 'to' => $toBase !== '' ? $toBase : $to, 'at' => $at,
            'subject' => (string)$r['subject'],
        ];
    }
    usort($out['rows'], fn($a, $b) => $b['age'] <=> $a['age']);
    return $out;
}

/** A plain-text summary for a BBS message or a phone (no line starts with '/'). */
function stalled_mail_text(array $rep, int $maxLines = 60): string {
    $S = $rep['settings'];
    $c = $rep['counts'];
    $clean = function (string $s): string {
        $s = preg_replace('/[^\x20-\x7E]/', ' ', $s);
        return trim(preg_replace('/\s+/', ' ', $s));
    };
    $lines = [];
    $lines[] = sprintf('Stalled mail on %s, %s', $S['bbs_call'] ?: 'this BBS', $rep['generated']);
    $lines[] = sprintf('Personal and NTS messages still not delivered after %d-%d days:', $S['min'], $S['max']);
    $lines[] = sprintf('  waiting to forward: %d   waiting for pickup: %d   held: %d', $c['forward'], $c['pickup'], $c['held']);
    if ($c['older']) $lines[] = sprintf('  (and %d older than %d days)', $c['older'], $S['max']);
    if (!empty($rep['evidence']['files']) && $c['forward'])
        $lines[] = sprintf('  of those waiting to forward: %d never offered to a partner, %d with no route in linmail.cfg',
                           $rep['evidence']['never_offered'], $rep['evidence']['no_route']);
    $titles = ['forward' => 'Waiting to forward (check the route / partner):',
               'pickup'  => 'Waiting for pickup (the user has not read it):',
               'held'    => 'Held (release or kill it in BPQ):'];
    $n = 0;
    foreach ($titles as $k => $t) {
        $rows = array_values(array_filter($rep['rows'], fn($r) => ($r['kind'] === $k || ($k === 'pickup' && $r['kind'] === 'unknown')) && $r['band'] === 'in'));
        if (!$rows) continue;
        $lines[] = '';
        $lines[] = $t;
        foreach ($rows as $r) {
            if ($n >= $maxLines) { $lines[] = '  ... more on the Stalled Mail page'; break 2; }
            $to = $r['to'] . ($r['at'] !== '' ? '@' . $r['at'] : '');
            $lines[] = '  ' . $clean(sprintf('#%s %s %dd %s > %s  %s', $r['number'], $r['status'], $r['age'],
                                      $r['from'], $to, mb_substr($r['subject'], 0, 50)));
            if (isset($rep['evidence']) && $k !== 'held') {   // p37: why it's stuck
                $why = $clean(stalled_why($r, $rep['evidence']));
                if ($why !== '') foreach (explode("\n", wordwrap($why, 70)) as $wl) $lines[] = '      ' . $wl;
            }
            $n++;
        }
    }
    $lines[] = '';
    $lines[] = 'Details: BPQ Dashboard, Admin > Stalled Mail.';
    // never let a line start with '/' (BPQ commands such as /EX end a message)
    return implode("\n", array_map(fn($l) => ltrim($l) !== '' && ltrim($l)[0] === '/' ? ' ' . $l : $l, $lines));
}

// ============================================================================
// p37: why it is stuck — delivery attempts from the BBS logs, the user's last
// login, and which partner linmail.cfg would send it to.
// ============================================================================

/** BPQ's log folder, as the NTS forwarding report finds it. */
function stalled_log_dir(): string {
    return rtrim((string)(getenv('BPQ_LOG_DIR') ?: (bpq_config_section('paths')['logs'] ?? '') ?: (dirname(__DIR__) . '/logs')), '/');
}

/** '+-=!120A3' -> ['acc','rej','def','acc','acc'] (as scripts/forwarding-review.py). */
function stalled_fs_codes(string $s): array {
    $out = []; $s = strtoupper($s); $n = strlen($s);
    for ($i = 0; $i < $n; $i++) {
        $c = $s[$i];
        if ($c === '!' || $c === 'A') { while ($i + 1 < $n && ctype_digit($s[$i + 1])) $i++; $out[] = 'acc'; }
        elseif ($c === '+' || $c === 'Y') $out[] = 'acc';
        elseif ($c === '-' || $c === 'N' || $c === 'R') $out[] = 'rej';
        elseif ($c === '=' || $c === 'L' || $c === 'H') $out[] = 'def';
        elseif ($c === 'E') $out[] = 'err';
    }
    return $out;
}

/**
 * One day's BBS log, boiled down: personal/NTS offers this BBS made (by BID,
 * with the partner and its answer), the last connect of every call, and
 * forwarding connects out. Cached per file (cache/stalled-logs/), so only a
 * file that has grown is read again.
 */
function stalled_parse_bbs_log(string $path): array {
    $cacheDir = dirname(__DIR__) . '/cache/stalled-logs';
    $st = @stat($path);
    if (!$st) return [];
    $key = $cacheDir . '/' . basename($path) . '.json';
    $c = @json_decode((string)@file_get_contents($key), true);
    if (is_array($c) && ($c['size'] ?? -1) === $st['size'] && ($c['mtime'] ?? -1) === $st['mtime'] && ($c['v'] ?? 0) === 1) return $c;

    $out = ['v' => 1, 'size' => $st['size'], 'mtime' => $st['mtime'], 'offers' => [], 'seen' => [], 'tries' => []];
    $pend = []; $mbl = [];
    $fh = @fopen($path, 'r');
    if (!$fh) return [];
    $flush = function (string $p, string $why) use (&$pend, &$out) {
        foreach ($pend[$p] ?? [] as $o) $out['offers'][$o['bid']][] = [$o['ts'], $p, $why];
        $pend[$p] = [];
    };
    while (($raw = fgets($fh)) !== false) {
        if (!preg_match('/^(\d{6}) (\d\d:\d\d:\d\d) ([<>|?!])(\S*)\s+(.*?)\s*$/', $raw, $m)) continue;
        [, $d, $t, $ch, $call, $text] = $m;
        $p = strtoupper(preg_replace('/-\d+$/', '', $call));
        if ($p === '') continue;
        $ts = '20' . substr($d, 0, 2) . '-' . substr($d, 2, 2) . '-' . substr($d, 4, 2) . ' ' . substr($t, 0, 5);
        if ($ch === '|') {
            if (str_starts_with($text, 'Connecting to BBS')) {
                $flush($p, 'none');
                $out['tries'][$p]['try'] = $ts;
            } elseif (str_starts_with($text, 'Incoming Connect')) {
                $flush($p, 'none');
                $out['seen'][$p] = $ts;
            } elseif (str_ends_with($text, 'Disconnected')) {
                $flush($p, 'none');
            }
            continue;
        }
        if ($ch === '<' && (($text[0] ?? '') === '[' && str_ends_with($text, ']'))) $out['tries'][$p]['ok'] = $ts;   // partner's BBS answered (SID)
        if ($ch === '>' && preg_match('/^F([ABC])\s+(.*)$/i', $text, $om)) {
            $f = preg_split('/\s+/', trim($om[2]));
            if (strtoupper($om[1]) === 'C') { $bid = strtoupper($f[1] ?? ''); $type = strtoupper(substr((string)end($f), 0, 1)); }
            else { $bid = strtoupper($f[4] ?? ''); $type = strtoupper(substr($f[0] ?? '', 0, 1)); }
            if ($bid !== '' && ($type === 'P' || $type === 'T')) $pend[$p][] = ['bid' => $bid, 'ts' => $ts];
            continue;
        }
        if ($ch === '<' && preg_match('/^FS\s+(\S+)/i', $text, $fm)) {
            $codes = stalled_fs_codes($fm[1]);
            foreach ($pend[$p] ?? [] as $i => $o) $out['offers'][$o['bid']][] = [$o['ts'], $p, $codes[$i] ?? 'none'];
            $pend[$p] = [];
            continue;
        }
        if ($ch === '>' && preg_match('/^S([PT])\s.*\$(\S+)/i', $text, $mm)) { $mbl[$p] = ['bid' => strtoupper($mm[2]), 'ts' => $ts]; continue; }
        if ($ch === '<' && isset($mbl[$p])) {
            $up = strtoupper($text);
            if (str_starts_with($up, 'OK') || str_starts_with($up, 'NO') || $up === 'N' || str_starts_with($up, 'N -')) {
                $out['offers'][$mbl[$p]['bid']][] = [$mbl[$p]['ts'], $p, str_starts_with($up, 'OK') ? 'acc' : 'rej'];
                unset($mbl[$p]);
            }
        }
    }
    fclose($fh);
    foreach (array_keys($pend) as $p) $flush($p, 'none');
    // only today's file keeps changing: write the cache for the others too (cheap)
    if (!is_dir($cacheDir)) @mkdir($cacheDir, 0775, true);
    @file_put_contents($key, json_encode($out));
    return $out;
}

/** The BBS logs of the last $days days, merged. */
function stalled_log_evidence(int $days): array {
    $dir = stalled_log_dir();
    $ev = ['offers' => [], 'seen' => [], 'tries' => [], 'files' => 0, 'first' => null, 'dir_ok' => is_dir($dir)];
    for ($i = $days; $i >= 0; $i--) {
        $f = sprintf('%s/log_%s_BBS.txt', $dir, gmdate('ymd', time() - $i * 86400));
        if (!is_readable($f) || filesize($f) > 80 * 1024 * 1024) continue;
        $one = stalled_parse_bbs_log($f);
        if (!$one) continue;
        $ev['files']++;
        $ev['first'] = $ev['first'] ?? substr(basename($f), 4, 6);
        foreach ($one['offers'] as $bid => $list) foreach ($list as $o) $ev['offers'][$bid][] = $o;
        foreach ($one['seen'] as $c => $ts) $ev['seen'][$c] = max($ev['seen'][$c] ?? '', $ts);
        foreach ($one['tries'] as $c => $x) foreach ($x as $k => $ts) $ev['tries'][$c][$k] = max($ev['tries'][$c][$k] ?? '', $ts);
    }
    // forget cached days whose log is gone (BPQ deletes old logs)
    foreach ((array)@glob(dirname(__DIR__) . '/cache/stalled-logs/log_*_BBS.txt.json') as $cf)
        if (!is_file($dir . '/' . basename($cf, '.json'))) @unlink($cf);
    if ($ev['first']) $ev['first'] = '20' . substr($ev['first'], 0, 2) . '-' . substr($ev['first'], 2, 2) . '-' . substr($ev['first'], 4, 2);
    return $ev;
}

/** Partners' routing lists: linmail.cfg when readable, else the Forwarding Review's copy. */
function stalled_routes(): array {
    $routes = [];
    $lm = '';
    $dir = (string)(bpq_config_section('paths')['linbpq'] ?? '');
    if ($dir !== '') $lm = rtrim($dir, '/') . '/linmail.cfg';
    $cfg = ($lm !== '' && is_readable($lm)) ? (string)@file_get_contents($lm) : '';
    if ($cfg !== '' && preg_match('/BBSForwarding\s*:\s*\{/', $cfg, $m, PREG_OFFSET_CAPTURE)) {
        $rest = substr($cfg, $m[0][1] + strlen($m[0][0]));
        if (preg_match_all('/^\s*([A-Za-z0-9\-]{1,12})\s*:\s*\{([^{}]*)\}/m', $rest, $bm, PREG_SET_ORDER)) {
            foreach ($bm as $b) {
                $r = [];
                foreach (['TOCalls', 'ATCalls', 'HRoutes', 'HRoutesP'] as $k)
                    $r[$k] = preg_match('/\b' . $k . '\s*=\s*"([^"]*)"/', $b[2], $km) ? trim($km[1]) : '';
                $r['Enabled'] = preg_match('/\bEnabled\s*=\s*(-?\d+)/', $b[2], $em) ? (int)$em[1] : 1;
                $routes[strtoupper($b[1])] = $r;
            }
        }
        return ['source' => 'linmail.cfg', 'partners' => $routes];
    }
    $j = @json_decode((string)@file_get_contents(dirname(__DIR__) . '/data/forwarding-review.json'), true);
    if (is_array($j) && !empty($j['routes']) && is_array($j['routes'])) return ['source' => 'Forwarding Review', 'partners' => $j['routes']];
    return ['source' => '', 'partners' => []];
}

/**
 * A best guess at the partner(s) BPQ would forward this to, from the routing
 * lists: its @BBS is a partner, or in ATCalls; its TO in TOCalls; or the
 * longest HRoutesP (personal/NTS) match on the hierarchical address.
 * Returns ['partners' => [['name','why','off'],...], 'known' => bool].
 */
function stalled_route_guess(array $routes, string $to, string $at): array {
    $P = $routes['partners'] ?? [];
    if (!$P) return ['partners' => [], 'known' => false];
    $split = fn($s) => array_values(array_filter(array_map('strtoupper', preg_split('/[|,\s]+/', (string)$s))));
    $atBase = preg_replace('/-\d+$/', '', (string)preg_replace('/\..*$/', '', $at));
    $hier = strpos($at, '.') !== false ? substr($at, strpos($at, '.') + 1) : '';
    $hits = []; $best = 0;
    foreach ($P as $name => $r) {
        $off = isset($r['Enabled']) && (int)$r['Enabled'] === 0;
        $why = '';
        if ($atBase !== '' && $atBase === $name) $why = 'it is the @BBS';
        elseif ($atBase !== '' && in_array($atBase, $split($r['ATCalls'] ?? ''), true)) $why = 'ATCalls ' . $atBase;
        elseif ($to !== '' && in_array($to, $split($r['TOCalls'] ?? ''), true)) $why = 'TOCalls ' . $to;
        if ($why !== '') { $hits[] = ['name' => $name, 'why' => $why, 'off' => $off, 'len' => 1000]; continue; }
        if ($hier === '') continue;
        foreach ($split($r['HRoutesP'] ?? '') as $h) {
            if ($hier === $h || str_ends_with($hier, '.' . $h)) {
                $len = strlen($h);
                $hits[] = ['name' => $name, 'why' => 'HRoutesP ' . $h, 'off' => $off, 'len' => $len];
            }
        }
    }
    if (!$hits) return ['partners' => [], 'known' => true];
    $best = max(array_column($hits, 'len'));
    $hits = array_values(array_filter($hits, fn($x) => $x['len'] === $best));
    return ['partners' => $hits, 'known' => true];
}

/** Adds 'attempts' / 'route' / 'user_seen' to each row of a report. */
function stalled_add_evidence(PDO $pdo, array $rep): array {
    if (!$rep['ok'] || !$rep['rows']) { $rep['evidence'] = ['files' => 0]; return $rep; }
    $maxAge = max(array_column($rep['rows'], 'age')) + 2;
    $ev = stalled_log_evidence(min(120, $maxAge));
    $routes = stalled_routes();
    $paused = [];
    $ws = @json_decode((string)@file_get_contents(dirname(__DIR__) . '/cache/watchdog-state.json'), true);
    foreach ((array)($ws['partners'] ?? []) as $k => $v)
        if (is_array($v) && in_array($v['status'] ?? '', ['paused', 'resume_waiting'], true)) $paused[strtoupper($k)] = true;

    // BIDs from the saved text ("Bid: 1234_N3MEL")
    $ids = array_column($rep['rows'], 'id');
    $bids = [];
    foreach (array_chunk($ids, 400) as $chunk) {
        $q = $pdo->prepare('SELECT id, SUBSTRING(body, 1, 3000) AS head FROM bpq_messages WHERE id IN (' . implode(',', array_fill(0, count($chunk), '?')) . ')');
        $q->execute($chunk);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $b)
            if (preg_match('/^Bid:\s*(\S+)/mi', (string)$b['head'], $m)) $bids[(int)$b['id']] = strtoupper($m[1]);
    }
    foreach ($rep['rows'] as &$r) {
        $r['bid'] = $bids[$r['id']] ?? '';
        $att = $r['bid'] !== '' ? ($ev['offers'][$r['bid']] ?? []) : [];
        usort($att, fn($a, $b) => strcmp($a[0], $b[0]));
        $r['attempts'] = ['count' => count($att), 'last' => $att ? end($att) : null,
                          'partners' => array_values(array_unique(array_column($att, 1)))];
        if ($r['kind'] === 'forward' || $r['kind'] === 'unknown') {
            $g = stalled_route_guess($routes, $r['to'], $r['at']);
            foreach ($g['partners'] as &$gp) {
                $gp['paused'] = isset($paused[$gp['name']]);
                $gp['last_try'] = $ev['tries'][$gp['name']]['try'] ?? null;
                $gp['last_ok'] = $ev['tries'][$gp['name']]['ok'] ?? null;
            }
            unset($gp);
            $r['route'] = $g;
        }
        if ($r['kind'] === 'pickup' || $r['kind'] === 'unknown') {
            $r['user_seen'] = $ev['seen'][strtoupper($r['to'])] ?? null;
        }
    }
    unset($r);
    $never = 0; $noroute = 0;
    foreach ($rep['rows'] as $r) {
        if ($r['band'] !== 'in' || $r['kind'] !== 'forward') continue;
        if ($r['bid'] !== '' && $ev['files'] && !$r['attempts']['count']) $never++;
        if (!empty($r['route']['known']) && !$r['route']['partners']) $noroute++;
    }
    $rep['evidence'] = ['files' => $ev['files'], 'first' => $ev['first'], 'dir_ok' => $ev['dir_ok'], 'routes_from' => $routes['source'],
                        'never_offered' => $never, 'no_route' => $noroute];
    return $rep;
}

/** One line: what the logs say about a row ("why it's stuck"). */
function stalled_why(array $r, array $evi): string {
    $ans = ['acc' => 'took it', 'rej' => 'refused it (has it already)', 'def' => 'said later (=)', 'err' => 'error', 'none' => 'no answer (session ended)'];
    $short = fn($ts) => $ts ? gmdate('d-M H:i', (int)strtotime($ts . ' UTC')) : '';   // as BPQ writes dates, log time
    if ($r['kind'] === 'held') return 'Held by BPQ: release or kill it in Mail Mgmt.';
    if ($r['kind'] === 'pickup' || ($r['kind'] === 'unknown' && empty($r['route']['partners']))) {
        if (!($evi['files'] ?? 0)) return 'No BBS logs to check.';
        return !empty($r['user_seen'])
            ? sprintf('%s last connected %s and hasn\'t read it.', $r['to'], $short($r['user_seen']))
            : sprintf('%s hasn\'t connected since %s (logs kept). Wrong call, or not a user here?', $r['to'], $evi['first'] ?? '?');
    }
    $a = $r['attempts'] ?? ['count' => 0];
    $parts = [];
    if (($a['count'] ?? 0) > 0) {
        [$ts, $p, $code] = $a['last'];
        $parts[] = sprintf('Offered %d time%s; last to %s %s: %s.', $a['count'], $a['count'] === 1 ? '' : 's', $p, $short($ts), $ans[$code] ?? $code);
    } elseif ($r['bid'] === '') {
        $parts[] = 'Text not saved yet, so its offers can\'t be traced.';
    } elseif ($evi['files'] ?? 0) {
        $parts[] = sprintf('Never offered to a partner (logs since %s).', $evi['first'] ?? '?');
    }
    $g = $r['route'] ?? ['known' => false, 'partners' => []];
    if ($g['known']) {
        if (!$g['partners']) $parts[] = 'No partner in linmail.cfg takes ' . ($r['at'] ?: $r['to']) . ': add it to a partner\'s ATCalls or HRoutesP.';
        else {
            $w = [];
            foreach ($g['partners'] as $gp) {
                $s = $gp['name'] . ' (' . $gp['why'] . ')';
                if ($gp['off']) $s .= ' is switched off';
                elseif ($gp['paused']) $s .= ' is paused by the Connect Watchdog';
                elseif ($gp['last_try'] && (!$gp['last_ok'] || $gp['last_ok'] < $gp['last_try'])) $s .= ', last connect failed ' . $short($gp['last_try']);
                elseif ($gp['last_ok']) $s .= ', last connected ' . $short($gp['last_ok']);
                $w[] = $s;
            }
            $parts[] = 'Route: ' . implode('; ', $w) . '.';
        }
    }
    return implode(' ', $parts);
}
