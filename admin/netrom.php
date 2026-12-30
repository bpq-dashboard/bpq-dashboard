<?php
/**
 * Admin → NET/ROM (v1.6.2-p3, asked by K1AJD).
 *
 * The node's NET/ROM neighbours (ROUTES) and destinations (NODES): which
 * neighbours are linked now, their quality and how many destinations each
 * brings, how steady each link has been over 24 hours and 7 days, what
 * changed, and every destination with when it was first and last seen.
 * Live data comes from includes/netrom.php (one short telnet login, cached
 * two minutes); the history from scripts/netrom-history.php (every 10 min).
 *
 *   ?format=json          everything below, as JSON
 *   ?format=card          the summary for the LinBPQ Status tile (cache only)
 *   ?refresh=1            read the node now instead of the 2-minute cache
 *   ?lookup=CALL          the node's own "N CALL" answer (routes to one
 *                         destination), cached 5 minutes, one a minute at most
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/web-login.php';
bpq_require_web_login('NET/ROM');
require_once __DIR__ . '/../includes/netrom.php';

header('Cache-Control: no-store');
header('X-Frame-Options: DENY');

$fmt = (string)($_GET['format'] ?? '');
$now = time();
$own = strtoupper(trim((string)(bpq_station()['node'] ?? '')));
$ownBase = $own !== '' ? nr_base($own) : '';

// ── one destination: N CALL ───────────────────────────────────────────────
if (isset($_GET['lookup'])) {
    header('Content-Type: application/json');
    $call = strtoupper(trim((string)$_GET['lookup']));
    if (!preg_match(NR_CALL_RE, $call)) { echo json_encode(['ok' => false, 'error' => 'Not a callsign']); exit; }
    $cf = nr_cache_dir() . '/lookup-' . $call . '.json';
    $c = is_readable($cf) ? json_decode((string)@file_get_contents($cf), true) : null;
    if (is_array($c) && $now - (int)($c['ts'] ?? 0) < 300) { echo json_encode($c + ['cached' => true]); exit; }
    $rl = nr_cache_dir() . '/lookup.last';
    $last = is_readable($rl) ? (int)@file_get_contents($rl) : 0;
    if ($now - $last < 60) {
        echo json_encode(['ok' => false, 'error' => 'One lookup a minute: try again in ' . (60 - ($now - $last)) . ' s']); exit;
    }
    @file_put_contents($rl, (string)$now);
    $s = nr_session(['N ' . $call]);
    if (!$s['ok']) { echo json_encode(['ok' => false, 'error' => $s['error']]); exit; }
    $txt = (string)($s['out']['N ' . $call] ?? '');
    $txt = (string)preg_replace('/[^\x20-\x7e\n]/', '', $txt);
    $txt = trim((string)preg_replace('/\n\s*\n+/', "\n", $txt));
    // the node prompt at the end ("ALIAS:N0CALL-4}") is not part of the answer
    $txt = trim((string)preg_replace('/[A-Z0-9#]{1,6}:' . preg_quote($own, '/') . '\}\s*$/i', '', $txt));
    $txt = trim((string)preg_replace('/^[A-Z0-9#]{1,6}:' . preg_quote($own, '/') . '\}\s*/i', '', $txt));
    $r = ['ok' => true, 'call' => $call, 'text' => $txt, 'ts' => $now];
    @file_put_contents($cf, json_encode($r));
    echo json_encode($r);
    exit;
}

