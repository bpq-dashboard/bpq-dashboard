#!/usr/bin/env php
<?php
/**
 * nws-auto-post.php — post new NWS Warnings / Watches to the BBS as bulletins
 * (2026-10-26)
 *
 * Every run (systemd timer, every 5 minutes) it:
 *   1. reads the active NWS alerts for one state from api.weather.gov,
 *      FIRST ISSUES ONLY (message_type=alert: no updates, extensions or
 *      cancellations) and real alerts only (status=actual: no tests);
 *   2. keeps the event types configured (default: names ending in
 *      "Warning" or "Watch"), minus any excluded by name;
 *   3. skips anything already over (ends, or expires when there is no end,
 *      is in the past) and anything it has posted before;
 *   4. combines a watch that several NWS offices each issued (same watch
 *      number, e.g. Tornado Watch 123 from Peachtree City, Tallahassee and
 *      Charleston) into ONE bulletin. It waits `watch_hold_minutes` after
 *      the first piece so the other offices' pieces can arrive. Tropical
 *      (hurricane / tropical storm) watches and warnings are combined the
 *      same way, by storm;
 *   5. posts each one to the BBS with SB (bulletin), through the Email
 *      Client's own send code and the shared BBS lock, so it never logs in
 *      at the same time as the Email Client or fetch-message-bodies.
 *
 * Settings: config.php 'nws' => ['auto_post' => [...]]  (see config.php.example;
 * install.sh asks for the state). Nothing posts unless 'enabled' => true and
 * 'area' is a state code. destination defaults to WX@<area>.
 *
 * v1.6.1-p45 (asked by N3MEL), all optional:
 *   'call_areas'   => ['1','2','3','4','6','7'],  FCC call districts, each to
 *   'route_destination' => 'WX@RN{n}BBS',          its own address ({n} = district);
 *   'routes'       => [['name' => 'PA', 'states' => ['PA'], 'destination' => 'WX@PA'], ...],
 *                     more regions of your own (added to call_areas);
 *   'also'         => [['events' => ['Tornado Watch'], 'destination' => 'WX@USA']],
 *                     extra copies of these events, once, with every area;
 *   'immediate'    => event words that always post at once (Tornado, Severe
 *                     Thunderstorm, Flash Flood, Hurricane ...);
 *   'digest_times' => ['06:00', '18:00']: everything else goes into one digest
 *                     bulletin per region at these local times ([] = all at once);
 *   'changes_every_minutes' => 60 (p46, with digests): between digests, a short
 *                     bulletin per region of what is NEW, EXTENDED or ENDED,
 *                     at most this often and only when something changed;
 *   'digest_max_bytes' => 4500: the longest digest message (1.6.2-p4); a longer
 *                   digest goes in parts. Keep it ~300 below the partners' bulletin
 *                   limit (MSGTYPES ... B5000 in their connect scripts).
 *   'max_bytes'    => 2500: a longer bulletin keeps WHAT/WHEN/IMPACTS, counts
 *                     the WHERE zones, shortens the instructions, adds the link.
 * With call_areas/routes set, 'area' and 'destination' are not needed.
 *
 * State: cache/nws-auto-post-state.json (what was posted; entries dropped
 * 2 days after the alert ends). Log: logs/nws-auto-post.log (alerts seen,
 * decisions, and the BBS dialogue). One summary line on stdout → journalctl.
 *
 * RUN MANUALLY (as www-data):
 *   php nws-auto-post.php              # normal run (what the timer does)
 *   php nws-auto-post.php --dry-run    # show what would post; post/record nothing
 *   php nws-auto-post.php --seed       # mark everything active now as posted,
 *                                      #   without posting (first install, optional)
 *   php nws-auto-post.php --verbose    # print every decision, not just the summary
 *   php nws-auto-post.php --file=alerts.json   # read alerts from a saved
 *                                      #   api.weather.gov reply (testing)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('This script is for command-line/systemd use only.');
}

// ─── Args ────────────────────────────────────────────────────────────
$opt = ['dry' => false, 'seed' => false, 'verbose' => false, 'file' => null, 'now' => null];
foreach (array_slice($argv, 1) as $a) {
    if ($a === '--dry-run')                    $opt['dry'] = true;
    elseif ($a === '--seed')                   $opt['seed'] = true;
    elseif ($a === '--verbose' || $a === '-v') $opt['verbose'] = true;
    elseif (preg_match('/^--file=(.+)$/', $a, $m)) $opt['file'] = $m[1];
    elseif (preg_match('/^--now=(.+)$/', $a, $m))  $opt['now'] = strtotime($m[1]);   // testing
    elseif ($a === '--help' || $a === '-h') {
        echo "Usage: php nws-auto-post.php [--dry-run] [--seed] [--verbose] [--file=alerts.json]\n";
        exit(0);
    } else {
        fwrite(STDERR, "Unknown option: $a (try --help)\n");
        exit(2);
    }
}

// ─── Load the dashboard's config + the Email Client's BBS send code ──
$webRoot = dirname(__DIR__);
if ($opt['file'] !== null && $opt['file'][0] !== '/') $opt['file'] = getcwd() . '/' . $opt['file'];   // before chdir
chdir($webRoot);
$_SERVER['REQUEST_METHOD'] = $_SERVER['REQUEST_METHOD'] ?? 'CLI';   // bootstrap.php reads these
$_SERVER['PHP_SELF']       = $_SERVER['PHP_SELF'] ?? '/scripts/nws-auto-post.php';
define('BPQ_MESSAGES_LIB', true);
require $webRoot . '/bbs-messages.php';   // $config, sendMessage(), bpqTelnetLock(), logMessage()

$config['log_file'] = bpq_app_log('nws-auto-post.log');   // v1.5.19: /var/log/bpq-dashboard

$ap = (array)getConfig('nws', 'auto_post', []);
$S = [
    'enabled'      => (bool)($ap['enabled'] ?? false),
    'area'         => strtoupper(trim((string)($ap['area'] ?? ''))),
    'destination'  => strtoupper(trim((string)($ap['destination'] ?? ''))),
    'events'       => array_values(array_filter((array)($ap['events'] ?? ['Warning', 'Watch']))),
    'exclude'      => array_map('strtoupper', (array)($ap['exclude'] ?? [])),
    'watch_hold'   => max(0, (int)($ap['watch_hold_minutes'] ?? 10)) * 60,
    'max_per_run'  => max(1, (int)($ap['max_per_run'] ?? 10)),
    'timezone'     => (string)($ap['timezone'] ?? 'America/New_York'),
    'from'         => strtoupper((string)getConfig('station', 'callsign', 'N0CALL')),
    'email'        => (string)getConfig('station', 'email', ''),
];
if ($S['destination'] === '' && $S['area'] !== '') $S['destination'] = 'WX@' . $S['area'];   // e.g. WX@GA

// ─── p45: regions, extra copies, timing, size ────────────────────────
const CALL_DISTRICTS = [   // FCC amateur call districts (lower 48 + DC)
    '1' => ['CT', 'ME', 'MA', 'NH', 'RI', 'VT'],
    '2' => ['NJ', 'NY'],
    '3' => ['DE', 'DC', 'MD', 'PA'],
    '4' => ['AL', 'FL', 'GA', 'KY', 'NC', 'SC', 'TN', 'VA'],
    '5' => ['AR', 'LA', 'MS', 'NM', 'OK', 'TX'],
    '6' => ['CA'],
    '7' => ['AZ', 'ID', 'MT', 'NV', 'OR', 'UT', 'WA', 'WY'],
    '8' => ['MI', 'OH', 'WV'],
    '9' => ['IL', 'IN', 'WI'],
    '0' => ['CO', 'IA', 'KS', 'MN', 'MO', 'NE', 'ND', 'SD'],
];
$ROUTES = [];   // each: name, states[], destination, events[] (empty = all wanted), all_areas, legacy
$cleanStates = fn($l) => array_values(array_unique(array_filter(array_map(fn($x) => strtoupper(trim((string)$x)), (array)$l), fn($x) => preg_match('/^[A-Z]{2}$/', $x))));
$rdest = strtoupper(trim((string)($ap['route_destination'] ?? 'WX@RN{n}BBS')));
foreach ((array)($ap['call_areas'] ?? []) as $n) {
    $n = (string)$n;
    if (!isset(CALL_DISTRICTS[$n])) fail("nws.auto_post.call_areas: '$n' is not a call district (0-9)");
    $ROUTES[] = ['name' => "call area $n", 'states' => CALL_DISTRICTS[$n], 'destination' => str_replace('{N}', $n, $rdest), 'events' => [], 'all_areas' => false, 'legacy' => false];
}
foreach ((array)($ap['routes'] ?? []) as $i => $r) {
    $st = $cleanStates($r['states'] ?? []);
    $d = strtoupper(trim((string)($r['destination'] ?? '')));
    if (!$st || $d === '') fail("nws.auto_post.routes[$i] needs 'states' and 'destination'");
    $ROUTES[] = ['name' => (string)($r['name'] ?? implode(',', $st)), 'states' => $st, 'destination' => $d, 'events' => [], 'all_areas' => false, 'legacy' => false];
}
if (!$ROUTES && $S['area'] !== '') {   // the pre-p45 setting: one state, one address (state keys unchanged)
    $ROUTES[] = ['name' => $S['area'], 'states' => [$S['area']], 'destination' => $S['destination'], 'events' => [], 'all_areas' => false, 'legacy' => true];
}
$allStates = [];
foreach ($ROUTES as $r) $allStates = array_merge($allStates, $r['states']);
$allStates = array_values(array_unique($allStates));
foreach ((array)($ap['also'] ?? []) as $i => $a) {
    $ev = array_values(array_filter(array_map('trim', (array)($a['events'] ?? []))));
    $d = strtoupper(trim((string)($a['destination'] ?? '')));
    if (!$ev || $d === '') fail("nws.auto_post.also[$i] needs 'events' and 'destination'");
    $ROUTES[] = ['name' => "$d copies", 'states' => $allStates, 'destination' => $d, 'events' => $ev, 'all_areas' => true, 'legacy' => false, 'also' => true];
}
$S['immediate'] = array_values(array_filter((array)($ap['immediate'] ?? ['Tornado', 'Severe Thunderstorm', 'Flash Flood', 'Hurricane', 'Tropical Storm', 'Storm Surge', 'Extreme Wind', 'Tsunami', 'Blizzard', 'Ice Storm'])));
$S['digest_times'] = array_values(array_filter((array)($ap['digest_times'] ?? []), fn($t) => preg_match('/^\d{1,2}:\d{2}$/', (string)$t)));
$S['max_bytes'] = max(800, (int)($ap['max_bytes'] ?? 2500));
$S['changes_every'] = max(0, (int)($ap['changes_every_minutes'] ?? 0));
// 1.6.2-p4: the longest digest message. Partners' connect scripts limit
// bulletins (MSGTYPES ... B5000 = 5000 bytes) and BPQ adds its own lines when
// it stores a message (about 130 bytes), so a 5000-byte digest never forwards
// but stays counted in the partner's queue. A longer digest is sent in parts.
$S['digest_max'] = max(1000, min(20000, (int)($ap['digest_max_bytes'] ?? 4500)));
// p49: bulletins of these kinds are killed on this BBS once NWS says the alert
// is over (ended, cancelled or expired), so a copy still waiting in a
// forwarding queue is never sent late. [] = never.
$S['withdraw'] = array_values(array_filter(array_map('trim', (array)($ap['withdraw_when_over'] ?? ['Tornado'])), 'strlen'));   // p46: 60 = an hourly changes bulletin (digest mode only)

$NOW       = $opt['now'] ?: time();
$stateFile = $webRoot . '/cache/nws-auto-post-state.json';
$runLock   = $webRoot . '/cache/nws-auto-post.lock';

const BBS_LOCK_WAIT  = 150;   // seconds to wait for the Email Client / body fetcher
const MAX_ATTEMPTS   = 3;     // per bulletin, so a BBS that answers oddly can't cause repeats
const POST_GAP_US    = 3000000;
const KEEP_AFTER_END = 172800; // keep state 2 days after an alert ends

function out($line)  { echo $line, "\n"; logMessage($line); }
function vlog($line) { global $opt; logMessage($line); if ($opt['verbose'] || $opt['dry']) echo $line, "\n"; }
function fail($msg)  { fwrite(STDERR, "nws-auto-post: $msg\n"); @logMessage("ERROR: $msg"); exit(1); }

if (!$S['enabled'] && !$opt['dry'] && !$opt['seed']) {
    echo "nws-auto-post: disabled (config.php nws.auto_post.enabled is not true); nothing done\n";
    exit(0);
}
if (!$ROUTES) fail("Set config.php nws.auto_post.area to your 2-letter state code (e.g. 'GA'), or call_areas / routes; now '{$S['area']}'");
foreach ($ROUTES as $r) if (!preg_match('/^[A-Z0-9][A-Z0-9_.#@-]{0,59}$/', $r['destination'])) fail("Invalid destination '{$r['destination']}' ({$r['name']})");
try { $TZ = new DateTimeZone($S['timezone']); } catch (Exception $e) { $TZ = new DateTimeZone('America/New_York'); }

// One run at a time (cron could overlap a slow run; systemd never does).
$rl = @fopen($runLock, 'c');
if ($rl && !flock($rl, LOCK_EX | LOCK_NB)) { echo "nws-auto-post: previous run still going; skipped\n"; exit(0); }

// ─── State ───────────────────────────────────────────────────────────
$state = ['posted' => [], 'attempts' => []];
if (is_file($stateFile)) {
    $j = json_decode((string)file_get_contents($stateFile), true);
    if (is_array($j)) $state = array_merge($state, $j);
}
function saveState() {
    global $state, $stateFile, $opt;
    if ($opt['dry']) return;
    $tmp = $stateFile . '.tmp';
    if (@file_put_contents($tmp, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false
        || !@rename($tmp, $stateFile)) {
        fail("Cannot write $stateFile (is cache/ writable by " . get_current_user() . "?)");
    }
}
// Drop entries for alerts that ended more than 2 days ago.
foreach ($state['posted'] as $k => $p) {
    $waiting = !empty($p['msg']) && empty($p['withdrawn']) && ($p['at'] ?? 0) + 3 * 86400 > $NOW;   // p49: still to be withdrawn
    if (!$waiting && ($p['ends'] ?? 0) + KEEP_AFTER_END < $NOW) unset($state['posted'][$k]);
}
foreach ($state['attempts'] as $k => $a) {
    if (($a['last'] ?? 0) + KEEP_AFTER_END < $NOW) unset($state['attempts'][$k]);
}

// ─── Fetch ───────────────────────────────────────────────────────────
function fetchAlerts($area = null) {
    global $S, $opt;
    $area = $area ?? $S['area'];
    if ($opt['file']) {
        $raw = @file_get_contents($opt['file']);
        if ($raw === false) fail("Cannot read {$opt['file']}");
    } else {
        // p46: every active message (first issues AND updates): only first issues post
        // one by one, but digests and the hourly changes bulletin need the updates too
        $url = 'https://api.weather.gov/alerts/active?area=' . $area . '&status=actual';
        // api.weather.gov asks for a User-Agent that identifies the
        // application and a contact.
        $ua  = "BPQ-Dashboard nws-auto-post ({$S['from']}" . ($S['email'] !== '' ? ", {$S['email']}" : '') . ')';
        $ctx = stream_context_create(['http' => [
            'method'  => 'GET',
            'header'  => "User-Agent: $ua\r\nAccept: application/geo+json\r\n",
            'timeout' => 30,
            'ignore_errors' => true,
        ]]);
        $raw = @file_get_contents($url, false, $ctx);
        $status = 0;
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) $status = (int)$m[1];
        }
        if ($raw === false || $status !== 200) {
            throw new RuntimeException("api.weather.gov fetch for $area failed (HTTP $status)" . ($raw ? ': ' . substr(cleanLog($raw), 0, 200) : ''));
        }
    }
    $j = json_decode($raw, true);
    if (!is_array($j) || !isset($j['features']) || !is_array($j['features'])) throw new RuntimeException("api.weather.gov reply for $area has no \"features\" list");
    return $j['features'];
}

// ─── Alert helpers ───────────────────────────────────────────────────
function ts($iso) { $t = $iso ? strtotime($iso) : false; return $t === false ? null : $t; }

/** When the alert is over: its event end, else its message expiry. */
function alertEnd(array $p) { return ts($p['ends'] ?? null) ?? ts($p['expires'] ?? null); }

