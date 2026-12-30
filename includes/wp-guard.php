<?php
/**
 * includes/wp-guard.php — White Pages guard (v1.6.2-p6, asked by K1AJD).
 *
 * Bad White Pages records keep arriving: BPQ learns one from the R: lines of
 * every message it receives (a QTH of "via AREDN Mesh", a "callsign" #NNJ
 * from an address written backwards) and from other BBSes' WP updates, and it
 * can't be stopped on the way in. What can be controlled is whether they
 * leave this BBS in its nightly WP update. The guard (scripts/wp-guard.php,
 * every 15 minutes) makes the safe corrections the White Pages Check suggests,
 * through BPQ's own White Pages editor, before the update goes out:
 *   delete   a record named after a region (#NNJ)
 *   home     a home BBS that is a whole mail address, written backwards, or
 *            has spaces / small letters / empty parts (and, only when
 *            wp_guard.lookup_fixes is on, one completed from other records)
 *   qth      a QTH that is a note, not a place (cleared, both copies)
 * Anything else stays on the White Pages Check page for the sysop.
 * BPQ marks a record saved in its editor as user-entered and changed, so the
 * correction goes out tonight and replaces the bad copy on partners' BBSes.
 *
 * Settings (Admin > Settings > White Pages, config.php 'wp_guard'):
 *   enabled        false: only a preview (what it would do) is kept
 *   lookup_fixes   false: also apply home BBS addresses completed from other records
 *   max_per_run    25:    at most this many changes a run
 * State: cache/wp-guard.json (last preview, the last 300 changes, records that
 * keep coming back). Every change is also in wp-fix.log, as the Fix button's are.
 */
declare(strict_types=1);
require_once __DIR__ . '/wp-check.php';

function wpg_settings(): array {
    $c = (array)bpq_config_section('wp_guard');
    return ['enabled' => !empty($c['enabled']), 'lookup' => !empty($c['lookup_fixes']),
            'max' => max(1, min(200, (int)($c['max_per_run'] ?? 25)))];
}

function wpg_state_file(): string { return dirname(__DIR__) . '/cache/wp-guard.json'; }

function wpg_state(): array {
    $f = wpg_state_file();
    $d = is_readable($f) ? json_decode((string)@file_get_contents($f), true) : null;
    return is_array($d) ? $d + ['log' => [], 'recur' => [], 'preview' => []] : ['log' => [], 'recur' => [], 'preview' => []];
}

function wpg_save(array $st): void {
    $f = wpg_state_file();
    @mkdir(dirname($f), 0775, true);
    if (@file_put_contents($f . '.tmp', json_encode($st)) !== false) @rename($f . '.tmp', $f);
}

/**
 * The changes the guard would make now: [[kind, call, which, to, why, pending], ...]
 * plus 'left' (records with problems it leaves for the sysop). Deletes first,
 * then home BBS fixes, then QTHs; records going out tonight first within each.
 */
