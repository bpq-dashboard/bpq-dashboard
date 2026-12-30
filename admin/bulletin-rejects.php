<?php
/**
 * Admin → Bulletin Rejects (v1.6.1-p47, asked by K1AJD).
 *
 * For any forwarding partner (or all), how many of the messages this BBS
 * offered them they rejected because they already had them, the addresses
 * rejected most, and which routing box (TO, AT or Flood HR) sends each, so the
 * sysop can trim routes that only produce "already have it". Also the other
 * way round (what this BBS rejects from them).
 *
 * Read-only: BBS logs + the daily Forwarding Review's copy of the routing
 * lists (includes/bulletin-rejects.php). Changes are made in BPQ's web
 * Mail Mgmt → Forwarding. Command-line twin: scripts/bulletin-rejects.py.
 *
 *   ?partner=KE0GB&days=7&dir=out|in&list=1   (&format=json)
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/web-login.php';
bpq_require_web_login('Bulletin Rejects');
require_once __DIR__ . '/../includes/station-config.php';
require_once __DIR__ . '/../includes/forwarding-check.php';
require_once __DIR__ . '/../includes/bulletin-rejects.php';

header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
@set_time_limit(120);

$cfg     = bpq_config_all();
$webRoot = rtrim((string)($cfg['paths']['web_root'] ?? dirname(__DIR__)), '/');
$logDir  = rtrim((string)($cfg['paths']['logs'] ?? $webRoot . '/logs'), '/');

$partner = strtoupper(trim((string)($_GET['partner'] ?? '')));
$days    = (int)($_GET['days'] ?? 7);
if (!in_array($days, [1, 7, 14, 30], true)) $days = 7;
$inc     = ($_GET['dir'] ?? 'out') === 'in';
$showList = !empty($_GET['list']);
$ran     = isset($_GET['run']) || isset($_GET['partner']);

$fc = fc_load();
$rep = null;
if ($fc['ok'] && $ran) $rep = br_report((array)$fc['routes'], $logDir, $days, $partner, $inc);

if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json');
    echo json_encode($fc['ok'] ? ($rep ?? br_report((array)$fc['routes'], $logDir, $days, $partner, $inc)) : $fc,
                     JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$names = $fc['ok'] ? array_map('strtoupper', array_keys((array)$fc['routes'])) : [];
sort($names);
$vpill = ['trim' => ['bad', 'trim candidate'], 'review' => ['warn', 'review'], 'keep' => ['ok', 'keep'], 'none' => ['info', 'nothing offered']];
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bulletin Rejects · Admin</title>
<style>
:root{--bg:#f5f6f4;--card:#fff;--fg:#1c211e;--muted:#5d6661;--line:#d9dfdb;--accent:#1f6f4a;--soft:#e1f0e8;--warn:#9a5b00;--wsoft:#fbefdc;--bad:#a11d1d;--bsoft:#fbe1e1;--info:#2f5f8a;--isoft:#e2edf7}
@media (prefers-color-scheme:dark){:root{--bg:#121614;--card:#1a201d;--fg:#e4ebe7;--muted:#9aa7a0;--line:#2e3833;--accent:#63c495;--soft:#1f3a2d;--warn:#f0b35b;--wsoft:#3a2c16;--bad:#f19a9a;--bsoft:#3d1e1e;--info:#8ab8e3;--isoft:#1b2b3a}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--fg);font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
main{max-width:1180px;margin:0 auto;padding:22px 18px 60px}
h1{font-size:24px;margin:0 0 4px}h2{font-size:18px;margin:28px 0 6px}h3{font-size:16px;margin:0 0 6px}
.muted{color:var(--muted)}.card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:14px 16px;margin-bottom:14px}
.pill{display:inline-block;font-size:12px;font-weight:600;border-radius:99px;padding:1px 9px;white-space:nowrap}
.pill.bad{background:var(--bsoft);color:var(--bad)}.pill.warn{background:var(--wsoft);color:var(--warn)}.pill.info{background:var(--isoft);color:var(--info)}.pill.ok{background:var(--soft);color:var(--accent)}
table{width:100%;border-collapse:collapse;font-size:14px}th{text-align:left;color:var(--muted);font-size:12px;font-weight:600;padding:7px 6px;border-bottom:1px solid var(--line)}
td{padding:7px 6px;border-bottom:1px solid var(--line);vertical-align:top}td.n{text-align:right;font-variant-numeric:tabular-nums}.scroll{overflow-x:auto}
code{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px;word-break:break-word}
.err{background:var(--wsoft);color:var(--warn);border-radius:8px;padding:9px 12px;font-weight:600}
form.q{display:flex;gap:12px;flex-wrap:wrap;align-items:end}
form.q label{display:grid;gap:3px;font-size:13px;color:var(--muted)}
form.q label.chk{display:flex;gap:6px;align-items:center;padding-bottom:6px}
form.q input[type=text],form.q select{font:inherit;padding:5px 8px;border:1px solid var(--line);border-radius:6px;background:var(--card);color:var(--fg)}
form.q button{font:inherit;font-weight:600;border:0;border-radius:7px;padding:7px 16px;background:var(--accent);color:#fff;cursor:pointer}
@media (prefers-color-scheme:dark){form.q button{color:#0f1512}}
.bar{height:8px;border-radius:4px;background:var(--line);min-width:80px;overflow:hidden}.bar i{display:block;height:100%;background:var(--bad)}
.todo{margin:10px 0 0;padding:9px 12px;border-radius:8px;background:var(--isoft);font-size:14px}
details summary{cursor:pointer;color:var(--info);font-size:14px;margin-top:8px}
a.pl{color:inherit;font-weight:700;text-decoration:none;border-bottom:1px dotted var(--muted)}
</style></head><body data-nav-page="rejects">
<script src="/bpq-nav-loader.js?v=2026-12-30-1"></script>
<main>
<h1>Bulletin Rejects</h1>
<p class="muted" style="margin:0">Which partners turn down what this BBS offers them because they already have it, and which routing box sends it. A rejected offer costs one short line over the internet, and airtime over RF. Routes that are nearly all rejected can be trimmed, unless they are a deliberate backup path (e.g. SITREP over RF for when the internet is down). Read-only: changes are made in BPQ's web Mail Mgmt → Forwarding → partner → Update.</p>

<div class="card" style="margin-top:16px">
<form class="q" method="get">
  <label>Partner
    <input type="text" name="partner" list="plist" value="<?= $h($partner) ?>" placeholder="all partners" size="12" autocomplete="off" pattern="[A-Za-z0-9\-]{0,12}">
    <datalist id="plist"><?php foreach ($names as $n): ?><option value="<?= $h($n) ?>"><?php endforeach; ?></datalist>
  </label>
  <label>Period <select name="days"><?php foreach ([1 => 'last 24 hours', 7 => '7 days', 14 => '14 days', 30 => '30 days'] as $v => $l): ?><option value="<?= $v ?>"<?= $v === $days ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
  <label>Direction <select name="dir"><option value="out"<?= !$inc ? ' selected' : '' ?>>They reject from me</option><option value="in"<?= $inc ? ' selected' : '' ?>>I reject from them</option></select></label>
  <label class="chk"><input type="checkbox" name="list" value="1"<?= $showList ? ' checked' : '' ?>> list every rejected message</label>
  <input type="hidden" name="run" value="1">
  <button>Run</button>
</form>
<p class="muted" style="font-size:13px;margin:8px 0 0">Leave Partner empty for every partner. Routing lists from the Forwarding Review of <?= $h($fc['generated_at'] ?? '—') ?>; after changing a partner's routes, run <code>sudo python3 <?= $h($webRoot) ?>/scripts/forwarding-review.py</code> to refresh them here (offers already in the logs are not changed by it).</p>
</div>

<?php if (!$fc['ok']): ?><p class="err"><?= $h($fc['error']) ?></p>
<?php elseif ($rep === null): ?><p class="muted">Choose a partner (or leave it empty for all) and press Run.</p>
<?php elseif (!$rep['ok']): ?><p class="err"><?= $h($rep['error']) ?></p>
<?php else: $rows = $rep['rows']; $single = $rep['partner'] !== ''; ?>
<?php $who = $single ? $rep['partner'] : 'your partners'; $title = $rep['incoming'] ? "What you reject from $who" : "What $who reject" . ($single ? 's' : '') . ' from you'; ?>
<h2><?= $h($title) ?> <span class="muted" style="font-weight:400;font-size:14px">· <?= (int)$rep['days'] ?> day<?= $rep['days'] > 1 ? 's' : '' ?>, <?= (int)$rep['files'] ?> log file<?= $rep['files'] > 1 ? 's' : '' ?></span></h2>
<?php if (!$rows): ?><p class="err">No partner called <?= $h($rep['partner']) ?> in linmail.cfg's forwarding list.</p><?php endif; ?>

<?php if ($rows && !$single): ?>
<div class="card scroll"><table><thead><tr><th>Partner</th><th style="text-align:right">Offered</th><th style="text-align:right">Rejected</th><th>Rate</th><th>Verdict</th><th>Mostly from</th></tr></thead><tbody>
<?php foreach ($rows as $r): [$pc, $pl] = $vpill[$r['verdict']]; ?>
<tr><td><a class="pl" href="?partner=<?= urlencode($r['partner']) ?>&days=<?= $days ?>&dir=<?= $inc ? 'in' : 'out' ?>"><?= $h($r['partner']) ?></a><?= !$r['enabled'] ? ' <span class="pill warn">off</span>' : '' ?></td>
<td class="n"><?= (int)$r['offered'] ?></td><td class="n"><?= (int)$r['rejected'] ?></td>
<td><?php if ($r['offered']): ?><div style="display:flex;gap:8px;align-items:center"><div class="bar"><i style="width:<?= (int)$r['rate'] ?>%"></i></div><span><?= (int)$r['rate'] ?>%</span></div><?php else: ?>—<?php endif; ?></td>
<td><span class="pill <?= $pc ?>"><?= $h($pl) ?></span></td>
<td class="muted" style="font-size:13px"><?= $h(implode(', ', array_map(fn($b, $n) => "$b ($n)", array_keys(array_slice($r['boxes'], 0, 2)), array_slice($r['boxes'], 0, 2)))) ?></td></tr>
<?php endforeach; ?></tbody></table>
<p class="muted" style="font-size:13px;margin:8px 0 0">Trim candidate: 90% or more of 50+ offers rejected. Review: 60% or more of 20+. Click a partner for detail.</p></div>
<?php if ($rep['ww_warning']): ?><p class="err">Every partner with WW in its Flood HR box is flagged. Keep WW on at least one dependable hub, so bulletins written on this BBS still reach the network.</p><?php endif; ?>
<?php endif; ?>

<?php foreach ($rows as $r): if (!$single && !in_array($r['verdict'], ['trim', 'review'], true)) continue; [$pc, $pl] = $vpill[$r['verdict']]; ?>
<div class="card">
<h3><?= $h($r['partner']) ?> <span class="pill <?= $pc ?>"><?= $h($pl) ?></span> <span class="muted" style="font-weight:400;font-size:14px"><?= (int)$r['rejected'] ?> of <?= (int)$r['offered'] ?> rejected (<?= (int)$r['rate'] ?>%)</span></h3>
<?php if (!$r['top']): ?><p class="muted" style="margin:0"><?= $r['offered'] ? 'Nothing rejected.' : 'No offers in this period.' ?></p><?php else: ?>
<div class="scroll"><table><thead><tr><th style="text-align:right">Rejected</th><th>Address</th><th>From</th><th>Sent to <?= $h($r['partner']) ?> by</th></tr></thead><tbody>
<?php foreach ($r['top'] as $t): ?><tr><td class="n"><?= (int)$t['n'] ?></td><td><code><?= $h($t['dest']) ?></code></td><td><?= $h($t['from']) ?></td><td class="muted"><?= $h($t['box']) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php if (!$rep['incoming'] && in_array($r['verdict'], ['trim', 'review'], true)): ?>
<div class="todo"><?php if ($r['trim']): ?><b>What to do:</b> in BPQ web → Mail Mgmt → Forwarding → <?= $h($r['partner']) ?>, remove <?= $h(implode('; ', array_map(fn($b) => preg_replace('/^(.+ box): (.+)$/', '$2 from the $1', $b), array_keys($r['trim'])))) ?>, then Update.
Keep its own call in TO, its own BBS in AT and the personal HR box. Bulletins you write still reach <?= $h($r['partner']) ?> through its other partners.<?php endif; ?><?php if ($r['emergency']): ?><?= $r['trim'] ? '<br>' : '' ?><b><?= $r['trim'] ? 'Keep' : 'Probably keep' ?>:</b> <?= $h(implode(', ', $r['emergency'])) ?> is emergency/net traffic. If <?= $h($r['partner']) ?> is your backup path for it (for example over RF), it is expected to be rejected while the internet is working.<?php endif; ?></div>
<?php elseif ($rep['incoming'] && $r['rejected']): ?>
<div class="todo">These come from <?= $h($r['partner']) ?>'s routes, not yours: ask its sysop whether they want to stop offering you these.</div>
<?php endif; ?>
<?php if ($showList && $r['list']): ?><details<?= $single ? ' open' : '' ?>><summary>Every rejected message (<?= count($r['list']) ?>)</summary><div class="scroll"><table><thead><tr><th>Date (UTC)</th><th>BID</th><th>Address</th><th>From</th></tr></thead><tbody>
<?php foreach ($r['list'] as [$d, $t, $bid, $dest, $frm]): ?><tr><td><?= $h('20' . substr($d, 0, 2) . '-' . substr($d, 2, 2) . '-' . substr($d, 4, 2) . ' ' . $t) ?></td><td><code><?= $h($bid) ?></code></td><td><code><?= $h($dest) ?></code></td><td><?= $h($frm) ?></td></tr><?php endforeach; ?>
</tbody></table></div></details><?php endif; ?>
<?php endif; ?>
</div>
<?php endforeach; ?>
<?php endif; ?>
</main>
</body></html>