/** First P-VTEC string's parts, or null. */
function vtec(array $p) {
    foreach ((array)($p['parameters']['VTEC'] ?? []) as $v) {
        if (preg_match('#/[OTEX]\.([A-Z]{3})\.([A-Z]{4})\.([A-Z]{2})\.([A-Z])\.(\d{4})\.#', $v, $m)) {
            return ['action' => $m[1], 'office' => $m[2], 'phen' => $m[3], 'sig' => $m[4], 'etn' => (int)$m[5]];
        }
    }
    return null;
}

/**
 * Key for one bulletin. Watches (sig A) carry a national watch number
 * shared by every office's piece; tropical products use national storm
 * numbers (ETN 1001+). Those are combined across offices. Everything else
 * is one bulletin per NWS alert.
 */
function groupKey(array $p, $id) {
    $v = vtec($p);
    if ($v && ($v['sig'] === 'A' || $v['etn'] >= 1000)) {
        return 'vtec:' . $v['phen'] . '.' . $v['sig'] . '.' . sprintf('%04d', $v['etn']) . ':' . strtoupper((string)($p['event'] ?? ''));
    }
    return 'id:' . $id;
}

function wanted(array $p) {
    global $S;
    $event = trim((string)($p['event'] ?? ''));
    if ($event === '') return 'no event name';
    if (in_array(strtoupper($event), $S['exclude'], true)) return 'excluded by name';
    foreach ($S['events'] as $suffix) {
        if (preg_match('/\b' . preg_quote($suffix, '/') . '$/i', $event)) return true;
    }
    return 'not ' . implode('/', $S['events']);
}