function wpg_plan(?array $S = null): array {
    $S = $S ?? wpg_settings();
    $rep = wp_check();
    if (!$rep['ok']) return ['ok' => false, 'error' => $rep['error'], 'actions' => [], 'left' => []];
    $ok = ['mailaddr', 'reorder', 'slip'];
    if ($S['lookup']) $ok[] = 'lookup';
    $A = []; $left = [];
    foreach ($rep['rows'] as $r) {
        $mine = 0;
        if ($r['call'] !== '' && $r['call'][0] === '#') {
            $A[] = ['delete', $r['call'], 0, '', 'a region name, not a callsign', $r['pending']]; $mine++;
        } else {
            foreach ([[1, 'home', 'suggest'], [2, 'home2', 'suggest2']] as [$w, $hk, $sk]) {
                $kind = wpc_suggest_kind($r[$hk], $r[$sk]);
                if ($kind !== '' && in_array($kind, $ok, true)) {
                    $A[] = ['home', $r['call'], $w, $r[$sk], ($w === 2 ? '2nd home BBS ' : 'home BBS ') . '"' . $r[$hk] . '" (' . ['mailaddr' => 'a whole mail address', 'reorder' => 'written backwards', 'slip' => 'spaces, small letters or empty parts', 'lookup' => 'completed from other records'][$kind] . ')', $r['pending']];
                    $mine++;
                }
            }
            if ($r['qfix'])  { $A[] = ['qth', $r['call'], 3, '', 'QTH "' . $r['qth'] . '" is not a place', $r['pending']]; $mine++; }
            if ($r['qfix2']) { $A[] = ['qth', $r['call'], 4, '', '2nd QTH "' . $r['qth2'] . '" is not a place', $r['pending']]; $mine++; }
        }
        // what it doesn't touch: count the problems it has no safe fix for
        $handled = $mine > 0 && ($r['call'][0] ?? '') === '#';
        if (!$handled) {
            $rest = array_values(array_filter($r['problems'], fn($p) => !preg_match('/^(Second )?QTH /', $p)));
            $fixedHome = (bool)array_filter($A, fn($a) => $a[0] === 'home' && $a[1] === $r['call']);
            if ($fixedHome) $rest = array_values(array_filter($rest, fn($p) => !preg_match('/^(Second )?[Hh]ome BBS /', $p)));
            if ($rest) $left[] = ['call' => $r['call'], 'problems' => $rest, 'pending' => $r['pending']];
        }
    }
    $order = ['delete' => 0, 'home' => 1, 'qth' => 2];
    usort($A, fn($a, $b) => [$order[$a[0]], !$a[5], $a[1]] <=> [$order[$b[0]], !$b[5], $b[1]]);
    return ['ok' => true, 'actions' => $A, 'left' => $left, 'total' => $rep['total']];
}

/** Run once: apply ($apply) or only preview. Returns the summary and saves the state. */
function wpg_run(bool $apply, string $actor = 'wp-guard'): array {
    $S = wpg_settings();
    $st = wpg_state();
    $plan = wpg_plan($S);
    $now = time();
    $st['ts'] = $now; $st['enabled'] = $S['enabled'];
    if (!$plan['ok']) { $st['error'] = $plan['error']; wpg_save($st); return ['ok' => false, 'error' => $plan['error']]; }
    unset($st['error']);
    $st['preview'] = array_map(fn($a) => ['kind' => $a[0], 'call' => $a[1], 'which' => $a[2], 'to' => $a[3], 'why' => $a[4], 'pending' => $a[5]], $plan['actions']);
    $st['left'] = $plan['left'];
    $done = 0; $failed = 0; $results = [];
    if ($apply) {
        foreach (array_slice($plan['actions'], 0, $S['max']) as [$kind, $call, $which, $to, $why]) {
            $r = $kind === 'delete' ? wp_delete($call, $actor) : wp_fix($call, $which, $to, $actor);
            $ok = !empty($r['ok']);
            $ok ? $done++ : $failed++;
            $key = $call . '|' . $kind . ($which ? $which : '');
            if ($ok && empty($r['already'])) {
                $seen = $st['recur'][$key] ?? ['n' => 0, 'first' => $now];
                $seen['n']++; $seen['last'] = $now; $seen['why'] = $why;
                $st['recur'][$key] = $seen;
            }
            $st['log'][] = ['t' => $now, 'kind' => $kind, 'call' => $call, 'why' => $why, 'to' => $to, 'ok' => $ok, 'error' => $ok ? '' : (string)($r['error'] ?? '')];
            $results[] = [$kind, $call, $ok, $ok ? '' : (string)($r['error'] ?? '')];
            // BPQ's web server refused a session: no point trying the rest now
            if (!$ok && str_contains((string)($r['error'] ?? ''), 'session')) break;
        }
        $st['last_apply'] = $now;
        if ($done) { $p2 = wpg_plan($S); if ($p2['ok']) { $st['preview'] = array_map(fn($a) => ['kind' => $a[0], 'call' => $a[1], 'which' => $a[2], 'to' => $a[3], 'why' => $a[4], 'pending' => $a[5]], $p2['actions']); $st['left'] = $p2['left']; } }
    }
    $st['log'] = array_slice($st['log'], -300);
    // forget records not seen again for 30 days
    $st['recur'] = array_filter($st['recur'], fn($x) => $now - (int)($x['last'] ?? 0) < 30 * 86400);
    wpg_save($st);
    return ['ok' => true, 'applied' => $apply, 'done' => $done, 'failed' => $failed, 'results' => $results,
            'planned' => count($plan['actions']), 'left' => count($plan['left'])];
}