// ── the data ──────────────────────────────────────────────────────────────
function nr_page_data(int $maxAge, string $ownBase): array {
    $now = time();
    $snap = nr_snapshot($maxAge);
    $H = nr_history();
    $good = array_values(array_filter((array)$H['samples'], fn($s) => empty($s['err'])));
    $cut24 = $now - 86400;
    $nb = [];
    foreach ((array)($snap['routes'] ?? []) as $c => $r) {
        $st = ['24' => [0, 0], '7' => [0, 0]]; $q = []; $lastUp = null; $strip = [];
        foreach ($good as $s) {
            $x = $s['r'][$c] ?? null;
            $up = $x && $x[0];
            $st['7'][1]++; if ($up) $st['7'][0]++;
            if ($s['t'] >= $cut24) { $st['24'][1]++; if ($up) $st['24'][0]++; }
            if ($x) $q[] = (int)$x[1];
            if ($up) $lastUp = $s['t'];
        }
        // 24-hour strip, one slot an hour: share of samples linked (null = none taken)
        for ($h = 23; $h >= 0; $h--) {
            $a = $now - ($h + 1) * 3600; $b = $now - $h * 3600; $n = 0; $u = 0;
            foreach ($good as $s) if ($s['t'] > $a && $s['t'] <= $b) { $n++; if (!empty($s['r'][$c][0])) $u++; }
            $strip[] = $n ? round($u / $n, 2) : null;
        }
        $lastEv = null;
        foreach ((array)$H['events'] as $e) if ($e['c'] === $c && in_array($e['k'], ['nb_up', 'nb_down', 'nb_new'], true)) $lastEv = $e;
        $nb[] = $r + [
            'own' => nr_base($c) === $ownBase,
            'alias' => (string)($snap['nodes'][$c] ?? ''),
            'up24' => $st['24'][1] ? round($st['24'][0] / $st['24'][1] * 100) : null,
            'up7' => $st['7'][1] ? round($st['7'][0] / $st['7'][1] * 100) : null,
            'qmin' => $q ? min($q) : null, 'qmax' => $q ? max($q) : null,
            'last_linked' => !empty($r['linked']) ? $now : $lastUp,
            'last_change' => $lastEv ? $lastEv['t'] : null,
            'strip' => $strip,
        ];
    }
    usort($nb, fn($a, $b) => [(int)!$a['linked'], $a['call']] <=> [(int)!$b['linked'], $b['call']]);

    $seen = (array)($H['seen'] ?? []);
    $dest = [];
    foreach ((array)($snap['nodes'] ?? []) as $c => $a) {
        $dest[] = ['call' => $c, 'alias' => $a, 'own' => nr_base($c) === $ownBase,
                   'neighbour' => isset($snap['routes'][$c]),
                   'first' => $seen[$c]['f'] ?? null];
    }
    $gone = [];
    foreach ($seen as $c => $x) if (!isset($snap['nodes'][$c])) $gone[] = ['call' => $c, 'alias' => $x['a'], 'last' => $x['l']];
    usort($gone, fn($a, $b) => $b['last'] <=> $a['last']);

    $counts = [];
    foreach ($good as $s) $counts[] = [$s['t'], (int)($s['n'] ?? 0), count(array_filter((array)$s['r'], fn($x) => $x[0]))];

    $ev = array_reverse(array_slice((array)$H['events'], -300));
    $linked = count(array_filter($nb, fn($x) => $x['linked']));
    return [
        'ok' => !empty($snap['ts']), 'error' => $snap['error'] ?? null, 'stale' => !empty($snap['stale']),
        'ts' => $snap['ts'] ?? null, 'node' => $snap['node'] ?? '',
        'summary' => ['neighbours' => count($nb), 'linked' => $linked, 'destinations' => count($dest),
                      'last_change' => (function () use ($H) { foreach (array_reverse((array)$H['events']) as $e) if (in_array($e['k'], ['nb_up', 'nb_down', 'nb_new', 'nb_gone'], true)) return $e; return null; })(),
                      'history_from' => $good ? $good[0]['t'] : null, 'history_ts' => $H['ts'] ?? null],
        'neighbours' => $nb, 'destinations' => $dest, 'gone' => array_slice($gone, 0, 100),
        'counts' => $counts, 'events' => $ev,
    ];
}

if ($fmt === 'card') {
    header('Content-Type: application/json');
    $f = nr_cache_dir() . '/latest.json';
    $c = is_readable($f) ? json_decode((string)@file_get_contents($f), true) : null;
    if (!is_array($c) || empty($c['ts'])) { echo json_encode(['ok' => false]); exit; }
    $H = nr_history(); $lc = null;
    foreach (array_reverse((array)$H['events']) as $e) if (in_array($e['k'], ['nb_up', 'nb_down', 'nb_new', 'nb_gone'], true)) { $lc = $e; break; }
    $r = (array)$c['routes'];
    echo json_encode(['ok' => true, 'ts' => $c['ts'], 'neighbours' => count($r),
        'linked' => count(array_filter($r, fn($x) => !empty($x['linked']))), 'destinations' => count((array)$c['nodes']),
        'last_change' => $lc]);
    exit;
}