/** "Oct 26, 6:29 PM EDT" in the configured time zone. */
function fmtTime($t) {
    global $TZ;
    if (!$t) return 'Not specified';
    return (new DateTime('@' . $t))->setTimezone($TZ)->format('M j, g:i A T');
}

/** Plain ASCII: BBS clients and RF forwarding don't all cope with UTF-8. */
function ascii($s) {
    $s = str_replace(["\u{2018}", "\u{2019}", "\u{201C}", "\u{201D}", "\u{2013}", "\u{2014}", "\u{2026}", "\u{00B0}"],
                     ["'", "'", '"', '"', '-', '-', '...', ' deg'], (string)$s);
    $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    $s = ($t === false) ? $s : $t;
    $s = preg_replace('/[^\x09\x0A\x0D\x20-\x7E]/', '', $s);
    return str_replace("\r", '', $s);
}

/** Areas from areaDesc, kept to the given states when the list says which state each is in (null = all). */
function areaList(array $pieces, $states = null) {
    global $S;
    if ($states === null) $states = [$S['area']];
    $all = [];
    foreach ($pieces as $p) {
        foreach (explode(';', (string)($p['areaDesc'] ?? '')) as $a) {
            $a = trim(preg_replace('/\s+/', ' ', ascii($a)));
            if ($a !== '' && !in_array($a, $all, true)) $all[] = $a;
        }
    }
    $withState = array_filter($all, function ($a) { return preg_match('/, [A-Z]{2}$/', $a); });
    if ($all && count($withState) === count($all)) {
        if (!$states) return $all;
        $mine = array_values(array_filter($all, function ($a) use ($states) { return in_array(substr($a, -2), $states, true); }));
        if ($mine) return $mine;
    }
    return $all;
}

/**
 * p48: an alert's area names grouped by state, for digests and changes
 * bulletins: zone names ("Cherokee; Clay") get their state from the UGC codes
 * (NWS lists them in the same order), county names ("Baldwin, AL") from their
 * suffix. Only the given states when any match. [ST => [names]], states sorted.
 */
