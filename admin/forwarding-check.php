<?php
/**
 * Admin → Forwarding Check (v1.6.1-p42, asked by K1AJD).
 *
 * 1. Checks of the forwarding set-up (includes/forwarding-check.php): stray
 *    spaces and "@" in routing lists, connect-script frequencies outside the
 *    97.221(b) segments, duplicate personal routes, switched-off partners that
 *    still hold routes, partners that never call in with Request Reverse off.
 * 2. "Where would this message go?": a best guess of the partner(s) BPQ would
 *    pick for an address, from the same lists (aliases, TO calls, AT calls,
 *    HRoutes / HRoutes P, longest match for personal mail).
 * Read-only, from the daily Forwarding Review's copy of linmail.cfg's routing
 * lists (no users, passwords or scripts beyond TIMES/RADIO).
 *
 *   ?format=json   counts only (System Audit)
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/web-login.php';
bpq_require_web_login('Forwarding Check');
require_once __DIR__ . '/../includes/forwarding-check.php';

header('Cache-Control: no-store');
header('X-Frame-Options: DENY');

$rep = fc_check();
if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json');
    echo json_encode($rep['ok'] ? ['ok' => true, 'counts' => $rep['counts'], 'generated_at' => $rep['generated_at']]
                                : ['ok' => false, 'error' => $rep['error']]);
    exit;
}
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$c = $rep['counts'] ?? ['error' => 0, 'warn' => 0, 'info' => 0];

// what the tracer needs, nothing more
$tr = ['partners' => [], 'aliases' => [], 'local' => [], 'bbs_name' => ''];
if ($rep['ok']) {
    foreach ($rep['routes'] as $name => $r) {
        $row = $rep['rows'][strtoupper((string)$name)] ?? [];
        $tr['partners'][] = ['name' => strtoupper((string)$name), 'enabled' => (int)($r['Enabled'] ?? 1) !== 0,
            'paused' => $row['paused_until'] ?? null,
            'to' => (string)($r['TOCalls'] ?? ''), 'at' => (string)($r['ATCalls'] ?? ''),
            'hb' => (string)($r['HRoutes'] ?? ''), 'hp' => (string)($r['HRoutesP'] ?? '')];
    }
    $tr['aliases'] = array_values((array)($rep['bbs']['aliases'] ?? []));
    $tr['aliases_found'] = !empty($rep['bbs']['aliases_found']);
    $tr['bbs_name'] = strtoupper((string)($rep['bbs']['bbs_name'] ?? ''));
    $tr['local'] = array_values(array_unique(array_filter(array_map('strtoupper', array_merge($rep['station'], [$tr['bbs_name']])))));
}
$lvl = ['error' => 'bad', 'warn' => 'warn', 'info' => 'info'];
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Forwarding Check · Admin</title>
<style>
:root{--bg:#f5f6f4;--card:#fff;--fg:#1c211e;--muted:#5d6661;--line:#d9dfdb;--accent:#1f6f4a;--soft:#e1f0e8;--warn:#9a5b00;--wsoft:#fbefdc;--bad:#a11d1d;--bsoft:#fbe1e1;--info:#2f5f8a;--isoft:#e2edf7}
@media (prefers-color-scheme:dark){:root{--bg:#121614;--card:#1a201d;--fg:#e4ebe7;--muted:#9aa7a0;--line:#2e3833;--accent:#63c495;--soft:#1f3a2d;--warn:#f0b35b;--wsoft:#3a2c16;--bad:#f19a9a;--bsoft:#3d1e1e;--info:#8ab8e3;--isoft:#1b2b3a}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--fg);font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
main{max-width:1180px;margin:0 auto;padding:22px 18px 60px}
h1{font-size:24px;margin:0 0 4px}h2{font-size:18px;margin:28px 0 6px}
.muted{color:var(--muted)}.card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:14px 16px;margin-bottom:14px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px}
.stat .v{font-size:28px;font-weight:700}.stat .k{color:var(--muted);font-size:13px}
.pill{display:inline-block;font-size:12px;font-weight:600;border-radius:99px;padding:1px 9px;white-space:nowrap}
.pill.bad{background:var(--bsoft);color:var(--bad)}.pill.warn{background:var(--wsoft);color:var(--warn)}.pill.info{background:var(--isoft);color:var(--info)}.pill.ok{background:var(--soft);color:var(--accent)}
table{width:100%;border-collapse:collapse;font-size:14px}th{text-align:left;color:var(--muted);font-size:12px;font-weight:600;padding:7px 6px;border-bottom:1px solid var(--line)}
td{padding:7px 6px;border-bottom:1px solid var(--line);vertical-align:top}.scroll{overflow-x:auto}
code{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px;word-break:break-word}
.err{background:var(--wsoft);color:var(--warn);border-radius:8px;padding:9px 12px;font-weight:600}
.hint{font-size:13px;margin:0 0 10px}
form.tr{display:flex;gap:10px;flex-wrap:wrap;align-items:end}
form.tr label{display:grid;gap:3px;font-size:13px;color:var(--muted)}
form.tr input,form.tr select{font:inherit;padding:5px 8px;border:1px solid var(--line);border-radius:6px;background:var(--card);color:var(--fg);min-width:0}
form.tr button{font:inherit;font-weight:600;border:0;border-radius:7px;padding:7px 14px;background:var(--accent);color:#fff;cursor:pointer}
@media (prefers-color-scheme:dark){form.tr button{color:#0f1512}}
ol.steps{margin:10px 0 0;padding-left:22px}ol.steps li{margin:4px 0}
.result{margin-top:12px;font-weight:600}
.hrs{display:grid;grid-template-columns:110px 1fr;gap:10px;align-items:center;margin:4px 0;min-width:520px}
.hrs-scale{position:relative;height:16px;font-size:11px;color:var(--muted)}.hrs-scale span{position:absolute;transform:translateX(-50%)}
.hrs-bar{position:relative;height:16px;border-radius:4px;background:var(--line);overflow:hidden}
.hrs-bar i{position:absolute;top:0;bottom:0}.hrs-bar i.s0{background:#2563c9}.hrs-bar i.s1{background:#5b8fe0}
.hrs-bar i.gap{background:repeating-linear-gradient(45deg,#c62828 0 4px,#ef9a9a 4px 8px)}
</style></head><body data-nav-page="fwdcheck">
<script src="/bpq-nav-loader.js?v=2026-12-30-1"></script>
<main>
<h1>Forwarding Check</h1>
<p class="muted" style="margin:0">Mistakes in the BBS forwarding set-up that stop mail or break the rules, and where a message would go. Read-only: changes are made in BPQ's web Mail Mgmt → Forwarding. From the Forwarding Review of <?= $h($rep['generated_at'] ?? '—') ?><?= !empty($rep['linmail_changed']) ? ' (linmail.cfg last changed ' . $h($rep['linmail_changed']) . ')' : '' ?>; after a change, run <code>sudo python3 <?= $h(dirname(__DIR__)) ?>/scripts/forwarding-review.py</code> to see it here.</p>
<?php if (!$rep['ok']): ?><p class="err"><?= $h($rep['error']) ?></p><?php else: ?>

<div class="grid" style="margin-top:16px">
  <div class="card stat"><div class="v" style="color:var(--bad)"><?= (int)$c['error'] ?></div><div class="k">Errors</div></div>
  <div class="card stat"><div class="v" style="color:var(--warn)"><?= (int)$c['warn'] ?></div><div class="k">Warnings</div></div>
  <div class="card stat"><div class="v" style="color:var(--info)"><?= (int)$c['info'] ?></div><div class="k">Notes</div></div>
  <div class="card stat"><div class="v"><?= count($rep['routes']) ?></div><div class="k">Partners in linmail.cfg</div></div>
</div>

<h2>Findings</h2>
<div class="card scroll"><?php if (!$rep['findings']): ?><p style="margin:0"><span class="pill ok">OK</span> Nothing found.</p><?php else: ?>
<table><thead><tr><th></th><th>Partner</th><th>What</th><th>What to do</th></tr></thead><tbody>
<?php foreach ($rep['findings'] as $f): ?><tr><td><span class="pill <?= $lvl[$f['level']] ?>"><?= $h($f['level'] === 'warn' ? 'warning' : ($f['level'] === 'info' ? 'note' : 'error')) ?></span></td><td><b><?= $h($f['partner']) ?></b></td><td><?= $h($f['what']) ?></td><td class="muted"><?= $h($f['fix']) ?></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></div>

<h2>Where would this message go?</h2>
<p class="muted hint">A best guess from the lists below: aliases first, then TO calls, AT calls, and the hierarchical routes (personal mail: the longest match wins; bulletins: every match). BPQ's White Pages can still send a message elsewhere, and a message to a bare call goes by its White Pages home BBS.</p>
<div class="card">
<form class="tr" id="trForm" onsubmit="return false">
  <label>Type <select id="trType"><option value="P">P personal</option><option value="B">B bulletin</option><option value="T">T NTS</option></select></label>
  <label>TO <input id="trTo" placeholder="W1ABC or WX" size="12"></label>
  <label style="flex:1 1 260px">@ <input id="trAt" placeholder="N3MEL.#WPA.PA.USA.NOAM or USA"></label>
  <button id="trGo">Trace</button>
</form>
<div id="trOut"></div>
</div>

<?php $TW = (array)($rep['times'] ?? []); if ($TW): ksort($TW); ?>
<h2>Connect-script hours (UTC)</h2>
<div class="card scroll"><p class="muted" style="margin:0 0 10px;font-size:13px">Each partner's TIMES blocks across the day. A <span style="color:var(--bad);font-weight:600">red</span> stretch has no block: a forward due then starts and ends at once, and mail waits for the next block. Blue segments alternate so adjoining blocks are told apart.</p>
<div class="hrs"><div></div><div class="hrs-scale"><?php foreach ([0, 6, 12, 18, 24] as $hh): ?><span style="left:<?= $hh / 24 * 100 ?>%"><?= sprintf('%02d', $hh) ?></span><?php endforeach; ?></div></div>
<?php foreach ($TW as $name => $wins): $tc = fc_time_cover((array)$wins); ?>
<div class="hrs"><div><b><?= $h($name) ?></b></div><div class="hrs-bar">
<?php foreach ($tc['cover'] as [$a, $b, $i]): ?><i class="seg s<?= $i % 2 ?>" style="left:<?= round($a / 1440 * 100, 3) ?>%;width:<?= round(($b - $a + 1) / 1440 * 100, 3) ?>%" title="<?= $h($wins[$i] ?? '') ?>"></i><?php endforeach; ?>
<?php foreach ($tc['gaps'] as [$a, $b]): ?><i class="gap" style="left:<?= round($a / 1440 * 100, 3) ?>%;width:<?= round(($b - $a + 1) / 1440 * 100, 3) ?>%" title="<?= $h('no block ' . fc_hhmm($a) . '-' . fc_hhmm($b)) ?>"></i><?php endforeach; ?>
</div></div>
<?php endforeach; ?></div>
<?php endif; ?>

<h2>Partners</h2>
<div class="card scroll"><table><thead><tr><th>Partner</th><th>TO calls</th><th>AT calls</th><th>HRoutes (bulletins)</th><th>HRoutes P (personal)</th><th>Request Reverse</th><th>Connects in (30 d)</th><th>RF plan</th></tr></thead><tbody>
<?php foreach ($rep['routes'] as $name => $r): $row = $rep['rows'][strtoupper((string)$name)] ?? []; $set = (array)($row['settings'] ?? []); ?>
<tr><td><b><?= $h($name) ?></b><?= (int)($r['Enabled'] ?? 1) === 0 ? ' <span class="pill warn">off</span>' : '' ?><?= !empty($row['paused_until']) ? ' <span class="pill warn" title="Connect Watchdog">paused</span>' : '' ?></td>
<?php foreach (['TOCalls', 'ATCalls', 'HRoutes', 'HRoutesP'] as $k): ?><td><code><?= $h(str_replace('|', ' | ', (string)($r[$k] ?? ''))) ?></code></td><?php endforeach; ?>
<td><?= isset($set['RequestReverse']) ? ($set['RequestReverse'] ? 'on' . (!empty($set['RevFWDInterval']) ? ', ' . round($set['RevFWDInterval'] / 60) . ' min' : '') : 'off') : '—' ?></td>
<td><?= isset($row['connects_in']) ? (int)$row['connects_in'] : '—' ?></td>
<td><?php foreach ((array)($rep['radio'][$name] ?? []) as $w): ?><div class="muted" style="font-size:13px;white-space:nowrap"><?= $h($w['times'] ?: 'all day') ?>: <?= $h(implode(' → ', array_map(fn($f) => sprintf('%.4f', $f), (array)$w['freqs']))) ?></div><?php endforeach; ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; ?>
</main>
<script>
const FC = <?= json_encode($tr, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
(function () {
  const $ = (id) => document.getElementById(id);
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const list = (v) => String(v || '').split('|').map((x) => x.trim().toUpperCase()).filter(Boolean);
  const wild = (pat, v) => pat.endsWith('*') ? v.startsWith(pat.slice(0, -1)) : pat === v;
  // a route matches when its parts are the last parts of the address ("VA.USA.NOAM" in "W1AW.#RICH.VA.USA.NOAM")
  const suffix = (route, parts) => { const r = route.split('.'); if (r.length > parts.length) return false; return r.every((x, i) => x === parts[parts.length - r.length + i]); };
  const tag = (p) => !p.enabled ? ' <span class="pill warn">switched off: the mail waits</span>' : (p.paused ? ' <span class="pill warn">paused until ' + esc(p.paused) + '</span>' : '');
  function core(type, to, at) {
    const steps = []; let result = null;
    const parts = at ? at.split('.') : [];
    const bbs = parts[0] || '';
    const P = FC.partners || [];
    if (type !== 'B' && (!at || (FC.local || []).includes(bbs))) {
      steps.push(at ? '@' + esc(bbs) + ' is this BBS.' : 'No @BBS: BPQ looks up the White Pages home BBS of ' + esc(to || 'the call') + ' (not shown here).');
      if (at) result = 'Stays here for ' + esc(to || 'the user') + ' to read.';
    }
    if (!result) {
      const byTo = to ? P.filter((p) => list(p.to).some((x) => wild(x, to))) : [];
      const byAt = bbs ? P.filter((p) => p.name === bbs || list(p.at).some((x) => wild(x, bbs) || wild(x, at))) : [];
      steps.push('TO calls with ' + esc(to || '—') + ': ' + (byTo.length ? byTo.map((p) => '<b>' + esc(p.name) + '</b>' + tag(p)).join(', ') : 'none') + '.');
      steps.push('AT calls (or partner name) with ' + esc(bbs || '—') + ': ' + (byAt.length ? byAt.map((p) => '<b>' + esc(p.name) + '</b>' + tag(p)).join(', ') : 'none') + '.');
      const key = type === 'B' ? 'hb' : 'hp';
      const hits = [];
      P.forEach((p) => list(p[key]).forEach((r) => { if (parts.length && suffix(r, parts)) hits.push({ p, r, n: r.split('.').length }); }));
      hits.sort((a, b) => b.n - a.n);
      if (type === 'B') {
        steps.push('HRoutes (bulletins) matching @' + esc(at || '—') + ': ' + (hits.length ? hits.map((x) => '<b>' + esc(x.p.name) + '</b> (' + esc(x.r) + ')' + tag(x.p)).join(', ') : 'none') + '.');
        const all = [...new Set([...byTo, ...byAt, ...hits.map((x) => x.p)])];
        result = all.length ? 'Offered to every match: ' + all.map((p) => esc(p.name) + (p.enabled ? '' : ' (off)')).join(', ') + '.' : 'Goes to no partner: it stays on this BBS.';
      } else {
        const best = hits.length ? hits.filter((x) => x.n === hits[0].n) : [];
        steps.push('HRoutes P (personal) matching @' + esc(at || '—') + ': ' + (hits.length ? hits.map((x) => '<b>' + esc(x.p.name) + '</b> (' + esc(x.r) + ', ' + x.n + ' part' + (x.n === 1 ? '' : 's') + ')' + tag(x.p)).join(', ') + '; the longest wins' : 'none') + '.');
        const pick = byTo[0] || byAt[0] || (best[0] && best[0].p);
        if (best.length > 1 && !byTo.length && !byAt.length) steps.push('⚠️ ' + best.length + ' partners share the longest route: BPQ takes the first it finds.');
        result = pick ? 'Goes to <b>' + esc(pick.name) + '</b>' + (byTo[0] ? ' (TO calls)' : byAt[0] ? ' (AT calls)' : ' (HRoutes P ' + esc(best[0].r) + ')') + (pick.enabled ? (pick.paused ? ', but it is paused: the message waits.' : '.') : ', but it is switched off: the message waits.') : 'No partner matches: the message waits on this BBS (Stalled Mail will show it).';
      }
    }
    return '<ol class="steps">' + steps.map((x) => '<li>' + x + '</li>').join('') + '</ol><p class="result">' + result + '</p>';
  }
  function trace() {
    const type = $('trType').value, to = $('trTo').value.trim().toUpperCase();
    const at = $('trAt').value.trim().toUpperCase().replace(/^@/, '');
    if (!to && !at) { $('trOut').innerHTML = ''; return; }
    let html = '';
    if (FC.aliases_found === false) html += '<p class="muted hint" style="margin-top:10px">Aliases: none found in linmail.cfg (none set, or the Forwarding Review is from before p42).</p>';
    const al = (FC.aliases || []).find(([a]) => a === at);
    if (al) {
      // On K1AJD (20 Dec 2026) @ARL bulletins from partners kept @ARL despite ARL:USA.NOAM,
      // so both outcomes are shown rather than guessing which BPQ applies.
      html += '<p class="muted hint" style="margin-top:10px">Alias <code>' + esc(al[0]) + ':' + esc(al[1]) + '</code>. Messages arriving from partners have been seen keeping @' + esc(at) + ', so both are shown.</p>';
      html += '<h3 style="font-size:15px;margin:10px 0 0">As written: @' + esc(at) + '</h3>' + core(type, to, at);
      html += '<h3 style="font-size:15px;margin:10px 0 0">If the alias changes it: @' + esc(al[1]) + '</h3>' + core(type, to, al[1]);
    } else {
      html += core(type, to, at);
    }
    $('trOut').innerHTML = html;
  }
  if ($('trGo')) { $('trGo').addEventListener('click', trace); $('trForm').addEventListener('keyup', (e) => { if (e.key === 'Enter') trace(); }); }
})();
</script>
</body></html>