$D = nr_page_data(!empty($_GET['refresh']) ? 0 : 120, $ownBase);
if ($fmt === 'json') { header('Content-Type: application/json'); echo json_encode($D); exit; }
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>NET/ROM · Admin</title>
<style>
:root{--bg:#f5f6f4;--card:#fff;--fg:#1c211e;--muted:#5d6661;--line:#d9dfdb;--accent:#2563c9;--soft:#e1f0e8;--ok:#1f6f4a;--warn:#9a5b00;--wsoft:#fbefdc;--bad:#a11d1d;--bsoft:#fbe1e1;--info:#2f5f8a;--isoft:#e2edf7;--off:#e6e9e7;--down:#9aa39e}
@media (prefers-color-scheme:dark){:root{--bg:#121614;--card:#1a201d;--fg:#e4ebe7;--muted:#9aa7a0;--line:#2e3833;--accent:#6aa0f0;--soft:#1f3a2d;--ok:#63c495;--warn:#f0b35b;--wsoft:#3a2c16;--bad:#f19a9a;--bsoft:#3d1e1e;--info:#8ab8e3;--isoft:#1b2b3a;--off:#262e2a;--down:#55605a}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--fg);font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
main{max-width:1180px;margin:0 auto;padding:22px 18px 60px}
h1{font-size:24px;margin:0 0 4px}h2{font-size:18px;margin:28px 0 6px}
.muted{color:var(--muted)}.mono{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}
.card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:14px 16px;margin-bottom:14px}
.tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin:16px 0}
.tile{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:12px 14px}
.tile b{display:block;font-size:24px}
#nb td:first-child{white-space:nowrap}@media (max-width:520px){.tiles{grid-template-columns:1fr 1fr}.tile b{font-size:20px}}.tile small{color:var(--muted)}
.pill{display:inline-block;font-size:12px;font-weight:600;border-radius:99px;padding:1px 9px;white-space:nowrap;margin-right:4px}
.pill.ok{background:var(--soft);color:var(--ok)}.pill.bad{background:var(--bsoft);color:var(--bad)}.pill.warn{background:var(--wsoft);color:var(--warn)}.pill.info{background:var(--isoft);color:var(--info)}.pill.off{background:var(--off);color:var(--muted)}
table{width:100%;border-collapse:collapse;font-size:14px}th{text-align:left;color:var(--muted);font-size:12px;font-weight:600;padding:7px 6px;border-bottom:1px solid var(--line);white-space:nowrap}
td{padding:7px 6px;border-bottom:1px solid var(--line);vertical-align:middle}td.n,th.n{text-align:right;font-variant-numeric:tabular-nums}.scroll{overflow-x:auto}
th[data-s]{cursor:pointer}th[data-s]:hover{color:var(--fg)}
.err{background:var(--wsoft);color:var(--warn);border-radius:8px;padding:9px 12px;font-weight:600;margin:12px 0}
.q-ok{color:var(--ok);font-weight:600}.q-warn{color:var(--warn);font-weight:600}.q-bad{color:var(--bad);font-weight:600}
.strip{display:inline-flex;gap:1px;vertical-align:middle}.strip i{display:block;width:5px;height:16px;border-radius:1px;background:var(--off)}
.bar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin:8px 0}
input[type=search],input[type=text]{font:inherit;padding:6px 10px;border:1px solid var(--line);border-radius:7px;background:var(--card);color:var(--fg);min-width:220px}
button{font:inherit;font-weight:600;border:1px solid var(--line);border-radius:7px;padding:6px 14px;background:var(--card);color:var(--fg);cursor:pointer}
button.go{background:var(--ok);color:#fff;border-color:var(--ok)}button[aria-pressed=true]{background:var(--isoft);color:var(--info);border-color:var(--info)}
pre.out{background:var(--bg);border:1px solid var(--line);border-radius:8px;padding:10px 12px;white-space:pre-wrap;font-size:13px;max-height:320px;overflow:auto;margin:8px 0 0}
.dgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:6px 12px;margin-top:8px}
.dgrid div{padding:4px 8px;border-radius:6px;border:1px solid var(--line);font-size:13px;cursor:pointer;display:flex;justify-content:space-between;gap:8px}
.dgrid div:hover{border-color:var(--accent)}.dgrid b{font-weight:600}
svg text{font-family:inherit;fill:var(--muted);font-size:11px}
details summary{cursor:pointer;color:var(--muted)}
</style></head><body data-nav-page="netrom">
<script src="/bpq-nav-loader.js?v=2026-12-30-1"></script>
<main>
<h1>NET/ROM</h1>
<p class="muted" style="margin:0">Your node's NET/ROM neighbours and the destinations they bring. A neighbour is a node yours has a route to on one of its ports (the node's <span class="mono">ROUTES</span> list); a destination is any node or application that NET/ROM can reach through them (<span class="mono">NODES</span>). Read from the node itself, nothing is changed.</p>