function areasByState(array $pieces, array $states) {
    $by = [];
    foreach ($pieces as $p) {
        $names = array_values(array_filter(array_map(fn($a) => trim(preg_replace('/\s+/', ' ', ascii($a))), explode(';', (string)($p['areaDesc'] ?? ''))), 'strlen'));
        $ugc = array_values((array)($p['geocode']['UGC'] ?? []));
        $one = alertStates($p);
        foreach ($names as $i => $n) {
            if (preg_match('/^(.*), ([A-Z]{2})$/', $n, $m)) { $st = $m[2]; $n = $m[1]; }
            elseif (count($ugc) === count($names) && preg_match('/^([A-Z]{2})[ZC]\d{3}$/', (string)$ugc[$i], $m)) $st = $m[1];
            elseif (count($one) === 1) $st = $one[0];
            else $st = '';
            if (!in_array($n, $by[$st] ?? [], true)) $by[$st][] = $n;
        }
    }
    if ($states) {
        $mine = array_intersect_key($by, array_flip($states));
        if ($mine) $by = $mine + (isset($by['']) ? ['' => $by['']] : []);
    }
    ksort($by);
    if (isset($by[''])) { $u = $by['']; unset($by['']); $by[''] = $u; }   // unknown state last
    return $by;
}

/** "AL: Coffee; Dale; FL: Bay" (at most $max names in all). */
function areasText(array $by, $max = 8) {
    $parts = []; $shown = 0; $total = 0;
    foreach ($by as $st => $names) {
        $total += count($names);
        $take = array_slice($names, 0, max(0, $max - $shown));
        $shown += count($take);
        if ($take) $parts[] = ($st !== '' ? "$st: " : '') . implode('; ', $take);
    }
    return implode('; ', $parts) . ($total > $shown ? '; +' . ($total - $shown) . ' more' : '');
}

const STATE_NAMES = ['AL' => 'ALABAMA', 'AZ' => 'ARIZONA', 'AR' => 'ARKANSAS', 'CA' => 'CALIFORNIA', 'CO' => 'COLORADO', 'CT' => 'CONNECTICUT',
    'DE' => 'DELAWARE', 'DC' => 'DISTRICT OF COLUMBIA', 'FL' => 'FLORIDA', 'GA' => 'GEORGIA', 'ID' => 'IDAHO', 'IL' => 'ILLINOIS', 'IN' => 'INDIANA',
    'IA' => 'IOWA', 'KS' => 'KANSAS', 'KY' => 'KENTUCKY', 'LA' => 'LOUISIANA', 'ME' => 'MAINE', 'MD' => 'MARYLAND', 'MA' => 'MASSACHUSETTS',
    'MI' => 'MICHIGAN', 'MN' => 'MINNESOTA', 'MS' => 'MISSISSIPPI', 'MO' => 'MISSOURI', 'MT' => 'MONTANA', 'NE' => 'NEBRASKA', 'NV' => 'NEVADA',
    'NH' => 'NEW HAMPSHIRE', 'NJ' => 'NEW JERSEY', 'NM' => 'NEW MEXICO', 'NY' => 'NEW YORK', 'NC' => 'NORTH CAROLINA', 'ND' => 'NORTH DAKOTA',
    'OH' => 'OHIO', 'OK' => 'OKLAHOMA', 'OR' => 'OREGON', 'PA' => 'PENNSYLVANIA', 'RI' => 'RHODE ISLAND', 'SC' => 'SOUTH CAROLINA',
    'SD' => 'SOUTH DAKOTA', 'TN' => 'TENNESSEE', 'TX' => 'TEXAS', 'UT' => 'UTAH', 'VT' => 'VERMONT', 'VA' => 'VIRGINIA', 'WA' => 'WASHINGTON',
    'WV' => 'WEST VIRGINIA', 'WI' => 'WISCONSIN', 'WY' => 'WYOMING', 'AK' => 'ALASKA', 'HI' => 'HAWAII', 'PR' => 'PUERTO RICO'];

/**
 * p48: the digest's list, one heading per state, each alert under every state
 * it covers (with that state's areas only); identical lines in a state merged.
 */
function digestLines(array $items) {
    $per = [];
    foreach ($items as $it) {
        foreach ($it['by'] as $st => $names) {
            $line = '- ' . $it['event'] . ' until ' . fmtTime($it['ends']);
            if (!isset($per[$st][$line])) { $per[$st][$line] = ['line' => $line, 'names' => [], 'n' => 0, 'same' => 0, 'event' => $it['event'], 'ends' => $it['ends']]; }
            $r = &$per[$st][$line];
            $new = array_diff($names, $r['names']);
            if ($r['n'] && !$new) $r['same']++;          // the same areas again (e.g. two river warnings)
            $r['names'] = array_merge($r['names'], array_values($new));
            $r['n']++;
            unset($r);
        }
    }
    ksort($per);
    if (isset($per[''])) { $u = $per['']; unset($per['']); $per[''] = $u; }
    $out = [];
    foreach ($per as $st => $rows) {
        uasort($rows, fn($a, $b) => strcmp($a['event'], $b['event']) ?: $a['ends'] <=> $b['ends']);
        $out[] = $st === '' ? 'OTHER AREAS:' : (STATE_NAMES[$st] ?? $st) . ':';
        foreach ($rows as $r) {
            $nm = $r['names'];
            $out[] = $r['line'] . ($r['same'] ? ' (' . ($r['same'] + 1) . ' alerts)' : '');
            $out[] = '  ' . implode('; ', array_slice($nm, 0, 12)) . (count($nm) > 12 ? '; +' . (count($nm) - 12) . ' more' : '');
        }
        $out[] = '';
    }
    return $out;
}

/** 1.6.2-p4: size of a bulletin as BPQ will count it (line ends become CR LF). */
function digestBytes(string $body): int { return strlen($body) + substr_count($body, "\n"); }

/**
 * 1.6.2-p4: the digest as one or more bulletins, each at most $max bytes as BPQ
 * counts them. Split between states where it can, else between alerts; the
 * header goes on every part (with PART i OF n), the footer on the last.
 * At most 6 parts; anything past that ends with "[more at weather.gov]".
 */
function digestParts(array $lines, array $head, array $foot, int $max): array {
    // blocks: a state heading with its alerts, split again into alert pairs when one state alone is too big
    $blocks = []; $cur = [];
    foreach ($lines as $l) { if ($l === '') { if ($cur) { $blocks[] = $cur; $cur = []; } } else $cur[] = $l; }
    if ($cur) $blocks[] = $cur;
    $room = $max - digestBytes(wrapText(implode("\n", array_merge($head, ['PART 10 OF 10', ''], $foot)))) - 40;
    $room = max(300, $room);
    $units = [];
    foreach ($blocks as $b) {
        $t = wrapText(implode("\n", $b));
        if (digestBytes($t) <= $room) { $units[] = $b; continue; }
        $title = array_shift($b); $piece = [$title];
        for ($i = 0; $i < count($b); $i += 2) {
            $pair = array_slice($b, $i, 2);
            if (count($piece) > 1 && digestBytes(wrapText(implode("\n", array_merge($piece, $pair)))) > $room) { $units[] = $piece; $piece = [$title . ' (cont.)']; }
            $piece = array_merge($piece, $pair);
        }
        $units[] = $piece;
    }
    $groups = []; $g = [];
    foreach ($units as $u) {
        $try = array_merge($g, $g ? [''] : [], $u);
        if ($g && digestBytes(wrapText(implode("\n", $try))) > $room) { $groups[] = $g; $g = $u; } else $g = $try;
    }
    if ($g || !$groups) $groups[] = $g;
    $more = count($groups) > 6;
    if ($more) $groups = array_slice($groups, 0, 6);
    $n = count($groups); $out = [];
    foreach ($groups as $i => $gl) {
        $L = $head;
        if ($n > 1) $L[] = 'PART ' . ($i + 1) . " OF $n";
        $L[] = '';
        $L = array_merge($L, $gl, ['']);
        if ($i === $n - 1) { if ($more) $L[] = '[more at weather.gov]'; $L = array_merge($L, $foot); }
        else $L[] = 'Continued in part ' . ($i + 2) . ' of ' . $n . '.';
        $body = wrapText(implode("\n", $L));
        if (digestBytes($body) > $max) $body = rtrim(substr($body, 0, $max - substr_count($body, "\n") - 30)) . "\n[more at weather.gov]";
        $out[] = $body;
    }
    return $out;
}

