<?php
/**
 * Admin → VarAC Gateway (v1.6.1-p35, optional add-on).
 *
 * N3MEL's BPQ <-> VarAC VMail Gateway (tools/varac-gateway, MIT licence) moves
 * personal mail between this BBS and VarAC VMail. It usually runs on the
 * Windows PC next to VarAC, so this page watches it from the BBS side: BPQ's
 * POP3 server, the gateway's traffic as it appears in the BBS messages, the
 * VARNET network bulletins, and (when it runs on this computer) its service
 * and log. Read-only, apart from the Windows package download.
 *
 * Switch it on: config.php 'pages' => ['varac_gateway' => true].
 * Settings (all optional): config.php 'varac_gateway' => [
 *     'gateway_call'  => '',          // BBS account the gateway logs in as
 *     'bulletin_name' => 'VARNET',    // the network bulletin's TO name
 *     'log_file'      => '/opt/varac-gateway/gateway.log',
 *     'pop3_host'     => '127.0.0.1', // where BPQ's POP3 answers
 *     'days'          => 14,          // traffic shown
 * ]
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/web-login.php';
bpq_require_web_login('VarAC Gateway');
require_once __DIR__ . '/../includes/station-config.php';
require_once __DIR__ . '/../tprfn-db.php';
@include_once __DIR__ . '/../includes/fwd-times.php';

header('Cache-Control: no-store');
header('X-Frame-Options: DENY');

const VGW_DIR = __DIR__ . '/../tools/varac-gateway';
const VGW_WIN_ZIP = VGW_DIR . '/BPQ_VarAC-Gateway-windows.zip';

// ---- Windows package download ----
if (($_GET['download'] ?? '') === 'windows') {
    if (!is_file(VGW_WIN_ZIP)) { http_response_code(404); exit('The Windows package is not on this server.'); }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="BPQ_VarAC-Gateway-1.0.4-windows.zip"');
    header('Content-Length: ' . filesize(VGW_WIN_ZIP));
    readfile(VGW_WIN_ZIP);
    exit;
}

$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$cfg = function_exists('bpq_config_section') ? bpq_config_section('varac_gateway') : [];
$gwCall = strtoupper(trim((string)($cfg['gateway_call'] ?? '')));
$bname = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($cfg['bulletin_name'] ?? 'VARNET'))) ?: 'VARNET';
$bname6 = substr($bname, 0, 6);
$logFile = (string)($cfg['log_file'] ?? '/opt/varac-gateway/gateway.log');
$popHost = (string)($cfg['pop3_host'] ?? '127.0.0.1');
$days = max(1, min(90, (int)($cfg['days'] ?? 14)));
$pagesCfg = function_exists('bpq_config_section') ? bpq_config_section('pages') : [];
$pageOn = !empty($pagesCfg['varac_gateway']);

// ---- BPQ POP3 (linmail.cfg + is it answering?) ----
$popPort = 0; $popCfgSeen = false;
if (function_exists('bpq_linmail_path')) {
    $lm = bpq_linmail_path();
    if ($lm !== '' && is_readable($lm)) {
        $popCfgSeen = true;
        if (preg_match('/POP3Port\s*=\s*"?(\d+)/i', (string)@file_get_contents($lm), $m)) $popPort = (int)$m[1];
    }
}
$popAnswer = '';
$tryPort = $popPort ?: 110;
$fh = @fsockopen($popHost, $tryPort, $en, $es, 3);
if ($fh) {
    stream_set_timeout($fh, 3);
    $popAnswer = trim((string)fgets($fh, 200));
    @fwrite($fh, "QUIT\r\n");
    fclose($fh);
}
$popOk = str_starts_with($popAnswer, '+OK');

// ---- gateway on this computer? ----
$unitHere = is_file('/etc/systemd/system/varac-gateway.service');
$svc = $unitHere ? trim((string)@shell_exec('systemctl is-active varac-gateway 2>/dev/null')) : '';
$logTail = [];
if (is_readable($logFile)) {
    $lines = @file($logFile, FILE_IGNORE_NEW_LINES) ?: [];
    $logTail = array_slice($lines, -40);
}

// ---- traffic in the BBS messages ----
$err = ''; $toVarac = []; $fromVarac = []; $bulls = [];
try {
    $pdo = tprfn_db();
    $since = gmdate('Y-m-d H:i:s', time() - $days * 86400);
    $q = function (string $where, array $args) use ($pdo, $since) {
        $st = $pdo->prepare("SELECT bbs_number, msg_type, from_call, to_call, subject, first_seen_at,
                                    (body IS NOT NULL AND body <> '') AS has_body, killed_on_bbs_at
                             FROM bpq_messages WHERE first_seen_at >= ? AND ($where)
                             ORDER BY first_seen_at DESC LIMIT 100");
        $st->execute(array_merge([$since], $args));
        return $st->fetchAll(PDO::FETCH_ASSOC);
    };
    // BBS -> VarAC: mail to the gateway with VARAC:CALL / [VARAC] CALL in the subject
    $toVarac = $q("subject LIKE 'VARAC:%' OR subject LIKE '[VARAC]%' OR subject LIKE '% VARAC:%'", []);
    // VarAC -> BBS: messages the gateway posted (its footer is in the text)
    // (p36: replies are left out: a reply quoting the gateway's footer isn't the gateway's own message)
    $fromVarac = $q("msg_type IN ('P','T') AND subject NOT LIKE 'Re:%' AND subject NOT LIKE 'Re %'
                     AND (body LIKE '%VarAC-to-Packet Gateway%' OR body LIKE '%(VarAC, via %')", []);
    // network bulletins
    $bulls = $q("msg_type = 'B' AND (to_call = ? OR to_call LIKE ? OR to_call = 'VARACN' OR to_call LIKE 'VARACN@%')", [$bname6, $bname6 . '@%']);
} catch (Throwable $e) {
    $err = 'The message database could not be read: ' . $e->getMessage();
}

$pill = fn(bool $ok, string $yes, string $no) => $ok ? "<span class=\"pill ok\">$yes</span>" : "<span class=\"pill no\">$no</span>";
$rows = function (array $list, string $empty) use ($h): string {
    if (!$list) return '<p class="muted" style="margin:0">' . $h($empty) . '</p>';
    $o = '<div class="scroll"><table><thead><tr><th>First seen (UTC)</th><th>BBS #</th><th>Type</th><th>From</th><th>To</th><th>Subject</th></tr></thead><tbody>';
    foreach ($list as $r) {
        $o .= '<tr><td>' . $h(substr((string)$r['first_seen_at'], 5, 11)) . '</td><td>' . $h($r['bbs_number']) . '</td><td>' . $h($r['msg_type'])
            . '</td><td><b>' . $h($r['from_call']) . '</b></td><td>' . $h($r['to_call']) . '</td><td>' . $h(mb_substr((string)$r['subject'], 0, 70)) . '</td></tr>';
    }
    return $o . '</tbody></table></div>';
};
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>VarAC Gateway · Admin</title>
<style>
:root{--bg:#f5f6f4;--card:#fff;--fg:#1c211e;--muted:#5d6661;--line:#d9dfdb;--accent:#1f6f4a;--soft:#e1f0e8;--warn:#9a5b00;--wsoft:#fbefdc}
@media (prefers-color-scheme:dark){:root{--bg:#121614;--card:#1a201d;--fg:#e4ebe7;--muted:#9aa7a0;--line:#2e3833;--accent:#63c495;--soft:#1f3a2d;--warn:#f0b35b;--wsoft:#3a2c16}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--fg);font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
main{max-width:1180px;margin:0 auto;padding:22px 18px 60px}
h1{font-size:24px;margin:0 0 4px}h2{font-size:18px;margin:28px 0 10px}h3{font-size:15px;margin:0 0 8px}
.muted{color:var(--muted)}.card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:14px 16px;margin-bottom:14px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:14px}
.kv{display:flex;justify-content:space-between;gap:10px;padding:5px 0;border-bottom:1px solid var(--line)}.kv:last-child{border-bottom:0}
.pill{display:inline-block;font-size:12px;font-weight:600;border-radius:99px;padding:1px 9px}.pill.ok{background:var(--soft);color:var(--accent)}.pill.no{background:var(--wsoft);color:var(--warn)}
table{width:100%;border-collapse:collapse;font-size:14px}th{text-align:left;color:var(--muted);font-size:12px;font-weight:600;padding:7px 6px;border-bottom:1px solid var(--line)}
td{padding:7px 6px;border-bottom:1px solid var(--line);vertical-align:top}.scroll{overflow-x:auto}
code,pre{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px}pre{background:var(--bg);border:1px solid var(--line);border-radius:8px;padding:10px;overflow:auto;max-height:420px;margin:0}
.btn{font:inherit;font-size:14px;font-weight:600;border-radius:7px;padding:7px 14px;background:var(--accent);color:#fff;text-decoration:none;display:inline-block}
@media (prefers-color-scheme:dark){.btn{color:#0f1512}}
ol li{margin:4px 0}.err{background:var(--wsoft);color:var(--warn);border-radius:8px;padding:9px 12px;font-weight:600}
.l-err{color:#c0392b}.l-warn{color:var(--warn)}.l-ok{color:var(--accent)}
</style></head><body data-nav-page="varacgw">
<script src="/bpq-nav-loader.js?v=2026-12-27-1"></script>
<main>
<h1>VarAC Gateway</h1>
<p class="muted" style="margin:0">N3MEL's <a href="https://code.frostlabs.me/n3mel/BPQ_VarAC-Gateway" target="_blank" rel="noopener">BPQ ↔ VarAC VMail Gateway</a> (MIT licence) carries personal mail between this BBS and VarAC stations, and VARNET network bulletins between TPRFN gateways. Last <?= $days ?> days.</p>
<?php if (!$pageOn): ?><p class="err">This page is switched off in config.php ('pages' => ['varac_gateway' => true] turns it on and shows it in the menu).</p><?php endif; ?>
<?php if ($err): ?><p class="err"><?= $h($err) ?></p><?php endif; ?>

<h2>Status</h2>
<div class="grid">
  <div class="card"><h3>BPQ's POP3 server</h3>
    <div class="kv"><span>Port in linmail.cfg</span><span><?= $popPort ? (int)$popPort : ($popCfgSeen ? '<span class="pill no">not set</span>' : '<span class="muted">linmail.cfg not readable</span>') ?></span></div>
    <div class="kv"><span>Answering on <?= $h($popHost) ?>:<?= (int)$tryPort ?></span><span><?= $pill($popOk, 'yes', 'no') ?></span></div>
    <p class="muted" style="margin:8px 0 0;font-size:13px">The gateway collects mail for VarAC stations here. Keep it on the LAN: allow only the gateway PC's address to port <?= (int)$tryPort ?>, never forward it to the internet.</p>
  </div>
  <div class="card"><h3>The gateway</h3>
    <div class="kv"><span>Runs on this computer</span><span><?= $unitHere ? $pill($svc === 'active', 'running', $svc ?: 'stopped') : '<span class="muted">no (Windows PC?)</span>' ?></span></div>
    <div class="kv"><span>Its BBS account</span><span><?= $gwCall !== '' ? '<b>' . $h($gwCall) . '</b>' : '<span class="muted">not set in config.php</span>' ?></span></div>
    <div class="kv"><span>Network bulletin name</span><span><code><?= $h($bname6) ?></code></span></div>
    <div class="kv"><span>Last seen working (from BBS traffic)</span><span><?= $h($fromVarac ? substr((string)$fromVarac[0]['first_seen_at'], 0, 16) . ' UTC' : ($toVarac ? '—' : 'no traffic yet')) ?></span></div>
  </div>
  <div class="card"><h3>Traffic, last <?= $days ?> days</h3>
    <div class="kv"><span>BBS → VarAC (VARAC: mail)</span><b><?= count($toVarac) ?></b></div>
    <div class="kv"><span>VarAC → BBS (posted by the gateway)</span><b><?= count($fromVarac) ?></b></div>
    <div class="kv"><span><?= $h($bname6) ?> network bulletins</span><b><?= count($bulls) ?></b></div>
    <p class="muted" style="margin:8px 0 0;font-size:13px">Counted from the BBS messages the dashboard has read; a message posted by the gateway is recognised by the gateway's footer once its text is fetched.</p>
  </div>
</div>

<h2>BBS → VarAC</h2>
<div class="card"><?= $rows($toVarac, 'No VARAC: mail in this period.') ?></div>
<h2>VarAC → BBS</h2>
<div class="card"><?= $rows($fromVarac, 'Nothing posted by the gateway in this period.') ?></div>
<h2><?= $h($bname6) ?> network bulletins</h2>
<div class="card"><?= $rows($bulls, 'No network bulletins in this period.') ?></div>

<?php if ($logTail): ?>
<h2>Gateway log (this computer)</h2>
<div class="card"><pre><?php foreach ($logTail as $ln) {
    $c = stripos($ln, '[ERROR]') !== false ? 'l-err' : (stripos($ln, '[WARNING]') !== false ? 'l-warn' : (stripos($ln, 'SUCCESS') !== false ? 'l-ok' : ''));
    echo '<span class="' . $c . '">' . $h($ln) . "</span>\n";
} ?></pre></div>
<?php endif; ?>

<h2>Setting it up</h2>
<div class="card">
<ol>
  <li><b>BPQ's POP3 server on, LAN only.</b> In BPQ Mail's configuration set a POP3 port (110 is usual), then allow only the gateway PC's address to it. <?= $popOk ? '✅ answering now.' : '' ?></li>
  <li><b>A BBS account for the gateway</b> in BPQ Mail → Users, with a password and <b>without</b> Sysop (sending personal mail doesn't need it). Tick <i>Retrieve Bulls</i> only if you use VARNET bulletins. Put the same account in the node's USER= line for the Telnet login, and as <code>'gateway_call'</code> in config.php for this page.</li>
  <li><b>On the Windows PC next to VarAC:</b> install Python 3 (python.org, tick "Add python.exe to PATH"), unpack the package below, run <code>setup-gateway.bat</code>: enter the callsign, the VarAC.db path, this BBS's LAN address with its Telnet port and the POP3 port, then <i>Test Connections</i> and <i>Save</i>. Start it with <code>start-gateway.bat</code>, or from Task Scheduler at logon.</li>
  <li><b>Or on this computer</b> when VarAC's folder is reachable from here: <code>sudo bash <?= $h(realpath(VGW_DIR) ?: '/var/www/bpq-dashboard/tools/varac-gateway') ?>/install-linux.sh</code>, edit <code>/opt/varac-gateway/gwconfig.ini</code>, then <code>sudo systemctl enable --now varac-gateway</code>.</li>
  <li><b>VARNET network bulletins</b> stay off (<code>enable_network_broadcast = false</code>) until your hub forwards <code><?= $h($bname6) ?></code> to the other TPRFN gateway stations.</li>
  <li><b>Test:</b> from the BBS send <code>SP <?= $h($gwCall ?: 'GATEWAYCALL') ?></code> with the subject <code>VARAC:&lt;a VarAC station&gt; test</code>; it should appear above under BBS → VarAC, and in VarAC's Outbox at the gateway within the sync interval (5 min).</li>
</ol>
<p style="margin:12px 0 0"><?php if (is_file(VGW_WIN_ZIP)): ?><a class="btn" href="?download=windows">Download the Windows package</a> <span class="muted" style="font-size:13px">gateway 1.0.4, setup and start scripts, README, licence</span><?php else: ?><span class="muted">The Windows package isn't on this server (tools/varac-gateway).</span><?php endif; ?></p>
</div>
<p class="muted" style="font-size:13px">Operators address mail as: from the BBS, <code>SP <?= $h($gwCall ?: 'GATEWAYCALL') ?></code> with subject <code>VARAC:W1AW …</code>; from VarAC, a VMail to the gateway station with subject <code>PACKET:W1AW@BBS …</code> or <code><?= $h($bname6) ?>:W1AW …</code> for any TPRFN gateway. The gateway's README has the details.</p>
</main></body></html>