<div id="err"></div>
<div class="tiles" id="tiles"></div>

<h2>Neighbours</h2>
<div class="card">
  <div class="bar"><span class="muted" id="nbNote"></span><span style="flex:1"></span><button id="refresh" title="Read the node now">⟳ Read the node now</button></div>
  <div class="scroll"><table id="nb"></table></div>
  <details style="margin-top:10px"><summary>What the columns mean</summary>
    <p class="muted" style="margin:6px 0 0"><b>Linked</b>: the node has a live link to this neighbour now (the <span class="mono">&gt;</span> in ROUTES). A neighbour that is not linked is still known and its routes are kept; NET/ROM links it again when traffic needs it or its next NODES broadcast arrives. <b>Quality</b> 0–255: the value NET/ROM gives routes through this neighbour (from the port's QUALITY or the neighbour's own entry); routes below the node's MINQUAL are not used. <b>Locked</b> (!): the quality was set by hand and NET/ROM does not change it. <b>Destinations</b>: how many destinations are reached through it. <b>Linked 24 h / 7 d</b>: share of the 10-minute checks that found it linked; the strip is the last 24 hours, one block an hour: green linked all hour, amber part of it, grey not linked (pale: no check yet). An unlinked neighbour is not a fault in itself: many NET/ROM links come up only when traffic or a NODES broadcast needs them.</p>
  </details>
</div>

<h2>Destinations over 7 days</h2>
<div class="card"><div id="chart"></div></div>