function wrapText($text, $width = 79) {
    $out = [];
    foreach (explode("\n", $text) as $line) {
        $line = rtrim($line);
        $out[] = strlen($line) > $width ? wordwrap($line, $width, "\n", true) : $line;
    }
    return implode("\n", $out);
}

function buildSubject(array $pieces, array $areas, $vt, $grouped) {
    $p = $pieces[0];
    $subject = 'NWS ' . ascii($p['event'] ?? 'WEATHER ALERT');
    if ($grouped && $vt && $vt['sig'] === 'A' && $vt['etn'] < 1000) $subject .= ' ' . $vt['etn'];
    if ($areas) {
        $subject .= ' - ' . $areas[0];
        if (count($areas) > 1) $subject .= ' +' . (count($areas) - 1);
    }
    $subject = trim(preg_replace('/\s+/', ' ', $subject));
    return strlen($subject) > 60 ? rtrim(substr($subject, 0, 57)) . '...' : $subject;
}

function buildBody(array $pieces, array $areas) {
    global $S;
    $p = $pieces[0];
    $offices = [];
    foreach ($pieces as $q) {
        $n = trim(ascii($q['senderName'] ?? ''));
        if ($n !== '' && !in_array($n, $offices, true)) $offices[] = $n;
    }
    $start = min(array_map(function ($q) { return ts($q['onset'] ?? null) ?? ts($q['effective'] ?? null) ?? ts($q['sent'] ?? null); }, $pieces));
    $end   = max(array_map('alertEnd', $pieces));

    $lines = [
        'NWS ' . strtoupper(ascii($p['event'] ?? 'WEATHER ALERT')),
        'FROM: ' . $S['from'],
        'ISSUED BY: ' . ($offices ? implode('; ', $offices) : 'National Weather Service'),
        'TIME: ' . fmtTime($start),
        'EXPIRES: ' . fmtTime($end),
        '',
    ];
    if (!empty($p['headline'])) { $lines[] = ascii($p['headline']); $lines[] = ''; }
    $lines[] = 'AREAS (' . count($areas) . '): ' . implode('; ', $areas);
    $lines[] = '';
    if (count($pieces) === 1) {
        $desc = trim(ascii($p['description'] ?? ''));
        if ($desc !== '') { $lines[] = $desc; $lines[] = ''; }
    }
    $lines[] = 'INSTRUCTIONS:';
    $lines[] = trim(ascii($p['instruction'] ?? '')) ?: 'Follow local emergency guidance';
    $lines[] = '';
    $lines[] = 'Automatic bulletin from api.weather.gov. Check weather.gov for updates.';
    $lines[] = '73 de ' . $S['from'];

    $body = wrapText(implode("\n", $lines));
    // Never let the body end the message early or carry a Ctrl-Z.
    $body = preg_replace('#^\s*/ex\s*$#mi', ' /EX', $body);
    return str_replace("\x1A", '', $body);
}

/**
 * p45: the bulletin within max_bytes. NWS texts use "* WHAT...", "* WHERE...",
 * "* WHEN...", "* IMPACTS..." paragraphs: keep WHAT, WHEN and IMPACTS, say how
 * many zones WHERE covers (the AREAS line already names them), shorten a long
 * AREAS list and the instructions, and point to the full alert.
 */
function fitBody(array $pieces, array $areas) {
    global $S;
    $body = buildBody($pieces, $areas);
    if (strlen($body) <= $S['max_bytes']) return $body;
    $p = $pieces[0];
    $keep = [];
    $desc = trim(ascii($p['description'] ?? ''));
    foreach (preg_split('/\n\s*\n/', $desc) as $para) {
        $t = trim($para);
        if ($t === '') continue;
        if (preg_match('/^\*\s*(WHAT|WHEN|IMPACTS?|HAZARD|SOURCE)\b/i', $t)) $keep[] = preg_replace('/\s+/', ' ', $t);
        elseif (preg_match('/^\*\s*WHERE\b/i', $t)) $keep[] = '* WHERE...' . count($areas) . ' zone(s), listed above.';
    }
    if (!$keep && $desc !== '') $keep[] = mb_strimwidth(preg_replace('/\s+/', ' ', $desc), 0, 600, '...');
    $areaTxt = implode('; ', array_slice($areas, 0, 25)) . (count($areas) > 25 ? '; +' . (count($areas) - 25) . ' more' : '');
    $offices = [];
    foreach ($pieces as $q) { $n = trim(ascii($q['senderName'] ?? '')); if ($n !== '' && !in_array($n, $offices, true)) $offices[] = $n; }
    $start = min(array_map(function ($q) { return ts($q['onset'] ?? null) ?? ts($q['effective'] ?? null) ?? ts($q['sent'] ?? null); }, $pieces));
    $end   = max(array_map('alertEnd', $pieces));
    $link = preg_match('#^https://api\.weather\.gov/alerts/#', (string)($p['@id'] ?? '')) ? $p['@id'] : 'https://alerts.weather.gov';
    $lines = ['NWS ' . strtoupper(ascii($p['event'] ?? 'WEATHER ALERT')), 'FROM: ' . $S['from'],
        'ISSUED BY: ' . ($offices ? implode('; ', array_slice($offices, 0, 4)) . (count($offices) > 4 ? ' +' . (count($offices) - 4) : '') : 'National Weather Service'),
        'TIME: ' . fmtTime($start), 'EXPIRES: ' . fmtTime($end), ''];
    if (!empty($p['headline'])) { $lines[] = ascii($p['headline']); $lines[] = ''; }
    $lines[] = 'AREAS (' . count($areas) . '): ' . $areaTxt; $lines[] = '';
    foreach ($keep as $k) { $lines[] = $k; $lines[] = ''; }
    $lines[] = 'INSTRUCTIONS:';
    $lines[] = mb_strimwidth(preg_replace('/\s+/', ' ', trim(ascii($p['instruction'] ?? ''))) ?: 'Follow local emergency guidance', 0, 400, '...');
    $lines[] = '';
    $lines[] = 'Shortened to fit; full text: ' . $link;
    $lines[] = '73 de ' . $S['from'];
    $body = wrapText(implode("\n", $lines));
    $body = preg_replace('#^\s*/ex\s*$#mi', ' /EX', str_replace("\x1A", '', $body));
    if (strlen($body) > $S['max_bytes']) $body = rtrim(substr($body, 0, $S['max_bytes'] - 40)) . "\n[shortened]\nFull text: " . $link;
    return $body;
}

