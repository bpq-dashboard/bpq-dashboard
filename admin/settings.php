<?php
/**
 * Admin > Settings (v1.6.1-p57, asked by K1AJD): change the dashboard's
 * config.php options from the browser.
 *
 * Changes are saved to data/settings-overrides.json and laid over config.php
 * by every config reader (includes/settings-overrides.php); config.php is
 * never written. Only the settings in includes/settings-schema.php appear
 * here: passwords, tokens, the ntfy topic, hosts, ports, paths and the
 * login settings are not shown and can't be changed from the web.
 *
 *   GET  admin/settings.php               the page
 *   POST admin/settings.php?action=save   {"changes": {"path": value | null}}
 *        (null = back to config.php); needs the admin login, the
 *        X-BPQ-Dashboard header and a same-site Origin.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/web-login.php';
bpq_require_web_login('Settings');
require_once __DIR__ . '/../includes/station-config.php';
require_once __DIR__ . '/../includes/settings-overrides.php';

header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    header('Content-Type: application/json');
    $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if (($_GET['action'] ?? '') !== 'save' || ($_SERVER['HTTP_X_BPQ_DASHBOARD'] ?? '') !== '1'
        || ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST))) {
        http_response_code(403); echo json_encode(['ok' => false, 'errors' => ['_' => 'Request refused']]); exit;
    }
    $in = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($in) || !is_array($in['changes'] ?? null) || count($in['changes']) > 200) {
        http_response_code(400); echo json_encode(['ok' => false, 'errors' => ['_' => 'Nothing to save']]); exit;
    }
    echo json_encode(bpq_overrides_save($in['changes'], bpq_web_login_user() ?: 'admin'));
    exit;
}

// config.php alone (no overrides), for "what config.php says"
$raw = [];
$cf = dirname(__DIR__) . '/config.php';
if (is_readable($cf)) { $c = require $cf; if (is_array($c)) $raw = $c; }
$ov = bpq_overrides_load();
$meta = @json_decode((string)@file_get_contents(bpq_overrides_file()), true) ?: [];
$miss = new stdClass();
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$show = function ($v, array $f): string {
    if ($v === null) return '—';
    if (is_bool($v)) return $v ? 'on' : 'off';
    if (is_array($v)) return $v ? implode(', ', $v) : '(none)';
    if ($f['t'] === 'choice') return (string)($f['o'][$v === true ? 'true' : ($v === false ? 'false' : (string)$v)] ?? $v);
    return (string)$v === '' ? '(empty)' : (string)$v;
};
$dirOk = is_writable(dirname(bpq_overrides_file()));
$data = [];   // for the page script: current value per field
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Settings · Admin</title>
<style>
:root{--bg:#f5f6f4;--card:#fff;--fg:#1c211e;--muted:#5d6661;--line:#d9dfdb;--ok:#1f6f4a;--okbg:#cfe8da;--warn:#9a5b00;--wsoft:#fbefdc;--bad:#a11d1d;--bsoft:#fbe1e1;--info:#2f5f8a;--isoft:#e2edf7;--field:#fff}
@media (prefers-color-scheme:dark){:root{--bg:#121614;--card:#1a201d;--fg:#e4ebe7;--muted:#9aa7a0;--line:#2e3833;--ok:#63c495;--okbg:#1f3a2d;--warn:#f0b35b;--wsoft:#3a2c16;--bad:#f19a9a;--bsoft:#3d1e1e;--info:#8ab8e3;--isoft:#1b2b3a;--field:#141916}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--fg);font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
main{max-width:1000px;margin:0 auto;padding:22px 18px 120px}h1{font-size:24px;margin:0 0 4px}h2{font-size:17px;margin:0}
.muted{color:var(--muted)}.card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:14px 16px;margin-bottom:14px}
.ghead{display:flex;justify-content:space-between;align-items:baseline;gap:12px;flex-wrap:wrap;cursor:pointer;user-select:none}
.ghead .when{font-size:12px;color:var(--muted)}
.ghead .n{font-size:12px;font-weight:600;color:var(--info);background:var(--isoft);border-radius:99px;padding:1px 8px;margin-left:6px}
.rows{margin-top:10px}.card.closed .rows{display:none}
.row{display:grid;grid-template-columns:minmax(0,1fr) 260px 120px;gap:8px 16px;align-items:start;padding:10px 0;border-top:1px solid var(--line)}
.row .l{font-weight:600;font-size:14px}.row .hh{font-size:12.5px;color:var(--muted)}.row .src{font-size:12px;color:var(--muted)}
.row input[type=text],.row input[type=number],.row select{width:100%;font:inherit;font-size:14px;padding:6px 8px;border:1px solid var(--line);border-radius:6px;background:var(--field);color:var(--fg)}
.row input.bad{border-color:var(--bad);background:var(--bsoft)}
.row .err{font-size:12px;color:var(--bad);margin-top:3px}
.badge{display:inline-block;font-size:11px;font-weight:700;border-radius:99px;padding:1px 8px}
.badge.ov{background:var(--wsoft);color:var(--warn)}.badge.cf{background:var(--isoft);color:var(--info)}.badge.df{background:#eceee9;color:var(--muted)}
.row.dirty{background:linear-gradient(90deg,var(--isoft),transparent 60%)}
button.reset{font:inherit;font-size:12px;border:1px solid var(--line);background:transparent;color:var(--muted);border-radius:6px;padding:2px 8px;cursor:pointer;margin-top:4px}
.sw{position:relative;display:inline-block;width:44px;height:24px}.sw input{opacity:0;width:0;height:0}
.sw span{position:absolute;inset:0;background:#c8cec9;border-radius:99px;transition:.15s}.sw span:before{content:"";position:absolute;width:18px;height:18px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.15s}
.sw input:checked+span{background:var(--ok)}.sw input:checked+span:before{transform:translateX(20px)}.sw input:focus-visible+span{outline:3px solid #f59e0b}
.bar{position:fixed;left:0;right:0;bottom:0;background:var(--card);border-top:1px solid var(--line);padding:12px 18px;display:flex;justify-content:center;gap:12px;align-items:center;box-shadow:0 -4px 16px rgba(0,0,0,.06)}
.bar button{font:inherit;font-weight:600;border:0;border-radius:8px;padding:9px 20px;cursor:pointer}
.bar .save{background:var(--ok);color:#fff}.bar .save:disabled{opacity:.45;cursor:default}.bar .undo{background:transparent;border:1px solid var(--line);color:var(--fg)}
.msg{font-size:14px}.msg.ok{color:var(--ok)}.msg.bad{color:var(--bad)}
.err-box{background:var(--wsoft);color:var(--warn);border-radius:8px;padding:9px 12px;font-weight:600}
.search{width:100%;font:inherit;padding:8px 10px;border:1px solid var(--line);border-radius:8px;background:var(--field);color:var(--fg)}
[hidden]{display:none!important}
@media (max-width:760px){.row{grid-template-columns:1fr}}
</style></head><body data-nav-page="cfgsettings">
<script src="/bpq-nav-loader.js?v=2026-12-30-1"></script>
<main>
<h1>Settings</h1>
<p class="muted" style="margin:0 0 6px">Change the dashboard's options here instead of editing config.php. Changes are saved in their own file (<code>data/settings-overrides.json</code>) and take priority over config.php, which is never written. Passwords, tokens, the ntfy topic, addresses, ports, paths and the login settings are not on this page: they stay in config.php.</p>
<p class="muted" style="margin:0 0 14px;font-size:13px"><span class="badge ov">changed here</span> overrides config.php · <span class="badge cf">config.php</span> set in config.php · <span class="badge df">default</span> not set anywhere. <b>Use config.php</b> removes a change made here.<?php if (!empty($meta['updated_at'])): ?> Last saved <?= $h(str_replace(['T', 'Z'], [' ', 'Z'], (string)$meta['updated_at'])) ?><?= !empty($meta['updated_by']) ? ' by ' . $h($meta['updated_by']) : '' ?>.<?php endif; ?></p>
<?php if (!$dirOk): ?><p class="err-box">The web server can't write to <?= $h(dirname(bpq_overrides_file())) ?>, so changes can't be saved. Fix with: <code>sudo chown <?= $h(posix_getpwuid(posix_geteuid())['name'] ?? 'www-data') ?> <?= $h(dirname(bpq_overrides_file())) ?></code></p><?php endif; ?>
<div class="card"><input class="search" id="q" type="search" placeholder="Find a setting (e.g. tornado, phone, HF path)" aria-label="Find a setting"></div>
<?php foreach (bpq_settings_schema() as $g): $nov = count(array_filter($g['fields'], fn($f) => array_key_exists($f['k'], $ov))); ?>
<section class="card<?= $nov ? '' : ' closed' ?>" data-group="<?= $h($g['id']) ?>">
<div class="ghead" role="button" tabindex="0" aria-expanded="<?= $nov ? 'true' : 'false' ?>"><h2><?= $h($g['title']) ?><?php if ($nov): ?><span class="n"><?= $nov ?> changed here</span><?php endif; ?></h2><span class="when">Takes effect: <?= $h($g['when']) ?></span></div>
<div class="rows">
<?php foreach ($g['fields'] as $f):
    $k = $f['k']; $id = 'f_' . preg_replace('/\W/', '_', $k);
    $inFile = bpq_dot_get($raw, $k, $miss);
    $hasFile = $inFile !== $miss;
    $isOv = array_key_exists($k, $ov);
    $cur = $isOv ? $ov[$k] : ($hasFile ? $inFile : $f['d']);
    if ($f['t'] === 'choice') { $cv = $cur === true ? 'true' : ($cur === false ? 'false' : (string)$cur); }
    $data[$k] = $cur;
    $src = $isOv ? '<span class="badge ov">changed here</span>' . ($hasFile ? ' <span class="src">config.php: ' . $h($show($inFile, $f)) . '</span>' : '') : ($hasFile ? '<span class="badge cf">config.php</span>' : '<span class="badge df">default</span>');
?>
<div class="row" data-k="<?= $h($k) ?>" data-t="<?= $h($f['t']) ?>" data-s="<?= $h(strtolower($f['l'] . ' ' . $f['h'] . ' ' . $k . ' ' . $g['title'] . ' ' . $show($cur, $f))) ?>">
<div><label class="l" for="<?= $h($id) ?>"><?= $h($f['l']) ?></label><?php if ($f['h'] !== ''): ?><div class="hh"><?= $h($f['h']) ?></div><?php endif; ?><div class="hh" style="font-family:ui-monospace,monospace;font-size:11px"><?= $h($k) ?></div></div>
<div>
<?php if ($f['t'] === 'bool'): ?><label class="sw"><input type="checkbox" id="<?= $h($id) ?>"<?= $cur ? ' checked' : '' ?>><span></span></label>
<?php elseif ($f['t'] === 'choice'): ?><select id="<?= $h($id) ?>"><?php foreach ($f['o'] as $ov_k => $ov_l): ?><option value="<?= $h($ov_k) ?>"<?= (string)$ov_k === $cv ? ' selected' : '' ?>><?= $h($ov_l) ?></option><?php endforeach; ?><?php if (!array_key_exists($cv, $f['o'])): ?><option value="<?= $h($cv) ?>" selected><?= $h($cv) ?></option><?php endif; ?></select>
<?php elseif ($f['t'] === 'int' || $f['t'] === 'float'): ?><input type="number" id="<?= $h($id) ?>" value="<?= $h(is_scalar($cur) ? (string)$cur : '') ?>" min="<?= $h($f['min']) ?>" max="<?= $h($f['max']) ?>" step="<?= $f['t'] === 'int' ? '1' : 'any' ?>">
<?php elseif ($f['t'] === 'list'): ?><input type="text" id="<?= $h($id) ?>" value="<?= $h(is_array($cur) ? implode(', ', $cur) : '') ?>" placeholder="(none) — separate with commas" spellcheck="false">
<?php else: ?><input type="text" id="<?= $h($id) ?>" value="<?= $h(is_scalar($cur) ? (string)$cur : '') ?>" maxlength="<?= (int)($f['max'] ?? 200) ?>" spellcheck="false">
<?php endif; ?>
<div class="err" hidden></div>
</div>
<div><?= $src ?><?php if ($isOv): ?><br><button type="button" class="reset" title="Remove the change made here and use what config.php says (or the default)">Use config.php</button><?php endif; ?></div>
</div>
<?php endforeach; ?>
</div></section>
<?php endforeach; ?>
<section class="card" data-group="elsewhere">
<div class="ghead" style="cursor:default"><h2>Set on another page</h2><span class="when">These have their own editor, whose saved settings win over config.php.</span></div>
<div class="rows"><?php foreach (bpq_settings_elsewhere() as $e): ?><div class="row" data-s="<?= $h(strtolower($e['what'] . ' ' . $e['where'])) ?>" style="grid-template-columns:minmax(0,1fr) minmax(0,1fr)"><div class="l" style="font-weight:500"><?= $h($e['what']) ?></div><div class="hh"><b><?= $h($e['where']) ?></b> · <code><?= $h($e['file']) ?></code></div></div><?php endforeach; ?></div>
</section>
</main>
<div class="bar"><span class="msg" id="msg" aria-live="polite">No changes.</span><button type="button" class="undo" id="undo" hidden>Undo</button><button type="button" class="save" id="save" disabled>Save changes</button></div>
<script>
(function () {
  'use strict';
  const START = <?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const rows = [...document.querySelectorAll('.row[data-k]')];
  const changes = {};   // path -> value | null (null = use config.php)
  const msg = document.getElementById('msg'), save = document.getElementById('save'), undo = document.getElementById('undo');
  const valueOf = r => {
    const el = r.querySelector('input,select'), t = r.dataset.t;
    if (t === 'bool') return el.checked;
    if (t === 'list') return el.value.split(',').map(s => s.trim()).filter(Boolean);
    if (t === 'int' || t === 'float') return el.value.trim() === '' ? '' : Number(el.value);
    if (t === 'choice') return el.value === 'true' ? true : el.value === 'false' ? false : el.value;
    return el.value.trim();
  };
  const same = (a, b) => JSON.stringify(a) === JSON.stringify(b);
  const refresh = () => {
    const n = Object.keys(changes).length;
    save.disabled = n === 0; undo.hidden = n === 0;
    msg.className = 'msg'; msg.textContent = n ? n + (n === 1 ? ' change' : ' changes') + ' not saved yet.' : 'No changes.';
  };
  rows.forEach(r => {
    const k = r.dataset.k, el = r.querySelector('input,select');
    const mark = () => {
      const v = valueOf(r);
      if (same(v, START[k])) delete changes[k]; else changes[k] = v;
      r.classList.toggle('dirty', k in changes);
      el.classList.remove('bad'); r.querySelector('.err').hidden = true;
      refresh();
    };
    el.addEventListener('input', mark); el.addEventListener('change', mark);
    const rb = r.querySelector('.reset');
    if (rb) rb.addEventListener('click', () => {
      changes[k] = null; r.classList.add('dirty'); rb.textContent = 'Will use config.php'; rb.disabled = true; refresh();
    });
  });
  undo.addEventListener('click', () => location.reload());
  window.addEventListener('beforeunload', e => { if (Object.keys(changes).length) { e.preventDefault(); e.returnValue = ''; } });
  save.addEventListener('click', async () => {
    save.disabled = true; msg.className = 'msg'; msg.textContent = 'Saving…';
    try {
      const r = await fetch('settings.php?action=save', { method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-BPQ-Dashboard': '1' }, body: JSON.stringify({ changes }) });
      const j = await r.json();
      if (j.ok) {
        for (const k in changes) delete changes[k];
        msg.className = 'msg ok'; msg.textContent = 'Saved. Reloading…';
        setTimeout(() => location.reload(), 700);
        return;
      }
      const errs = j.errors || {};
      let first = null;
      for (const k in errs) {
        const r2 = rows.find(x => x.dataset.k === k);
        if (!r2) continue;
        r2.querySelector('input,select').classList.add('bad');
        const e = r2.querySelector('.err'); e.textContent = errs[k]; e.hidden = false;
        r2.closest('section').classList.remove('closed');
        first = first || r2;
      }
      if (first) first.scrollIntoView({ block: 'center' });
      msg.className = 'msg bad'; msg.textContent = errs._ || 'Nothing saved: fix the settings marked in red.';
    } catch (e) {
      msg.className = 'msg bad'; msg.textContent = 'Could not save: ' + e.message;
    }
    save.disabled = Object.keys(changes).length === 0;
  });
  // open / close groups
  document.querySelectorAll('.ghead').forEach(hd => {
    const tog = () => { const c = hd.parentElement.classList.toggle('closed'); hd.setAttribute('aria-expanded', String(!c)); };
    hd.addEventListener('click', tog);
    hd.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); tog(); } });
  });
  // find a setting
  document.querySelectorAll('section[data-group]').forEach(sec => { sec.dataset.closed0 = sec.classList.contains('closed') ? '1' : ''; });
  document.getElementById('q').addEventListener('input', e => {
    const q = e.target.value.trim().toLowerCase();
    document.querySelectorAll('section[data-group]').forEach(sec => {
      if (!q) { sec.hidden = false; sec.querySelectorAll('.row').forEach(r => { r.hidden = false; }); sec.classList.toggle('closed', sec.dataset.closed0 === '1'); return; }
      let any = false;
      sec.querySelectorAll('.row').forEach(r => { const hit = !q || r.dataset.s.includes(q); r.hidden = !hit; any = any || hit; });
      sec.hidden = !any;
      if (q) sec.classList.toggle('closed', !any);
    });
  });
})();
</script>
</body></html>