<h2>Destinations</h2>
<div class="card">
  <div class="bar">
    <input type="search" id="dq" placeholder="Search alias or callsign">
    <button id="fAll" aria-pressed="true">All</button><button id="fNew" aria-pressed="false">New this week</button><button id="fOwn" aria-pressed="false">This station</button>
    <span class="muted" id="dCount"></span>
  </div>
  <div class="dgrid" id="dlist"></div>
  <p class="muted" style="font-size:13px;margin:10px 0 0">Click a destination to ask the node which neighbours it would use to reach it (the node's <span class="mono">N</span> command).</p>
  <div id="look" style="display:none"><h3 style="margin:14px 0 0;font-size:15px" id="lookT"></h3><pre class="out" id="lookOut"></pre></div>
  <div id="goneWrap" style="display:none"><h3 style="margin:18px 0 4px;font-size:15px">No longer listed (last 30 days)</h3><div class="dgrid" id="gone"></div></div>
</div>

<h2>What changed · last 7 days</h2>
<div class="card">
  <div class="bar"><button id="eNb" aria-pressed="true">Neighbours</button><button id="eAll" aria-pressed="false">Everything</button></div>
  <div class="scroll"><table id="ev"></table></div>
  <button id="eMore" style="margin-top:10px;display:none"></button>
</div>
<p class="muted" style="font-size:13px" id="stamp"></p>
</main>
<script>
const D0 = <?= json_encode($D, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
let D = D0, dFilter = 'all', eFilter = 'nb', sortK = null, sortDir = 1, eShow = 25;
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const utc = t => t ? new Date(t * 1000).toISOString().slice(5, 16).replace('T', ' ') + 'Z' : '—';
const ago = t => { if (!t) return '—'; const s = Math.max(0, Date.now() / 1000 - t); return s < 90 ? 'now' : s < 5400 ? Math.round(s / 60) + ' min ago' : s < 129600 ? Math.round(s / 3600) + ' h ago' : Math.round(s / 86400) + ' days ago'; };
const qc = q => q >= 180 ? 'q-ok' : q >= 100 ? 'q-warn' : 'q-bad';
const EV = { nb_up: ['ok', 'Linked'], nb_down: ['warn', 'Unlinked'], nb_new: ['info', 'New neighbour'], nb_gone: ['bad', 'Gone from ROUTES'],
             nb_qual: ['info', 'Quality'], dest_new: ['info', 'New destination'], dest_gone: ['off', 'Destination gone'], dest_back: ['ok', 'Destination back'],
             node_error: ['bad', 'Node not answering'], node_ok: ['ok', 'Node answering'] };

function render() {
  const s = D.summary || {};
  document.getElementById('err').innerHTML = D.error ? `<div class="err">⚠ ${esc(D.error)}${D.stale ? ' · showing the last reading, ' + esc(ago(D.ts)) : ''}</div>` : '';
  const lc = s.last_change;
  document.getElementById('tiles').innerHTML = [
    ['Neighbours linked', `${s.linked ?? 0} <small>of ${s.neighbours ?? 0}</small>`, 'in ROUTES now'],
    ['Destinations', s.destinations ?? 0, 'in NODES now'],
    ['Last neighbour change', lc ? esc(ago(lc.t)) : '—', lc ? esc(lc.c + ' · ' + (EV[lc.k] || ['', lc.k])[1].toLowerCase()) : (s.history_from ? 'none since ' + utc(s.history_from) : 'history starts with the first 10-minute check')],
    ['Node', esc(D.node || '—'), 'read ' + esc(ago(D.ts))],
  ].map(([k, v, sub]) => `<div class="tile"><small>${k}</small><b>${v}</b><small>${sub}</small></div>`).join('');

  // neighbours
  let nb = (D.neighbours || []).slice();
  if (sortK) nb.sort((a, b) => ((a[sortK] ?? -1) > (b[sortK] ?? -1) ? 1 : (a[sortK] ?? -1) < (b[sortK] ?? -1) ? -1 : 0) * sortDir);
  const strip = a => '<span class="strip">' + (a || []).map(v => `<i style="${v == null ? '' : 'background:' + (v >= .99 ? 'var(--ok)' : v > 0 ? 'var(--warn)' : 'var(--down)')}" title="${v == null ? 'no check' : Math.round(v * 100) + '% linked'}"></i>`).join('') + '</span>';
  const pct = v => v == null ? '—' : v + '%';
  document.getElementById('nb').innerHTML = nb.length ? '<tr><th data-s="call">Neighbour</th><th data-s="port" class="n">Port</th><th data-s="linked">Now</th><th data-s="qual" class="n">Quality</th><th data-s="count" class="n">Destinations</th><th data-s="up24" class="n">Linked 24 h</th><th data-s="up7" class="n">7 d</th><th>Last 24 hours</th><th data-s="last_linked">Last linked</th></tr>' + nb.map(n => `<tr>
      <td><b class="mono">${esc(n.call)}</b>${n.alias ? ' <span class="muted mono">' + esc(n.alias) + '</span>' : ''}${n.own ? ' <span class="pill info">this station</span>' : ''}</td>
      <td class="n">${n.port}</td>
      <td>${n.linked ? '<span class="pill ok">Linked</span>' : '<span class="pill off">Known</span>'}${n.locked ? '<span class="pill warn" title="Quality set by hand (locked)">! locked</span>' : ''}</td>
      <td class="n ${qc(n.qual)}">${n.qual}${n.qmin != null && n.qmin !== n.qmax ? ' <span class="muted" style="font-weight:400">(' + n.qmin + '–' + n.qmax + ')</span>' : ''}</td>
      <td class="n">${n.count}</td><td class="n">${pct(n.up24)}</td><td class="n">${pct(n.up7)}</td>
      <td>${strip(n.strip)}</td><td class="muted">${n.linked ? 'now' : esc(n.last_linked ? ago(n.last_linked) : 'not in 7 days')}</td></tr>`).join('')
    : '<tr><td class="muted">The node lists no NET/ROM neighbours.</td></tr>';
  document.querySelectorAll('#nb th[data-s]').forEach(th => th.onclick = () => { const k = th.dataset.s; sortDir = sortK === k ? -sortDir : (k === 'call' || k === 'port' ? 1 : -1); sortK = k; render(); });
  document.getElementById('nbNote').textContent = `${s.linked ?? 0} linked, ${(s.neighbours ?? 0) - (s.linked ?? 0)} known but not linked now`;

  renderDest(); renderChart(); renderEvents();
  document.getElementById('stamp').textContent = 'Node read ' + utc(D.ts) + (s.history_ts ? ' · history checked ' + utc(s.history_ts) + ' (every 10 minutes, netrom-history.timer)' : ' · no history yet: netrom-history.timer has not run');
}

function renderDest() {
  const q = document.getElementById('dq').value.trim().toUpperCase();
  const wk = Date.now() / 1000 - 7 * 86400;
  const rows = (D.destinations || []).filter(d => (!q || d.call.includes(q) || d.alias.includes(q))
    && (dFilter === 'all' || (dFilter === 'new' && d.first && d.first > wk && d.first > (D.summary.history_from || 0) + 900) || (dFilter === 'own' && d.own)));
  document.getElementById('dCount').textContent = rows.length + ' of ' + (D.destinations || []).length;
  document.getElementById('dlist').innerHTML = rows.map(d => `<div data-c="${esc(d.call)}" title="${d.first ? 'first seen ' + esc(utc(d.first)) : ''}"><span><b class="mono">${esc(d.alias)}</b> <span class="mono muted">${esc(d.call)}</span></span><span>${d.own ? '<span class="pill info">here</span>' : d.neighbour ? '<span class="pill ok">neighbour</span>' : ''}</span></div>`).join('') || '<span class="muted">No destinations match.</span>';
  document.querySelectorAll('#dlist div[data-c]').forEach(el => el.onclick = () => lookup(el.dataset.c));
  const g = (D.gone || []).filter(d => !q || d.call.includes(q) || d.alias.includes(q));
  document.getElementById('goneWrap').style.display = g.length ? '' : 'none';
  document.getElementById('gone').innerHTML = g.map(d => `<div data-c="${esc(d.call)}"><span><b class="mono">${esc(d.alias)}</b> <span class="mono muted">${esc(d.call)}</span></span><span class="muted">${esc(ago(d.last))}</span></div>`).join('');
  document.querySelectorAll('#gone div[data-c]').forEach(el => el.onclick = () => lookup(el.dataset.c));
}

async function lookup(call) {
  const box = document.getElementById('look'), out = document.getElementById('lookOut');
  box.style.display = ''; document.getElementById('lookT').textContent = 'Routes to ' + call;
  out.textContent = 'Asking the node…';
  try {
    const r = await fetch('netrom.php?lookup=' + encodeURIComponent(call), { cache: 'no-store' });
    const d = await r.json();
    out.textContent = d.ok ? (d.text || '(no answer)') + (d.cached ? '\n\n(asked ' + ago(d.ts) + ')' : '') : '⚠ ' + d.error;
  } catch (e) { out.textContent = '⚠ ' + e.message; }
  box.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
}

function renderChart() {
  const c = D.counts || [], el = document.getElementById('chart');
  if (c.length < 2) { el.innerHTML = '<p class="muted" style="margin:0">The chart fills in as netrom-history.timer runs (every 10 minutes).</p>'; return; }
  const W = Math.max(320, el.clientWidth || 900), H = 160, L = 34, R = 34, T = 10, B = 22;
  const t0 = c[0][0], t1 = c[c.length - 1][0], span = Math.max(1, t1 - t0);
  const maxN = Math.max(1, ...c.map(x => x[1])), maxL = Math.max(1, ...c.map(x => x[2]));
  const X = t => L + (t - t0) / span * (W - L - R);
  const path = (i, max) => { let p = '', prev = null; for (const x of c) { const y = T + (1 - x[i] / max) * (H - T - B); p += (prev && x[0] - prev > 1800 ? 'M' : (p ? 'L' : 'M')) + X(x[0]).toFixed(1) + ',' + y.toFixed(1); prev = x[0]; } return p; };
  let ticks = '';
  for (let d = Math.ceil(t0 / 86400) * 86400; d <= t1; d += 86400) ticks += `<line x1="${X(d)}" x2="${X(d)}" y1="${T}" y2="${H - B}" stroke="var(--line)"/><text x="${X(d)}" y="${H - 6}" text-anchor="middle">${new Date(d * 1000).toISOString().slice(5, 10)}</text>`;
  el.innerHTML = `<svg viewBox="0 0 ${W} ${H}" width="100%" height="${H}" role="img" aria-label="Destinations and linked neighbours over time">${ticks}
    <line x1="${L}" x2="${W - R}" y1="${H - B}" y2="${H - B}" stroke="var(--line)"/>
    <text x="${L - 6}" y="${T + 9}" text-anchor="end">${maxN}</text><text x="${W - R + 6}" y="${T + 9}">${maxL}</text>
    <path d="${path(1, maxN)}" fill="none" stroke="var(--accent)" stroke-width="2"/>
    <path d="${path(2, maxL)}" fill="none" stroke="var(--ok)" stroke-width="2" stroke-dasharray="4 3"/></svg>
    <div class="muted" style="font-size:13px"><span style="color:var(--accent)">━</span> destinations (left scale) &nbsp; <span style="color:var(--ok)">┅</span> neighbours linked (right scale)</div>`;
}

function renderEvents() {
  const rows = (D.events || []).filter(e => eFilter === 'all' || e.k.startsWith('nb_') || e.k.startsWith('node_'));
  document.getElementById('ev').innerHTML = rows.length ? '<tr><th>When (UTC)</th><th>What</th><th>Node</th><th>Detail</th></tr>' + rows.slice(0, eShow).map(e => {
    const [c, t] = EV[e.k] || ['off', e.k];
    return `<tr><td class="mono" style="white-space:nowrap">${esc(utc(e.t))}</td><td><span class="pill ${c}">${esc(t)}</span></td><td class="mono">${esc(e.c)}</td><td class="muted">${esc(e.d)}</td></tr>`;
  }).join('') : '<tr><td class="muted">' + (D.summary.history_from ? 'No changes recorded since ' + esc(utc(D.summary.history_from)) + '.' : 'Changes are recorded from the first 10-minute check on.') + '</td></tr>';
  const more = document.getElementById('eMore'), left = Math.min(rows.length, 300) - eShow;
  more.style.display = left > 0 ? '' : 'none'; more.textContent = 'Show ' + Math.min(left, 50) + ' more (' + rows.length + ' in all)';
}

function press(ids, on) { ids.forEach(id => document.getElementById(id).setAttribute('aria-pressed', id === on)); }
document.getElementById('dq').oninput = renderDest;
document.getElementById('fAll').onclick = () => { dFilter = 'all'; press(['fAll', 'fNew', 'fOwn'], 'fAll'); renderDest(); };
document.getElementById('fNew').onclick = () => { dFilter = 'new'; press(['fAll', 'fNew', 'fOwn'], 'fNew'); renderDest(); };
document.getElementById('fOwn').onclick = () => { dFilter = 'own'; press(['fAll', 'fNew', 'fOwn'], 'fOwn'); renderDest(); };
document.getElementById('eNb').onclick = () => { eFilter = 'nb'; press(['eNb', 'eAll'], 'eNb'); renderEvents(); };
document.getElementById('eAll').onclick = () => { eFilter = 'all'; press(['eNb', 'eAll'], 'eAll'); renderEvents(); };
async function reload(force) {
  const b = document.getElementById('refresh'); b.disabled = true; b.textContent = 'Reading…';
  try { const r = await fetch('netrom.php?format=json' + (force ? '&refresh=1' : ''), { cache: 'no-store' }); D = await r.json(); render(); }
  catch (e) { document.getElementById('err').innerHTML = `<div class="err">⚠ ${esc(e.message)}</div>`; }
  b.disabled = false; b.textContent = '⟳ Read the node now';
}
document.getElementById('eMore').onclick = () => { eShow += 50; renderEvents(); };
document.getElementById('eNb').addEventListener('click', () => { eShow = 25; });
document.getElementById('eAll').addEventListener('click', () => { eShow = 25; });
document.getElementById('refresh').onclick = () => reload(true);
setInterval(() => { if (!document.hidden) reload(false); }, 120000);
window.addEventListener('resize', renderChart);
render();
</script>
</body></html>
