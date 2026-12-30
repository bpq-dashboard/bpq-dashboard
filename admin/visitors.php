<?php
/**
 * Admin → Visitors (v1.6.1-p61, asked by K1AJD).
 *
 * How many people visit the station's web sites, from where (city / country),
 * which pages and where they came from. Read-only: data/visitors.json, written
 * every 10 minutes by scripts/visitor-stats.py (visitor-stats.timer, root),
 * which reads nginx's access logs. No IP addresses or browser strings are kept.
 *
 *   ?days=1|7|30|90   (&format=json)
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/web-login.php';
bpq_require_web_login('Visitors');
require_once __DIR__ . '/../includes/station-config.php';

header('Cache-Control: no-store');
header('X-Frame-Options: DENY');

$cfg = bpq_config_all();
$webRoot = rtrim((string)($cfg['paths']['web_root'] ?? dirname(__DIR__)), '/');
$d = @json_decode((string)@file_get_contents($webRoot . '/data/visitors.json'), true);
if (!is_array($d)) $d = null;
$days = (string)($_GET['days'] ?? '7');
if (!in_array($days, ['1', '7', '30', '90'], true)) $days = '7';
if ($d && !isset($d['periods'][$days])) $days = isset($d['periods']['30']) ? '30' : '7';
if (($_GET['format'] ?? '') === 'json') { header('Content-Type: application/json'); echo json_encode($d ?? ['error' => 'no data yet']); exit; }

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$n = fn($v) => number_format((int)$v);
$pl = fn($v, string $w) => number_format((int)$v) . ' ' . $w . ((int)$v === 1 ? '' : 's');
$flag = function (string $cc): string {
    if (!preg_match('/^[A-Z]{2}$/', $cc)) return '🌐';
    return mb_chr(0x1F1E6 + ord($cc[0]) - 65) . mb_chr(0x1F1E6 + ord($cc[1]) - 65);
};
$place = function (array $r) use ($h): string {
    $bits = array_filter([(string)($r['city'] ?? ''), (string)($r['region'] ?? ''), (string)($r['cc'] ?? '')], fn($x) => $x !== '' && $x !== '??');
    return $bits ? $h(implode(', ', array_unique($bits))) : '<span class="muted">unknown</span>';
};
$P = $d['periods'][$days] ?? null;
$label = ['1' => 'Today', '7' => '7 days', '30' => '30 days', '90' => '90 days'];
$tz = new DateTimeZone(date_default_timezone_get());
$gen = $d ? (new DateTime((string)$d['generated']))->setTimezone($tz)->format('M j, H:i') : '';

// daily chart: last 30 days (90 for the 90-day view)
$chartDays = $days === '90' ? 90 : 30;
$daily = [];
$siteNames = [];
for ($i = $chartDays - 1; $i >= 0; $i--) {
    $k = (new DateTime("-$i days", $tz))->format('Y-m-d');
    $row = $d['daily'][$k] ?? [];
    $daily[$k] = $row;
    foreach ($row as $s => $_) $siteNames[$s] = true;
}
$siteNames = array_keys($siteNames); sort($siteNames);
// p65: the same colour for a site whatever else is in the period (dashboard green, map blue, www orange)
$fixed = ['dashboard' => '#2f7d5b', 'map' => '#3b82f6', 'www' => '#d97706'];
$colors = ['#9333ea', '#dc2626', '#0891b2', '#65a30d', '#be185d', '#4d7c0f'];
foreach ((array)($P['sites'] ?? []) as $s => $_) if (!in_array($s, $siteNames, true)) $siteNames[] = $s;
foreach ((array)($d['recent'] ?? []) as $r) if (!in_array((string)$r['site'], $siteNames, true)) $siteNames[] = (string)$r['site'];
sort($siteNames);
$siteColor = []; $ci = 0;
foreach ($siteNames as $s) $siteColor[$s] = $fixed[$s] ?? $colors[$ci++ % count($colors)];
$maxDay = 1; foreach ($daily as $row) { $t = 0; foreach ($row as $v) $t += (int)$v['v']; $maxDay = max($maxDay, $t); }
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Visitors · Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<style>
:root{--bg:#f5f6f4;--card:#fff;--fg:#1c211e;--muted:#5d6661;--line:#d9dfdb;--ok:#1f6f4a;--warn:#9a5b00;--wsoft:#fbefdc}
@media (prefers-color-scheme:dark){:root{--bg:#121614;--card:#1a201d;--fg:#e4ebe7;--muted:#9aa7a0;--line:#2e3833;--ok:#63c495;--warn:#f0b35b;--wsoft:#3a2e1a}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--fg);font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
main{max-width:1180px;margin:0 auto;padding:22px 18px 60px}h1{font-size:24px;margin:0 0 4px}h2{font-size:16px;margin:0 0 10px}
.muted{color:var(--muted)}.card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:14px 16px;margin-bottom:14px}
.tabs{display:flex;gap:6px;margin:12px 0}.tabs a{padding:5px 13px;border:1px solid var(--line);border-radius:99px;color:var(--fg);text-decoration:none;font-size:14px;background:var(--card)}
.tabs a.on{background:var(--ok);border-color:var(--ok);color:#fff;font-weight:600}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:14px}
.kpi{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:12px 14px}.kpi b{display:block;font-size:28px;line-height:1.1;font-variant-numeric:tabular-nums}
.kpi span{font-size:13px;color:var(--muted)}.kpi .site{color:#fff;font-size:12px}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:14px}@media(max-width:860px){.grid2{grid-template-columns:1fr}}
table{width:100%;border-collapse:collapse;font-size:14px}th{text-align:left;color:var(--muted);font-size:12px;font-weight:600;padding:6px;border-bottom:1px solid var(--line)}
td{padding:6px;border-bottom:1px solid var(--line);vertical-align:top}td.n,th.n{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}.scroll{overflow-x:auto}
.chart{display:flex;align-items:flex-end;gap:2px;height:150px;border-bottom:1px solid var(--line);padding-top:6px}
.chart .d{flex:1;display:flex;flex-direction:column-reverse;min-width:3px;height:100%}.chart .d i{display:block;width:100%}
.axis{display:flex;justify-content:space-between;font-size:12px;color:var(--muted);margin-top:4px}
.legend{display:flex;gap:14px;flex-wrap:wrap;font-size:13px;margin-top:8px}.legend i{display:inline-block;width:11px;height:11px;border-radius:2px;margin-right:5px;vertical-align:-1px}
#map{height:340px;border-radius:8px}.leaflet-container{z-index:0}/* 1.6.2-p2 (N3MEL): keep the map's layers inside the map, so the menu's dropdowns open over it */.site{display:inline-block;font-size:12px;font-weight:600;border-radius:99px;padding:0 8px;color:#fff;white-space:nowrap}
.empty{background:var(--wsoft);color:var(--warn);border-radius:8px;padding:12px 14px}
code{font-size:13px}.foot{font-size:13px;color:var(--muted)}a{color:var(--ok)}
</style></head><body data-nav-page="visitors">
<script src="/bpq-nav-loader.js?v=2026-12-30-1"></script>
<main>
<h1>Visitors</h1>
<div class="muted">Page views on your web sites, from nginx's logs. Robots, API calls and your own LAN are left out.<?= $gen ? ' Updated ' . $h($gen) . '.' : '' ?></div>

<?php if (!$d): ?>
<div class="card"><div class="empty">Nothing collected yet. <code>visitor-stats.timer</code> reads nginx's logs every 10 minutes; check it with
<code>sudo systemctl status visitor-stats.timer</code> and <code>sudo python3 <?= $h($webRoot) ?>/scripts/visitor-stats.py --status</code>.</div></div>
<?php else: ?>
<nav class="tabs"><?php foreach ($label as $k => $t): if (!isset($d['periods'][$k])) continue; ?>
<a href="?days=<?= $k ?>" class="<?= (string)$k === $days ? 'on' : '' ?>"><?= $h($t) ?></a><?php endforeach; ?></nav>

<div class="kpis">
  <div class="kpi"><b><?= $n($P['views']) ?></b><span>page views</span></div>
  <div class="kpi"><b><?= $n($P['visitors']) ?></b><span>visitors (each counted once a day)</span></div>
  <?php foreach ($P['sites'] as $s => $v): ?>
  <div class="kpi"><b><?= $n($v['v']) ?></b><span><span class="site" style="background:<?= $siteColor[$s] ?? '#666' ?>"><?= $h($s) ?></span> views · <?= $pl($v['u'], 'visitor') ?></span></div>
  <?php endforeach; ?>
</div>

<div class="card">
  <h2>Page views per day, last <?= $chartDays ?> days</h2>
  <div class="chart"><?php foreach ($daily as $day => $row): $tot = 0; foreach ($row as $v) $tot += (int)$v['v']; $u = 0; foreach ($row as $v) $u += (int)$v['u']; ?>
    <div class="d" title="<?= $h((new DateTime($day))->format('D M j') . ": $tot views, $u visitors") ?>"><?php foreach ($siteNames as $s): if (empty($row[$s]['v'])) continue; ?><i style="height:<?= round(100 * $row[$s]['v'] / $maxDay, 2) ?>%;background:<?= $siteColor[$s] ?>"></i><?php endforeach; ?></div>
  <?php endforeach; ?></div>
  <div class="axis"><span><?= $h((new DateTime(array_key_first($daily)))->format('M j')) ?></span><span>busiest day: <?= $n($maxDay) ?> views</span><span>today</span></div>
  <div class="legend"><?php foreach ($siteNames as $s): ?><span><i style="background:<?= $siteColor[$s] ?>"></i><?= $h($s) ?></span><?php endforeach; ?></div>
</div>

<div class="card">
  <h2>Where visitors are · <?= $h($label[$days]) ?></h2>
  <div id="map"></div>
  <div class="scroll" style="margin-top:10px"><table>
    <tr><th>Place</th><th class="n">Views</th><th class="n">Visitors</th></tr>
    <?php foreach (array_slice($P['places'], 0, 25) as $r): ?>
    <tr><td><?= $flag((string)$r['cc']) ?> <?= $place($r) ?></td><td class="n"><?= $n($r['v']) ?></td><td class="n"><?= $n($r['u']) ?></td></tr>
    <?php endforeach; if (!$P['places']): ?><tr><td colspan="3" class="muted">No visits in this period.</td></tr><?php endif; ?>
  </table></div>
</div>

<div class="grid2">
  <div class="card"><h2>Pages</h2><div class="scroll"><table>
    <tr><th>Site</th><th>Page</th><th class="n">Views</th></tr>
    <?php foreach (array_slice($P['pages'], 0, 25) as $r): ?>
    <tr><td><span class="site" style="background:<?= $siteColor[$r['site']] ?? '#666' ?>"><?= $h($r['site']) ?></span></td><td><?= $h($r['page']) ?></td><td class="n"><?= $n($r['v']) ?></td></tr>
    <?php endforeach; ?>
  </table></div></div>
  <div class="card"><h2>Countries</h2><table>
    <tr><th>Country</th><th class="n">Views</th></tr>
    <?php foreach (array_slice($P['countries'], 0, 15) as $r): ?>
    <tr><td><?= $flag((string)$r['cc']) ?> <?= $h($r['cc'] === '??' ? 'unknown' : $r['cc']) ?></td><td class="n"><?= $n($r['v']) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <h2 style="margin-top:16px">Devices</h2>
  <?php $dv = $P['devices']; $dt = max(1, array_sum($dv)); ?>
  <div><?php foreach ($dv as $k => $v): ?><span style="margin-right:16px"><?= $k === 'mobile' ? '📱 Phone / tablet' : '💻 Computer' ?>: <b><?= round(100 * $v / $dt) ?>%</b></span><?php endforeach; ?></div>
  </div>
</div>

<div class="grid2">
  <div class="card"><h2>Came from</h2><table>
    <tr><th>Site</th><th class="n">Views</th></tr>
    <?php foreach ($P['refs'] as $r): ?><tr><td><?= $h($r['host']) ?></td><td class="n"><?= $n($r['v']) ?></td></tr><?php endforeach; ?>
    <?php if (!$P['refs']): ?><tr><td colspan="2" class="muted">Typed in, bookmarked, or the other site didn't say.</td></tr><?php endif; ?>
  </table></div>
  <div class="card"><h2>Latest visits</h2><div class="scroll" style="max-height:420px;overflow-y:auto"><table>
    <tr><th>Time</th><th>Site</th><th>Page</th><th>From</th></tr>
    <?php foreach ($d['recent'] as $r): $t = (new DateTime('@' . (int)$r['t']))->setTimezone($tz); ?>
    <tr><td class="n"><?= $h($t->format('M j H:i')) ?></td><td><span class="site" style="background:<?= $siteColor[$r['site']] ?? '#666' ?>"><?= $h($r['site']) ?></span></td>
        <td><?= $h($r['page']) ?><?= ($r['dev'] ?? '') === 'mobile' ? ' 📱' : '' ?></td><td><?= $flag((string)($r['cc'] ?? '')) ?> <?= $place($r) ?><?= !empty($r['ref']) ? '<br><span class="muted">via ' . $h($r['ref']) . '</span>' : '' ?></td></tr>
    <?php endforeach; ?>
  </table></div></div>
</div>

<p class="foot">Visitors are counted once per day per address and browser, using an id that changes daily, so a person who comes back tomorrow counts again.
IP addresses and browser details are not stored; page views are kept <?= (int)$d['keep_days'] ?> days and daily totals for good.
Locations are approximate (city level): <a href="https://db-ip.com" target="_blank" rel="noopener">IP Geolocation by DB-IP</a><?= !empty($d['geo']['updated']) ? ' (database ' . $h($d['geo']['updated']) . ')' : ' (database not downloaded yet)' ?>.
Map © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors.</p>
<script>
(function () {
  var pts = <?= json_encode(array_values(array_filter($P['places'], fn($r) => $r['lat'] !== null && $r['lon'] !== null)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  if (!window.L) { document.getElementById('map').style.display = 'none'; return; }
  var map = L.map('map', { worldCopyJump: true, scrollWheelZoom: false }).setView([38, -90], 3);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 10, attribution: '© OpenStreetMap contributors' }).addTo(map);
  var max = 1; pts.forEach(function (p) { if (p.v > max) max = p.v; });
  var b = [];
  pts.forEach(function (p) {
    var r = 5 + 15 * Math.sqrt(p.v / max);
    var name = [p.city, p.region, p.cc].filter(function (x) { return x && x !== '??'; }).join(', ') || 'unknown';
    var m = L.circleMarker([p.lat, p.lon], { radius: r, color: '#1f6f4a', weight: 1, fillColor: '#2f9d6e', fillOpacity: 0.55 }).addTo(map);
    var el = document.createElement('div'); el.textContent = name + ': ' + p.v + ' views, ' + p.u + ' visitors';
    m.bindPopup(el); b.push([p.lat, p.lon]);
  });
  if (b.length > 1) map.fitBounds(b, { padding: [24, 24], maxZoom: 6 }); else if (b.length) map.setView(b[0], 6);
})();
</script>
<?php endif; ?>
</main></body></html>
