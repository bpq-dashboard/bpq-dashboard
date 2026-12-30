<?php
/**
 * Admin → White Pages Check (v1.6.1-p38).
 *
 * The records in LinBPQ's White Pages (WP.cfg) that look wrong, with those
 * going out in the next nightly WP update marked first, so the sysop fixes
 * them before they reach every forwarding partner. Read-only: the fix is
 * made in BPQ's web Mail Mgmt → White Pages. Rules: includes/wp-check.php.
 *
 *   ?format=json   counts only (System Audit)
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/web-login.php';
bpq_require_web_login('White Pages Check');
require_once __DIR__ . '/../includes/wp-check.php';
require_once __DIR__ . '/../includes/wp-guard.php';   // 1.6.2-p6

header('Cache-Control: no-store');
header('X-Frame-Options: DENY');

// p44: Fix = the suggested home BBS saved through BPQ's own White Pages editor
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_GET['action'] ?? '') === 'fix') {
    header('Content-Type: application/json');
    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if (($_SERVER['HTTP_X_BPQ_DASHBOARD'] ?? '') !== '1'
        || ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST))) {
        http_response_code(403); echo json_encode(['ok' => false, 'error' => 'Request refused']); exit;
    }
    $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
    echo json_encode(wp_fix((string)($in['call'] ?? ''), (int)($in['which'] ?? 1), (string)($in['to'] ?? '')));
    exit;
}

// 1.6.2-p6: delete a region-name record (#NNJ); run the WP guard now (preview or apply once)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && in_array($_GET['action'] ?? '', ['delete', 'guard'], true)) {
    header('Content-Type: application/json');
    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if (($_SERVER['HTTP_X_BPQ_DASHBOARD'] ?? '') !== '1'
        || ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST))) {
        http_response_code(403); echo json_encode(['ok' => false, 'error' => 'Request refused']); exit;
    }
    $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
    $who = function_exists('bpq_web_login_user') ? (bpq_web_login_user() ?: 'web') : 'web';
    if ($_GET['action'] === 'delete') echo json_encode(wp_delete((string)($in['call'] ?? ''), $who));
    else echo json_encode(wpg_run(($in['mode'] ?? '') === 'apply', "wp-guard($who)"));
    exit;
}

$rep = wp_check();
if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json');
    echo json_encode($rep['ok']
        ? ['ok' => true, 'total' => $rep['total'], 'pending' => $rep['pending'], 'counts' => $rep['counts']]
        : ['ok' => false, 'error' => $rep['error']]);
    exit;
}

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$d = fn($t) => $t ? gmdate('j-M-Y', (int)$t) : '—';
$c = $rep['counts'];
$srcName = ['U' => 'U: the user told a BBS', 'I' => 'I: from a message header', 'G' => 'G: guessed'];
$pend = array_values(array_filter($rep['rows'], fn($r) => $r['pending']));
$rest = array_values(array_filter($rep['rows'], fn($r) => !$r['pending']));
// p43 (asked by N3MEL): a suggested home BBS to type into BPQ, with copy buttons
$fixCell = function (array $r) use ($h): string {
    // 1.6.2-p5: a record for a region name (#NNJ) is not a station: delete it
    if (($r['call'] ?? '') !== '' && $r['call'][0] === '#')
        return '<div class="sug">Not a station: <button type="button" class="fixb del" data-action="delete" data-call="' . $h($r['call']) . '" data-which="0" data-to="" title="Delete this record through BPQ\'s own White Pages editor">Delete</button><span class="fixmsg"></span></div>';
    $o = '';
    foreach ([['suggest', ''], ['suggest2', '2nd: ']] as [$k, $lbl]) {
        if (($r[$k] ?? '') === '') continue;
        $o .= '<div class="sug">' . $h($lbl) . '<code>' . $h($r[$k]) . '</code> <button type="button" class="fixb" data-call="' . $h($r['call']) . '" data-which="' . ($k === 'suggest2' ? 2 : 1) . '" data-to="' . $h($r[$k]) . '" title="Save this home BBS through BPQ\'s own White Pages editor">Fix</button> <button type="button" class="cp" data-copy="' . $h($r[$k]) . '" title="Copy the corrected home BBS">Copy</button><span class="fixmsg"></span></div>';
    }
    // 1.6.2-p5: clear a QTH that is a note, not a place
    foreach ([['qfix', 3, 'QTH'], ['qfix2', 4, '2nd QTH']] as [$k, $w, $lbl]) {
        if (empty($r[$k])) continue;
        $o .= '<div class="sug">' . $h($lbl) . ': <s>' . $h($w === 4 ? $r['qth2'] : $r['qth']) . '</s> <button type="button" class="fixb" data-call="' . $h($r['call']) . '" data-which="' . $w . '" data-to="" title="Clear this QTH through BPQ\'s own White Pages editor">Clear</button><span class="fixmsg"></span></div>';
    }
    if ($o === '') return '<span class="muted" title="Not a plain slip: check with the station or its BBS sysop">—</span>';
    return $o . '<button type="button" class="cp ghost" data-copy="' . $h($r['call']) . '" title="Copy the callsign, to find it in BPQ">Copy call</button>';
};
$bpqHttp = (int)(bpq_bbs_ports()['http'] ?? 8008);
$table = function (array $list, string $empty) use ($h, $d, $srcName, $fixCell): string {
    if (!$list) return '<p class="muted" style="margin:0">' . $h($empty) . '</p>';
    $o = '<div class="scroll"><table><thead><tr><th>Callsign</th><th>Name / QTH</th><th>Home BBS</th><th>Learned</th><th>Changed</th><th>Problem</th><th>Suggested fix</th></tr></thead><tbody>';
    foreach ($list as $r) {
        $home = $h($r['home'] ?: '—');
        if ($r['home2'] !== '' && $r['home2'] !== $r['home']) $home .= '<br><span class="muted">2nd: ' . $h($r['home2']) . '</span>';
        $o .= '<tr><td><b>' . $h($r['call'] ?: '—') . '</b>' . ($r['level'] === 'error' ? ' <span class="pill bad">error</span>' : '') . '</td>'
            . '<td>' . $h($r['name']) . (($r['qth'] ?? '') !== '' ? '<br><span class="muted">' . $h($r['qth']) . '</span>' : '') . '</td><td><code>' . $home . '</code></td>'
            . '<td title="' . $h($srcName[$r['source']] ?? '') . '">' . $h($r['source']) . '</td>'
            . '<td class="nw">' . $h($d($r['changed'])) . '</td>'
            . '<td>' . $h(implode('; ', $r['problems'])) . '</td>'
            . '<td class="fix">' . $fixCell($r) . '</td></tr>';
    }
    return $o . '</tbody></table></div>';
};
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>White Pages Check · Admin</title>
<style>
:root{--bg:#f5f6f4;--card:#fff;--fg:#1c211e;--muted:#5d6661;--line:#d9dfdb;--accent:#1f6f4a;--soft:#e1f0e8;--warn:#9a5b00;--wsoft:#fbefdc;--bad:#a11d1d;--bsoft:#fbe1e1}
@media (prefers-color-scheme:dark){:root{--bg:#121614;--card:#1a201d;--fg:#e4ebe7;--muted:#9aa7a0;--line:#2e3833;--accent:#63c495;--soft:#1f3a2d;--warn:#f0b35b;--wsoft:#3a2c16;--bad:#f19a9a;--bsoft:#3d1e1e}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--fg);font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
main{max-width:1180px;margin:0 auto;padding:22px 18px 60px}
h1{font-size:24px;margin:0 0 4px}h2{font-size:18px;margin:28px 0 6px}
.muted{color:var(--muted)}.card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:14px 16px;margin-bottom:14px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px}
.stat .v{font-size:28px;font-weight:700}.stat .k{color:var(--muted);font-size:13px}
.pill{display:inline-block;font-size:12px;font-weight:600;border-radius:99px;padding:1px 9px;background:var(--line);color:var(--muted)}.pill.bad{background:var(--bsoft);color:var(--bad)}.pill.ok{background:var(--soft);color:var(--accent)}
button.fixb.del{background:var(--bad)}
table{width:100%;border-collapse:collapse;font-size:14px}th{text-align:left;color:var(--muted);font-size:12px;font-weight:600;padding:7px 6px;border-bottom:1px solid var(--line)}
td{padding:7px 6px;border-bottom:1px solid var(--line);vertical-align:top}.scroll{overflow-x:auto}td.nw{white-space:nowrap}
code{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px}
.err{background:var(--wsoft);color:var(--warn);border-radius:8px;padding:9px 12px;font-weight:600}
.hint{font-size:13px;margin:0 0 10px}
td.fix{min-width:230px}.sug{margin-bottom:4px}
button.cp{font:inherit;font-size:12px;font-weight:600;border:1px solid var(--line);border-radius:6px;padding:1px 8px;background:var(--card);color:var(--fg);cursor:pointer}
button.cp.ghost{color:var(--muted);font-weight:500}button.cp.done{border-color:var(--accent);color:var(--accent)}
button.fixb{font:inherit;font-size:12px;font-weight:700;border:0;border-radius:6px;padding:2px 10px;background:var(--accent);color:#fff;cursor:pointer}
@media (prefers-color-scheme:dark){button.fixb{color:#0f1512}}button.fixb:disabled{opacity:.5;cursor:default}
.fixmsg{display:block;font-size:12px;margin-top:2px}.fixmsg.ok{color:var(--accent)}.fixmsg.no{color:var(--bad)}
.how{background:var(--soft);border-radius:8px;padding:10px 14px;font-size:14px}.how ol{margin:6px 0 0;padding-left:20px}
</style></head><body data-nav-page="wpcheck">
<script src="/bpq-nav-loader.js?v=2026-12-30-1"></script>
<main>
<h1>White Pages Check</h1>
<p class="muted" style="margin:0">Records in your BBS's White Pages that look wrong. Your BBS sends the records it has changed to every forwarding partner in its nightly WP update, so a bad record it learned from someone else's update gets passed on. Fix the ones marked <b>going out</b> first.</p>
<?php if (!$rep['ok']): ?><p class="err"><?= $h($rep['error']) ?></p><?php else: ?>

<h2>Summary</h2>
<div class="grid">
  <div class="card stat"><div class="v"><?= (int)$rep['total'] ?></div><div class="k">Records</div></div>
  <div class="card stat"><div class="v"><?= (int)$c['error'] ?></div><div class="k">Errors</div></div>
  <div class="card stat"><div class="v"><?= (int)$c['warn'] ?></div><div class="k">Warnings</div></div>
  <div class="card stat"><div class="v"><?= (int)$c['pending_bad'] ?></div><div class="k">Going out in the next update (of <?= (int)$rep['pending'] ?> changed)</div></div>
</div>

<?php // 1.6.2-p6: White Pages guard
$G = wpg_settings(); $GS = wpg_state(); $GP = wpg_plan($G);
$kindTxt = ['delete' => 'Delete', 'home' => 'Home BBS', 'qth' => 'Clear QTH'];
$recur = array_filter((array)$GS['recur'], fn($x) => (int)($x['n'] ?? 0) >= 2);
uasort($recur, fn($a, $b) => $b['n'] <=> $a['n']);
?>
<h2>Automatic clean-up (White Pages guard)</h2>
<div class="card">
  <p style="margin:0 0 8px"><?= $G['enabled'] ? '<span class="pill ok">ON</span> Every 15 minutes the guard makes the safe corrections below through BPQ\'s White Pages editor, before your nightly WP update sends them.' : '<span class="pill">off</span> Switched off: nothing is changed. This is what it would do. Switch it on in <a href="settings.php#wpguard">Admin → Settings → White Pages guard</a>.' ?>
  <span class="muted" style="font-size:13px"><?= !empty($GS['ts']) ? 'Last run ' . $h(gmdate('j M H:i', (int)$GS['ts'])) . 'Z.' : 'Not run yet (wp-guard.timer).' ?></span></p>
  <?php if (!$GP['ok']): ?><p class="err"><?= $h($GP['error']) ?></p>
  <?php elseif (!$GP['actions']): ?><p class="muted" style="margin:0">Nothing for it to correct right now.</p>
  <?php else: ?>
  <div class="scroll"><table><thead><tr><th>Change</th><th>Record</th><th>Why</th><th>To</th></tr></thead><tbody>
  <?php foreach (array_slice($GP['actions'], 0, 60) as [$gk, $gc, $gw, $gto, $gwhy, $gpend]): ?>
    <tr><td class="nw"><?= $h($kindTxt[$gk]) ?><?= $gpend ? ' <span class="pill bad" title="Changed: goes out in tonight\'s WP update">going out</span>' : '' ?></td><td><b><?= $h($gc) ?></b></td><td><?= $h($gwhy) ?></td><td><code><?= $h($gk === 'qth' ? '(empty)' : ($gk === 'delete' ? '—' : $gto)) ?></code></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <?php if (count($GP['actions']) > 60): ?><p class="muted hint"><?= count($GP['actions']) - 60 ?> more.</p><?php endif; ?>
  <?php endif; ?>
  <p style="margin:10px 0 0"><button type="button" id="gRun" class="fixb" <?= ($GP['ok'] && $GP['actions']) ? '' : 'disabled' ?>>Run now</button> <span class="muted" style="font-size:13px">Makes these changes once<?= count($GP['actions'] ?? []) > $G['max'] ? ' (the first ' . (int)$G['max'] . ')' : '' ?>, even while the guard is off.</span> <span id="gMsg" class="fixmsg" style="display:inline"></span></p>
  <?php if (!empty($GP['left'])): ?><p class="muted hint" style="margin:10px 0 0"><?= count($GP['left']) ?> record(s) have problems with no safe automatic fix: see the tables below.</p><?php endif; ?>
  <?php if ($recur): ?>
  <h3 style="font-size:15px;margin:16px 0 4px">Keep coming back</h3>
  <p class="muted hint">Corrected, then learned again from new messages: the station's R: lines (or another BBS's WP update) still carry it. Ask that sysop to fix it at the source.</p>
  <div class="scroll"><table><thead><tr><th>Record</th><th>Corrected</th><th>Problem</th><th>Last</th></tr></thead><tbody>
  <?php foreach (array_slice($recur, 0, 20, true) as $gkey => $gx): ?>
    <tr><td><b><?= $h(explode('|', $gkey)[0]) ?></b></td><td><?= (int)$gx['n'] ?> times</td><td><?= $h($gx['why'] ?? '') ?></td><td class="nw"><?= $h(gmdate('j M H:i', (int)$gx['last'])) ?>Z</td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
  <?php $lg = array_reverse(array_slice((array)$GS['log'], -12)); if ($lg): ?>
  <details style="margin-top:12px"><summary class="muted">Last changes</summary>
  <div class="scroll"><table><tbody>
  <?php foreach ($lg as $ge): ?>
    <tr><td class="nw"><?= $h(gmdate('j M H:i', (int)$ge['t'])) ?>Z</td><td><?= $h($kindTxt[$ge['kind']] ?? $ge['kind']) ?></td><td><b><?= $h($ge['call']) ?></b></td><td><?= $ge['ok'] ? '<span class="pill ok">done</span>' : '<span class="pill bad">failed</span> ' . $h($ge['error']) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></details>
  <?php endif; ?>
</div>

<div class="how" style="margin-top:16px"><b>To fix a record</b> (LinBPQ keeps the White Pages itself, so the change is made in BPQ, never in WP.cfg):
<ol><li>Press <b>Fix</b>: the dashboard saves the suggested home BBS through BPQ's own White Pages editor, changing nothing else in the record, and reads it back to confirm. Or press <b>Copy</b> (and <b>Copy call</b>) to do it by hand:</li>
<li>open <a id="bpqWeb" href="#" target="_blank" rel="noopener">BPQ's web pages</a> <span class="muted" style="font-size:13px">(port <?= (int)$bpqHttp ?>, usually only on your home network)</span> → <b>Mail Mgmt</b> → <b>White Pages</b>, find the callsign, paste the home BBS, and save.</li>
<li>Reload this page later: the record drops off once BPQ has saved its White Pages to WP.cfg. If it is still listed, BPQ hasn't written the file yet.</li></ol>
<span class="muted" style="font-size:13px">No suggestion (—) means it isn't a plain slip, such as a hierarchy no other record knows: ask the station or its BBS sysop. A record that came in another BBS's WP update: tell that sysop too, so it is fixed at the source.</span></div>

<h2>Going out in the next WP update</h2>
<p class="muted hint">Changed records your BBS will send to its partners. Correct them in BPQ's web <b>Mail Mgmt → White Pages</b>: find the callsign, fix the home BBS (just the BBS's hierarchical address, for example <code>VA2RIZ.#LAN.QC.CAN.NOAM</code>) and save.</p>
<div class="card"><?= $table($pend, 'None of the records going out tonight look wrong.') ?></div>

<h2>Other records</h2>
<p class="muted hint">Not changed since the last update, so not being sent now; worth correcting before they change again.</p>
<div class="card"><?= $table($rest, 'No other problems.') ?></div>

<p class="muted" style="font-size:13px">Checked: a home BBS that is a whole mail address (CALL@BBS), has spaces or empty parts, doesn't start with a BBS callsign (the fix puts it first when the call is further along, as in <code>#NNJ.N0CALL.NJ.USA.NOAM</code>) or doesn't end in a continent code; callsigns that don't look like callsigns (a "callsign" like <code>#NNJ</code> comes from such a wrong-order R: line: delete it in BPQ); a QTH that is a note rather than a place (<code>via AREDN Mesh</code>, a web address, a version number, a callsign), which BPQ takes from the [ ] of an R: line; dates in the future. <b>Learned</b>: U the user told a BBS, I from a message header, G guessed. A wrong record usually arrived in another BBS's WP update: its sysop can fix it at the source. File: <code><?= $h($rep['path']) ?></code>, changed <?= $h(gmdate('Y-m-d H:i', (int)$rep['mtime'])) ?>Z.</p>
<?php endif; ?>
</main>
<script>
(function () {
  const a = document.getElementById('bpqWeb');
  if (a) a.href = 'http://' + location.hostname + ':<?= (int)$bpqHttp ?>/';
  const gRun = document.getElementById('gRun');
  if (gRun) gRun.addEventListener('click', async (e) => {
    e.stopPropagation();
    const m = document.getElementById('gMsg');
    if (!gRun.dataset.armed) { gRun.dataset.armed = '1'; gRun.textContent = 'Sure?'; m.className = 'fixmsg'; m.textContent = 'Click again to make these changes in BPQ.'; setTimeout(() => { if (gRun.dataset.armed) { gRun.dataset.armed = ''; gRun.textContent = 'Run now'; m.textContent = ''; } }, 6000); return; }
    gRun.dataset.armed = ''; gRun.disabled = true; gRun.textContent = 'Working…'; m.textContent = '';
    try {
      const r = await fetch('?action=guard', { method: 'POST', credentials: 'same-origin', headers: { 'X-BPQ-Dashboard': '1', 'Content-Type': 'application/json' }, body: JSON.stringify({ mode: 'apply' }) });
      const j = await r.json();
      if (!j.ok) throw new Error(j.error || ('HTTP ' + r.status));
      gRun.textContent = 'Done'; m.className = 'fixmsg ok';
      m.textContent = j.done + ' change(s) made' + (j.failed ? ', ' + j.failed + ' failed' : '') + '. Reloading…';
      setTimeout(() => location.reload(), 2500);
    } catch (err) { gRun.disabled = false; gRun.textContent = 'Run now'; m.className = 'fixmsg no'; m.textContent = err.message; }
  });
  document.addEventListener('click', async (e) => {
    const f = e.target.closest('button.fixb');
    if (f && f.id === 'gRun') return;
    if (f) {
      const msg = f.parentElement.querySelector('.fixmsg');
      const del = f.dataset.action === 'delete', idle = del ? 'Delete' : (f.dataset.to === '' ? 'Clear' : 'Fix');
      if (!f.dataset.armed) { f.dataset.armed = '1'; f.textContent = 'Sure?'; msg.className = 'fixmsg'; msg.textContent = del ? 'Click again to delete the record ' + f.dataset.call + ' in BPQ.' : f.dataset.to === '' ? 'Click again to clear this QTH for ' + f.dataset.call + ' in BPQ.' : 'Click again to save ' + f.dataset.to + ' for ' + f.dataset.call + ' in BPQ.'; setTimeout(() => { if (f.dataset.armed) { f.dataset.armed = ''; f.textContent = idle; msg.textContent = ''; } }, 6000); return; }
      f.dataset.armed = ''; f.disabled = true; f.textContent = 'Saving…'; msg.className = 'fixmsg'; msg.textContent = '';
      try {
        const r = await fetch(del ? '?action=delete' : '?action=fix', { method: 'POST', credentials: 'same-origin', headers: { 'X-BPQ-Dashboard': '1', 'Content-Type': 'application/json' },
          body: JSON.stringify({ call: f.dataset.call, which: +f.dataset.which, to: f.dataset.to }) });
        const j = await r.json();
        if (!j.ok) throw new Error(j.error || ('HTTP ' + r.status));
        f.textContent = del ? 'Deleted ✓' : f.dataset.to === '' ? 'Cleared ✓' : 'Fixed ✓'; msg.className = 'fixmsg ok';
        msg.textContent = del ? 'Deleted in BPQ and checked.' : j.already ? 'BPQ already has it.' : 'Saved in BPQ and read back. The row leaves this page once BPQ writes WP.cfg; the corrected record goes out in the next WP update.';
      } catch (err) { f.disabled = false; f.textContent = idle; msg.className = 'fixmsg no'; msg.textContent = err.message; }
      return;
    }
    const b = e.target.closest('button.cp'); if (!b) return;
    const v = b.dataset.copy, t = b.textContent;
    try { await navigator.clipboard.writeText(v); }
    catch (_) { const x = document.createElement('textarea'); x.value = v; document.body.appendChild(x); x.select(); try { document.execCommand('copy'); } catch (_) {} x.remove(); }
    b.textContent = 'Copied'; b.classList.add('done'); setTimeout(() => { b.textContent = t; b.classList.remove('done'); }, 1500);
  });
})();
</script>
</body></html>