/** p45: an event that always goes out at once, even with digests on. */
/** p49: is this a kind to withdraw when NWS says it is over? */
function wantsWithdraw(array $pieces) {
    global $S;
    foreach ($pieces as $p) foreach ($S['withdraw'] as $w) if (stripos((string)($p['event'] ?? ''), $w) !== false) return true;
    return false;
}

function isImmediate(array $p) {
    global $S;
    $e = (string)($p['event'] ?? '');
    foreach ($S['immediate'] as $w) if ($w !== '' && stripos($e, $w) !== false) return true;
    return false;
}

/** p46: one key per weather event across its updates (VTEC office.phen.sig.etn; watches and tropical by national number). */
function digestKey(array $p, $id) {
    $v = vtec($p);
    if (!$v) return 'id:' . $id;
    if ($v['sig'] === 'A' || $v['etn'] >= 1000) return 'w:' . $v['phen'] . '.' . $v['sig'] . '.' . $v['etn'];
    return 'e:' . $v['office'] . '.' . $v['phen'] . '.' . $v['sig'] . '.' . $v['etn'];
}

/** p45: the two-letter states an alert covers, from its UGC zone codes. */
function alertStates(array $p) {
    $out = [];
    foreach ((array)($p['geocode']['UGC'] ?? []) as $u) if (preg_match('/^([A-Z]{2})[ZC]\d{3}$/', (string)$u, $m)) $out[$m[1]] = true;
    return array_keys($out);
}

// ─── Main ────────────────────────────────────────────────────────────
$stats = ['active' => 0, 'wanted' => 0, 'over' => 0, 'already' => 0,
          'holding' => 0, 'posted' => 0, 'seeded' => 0, 'failed' => 0, 'given_up' => 0, 'deferred' => 0, 'digest' => 0, 'fetch_failed' => 0, 'withdrawn' => 0];

// Fetch each state once (p45: several states for several regions).
$byId = [];   // id => properties, with '_states'
foreach ($allStates as $st) {
    try { $fs = fetchAlerts($st); }
    catch (RuntimeException $e) { $stats['fetch_failed']++; out('FETCH FAILED: ' . $e->getMessage()); continue; }
    foreach ($fs as $f) {
        $p = (array)($f['properties'] ?? []);
        $id = (string)($p['id'] ?? $f['id'] ?? '');
        if ($id === '') continue;
        if (!isset($byId[$id])) { $p['_states'] = []; $byId[$id] = $p; }
        $byId[$id]['_states'] = array_values(array_unique(array_merge($byId[$id]['_states'], $opt['file'] ? alertStates($p) : [$st], alertStates($p))));
    }
    if ($opt['file']) break;   // a saved reply holds every state already
}
if ($stats['fetch_failed'] && !$byId) fail('no alerts could be read from api.weather.gov');
$stats['active'] = count($byId);

// Digest slot due now (local time), if digests are on.
$localNow = (new DateTime('@' . $NOW))->setTimezone($TZ);
$digestSlot = null;
foreach ($S['digest_times'] as $t) {
    [$hh, $mm] = array_map('intval', explode(':', $t));
    $slotTs = (clone $localNow)->setTime($hh, $mm)->getTimestamp();
    if ($NOW >= $slotTs && $NOW - $slotTs < 3 * 3600) $digestSlot = $localNow->format('Y-m-d') . ' ' . sprintf('%02d:%02d', $hh, $mm);
}

// p49: weather events NWS still has in force (not cancelled, expired or over),
// with their latest end, so posted bulletins can be withdrawn when theirs is over
$inForce = [];
foreach ($byId as $id => $p) {
    if (($p['status'] ?? '') !== 'Actual' || ($p['messageType'] ?? '') === 'Cancel') continue;
    $v = vtec($p);
    if ($v && in_array($v['action'], ['CAN', 'EXP'], true)) continue;
    $end = alertEnd($p);
    if ($end !== null && $end <= $NOW) continue;
    $ek = digestKey($p, $id);
    $inForce[$ek] = max($inForce[$ek] ?? 0, (int)($end ?? 0));
}
foreach ($state['posted'] as $k => $e) {
    if (empty($e['msg']) || !empty($e['withdrawn'])) continue;
    $ek = (string)($e['ek'] ?? '');
    if (isset($inForce[$ek])) {   // still in force: follow an extension
        if ($inForce[$ek] > (int)($e['ends'] ?? 0)) $state['posted'][$k]['ends'] = $inForce[$ek];
        continue;
    }
    // not listed any more: over, unless a state could not be fetched (then only by its end time),
    // and not in the first 10 minutes (the NWS list can lag a new alert)
    $over = ($e['ends'] ?? PHP_INT_MAX) <= $NOW || (!$stats['fetch_failed'] && $NOW - (int)($e['at'] ?? 0) >= 600);
    if (!$over) continue;
    $what = "#{$e['msg']} to " . ($e['dest'] ?? '?') . ': ' . ($e['subject'] ?? '');
    if ($opt['dry']) { echo "WOULD WITHDRAW (NWS says it is over): $what\n"; continue; }
    $lock = bpqTelnetLock(BBS_LOCK_WAIT);
    if ($lock === false) { out("withdraw later (BBS busy): $what"); break; }
    try { $r = deleteMessage((int)$e['msg']); } finally { bpqTelnetUnlock($lock); }
    if (!empty($r['success'])) {
        $state['posted'][$k]['withdrawn'] = $NOW; $stats['withdrawn']++; saveState();
        out('withdrawn (NWS says it is over' . (!empty($r['alreadyGone']) ? '; already gone from the BBS' : '') . "): $what");
    } elseif (stripos((string)($r['error'] ?? ''), 'Cannot connect') === 0) { out("withdraw later (BBS not reachable): $what"); break; }
    else {
        $n = (int)($e['wtries'] ?? 0) + 1; $state['posted'][$k]['wtries'] = $n;
        if ($n >= 3) $state['posted'][$k]['withdrawn'] = -1;   // stop trying
        saveState(); out("FAILED to withdraw (try $n/3): $what: " . ($r['error'] ?? ''));
    }
}

