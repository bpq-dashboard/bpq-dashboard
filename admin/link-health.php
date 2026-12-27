<?php
/**
 * Admin → Partner Link Health (v1.6.1-p50, asked by K1AJD).
 *
 * For each forwarding partner, day by day: how many sessions there were
 * (their RF calls, internet calls, and your calls) and how many actually got
 * through, so a link that connects but carries nothing (a one-way RF path, a
 * connect script that does nothing at that hour) shows before mail backs up.
 * Read-only, from the BBS logs (includes/link-health.php).
 *
 *   ?days=7|14|30   (&format=json)
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/web-login.php';
bpq_require_web_login('Partner Link Health');
require_once __DIR__ . '/../includes/station-config.php';
require_once __DIR__ . '/../includes/forwarding-check.php';
require_once __DIR__ . '/../includes/link-health.php';

header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
@set_time_limit(120);

$days = (int)($_GET['days'] ?? 7); if (!in_array($days, [7, 14, 30], true)) $days = 7;
$cfg = bpq_config_all();
$webRoot = rtrim((string)($cfg['paths']['web_root'] ?? dirname(__DIR__)), '/');
$logDir  = rtrim((string)($cfg['paths']['logs'] ?? $webRoot . '/logs'), '/');
$fc = fc_load();
$rep = $fc['ok'] ? lh_report((array)$fc['routes'], $logDir, $days) : $fc;
// p55: HF path tests (scripts/hf-path-test.py, hf-path-test.timer)
$hpt = @json_decode((string)@file_get_contents($webRoot . '/data/hf-path-test.json'), true);
if (!is_array($hpt)) $hpt = null;
if (($_GET['format'] ?? '') === 'json') { header('Content-Type: application/json'); echo json_encode($rep + ['hf_path_test' => $hpt]); exit; }
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$pair = fn(array $k) => $k[1] ? "{$k[0]}/{$k[1]}" : '—';
$when = fn(string $s) => $s === '' ? '—' : (substr($s, 2, 2) . '-' . substr($s, 4, 2) . ' ' . substr($s, 7, 5));
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Partner Link Health · Admin</title>
<style>
:root{--bg:#f5f6f4;--card:#fff;--fg:#1c211e;--muted:#5d6661;--line:#d9dfdb;--ok:#1f6f4a;--okbg:#cfe8da;--warn:#9a5b00;--wsoft:#fbefdc;--bad:#a11d1d;--bsoft:#fbe1e1;--info:#2f5f8a;--isoft:#e2edf7;--none:#eceee9}
@media (prefers-color-scheme:dark){:root{--bg:#121614;--card:#1a201d;--fg:#e4ebe7;--muted:#9aa7a0;--line:#2e3833;--ok:#63c495;--okbg:#1f3a2d;--warn:#f0b35b;--wsoft:#3a2c16;--bad:#f19a9a;--bsoft:#3d1e1e;--info:#8ab8e3;--isoft:#1b2b3a;--none:#232a26}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--fg);font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
main{max-width:1180px;margin:0 auto;padding:22px 18px 60px}h1{font-size:24px;margin:0 0 4px}
.muted{color:var(--muted)}.card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:14px 16px;margin-bottom:14px}
.pill{display:inline-block;font-size:12px;font-weight:600;border-radius:99px;padding:1px 9px;white-space:nowrap;margin:0 4px 3px 0}
.pill.bad{background:var(--bsoft);color:var(--bad)}.pill.warn{background:var(--wsoft);color:var(--warn)}.pill.info{background:var(--isoft);color:var(--info)}.pill.ok{background:var(--okbg);color:var(--ok)}
table{width:100%;border-collapse:collapse;font-size:14px}th{text-align:left;color:var(--muted);font-size:12px;font-weight:600;padding:7px 6px;border-bottom:1px solid var(--line)}
td{padding:7px 6px;border-bottom:1px solid var(--line);vertical-align:top}td.n,th.n{text-align:right;font-variant-numeric:tabular-nums}.scroll{overflow-x:auto}
.err{background:var(--wsoft);color:var(--warn);border-radius:8px;padding:9px 12px;font-weight:600}
form.q{display:flex;gap:12px;align-items:end}form.q label{display:grid;gap:3px;font-size:13px;color:var(--muted)}
form.q select{font:inherit;padding:5px 8px;border:1px solid var(--line);border-radius:6px;background:var(--card);color:var(--fg)}
form.q button{font:inherit;font-weight:600;border:0;border-radius:7px;padding:7px 16px;background:var(--ok);color:#fff;cursor:pointer}
.days{display:flex;gap:2px}.days i{display:block;width:16px;height:18px;border-radius:3px;background:var(--none)}
.days i.g{background:var(--ok)}.days i.p{background:#e0a030}.days i.f{background:var(--bad)}
.why{font-size:13px;color:var(--muted);margin-top:2px}
</style></head><body data-nav-page="linkhealth">
<script src="/bpq-nav-loader.js?v=2026-12-27-1"></script>
<main>
<h1>Partner Link Health</h1>
<p class="muted" style="margin:0">For each forwarding partner: how many sessions there were and how many got through (the partner's BBS answered). A link that connects but carries nothing, such as an RF path that works one way only or a connect script with nothing to do at that hour, shows here before mail backs up. Read-only, from the BBS logs.</p>
<div class="card" style="margin-top:16px"><form class="q" method="get"><label>Period <select name="days"><?php foreach ([7, 14, 30] as $v): ?><option value="<?= $v ?>"<?= $v === $days ? ' selected' : '' ?>><?= $v ?> days</option><?php endforeach; ?></select></label><button>Show</button></form></div>
<?php if (!$rep['ok']): ?><p class="err"><?= $h($rep['error']) ?></p><?php else: ?>
<div class="card scroll"><table>
<thead><tr><th>Partner</th><th class="n" title="Their RF calls that got through / all">RF in</th><th class="n" title="Their internet calls that got through / all">Internet in</th><th class="n" title="Your calls that got through / all">You called</th><th>Day by day (oldest left)</th><th>Last got through</th><th>Attention</th></tr></thead><tbody>
<?php foreach ($rep['rows'] as $r): ?><tr>
<td><b><?= $h($r['partner']) ?></b></td>
<td class="n"><?= $h($pair($r['rf'])) ?></td><td class="n"><?= $h($pair($r['net'])) ?></td><td class="n"><?= $h($pair($r['out'])) ?></td>
<td><div class="days"><?php foreach ($r['days'] as $d): $c = !$d['total'] ? '' : ($d['ok'] === $d['total'] ? 'g' : ($d['ok'] ? 'p' : 'f')); ?><i class="<?= $c ?>" title="<?= $h('20' . substr($d['day'], 0, 2) . '-' . substr($d['day'], 2, 2) . '-' . substr($d['day'], 4, 2) . ': ' . ($d['total'] ? "{$d['ok']} of {$d['total']} got through" : 'no sessions')) ?>"></i><?php endforeach; ?></div></td>
<td class="muted" style="font-size:13px;white-space:nowrap"><?= $h($when($r['last_ok'])) ?></td>
<td><?php if (!$r['flags']): ?><span class="pill ok">OK</span><?php endif; ?>
<?php foreach ($r['flags'] as [$lvl, $label, $why]): ?><span class="pill <?= $lvl ?>"><?= $h($label) ?></span><div class="why"><?= $h($why) ?><?= $label === 'RF link one-way' && $r['bad_freq'] ? $h(sprintf(' Most failures at %.4f MHz (centre).', $r['bad_freq'] / 1e6)) : '' ?></div><?php endforeach; ?></td>
</tr><?php endforeach; ?></tbody></table>
<p class="muted" style="font-size:13px;margin:8px 0 0">Squares: <span style="color:var(--ok);font-weight:600">green</span> every session got through, <span style="color:#c07a10;font-weight:600">amber</span> some did, <span style="color:var(--bad);font-weight:600">red</span> none did, grey no sessions. "Got through" = the partner's BBS sent its SID; a session can get through with no mail to move. <?= (int)$rep['files'] ?> log file(s); dates are UTC.</p></div>
<?php endif; ?>
<h2 style="font-size:19px;margin:26px 0 4px">HF path tests</h2>
<p class="muted" style="margin:0 0 12px">Many connect scripts try NET/ROM or AXIP first, so ordinary forwarding can go days without using the radio. Each partner with an HF line in its connect script gets a short test connect (attach, frequency, connect, bye: no mail moves) when it has had no successful HF session for 24–36 hours, inside its own TIMES window and only on frequencies inside the automatic-control segments. "Busy" (someone on the channel) is retried, not counted as a failure.</p>
<?php if (!$hpt): ?><p class="err">No HF path tests yet. They start once <code>'hf_path_test' => ['enabled' => true]</code> is in config.php (User Manual §10.40); <code>sudo python3 <?= $h($webRoot) ?>/scripts/hf-path-test.py --list</code> shows the plan.</p>
<?php else:
    $hw = fn($s) => $s ? substr((string)$s, 5, 5) . ' ' . substr((string)$s, 11, 5) . 'Z' : '—';
    $cls = ['ok' => 'ok', 'due' => 'warn', 'failing' => 'bad', 'waiting to retry' => 'warn', 'off' => 'info', 'not included' => 'info', 'no slot in segment' => 'info'];
?>
<div class="card scroll"><table>
<thead><tr><th>Partner</th><th>Status</th><th>Last HF proof</th><th>Last test</th><th>Next test due</th><th>HF slots it uses</th></tr></thead><tbody>
<?php foreach ((array)($hpt['partners'] ?? []) as $name => $e): $lt = (array)($e['last_test'] ?? []); $st = (string)($e['status'] ?? ''); ?><tr>
<td><b><?= $h($name) ?></b><div class="why"><?= $h($e['call'] ?? '') ?></div></td>
<td><span class="pill <?= $cls[$st] ?? (str_starts_with($st, 'due') ? 'warn' : 'info') ?>"><?= $h($st) ?></span><?php if (!empty($e['fails_in_row'])): ?><div class="why"><?= (int)$e['fails_in_row'] ?> failed in a row</div><?php endif; ?><?php if (!empty($e['would_test'])): ?><div class="why">watch only: would test <?= $h($e['would_test']['band'] ?? '') ?></div><?php endif; ?></td>
<td style="font-size:13px;white-space:nowrap"><?= $h($hw($e['last_good_hf'] ?? null)) ?><div class="why"><?= ($e['proof'] ?? '') === 'test' ? 'by a test' : (($e['proof'] ?? '') === 'session' ? 'by a forwarding session' : '') ?></div></td>
<td style="font-size:13px"><?php if ($lt): ?><span class="pill <?= ['ok' => 'ok', 'busy' => 'warn'][$lt['result'] ?? ''] ?? 'bad' ?>"><?= $h($lt['result'] ?? '') ?></span> <?= $h($hw($lt['at'] ?? null)) ?> · <?= $h(($lt['band'] ?? '') . ' ' . sprintf('%.4f', (float)($lt['freq'] ?? 0))) ?><div class="why"><?= $h($lt['detail'] ?? '') ?></div><?php else: ?><span class="muted">—</span><?php endif; ?></td>
<td style="font-size:13px;white-space:nowrap"><?= $h($hw($e['due_at'] ?? null)) ?></td>
<td style="font-size:12px" class="muted"><?php foreach ((array)($e['slots'] ?? []) as $sl): ?><div<?= empty($sl['in_segment']) ? ' style="text-decoration:line-through" title="Outside the automatic-control segment: not tested"' : '' ?>><?= $h(($sl['times'] ?? '') . ' · ' . ($sl['band'] ?? '') . ' ' . sprintf('%.4f', (float)($sl['freq'] ?? 0)) . ' · port ' . ($sl['port'] ?? '')) ?></div><?php endforeach; ?></td>
</tr><?php endforeach; ?></tbody></table>
<p class="muted" style="font-size:13px;margin:8px 0 0"><?= !empty($hpt['live']) ? 'Live: tests transmit.' : '<b>Watch only</b> (live is false): it says what it would test and transmits nothing.' ?> <?= empty($hpt['enabled']) ? 'Switched off (enabled is false).' : '' ?> Calls today: <?= (int)($hpt['calls_today'] ?? 0) ?> of <?= (int)($hpt['max_tests_per_day'] ?? 8) ?>. Updated <?= $h($hw($hpt['generated_at'] ?? null)) ?>. Struck-through slots are outside the automatic-control segments and are never tested.</p></div>
<?php endif; ?>
</main></body></html>
