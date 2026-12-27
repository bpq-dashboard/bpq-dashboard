<?php
/**
 * Admin → Stalled Mail (v1.6.1-p36).
 *
 * Personal and NTS messages that are still undelivered on this BBS after
 * min_days (default 15) and up to max_days (default 30): waiting to be
 * forwarded, waiting for the user to pick them up, or held. Asked for by
 * N3MEL so a sysop can find out why before BPQ's housekeeping returns or
 * deletes them. Read-only. The list and its rules: includes/stalled-mail.php.
 *
 *   ?min=15&max=30     other ages for this view
 *   ?format=json       counts only (Forwarding Review shows them)
 *
 * The daily summary (BBS message and/or phone) is
 * scripts/stalled-mail-report.php, run by stalled-mail.timer.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/web-login.php';
bpq_require_web_login('Stalled Mail');
require_once __DIR__ . '/../includes/station-config.php';
require_once __DIR__ . '/../tprfn-db.php';
require_once __DIR__ . '/../includes/stalled-mail.php';

header('Cache-Control: no-store');
@set_time_limit(120);   // p37: the first visit reads up to a month of BBS logs (cached after)
header('X-Frame-Options: DENY');

// p42: "Read the BBS now": ask the message-text job (message-bodies.timer, every
// 5 minutes) for its full LP/LT/LB pass on its next run, through a flag file it
// checks. The page never talks to the BBS itself. At most once per 15 minutes.
$fullNowFlag = __DIR__ . '/../cache/message-bodies-full-now.flag';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_GET['action'] ?? '') === 'readnow') {
    header('Content-Type: application/json');
    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if (($_SERVER['HTTP_X_BPQ_DASHBOARD'] ?? '') !== '1'
        || ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST))) {
        http_response_code(403); echo json_encode(['ok' => false, 'error' => 'Request refused']); exit;
    }
    $asked = is_file($fullNowFlag) ? (int)@filemtime($fullNowFlag) : 0;
    if ($asked && time() - $asked < 900) {
        echo json_encode(['ok' => true, 'already' => true, 'asked_at' => gmdate('H:i', $asked) . 'Z']); exit;
    }
    if (@file_put_contents($fullNowFlag, gmdate('Y-m-d H:i:s') . "Z " . bpq_web_login_user() . "\n") === false) {
        http_response_code(500); echo json_encode(['ok' => false, 'error' => 'Could not write to the cache folder']); exit;
    }
    echo json_encode(['ok' => true, 'asked_at' => gmdate('H:i') . 'Z']); exit;
}

$S = stalled_settings();
$min = isset($_GET['min']) ? max(1, min(365, (int)$_GET['min'])) : $S['min_days'];
$max = isset($_GET['max']) ? max($min, min(3650, (int)$_GET['max'])) : max($min, $S['max_days']);

$rep = null; $err = '';
try {
    $pdo = tprfn_db();
    $rep = stalled_mail_report($pdo, $min, $max);
    if (!$rep['ok']) $err = $rep['error'];
    elseif (($_GET['format'] ?? '') !== 'json') $rep = stalled_add_evidence($pdo, $rep);   // p37: why it's stuck
} catch (Throwable $e) {
    $err = 'The message database could not be read: ' . $e->getMessage();
}

if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json');
    echo json_encode($rep && $rep['ok']
        ? ['ok' => true, 'counts' => $rep['counts'], 'min' => $min, 'max' => $max, 'generated' => $rep['generated']]
        : ['ok' => false, 'error' => $err]);
    exit;
}

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$c = $rep['counts'] ?? ['forward' => 0, 'pickup' => 0, 'held' => 0, 'older' => 0, 'younger' => 0];
$rows = $rep['rows'] ?? [];
$L = $rep['listing'] ?? stalled_listing_state();
$lastPt = (int)($L['last_full_pt'] ?? 0);
$stale = $lastPt === 0 || (time() - $lastPt) > ((int)$L['full_hours'] + 3) * 3600;

// the daily summary's last run (scripts/stalled-mail-report.php)
$sum = @json_decode((string)@file_get_contents(__DIR__ . '/../cache/stalled-mail.json'), true) ?: [];
$timerOn = is_file('/etc/systemd/system/stalled-mail.timer');
$ntfyOn = false;
if (is_file(__DIR__ . '/../includes/notify.php')) {
    require_once __DIR__ . '/../includes/notify.php';
    $ns = bpq_notify_settings();
    $ntfyOn = !empty($ns['enabled']) && ($ns['topic'] ?? '') !== '';
}

$evi = $rep['evidence'] ?? ['files' => 0];
$table = function (array $list, string $empty, bool $showKind = false) use ($h, $evi): string {
    if (!$list) return '<p class="muted" style="margin:0">' . $h($empty) . '</p>';
    $o = '<div class="scroll"><table><thead><tr><th>BBS #</th><th>Type</th><th>BPQ</th><th>Age</th><th>Date</th><th>From</th><th>To</th><th>@ BBS</th><th>Subject</th><th>Why it\'s stuck</th></tr></thead><tbody>';
    foreach ($list as $r) {
        $note = $r['kind'] === 'unknown' ? ' <span class="pill no" title="Its @BBS will be known after the next full listing">route?</span>' : '';
        $o .= '<tr><td><b>' . $h($r['number']) . '</b></td><td>' . $h($r['type']) . '</td><td><code>' . $h($r['status']) . '</code></td>'
            . '<td class="nw">' . (int)$r['age'] . ' d</td><td class="nw">' . $h($r['date'] ?: substr($r['first_seen'], 5, 5)) . '</td>'
            . '<td>' . $h($r['from']) . '</td><td><b>' . $h($r['to']) . '</b></td><td>' . $h($r['at'] ?: '—') . $note . '</td>'
            . '<td>' . $h(mb_substr($r['subject'], 0, 70)) . '</td>'
            . '<td class="why">' . $h(function_exists('stalled_why') ? stalled_why($r, $evi) : '') . '</td></tr>';
    }
    return $o . '</tbody></table></div>';
};
$pick = fn(string $kind, string $band = 'in') => array_values(array_filter($rows,
    fn($r) => $r['band'] === $band && ($r['kind'] === $kind || ($kind === 'pickup' && $r['kind'] === 'unknown'))));
$older = array_values(array_filter($rows, fn($r) => $r['band'] === 'older'));
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Stalled Mail · Admin</title>
<style>
:root{--bg:#f5f6f4;--card:#fff;--fg:#1c211e;--muted:#5d6661;--line:#d9dfdb;--accent:#1f6f4a;--soft:#e1f0e8;--warn:#9a5b00;--wsoft:#fbefdc}
@media (prefers-color-scheme:dark){:root{--bg:#121614;--card:#1a201d;--fg:#e4ebe7;--muted:#9aa7a0;--line:#2e3833;--accent:#63c495;--soft:#1f3a2d;--warn:#f0b35b;--wsoft:#3a2c16}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--fg);font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
main{max-width:1180px;margin:0 auto;padding:22px 18px 60px}
h1{font-size:24px;margin:0 0 4px}h2{font-size:18px;margin:28px 0 6px}h3{font-size:15px;margin:0 0 8px}
.muted{color:var(--muted)}.card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:14px 16px;margin-bottom:14px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px}
.stat .v{font-size:28px;font-weight:700}.stat .k{color:var(--muted);font-size:13px}
.kv{display:flex;justify-content:space-between;gap:10px;padding:5px 0;border-bottom:1px solid var(--line)}.kv:last-child{border-bottom:0}
.pill{display:inline-block;font-size:12px;font-weight:600;border-radius:99px;padding:1px 9px}.pill.ok{background:var(--soft);color:var(--accent)}.pill.no{background:var(--wsoft);color:var(--warn)}
table{width:100%;border-collapse:collapse;font-size:14px}th{text-align:left;color:var(--muted);font-size:12px;font-weight:600;padding:7px 6px;border-bottom:1px solid var(--line)}
td{padding:7px 6px;border-bottom:1px solid var(--line);vertical-align:top}.scroll{overflow-x:auto}
code{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px}
.err{background:var(--wsoft);color:var(--warn);border-radius:8px;padding:9px 12px;font-weight:600}
form.ages{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:12px 0 0}
form.ages input{width:70px;font:inherit;padding:4px 6px;border:1px solid var(--line);border-radius:6px;background:var(--card);color:var(--fg)}
form.ages button{font:inherit;font-size:14px;font-weight:600;border:0;border-radius:7px;padding:6px 12px;background:var(--accent);color:#fff;cursor:pointer}
@media (prefers-color-scheme:dark){form.ages button{color:#0f1512}}
.hint{font-size:13px;margin:0 0 10px}
td.why{font-size:13px;min-width:260px;color:var(--fg)}td.nw{white-space:nowrap}
</style></head><body data-nav-page="stalled">
<script src="/bpq-nav-loader.js?v=2026-12-27-1"></script>
<main>
<h1>Stalled Mail</h1>
<p class="muted" style="margin:0">Personal and NTS messages still not delivered on <?= $h($S['bbs_call'] ?: 'this BBS') ?> after <?= (int)$min ?>–<?= (int)$max ?> days, so you can find out why before BPQ's housekeeping returns or deletes them. From BPQ's own status letters as last listed by the message-text job.</p>
<form class="ages" method="get">
  <label>Older than <input type="number" name="min" min="1" max="365" value="<?= (int)$min ?>"> days</label>
  <label>up to <input type="number" name="max" min="1" max="3650" value="<?= (int)$max ?>"> days</label>
  <button type="submit">Show</button>
  <?php if ($min !== $S['min_days'] || $max !== $S['max_days']): ?><a href="?">back to <?= (int)$S['min_days'] ?>–<?= (int)$S['max_days'] ?></a><?php endif; ?>
</form>
<?php if ($err): ?><p class="err"><?= $h($err) ?></p><?php endif; ?>
<?php $askedAt = is_file($fullNowFlag) ? (int)@filemtime($fullNowFlag) : 0; ?>
<p class="hint" id="readNowLine" style="margin-top:12px">Last full read of the BBS: <b><?= $lastPt ? $h(gmdate('Y-m-d H:i', $lastPt)) . 'Z' : 'not yet' ?></b> (every <?= (int)$L['full_hours'] ?> h). Messages you kill or forward on the BBS drop off this page after the next one.
  <button type="button" id="readNowBtn" style="font:inherit;font-size:13px;font-weight:600;border:1px solid var(--line);border-radius:7px;padding:4px 10px;background:var(--card);color:var(--fg);cursor:pointer;margin-left:6px">Read the BBS now</button>
  <span id="readNowMsg" class="muted"><?= $askedAt ? 'Asked for at ' . $h(gmdate('H:i', $askedAt)) . 'Z; it runs within 5 minutes, then reload this page.' : '' ?></span></p>
<script>
document.getElementById('readNowBtn').addEventListener('click', async function () {
  const b = this, m = document.getElementById('readNowMsg');
  b.disabled = true; m.textContent = 'Asking…';
  try {
    const r = await fetch('?action=readnow', { method: 'POST', headers: { 'X-BPQ-Dashboard': '1' }, credentials: 'same-origin' });
    const j = await r.json();
    if (!j.ok) throw new Error(j.error || ('HTTP ' + r.status));
    m.textContent = (j.already ? 'Already asked for at ' : 'Asked for at ') + j.asked_at + '; the message-text job does the full read within 5 minutes, then reload this page.';
  } catch (e) { m.textContent = 'Could not ask: ' + e.message; b.disabled = false; }
});
</script>
<?php if (!$err && $stale): ?><p class="err">The BBS hasn't been fully listed <?= $lastPt ? 'since ' . $h(gmdate('Y-m-d H:i', $lastPt)) . 'Z' : 'yet (this starts with patch p36)' ?>: the message-text job lists all personal and NTS mail once every <?= (int)$L['full_hours'] ?> h. Until then this page shows only messages seen in the short listings.</p><?php endif; ?>

<h2>Summary</h2>
<div class="grid">
  <div class="card stat"><div class="v"><?= (int)$c['forward'] ?></div><div class="k">Waiting to forward</div></div>
  <div class="card stat"><div class="v"><?= (int)$c['pickup'] ?></div><div class="k">Waiting for pickup</div></div>
  <div class="card stat"><div class="v"><?= (int)$c['held'] ?></div><div class="k">Held</div></div>
  <div class="card stat"><div class="v"><?= (int)$c['older'] ?></div><div class="k">Older than <?= (int)$max ?> days</div></div>
</div>

<h2>Waiting to forward</h2>
<p class="muted hint">Addressed to another BBS (or NTS), and not forwarded yet. Check that a forwarding partner takes this @BBS or its area (TO/AT lists, HRoutes), that the partner is connecting, and BBS Status for errors on that partner.</p>
<?php if (!empty($evi['files']) && $c['forward']): ?><p class="hint"><b><?= (int)$evi['never_offered'] ?></b> never offered to a partner · <b><?= (int)$evi['no_route'] ?></b> with no route in linmail.cfg</p><?php endif; ?>
<div class="card"><?= $table($pick('forward'), 'Nothing waiting to forward.') ?></div>

<h2>Waiting for pickup</h2>
<p class="muted hint">Addressed to someone on this BBS who hasn't read it. A nudge to the user, or a check that the call is right (a mistyped call never gets read).</p>
<div class="card"><?= $table($pick('pickup'), 'Nothing waiting for pickup.') ?></div>

<h2>Held</h2>
<p class="muted hint">BPQ is holding these (held by a filter, or by the sysop). Release or kill them in BPQ's web Mail Mgmt → Messages.</p>
<div class="card"><?= $table($pick('held'), 'Nothing held.') ?></div>

<?php if ($older): ?>
<h2>Older than <?= (int)$max ?> days</h2>
<p class="muted hint">Still on the BBS beyond your limit (BPQ's own housekeeping limits may be longer).</p>
<div class="card"><?= $table($older, '') ?></div>
<?php endif; ?>

<h2>Daily summary</h2>
<div class="card">
  <div class="kv"><span>Scheduled (stalled-mail.timer, daily)</span><span><?= $timerOn ? '<span class="pill ok">yes</span>' : '<span class="pill no">no</span>' ?></span></div>
  <div class="kv"><span>BBS message to</span><span><?= $S['notify_bbs'] ? '<b>' . $h($S['notify_to'] ?: '—') . '</b>' : '<span class="muted">off</span>' ?></span></div>
  <div class="kv"><span>Phone (ntfy)</span><span><?= !$S['notify_ntfy'] ? '<span class="muted">off</span>' : ($ntfyOn ? '<span class="pill ok">on</span>' : '<span class="muted">not set up (config.php notify)</span>') ?></span></div>
  <div class="kv"><span>Last run</span><span><?= !empty($sum['last_run']) ? $h($sum['last_run']) . ' — ' . $h($sum['last_result'] ?? '') : '<span class="muted">not yet</span>' ?></span></div>
  <p class="muted" style="margin:8px 0 0;font-size:13px">Sent once a day when anything is stalled. Settings: config.php <code>'stalled_mail'</code> (min/max days, who gets it, BBS and/or phone). Try it: <code>sudo -u www-data php <?= $h(realpath(__DIR__ . '/../scripts') ?: '/var/www/bpq-dashboard/scripts') ?>/stalled-mail-report.php --dry-run</code></p>
</div>
<p class="muted" style="font-size:13px"><b>Why it's stuck</b> comes from the BBS logs (<?= (int)($evi['files'] ?? 0) ?> daily log files read<?= !empty($evi['first']) ? ', since ' . $h($evi['first']) : '' ?>): each time this BBS offered the message to a partner and the partner's answer, the last connects to that partner, and the user's last connect. <i>Route</i> is a best guess from the partners' routing lists<?= !empty($evi['routes_from']) ? ' (' . $h($evi['routes_from']) . ')' : ' (linmail.cfg not readable and no Forwarding Review yet)' ?>: the @BBS itself, ATCalls, TOCalls, or the longest HRoutesP match; BPQ's White Pages can change where it really goes.</p>
<p class="muted" style="font-size:13px">BPQ letters: N = not yet read or forwarded, H = held. A message drops off this list once BPQ shows it forwarded (F), read (Y), delivered (D) or killed (K), or once it is no longer on the BBS. Generated <?= $h($rep['generated'] ?? '') ?>.</p>
</main></body></html>