$postedThisRun = 0;
$stop = false;
$post = function ($dest, $subject, $body) use (&$postedThisRun, $opt) {
    if ($opt['dry']) { echo "\n=== WOULD POST: SB $dest\nTitle: $subject\n", $body, "\n/ex\n"; return ['success' => true]; }
    if ($postedThisRun > 0) usleep(POST_GAP_US);
    $lock = bpqTelnetLock(BBS_LOCK_WAIT);
    if ($lock === false) return ['success' => false, 'error' => 'Cannot connect: BBS busy (lock held > ' . BBS_LOCK_WAIT . ' s)'];
    try { return sendMessage($dest, 'B', $subject, $body); } finally { bpqTelnetUnlock($lock); }
};

foreach ($ROUTES as $R) {
    if ($stop) break;
    // this route's alerts: first issues grouped for posting one by one (a
    // multi-office watch is one bulletin); in digest mode the other kinds,
    // updates included, are gathered per weather event for the digests
    $digestMode = $S['digest_times'] && empty($R['also']);
    $groups = []; $dmap = [];
    foreach ($byId as $id => $p) {
        if (!array_intersect($p['_states'], $R['states'])) continue;
        $label = ($p['event'] ?? '?') . ' / ' . substr(ascii($p['areaDesc'] ?? ''), 0, 60) . " [$id]";
        $mt = (string)($p['messageType'] ?? '');
        if (($p['status'] ?? '') !== 'Actual' || $mt === 'Cancel') { vlog("skip (not an actual alert in force): $label"); continue; }
        $v = vtec($p);
        if ($v && in_array($v['action'], ['CAN', 'EXP'], true)) { vlog("skip (cancelled or expired): $label"); continue; }
        $w = wanted($p);
        if ($w !== true) { vlog("skip ($w): $label"); continue; }
        if ($R['events']) {
            $hit = false;
            foreach ($R['events'] as $e) if (strcasecmp(trim((string)$p['event']), $e) === 0 || preg_match('/\b' . preg_quote($e, '/') . '$/i', (string)$p['event'])) $hit = true;
            if (!$hit) continue;
        }
        $end = alertEnd($p);
        if ($end !== null && $end <= $NOW) { $stats['over']++; vlog('skip (over at ' . fmtTime($end) . "): $label"); continue; }
        if ($digestMode && !isImmediate($p)) { $dmap[digestKey($p, $id)][] = $p; $stats['wanted']++; continue; }
        if ($mt !== 'Alert') { vlog("skip (an update; first issues only): $label"); continue; }
        $stats['wanted']++;
        $key = groupKey($p, $id);
        $groups[$key]['pieces'][] = $p;
        $groups[$key]['ids'][]    = $id;
    }
    uasort($groups, function ($a, $b) {
        return min(array_map(function ($p) { return ts($p['sent'] ?? null) ?? 0; }, $a['pieces']))
           <=> min(array_map(function ($p) { return ts($p['sent'] ?? null) ?? 0; }, $b['pieces']));
    });

    foreach ($groups as $key => $g) {
        $pieces = $g['pieces'];
        $skey = $R['legacy'] ? $key : $R['destination'] . '|' . $key;   // pre-p45 state keys stay as they were
        $grouped = strpos($key, 'vtec:') === 0;
        $areas = areaList($pieces, $R['all_areas'] ? [] : $R['states']);
        $vt = vtec($pieces[0]);
        $subject = buildSubject($pieces, $areas, $vt, $grouped);
        $ends = max(array_map('alertEnd', $pieces)) ?? ($NOW + 86400);
        if (isset($state['posted'][$skey])) { $stats['already']++; continue; }
        if (($state['attempts'][$skey]['n'] ?? 0) >= MAX_ATTEMPTS) { $stats['given_up']++; vlog("skip (gave up after " . MAX_ATTEMPTS . " tries): $subject"); continue; }
        if ($opt['seed']) {
            if (!$opt['dry']) $state['posted'][$skey] = ['ids' => $g['ids'], 'subject' => $subject, 'ends' => $ends, 'at' => $NOW, 'seeded' => true];
            $stats['seeded']++; vlog("seeded: {$R['destination']} $subject"); continue;
        }
        if ($grouped && $S['watch_hold'] > 0) {
            $first = min(array_map(function ($p) { return ts($p['sent'] ?? null) ?? 0; }, $pieces));
            if ($NOW - $first < $S['watch_hold']) { $stats['holding']++; vlog('holding for other offices: ' . $subject); continue; }
        }
        if ($postedThisRun >= $S['max_per_run']) { $stats['deferred']++; vlog("deferred to next run (max_per_run): $subject"); continue; }

        $r = $post($R['destination'], $subject, fitBody($pieces, $areas));
        if (!empty($r['success'])) {
            if (!$opt['dry']) {
                $state['posted'][$skey] = ['ids' => $g['ids'], 'subject' => $subject, 'ends' => $ends, 'at' => $NOW];
                if (wantsWithdraw($pieces)) {   // p49: remember the BBS message number to kill it when NWS says it is over
                    if (!empty($r['msgnum'])) $state['posted'][$skey] += ['msg' => (int)$r['msgnum'], 'ek' => digestKey($pieces[0], $g['ids'][0]), 'dest' => $R['destination']];
                    else out("note: BPQ gave no message number, so this cannot be withdrawn later: $subject");
                }
                unset($state['attempts'][$skey]); saveState();
            }
            $stats['posted']++; $postedThisRun++;
            if (!$opt['dry']) out("posted to {$R['destination']}: $subject");
        } else {
            $err = $r['error'] ?? 'unknown'; $stats['failed']++;
            if (stripos($err, 'Cannot connect') === 0) out("FAILED (BBS not reachable; will retry next run): $subject: $err");
            else { $n = ($state['attempts'][$skey]['n'] ?? 0) + 1; $state['attempts'][$skey] = ['n' => $n, 'last' => $NOW, 'error' => $err]; saveState(); out("FAILED (try $n/" . MAX_ATTEMPTS . "): $subject: $err"); }
            $stop = true; break;
        }
    }
    if (!$digestMode || $stop) continue;

    // what is in force now, one line per weather event
    $items = [];
    foreach ($dmap as $dk => $pieces) {
        usort($pieces, fn($a, $b) => (ts($b['sent'] ?? null) ?? 0) <=> (ts($a['sent'] ?? null) ?? 0));
        $by = areasByState($pieces, $R['states']);
        $items[$dk] = ['event' => strtoupper(ascii($pieces[0]['event'] ?? '')), 'ends' => max(array_map(fn($q) => alertEnd($q) ?? 0, $pieces)) ?: ($NOW + 86400),
                       'by' => $by, 'areas' => areasText($by)];
    }
    uasort($items, fn($a, $b) => strcmp($a['event'], $b['event']) ?: strcmp($a['areas'], $b['areas']));
    $snapKey = $R['destination'];
    $saveSnap = function () use (&$state, $snapKey, $items, $NOW, $opt) {
        if ($opt['dry']) return;
        $state['snap'][$snapKey] = ['at' => $NOW, 'items' => array_map(fn($i) => ['e' => $i['event'], 'end' => $i['ends'], 'a' => substr($i['areas'], 0, 160)], $items)];
        $state['changes_at'][$snapKey] = $NOW;
    };
    if ($opt['seed']) { $saveSnap(); continue; }

    // the full digest, once per slot
    $dk = 'digest|' . $R['destination'] . '|' . ($digestSlot ?? '');
    if ($digestSlot !== null && empty($state['posted'][$dk]) && $items) {
        $head = ['NWS WATCHES AND WARNINGS IN FORCE, ' . strtoupper($R['name']), 'FROM: ' . $S['from'], 'AS OF: ' . fmtTime($NOW)];
        $foot = ['Posted as they are issued, not in this digest: ' . implode(', ', $S['immediate']) . '.'];
        if ($S['changes_every']) $foot[] = 'Between digests: a short changes bulletin when something is new, extended or ended.';
        $foot[] = 'Details: weather.gov.'; $foot[] = '73 de ' . $S['from'];
        $parts = digestParts(digestLines($items), $head, $foot, $S['digest_max']);   // 1.6.2-p4: each part fits the partners' bulletin limit
        $base = 'NWS digest ' . $localNow->format('M j g:iA') . ': ' . count($items) . ' in force';
        $n = count($parts); $sent = 0;
        foreach ($parts as $pi => $body) {
            $subject = $base . ($n > 1 ? ' (' . ($pi + 1) . "/$n)" : '');
            $r = $post($R['destination'], $subject, $body);
            if (empty($r['success'])) { $stats['failed']++; out("FAILED digest to {$R['destination']}: $subject: " . ($r['error'] ?? '')); $stop = true; break; }
            $sent++; $postedThisRun++;
            if (!$opt['dry']) out("posted digest to {$R['destination']}: $subject (" . digestBytes($body) . ' bytes)');
            // marked as posted after the first part: a later failure is logged, never repeats what went out
            if (!$opt['dry'] && $sent === 1) { $state['posted'][$dk] = ['ids' => [], 'subject' => $base, 'ends' => $NOW + 86400, 'at' => $NOW, 'parts' => $n]; saveState(); }
        }
        if ($sent) { if (!$opt['dry']) $state['posted'][$dk]['sent'] = $sent; $saveSnap(); saveState(); $stats['digest']++; }
        continue;
    }

    // p46: between digests, what changed: at most every changes_every minutes,
    // only when something is new, extended or ended
    if (!$S['changes_every']) continue;
    $prev = $state['snap'][$snapKey] ?? null;
    if ($prev === null) { $saveSnap(); vlog("changes: first look at {$R['destination']}, nothing sent"); continue; }
    if ($NOW - (int)($state['changes_at'][$snapKey] ?? 0) < $S['changes_every'] * 60 - 120) continue;
    $old = (array)($prev['items'] ?? []);
    $new = array_diff_key($items, $old);
    $ended = array_diff_key($old, $items);
    $ext = [];
    foreach (array_intersect_key($items, $old) as $k => $it) if (abs($it['ends'] - (int)$old[$k]['end']) > 1800) $ext[$k] = $it;
    if (!$new && !$ended && !$ext) { vlog("changes: nothing new for {$R['destination']}"); continue; }
    $lines = ['NWS CHANGES, ' . strtoupper($R['name']), 'FROM: ' . $S['from'], 'SINCE: ' . fmtTime((int)$prev['at']) . '   AS OF: ' . fmtTime($NOW), ''];
    // p48: identical lines (same event, end and areas) once, with a count
    $listOut = function (array $list, string $until) use (&$lines) {
        $seen = [];
        foreach ($list as $it) { $k = $it['event'] . '|' . $it['ends'] . '|' . $it['areas']; $seen[$k] = ($seen[$k] ?? 0) + 1; }
        foreach ($list as $it) {
            $k = $it['event'] . '|' . $it['ends'] . '|' . $it['areas'];
            if (!isset($seen[$k])) continue;
            $lines[] = '- ' . $it['event'] . " $until " . fmtTime($it['ends']) . ($seen[$k] > 1 ? " ({$seen[$k]} alerts)" : '');
            $lines[] = '  ' . $it['areas'];
            unset($seen[$k]);
        }
        $lines[] = '';
    };
    if ($new) { $lines[] = 'NEW:'; $listOut($new, 'until'); }
    if ($ext) { $lines[] = 'CHANGED END TIME:'; $listOut($ext, 'now until'); }
    if ($ended) { $lines[] = 'ENDED OR CANCELLED:'; foreach ($ended as $o) { $lines[] = '- ' . $o['e']; $lines[] = '  ' . $o['a']; } $lines[] = ''; }
    $lines[] = count($items) . ' in force now; the full list comes in the ' . implode(' and ', $S['digest_times']) . ' digests.';
    $lines[] = '73 de ' . $S['from'];
    $body = wrapText(implode("\n", $lines));
    if (strlen($body) > $S['max_bytes']) $body = rtrim(substr($body, 0, $S['max_bytes'] - 30)) . "\n[more at weather.gov]";
    $parts = array_filter([$new ? count($new) . ' new' : '', $ext ? count($ext) . ' changed' : '', $ended ? count($ended) . ' ended' : '']);
    $subject = 'NWS changes ' . $localNow->format('g:iA') . ': ' . implode(', ', $parts);
    $r = $post($R['destination'], $subject, $body);
    if (!empty($r['success'])) {
        $saveSnap(); saveState();
        if (!$opt['dry']) out("posted changes to {$R['destination']}: $subject");
        $stats['changes'] = ($stats['changes'] ?? 0) + 1; $postedThisRun++;
    } else { $stats['failed']++; out("FAILED changes to {$R['destination']}: " . ($r['error'] ?? '')); $stop = true; }
}

saveState();

$summary = sprintf('nws-auto-post%s: %s %d active alert messages, %d matched, %d over, %d already posted, %d holding, %d %s, %d digest(s), ' . (int)($stats['changes'] ?? 0) . ' changes bulletin(s), %d failed%s%s%s' . ($stats['withdrawn'] ? ", {$stats['withdrawn']} withdrawn" : ''),
    $opt['dry'] ? ' (dry run)' : '', implode(',', array_column($ROUTES, 'destination')), $stats['active'], $stats['wanted'], $stats['over'], $stats['already'],
    $stats['holding'], $opt['seed'] ? $stats['seeded'] : $stats['posted'], $opt['seed'] ? 'seeded' : ($opt['dry'] ? 'would post' : 'posted'),
    $stats['digest'], $stats['failed'],
    $stats['deferred'] ? ", {$stats['deferred']} deferred" : '',
    $stats['given_up'] ? ", {$stats['given_up']} given up" : '',
    $stats['fetch_failed'] ? ", {$stats['fetch_failed']} state(s) not fetched" : '');
out($summary);
exit($stats['failed'] ? 1 : 0);
