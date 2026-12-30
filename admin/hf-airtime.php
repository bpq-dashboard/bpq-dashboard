<?php
/**
 * Admin → HF Airtime (v1.6.1-p50, asked by K1AJD).
 *
 * How much HF time this station uses each week, how much of it moved
 * nothing, how much comes from calls it makes itself, and who used the
 * airtime recently. On HF every minute counts: in an emergency, when the
 * internet is down, this airtime is all there is. Read-only, from the
 * rf_connections table the modem-log parsers fill (includes/hf-airtime.php).
 *
 *   ?weeks=6|12|26&days=7|14|30   (&format=json)
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/web-login.php';
bpq_require_web_login('HF Airtime');
require_once __DIR__ . '/../includes/station-config.php';
require_once __DIR__ . '/../tprfn-db.php';
require_once __DIR__ . '/../includes/forwarding-check.php';
require_once __DIR__ . '/../includes/hf-airtime.php';

header('Cache-Control: no-store');
header('X-Frame-Options: DENY');

$weeks = (int)($_GET['weeks'] ?? 6); if (!in_array($weeks, [6, 12, 26], true)) $weeks = 6;
$days  = (int)($_GET['days'] ?? 7);  if (!in_array($days, [7, 14, 30], true)) $days = 7;

$fc = fc_load();
$partners = $fc['ok'] ? array_keys((array)$fc['routes']) : [];
$err = ''; $W = []; $S = ['rows' => [], 'total_minutes' => 0, 'days' => $days];
try {
    $pdo = tprfn_db();
    $W = hfa_weekly($pdo, $weeks);
    $S = hfa_by_station($pdo, $days, $partners);
} catch (Throwable $e) {
    $err = 'The RF connections database could not be read: ' . $e->getMessage();
}
if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json');
    echo json_encode($err ? ['ok' => false, 'error' => $err] : ['ok' => true, 'weekly' => $W, 'stations' => $S]);
    exit;
}
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$fmtD = fn(string $d) => (new DateTimeImmutable($d))->format('j M');
$last = $W ? $W[count($W) - 1] : null;
$cmp  = null;   // a full week about a month back, else the oldest
foreach ($W as $w) if ($w['weeks_ago'] === 4) $cmp = $w;
if (!$cmp && count($W) > 1) $cmp = $W[0];
$pct = fn($a, $b) => $b > 0 ? (int)round(($a - $b) / $b * 100) : null;
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>HF Airtime · Admin</title>
<style>
:root{--bg:#f5f6f4;--card:#fff;--fg:#1c211e;--muted:#5d6661;--line:#d9dfdb;--accent:#2563c9;--soft:#e1f0e8;--ok:#1f6f4a;--warn:#9a5b00;--wsoft:#fbefdc;--bad:#a11d1d;--bsoft:#fbe1e1;--info:#2f5f8a;--isoft:#e2edf7;--bar:#c4c5b8}
@media (prefers-color-scheme:dark){:root{--bg:#121614;--card:#1a201d;--fg:#e4ebe7;--muted:#9aa7a0;--line:#2e3833;--accent:#6aa0f0;--soft:#1f3a2d;--ok:#63c495;--warn:#f0b35b;--wsoft:#3a2c16;--bad:#f19a9a;--bsoft:#3d1e1e;--info:#8ab8e3;--isoft:#1b2b3a;--bar:#4a5049}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--fg);font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
main{max-width:1180px;margin:0 auto;padding:22px 18px 60px}
h1{font-size:24px;margin:0 0 4px}h2{font-size:18px;margin:28px 0 6px}
.muted{color:var(--muted)}.card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:14px 16px;margin-bottom:14px}
.tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin:16px 0}
.tile{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:12px 14px}
.tile b{display:block;font-size:24px}.tile small{color:var(--muted)}
.dn{color:var(--ok);font-weight:600}.up{color:var(--bad);font-weight:600}
.pill{display:inline-block;font-size:12px;font-weight:600;border-radius:99px;padding:1px 9px;white-space:nowrap;margin-right:4px}
.pill.bad{background:var(--bsoft);color:var(--bad)}.pill.warn{background:var(--wsoft);color:var(--warn)}.pill.info{background:var(--isoft);color:var(--info)}
table{width:100%;border-collapse:collapse;font-size:14px}th{text-align:left;color:var(--muted);font-size:12px;font-weight:600;padding:7px 6px;border-bottom:1px solid var(--line)}
td{padding:7px 6px;border-bottom:1px solid var(--line);vertical-align:top}td.n,th.n{text-align:right;font-variant-numeric:tabular-nums}.scroll{overflow-x:auto}
.err{background:var(--wsoft);color:var(--warn);border-radius:8px;padding:9px 12px;font-weight:600}
form.q{display:flex;gap:12px;flex-wrap:wrap;align-items:end}form.q label{display:grid;gap:3px;font-size:13px;color:var(--muted)}
form.q select{font:inherit;padding:5px 8px;border:1px solid var(--line);border-radius:6px;background:var(--card);color:var(--fg)}
form.q button{font:inherit;font-weight:600;border:0;border-radius:7px;padding:7px 16px;background:var(--ok);color:#fff;cursor:pointer}
svg text{font-family:inherit}
.share{display:inline-block;height:8px;border-radius:4px;background:var(--accent);vertical-align:middle;margin-right:6px}
</style></head><body data-nav-page="hfair">
<script src="/bpq-nav-loader.js?v=2026-12-30-1"></script>
<main>
<h1>HF Airtime</h1>
<p class="muted" style="margin:0">How much HF time this station uses each week, how much of it moved nothing, and who used it. When the internet is down, HF is the only path, and every minute spent on a failed connect or a message the other side already had is a minute emergency traffic waits. VHF packet is not counted.</p>

<div class="card" style="margin-top:16px"><form class="q" method="get">
  <label>Weeks shown <select name="weeks"><?php foreach ([6, 12, 26] as $v): ?><option<?= $v === $weeks ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
  <label>Who used it: last <select name="days"><?php foreach ([7, 14, 30] as $v): ?><option value="<?= $v ?>"<?= $v === $days ? ' selected' : '' ?>><?= $v ?> days</option><?php endforeach; ?></select></label>
  <button>Show</button>
</form></div>

<?php if ($err): ?><p class="err"><?= $h($err) ?></p><?php elseif (!$last || !array_sum(array_column($W, 'sessions'))): ?><p class="muted">No HF sessions recorded in this period. The RF Connections parsers (VARA, Data2G, Mercury) fill this table.</p><?php else: ?>

<div class="tiles">
  <div class="tile"><small>HF airtime, last 7 days</small><b><?= $h(number_format($last['hours'], 1)) ?> h</b>
    <?php if ($cmp && ($p = $pct($last['hours'], $cmp['hours'])) !== null): ?><small><span class="<?= $p <= 0 ? 'dn' : 'up' ?>"><?= $p > 0 ? '+' : '' ?><?= $p ?>%</span> vs week of <?= $h($fmtD($cmp['from'])) ?> (<?= $h($cmp['hours']) ?> h)</small><?php endif; ?></div>
  <div class="tile"><small>Idle airtime (moved nothing)</small><b><?= (int)$last['idle_minutes'] ?> min</b>
    <small><?= $last['hours'] > 0 ? (int)round($last['idle_minutes'] / ($last['hours'] * 60) * 100) : 0 ?>% of the week<?php if ($cmp): ?>; <?= (int)$cmp['idle_minutes'] ?> min in the week of <?= $h($fmtD($cmp['from'])) ?><?php endif; ?></small></div>
  <div class="tile"><small>From calls this station made</small><b><?= $h(number_format($last['my_calls_hours'], 1)) ?> h</b>
    <small>the part your forwarding settings control; the rest is partners and users calling you</small></div>
  <div class="tile"><small>Data moved per second on air</small><b><?= $h($last['bytes_per_s']) ?> B/s</b>
    <small><?= (int)$last['kb'] ?> KB in <?= (int)$last['sessions'] ?> sessions; higher means less time on connects and handshakes</small></div>
</div>

<?php
$n = count($W); $maxH = max(1, max(array_column($W, 'hours'))); $band = 660 / $n; $bw = min(56, $band * 0.6);
$y = fn($v) => 250 - $v / $maxH * 190;
?>
<div class="card scroll">
<svg viewBox="0 0 760 320" role="img" aria-label="HF airtime per week" style="width:100%;min-width:560px;height:auto">
  <text x="10" y="22" font-size="15" font-weight="600" fill="currentColor">HF airtime per week</text>
  <text x="10" y="40" font-size="12" fill="var(--muted)">Hours on air; the darker part is idle time (sessions that moved nothing). Latest week in blue.</text>
  <?php foreach ($W as $i => $w): $x = 70 + $i * $band + ($band - $bw) / 2; $isLast = $i === $n - 1; $idleH = $w['idle_minutes'] / 60; ?>
  <g><rect x="<?= round($x, 1) ?>" y="<?= round($y($w['hours']), 1) ?>" width="<?= round($bw, 1) ?>" height="<?= round(250 - $y($w['hours']), 1) ?>" rx="2" fill="<?= $isLast ? 'var(--accent)' : 'var(--bar)' ?>"><title><?= $h("Week of {$fmtD($w['from'])}: {$w['hours']} h, {$w['idle_minutes']} min idle, {$w['sessions']} sessions") ?></title></rect>
  <rect x="<?= round($x, 1) ?>" y="<?= round($y($idleH), 1) ?>" width="<?= round($bw, 1) ?>" height="<?= round(250 - $y($idleH), 1) ?>" fill="var(--fg)" fill-opacity="0.28"/>
  <text x="<?= round($x + $bw / 2, 1) ?>" y="<?= round($y($w['hours']) - 6, 1) ?>" text-anchor="middle" font-size="12" font-weight="<?= $isLast ? 600 : 400 ?>" fill="currentColor"><?= $h(number_format($w['hours'], 1)) ?></text>
  <text x="<?= round($x + $bw / 2, 1) ?>" y="268" text-anchor="middle" font-size="11" fill="var(--muted)"><?= $h($fmtD($w['from'])) ?></text>
  <?php if ($n <= 12): ?><text x="<?= round($x + $bw / 2, 1) ?>" y="284" text-anchor="middle" font-size="10" fill="var(--muted)"><?= (int)$w['idle_minutes'] ?> min idle</text><?php endif; ?></g>
  <?php endforeach; ?>
  <line x1="66" x2="740" y1="250" y2="250" stroke="var(--muted)" stroke-opacity="0.6"/>
  <text x="10" y="310" font-size="11" fill="var(--muted)">Weeks are 7-day blocks counted back from today (UTC), labelled by their first day.</text>
</svg></div>

<details class="card"><summary style="cursor:pointer;font-weight:600">Week by week</summary><div class="scroll"><table>
<thead><tr><th>Week from</th><th class="n">Sessions</th><th class="n">HF hours</th><th class="n">Your calls (h)</th><th class="n">Idle (min)</th><th class="n">KB moved</th><th class="n">Bytes/s</th></tr></thead><tbody>
<?php foreach (array_reverse($W) as $w): ?><tr><td><?= $h($w['from']) ?></td><td class="n"><?= (int)$w['sessions'] ?></td><td class="n"><?= $h(number_format($w['hours'], 1)) ?></td><td class="n"><?= $h(number_format($w['my_calls_hours'], 1)) ?></td><td class="n"><?= (int)$w['idle_minutes'] ?></td><td class="n"><?= (int)$w['kb'] ?></td><td class="n"><?= $h($w['bytes_per_s']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></details>

<h2>Who used the airtime: last <?= (int)$S['days'] ?> days <span class="muted" style="font-weight:400;font-size:14px">· <?= (int)$S['total_minutes'] ?> min in all</span></h2>
<div class="card scroll"><table>
<thead><tr><th>Station</th><th>Direction</th><th class="n">Sessions</th><th class="n">Minutes</th><th>Share</th><th class="n">Idle (min)</th><th class="n">KB</th><th>Last</th><th>Note</th></tr></thead><tbody>
<?php foreach ($S['rows'] as $r): ?><tr>
<td><b><?= $h($r['call']) ?></b><?= $r['partner'] ? ' <span class="muted" style="font-size:12px">partner</span>' : '' ?></td>
<td><?= $r['direction'] === 'outgoing' ? 'you called' : ($r['direction'] === 'incoming' ? 'called you' : $h($r['direction'])) ?></td>
<td class="n"><?= (int)$r['sessions'] ?></td><td class="n"><?= (int)$r['minutes'] ?></td>
<td><span class="share" style="width:<?= max(2, (int)$r['share']) ?>px"></span><?= (int)$r['share'] ?>%</td>
<td class="n"><?= (int)$r['idle_minutes'] ?></td><td class="n"><?= $h($r['kb']) ?></td>
<td class="muted" style="font-size:13px"><?= $h(substr($r['last'], 5, 11)) ?></td>
<td><?php foreach ($r['flags'] as $f): ?><span class="pill <?= $f === 'mostly idle' ? 'bad' : ($f === 'called often' ? 'info' : 'warn') ?>"><?= $h($f) ?></span><?php endforeach; ?></td>
</tr><?php endforeach; ?>
</tbody></table>
<p class="muted" style="font-size:13px;margin:8px 0 0"><b>mostly idle</b>: half or more of 10+ minutes moved nothing (check the link on RF Connections or Partner Link Health). <b>not a forwarding partner</b>: called you for 30+ minutes but is not in linmail.cfg's forwarding list (a removed partner still calling, or a busy user). <b>called often</b>: you called 3+ times a day (a short Request Reverse interval?). Times are UTC.</p></div>
<?php endif; ?>
</main></body></html>
