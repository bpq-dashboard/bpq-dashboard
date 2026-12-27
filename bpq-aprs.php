<?php
/**
 * bpq-aprs.php — APRS dashboard API — reads from daemon cache
 * Daemon: /var/www/bpq-dashboard/scripts/bpq-aprs-daemon.py
 *
 * sendmsg (2026-10-04): POST only; logs in to APRS-IS with config.php
 * 'aprs' => callsign / passcode (/ optional server), the same values the
 * daemon uses. Nothing station-specific is hard-coded here any more.
 */
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store');

require_once __DIR__ . '/includes/station-config.php';

/**
 * APRS-IS passcode for a callsign (public algorithm; the SSID is ignored).
 */
function aprsPasscode(string $call): int {
    $base = strtoupper(explode('-', $call)[0]);
    $h = 0x73e2;
    for ($i = 0, $n = strlen($base); $i < $n; $i += 2) {
        $h ^= ord($base[$i]) << 8;
        if ($i + 1 < $n) $h ^= ord($base[$i + 1]);
    }
    return $h & 0x7fff;
}

/**
 * The station's APRS login from config.php 'aprs'.
 * Returns [callsign, passcode, host, port, error-or-null].
 */
/** v1.6.1: the map's range in km: a custom filter's r/lat/lon/N, else aprs.range_km (80). */
function aprsRangeKm(): int {
    $a = bpq_config_section('aprs');
    if (preg_match('~(?:^|\s)r/-?[\d.]+/-?[\d.]+/(\d+)~', (string)($a['filter'] ?? ''), $m)) return (int)$m[1];
    return max(10, min(500, (int)($a['range_km'] ?? 80) ?: 80));
}

function aprsLogin(): array {
    $a    = bpq_config_section('aprs');
    $call = strtoupper(trim((string)($a['callsign'] ?? '')));
    $pass = trim((string)($a['passcode'] ?? ''));
    $srv  = trim((string)($a['server'] ?? '')) ?: 'rotate.aprs2.net:14580';
    $host = $srv; $port = 14580;
    if (preg_match('/^(.+):(\d{1,5})$/', $srv, $m)) { $host = $m[1]; $port = (int)$m[2]; }
    $err = null;
    if ($call === '' || strpos($call, 'YOURCALL') === 0 || $call === 'N0CALL'
        || !preg_match('/^[A-Z0-9]{3,6}(-[A-Z0-9]{1,2})?$/', $call)) {
        $err = "APRS sending isn't set up: put your callsign-SSID in config.php 'aprs' => 'callsign'.";
    } elseif ($pass === '' || $pass === '-1' || !preg_match('/^\d{1,5}$/', $pass)) {
        $err = "APRS sending isn't set up: config.php 'aprs' => 'passcode' is missing or -1 (receive-only).";
    } elseif ((int)$pass !== aprsPasscode($call)) {
        $err = "config.php 'aprs' => 'passcode' doesn't match the callsign " . explode('-', $call)[0] . '.';
    }
    return [$call, $pass, $host, $port, $err];
}

$CACHE_DIR    = __DIR__ . '/cache/aprs';
$STATIONS_FILE= $CACHE_DIR . '/stations.json';
$HISTORY_FILE = $CACHE_DIR . '/history.json';
$MESSAGES_FILE= $CACHE_DIR . '/messages.json';
$DAEMON_FILE  = $CACHE_DIR . '/aprs-daemon.json';
// v1.6.1 inbox (written by the daemon; shared flock with it)
$INBOX_FILE   = $CACHE_DIR . '/inbox.json';
$SENT_FILE    = $CACHE_DIR . '/sent.json';
$INBOX_LOCK   = $CACHE_DIR . '/inbox.lock';

/** Run $fn(inbox, sent) under the daemon's lock; it returns [inbox, sent] or null. */
function withInbox(callable $fn) {
    global $INBOX_FILE, $SENT_FILE, $INBOX_LOCK;
    $lk = @fopen($INBOX_LOCK, 'a');
    if (!$lk) return ['error' => 'cannot open the inbox lock (cache/aprs not writable?)'];
    flock($lk, LOCK_EX);
    $inbox = readJson($INBOX_FILE); $sent = readJson($SENT_FILE);
    $res = $fn($inbox, $sent);
    if (is_array($res)) {
        foreach ([[$INBOX_FILE, $res[0]], [$SENT_FILE, $res[1]]] as [$path, $data]) {
            $tmp = $path . '.tmp';
            if (@file_put_contents($tmp, json_encode(array_values($data))) !== false) @rename($tmp, $path);
        }
    }
    flock($lk, LOCK_UN); fclose($lk);
    return null;
}

function readJson(string $path): array {
    if (!file_exists($path)) return [];
    $d = @json_decode(file_get_contents($path), true);
    return is_array($d) ? $d : [];
}

/** v1.6.1: the sound modem's AGW link, for the page's status line. Only
 *  the state and the label: the modem's address stays on Station > Modems. */
function agwSummary(): ?array {
    $st = readJson(__DIR__ . '/cache/agw/status.json');
    if (!$st || empty($st['enabled'])) return null;
    $fresh = ($st['ts'] ?? 0) > time() - 90;
    return ['state' => $fresh ? (string)($st['state'] ?? '') : 'stale',
            'label' => mb_substr((string)($st['label'] ?? 'Sound modem'), 0, 40),
            'last'  => isset($st['last_ts']) ? (int)$st['last_ts'] : null];
}

/** v1.6.1: the APRS service will also send a message to $to on the radio:
 *  transmit switched on for messages (Station > Modems) and $to heard on RF
 *  within the hour. */
function rfWillSend(string $to): bool {
    $st = readJson(__DIR__ . '/cache/agw/status.json');
    if (empty($st['enabled']) || ($st['state'] ?? '') !== 'connected' || ($st['ts'] ?? 0) < time() - 90) return false;
    if (empty($st['tx']['enabled']) || empty($st['tx']['messages'])) return false;
    if (($st['tx']['msg_rf'] ?? '') === 'always') return true;    // v1.6.1-p2: Modems page "to every station"
    $heard = readJson(__DIR__ . '/cache/aprs/rf-heard.json');
    return ($heard[$to] ?? 0) > time() - 3600;
}

/** v1.6.1-p25: VARA HF's KISS link, for the page's status line and HF filter. */
function hfSummary(): ?array {
    $st = readJson(__DIR__ . '/cache/kiss-hf/status.json');
    if (!$st || empty($st['enabled'])) return null;
    $fresh = ($st['ts'] ?? 0) > time() - 90;
    return ['state' => $fresh ? (string)($st['state'] ?? '') : 'stale',
            'label' => mb_substr((string)($st['label'] ?? 'VARA HF'), 0, 40),
            'last'  => isset($st['last_ts']) ? (int)$st['last_ts'] : null];
}

/** v1.6.1-p25: transmit is on and the link is up, for the page's "Send via"
 *  choice. $src 'vhf' = the sound modem (AGW), 'hf' = VARA HF (KISS). */
function txReady(string $src): bool {
    $st = readJson(__DIR__ . ($src === 'hf' ? '/cache/kiss-hf/status.json' : '/cache/agw/status.json'));
    return !empty($st['enabled']) && ($st['state'] ?? '') === 'connected' && ($st['ts'] ?? 0) > time() - 90
        && !empty($st['tx']['enabled']);
}

/** v1.6.1-p25: the ways a message can go out now (the page's "Send via" list). */
function sendVia(): array {
    $is = aprsLogin()[4] === null && !rfOnly();
    return ['is' => $is, 'vhf' => txReady('vhf'), 'hf' => txReady('hf')];
}

/** v1.6.1-p25: the APRS service will also send a message to $to on VARA HF
 *  (transmit and 'messages' on for HF, $to heard on HF within the hour). */
function hfWillSend(string $to): bool {
    $st = readJson(__DIR__ . '/cache/kiss-hf/status.json');
    if (!txReady('hf') || empty($st['tx']['messages'])) return false;
    $heard = readJson(__DIR__ . '/cache/aprs/hf-heard.json');
    return ($heard[$to] ?? 0) > time() - 3600;
}

/** v1.6.1-p2: Modems page "RF only": nothing is sent on APRS-IS while transmit is on. */
function rfOnly(): bool {
    $st = readJson(__DIR__ . '/cache/agw/status.json');
    return !empty($st['enabled']) && !empty($st['tx']['enabled']) && !empty($st['tx']['rf_only']);
}

function daemonRunning(): bool {
    global $DAEMON_FILE;
    if (!file_exists($DAEMON_FILE)) return false;
    $d = @json_decode(file_get_contents($DAEMON_FILE), true);
    if (!is_array($d)) return false;
    // Consider daemon alive if heartbeat within 60s
    return ($d['ts'] ?? 0) > time() - 60;
}

$raw    = file_get_contents('php://input');
$input  = json_decode($raw, true) ?? [];
$action = $input['action'] ?? ($_GET['action'] ?? 'stations');

if ($action === 'stations') {
    $stations = array_values(readJson($STATIONS_FILE));
    usort($stations, fn($a,$b) => ($b['ts']??0) - ($a['ts']??0));
    echo json_encode([
        'success'  => true,
        'stations' => $stations,
        'count'    => count($stations),
        'updated'  => file_exists($STATIONS_FILE) ? filemtime($STATIONS_FILE) : time(),
        'daemon'   => daemonRunning(),
        'aprs_call'=> aprsLogin()[0] ?: null,
        'can_send' => aprsLogin()[4] === null,
        'range_km' => aprsRangeKm(),
        'rf'       => agwSummary(),
        'hf'       => hfSummary(),          // v1.6.1-p25
        'send_via' => sendVia(),            // v1.6.1-p25
    ]);
    exit;
}

// v1.6.1-p68: HF reach - who this station heard on VARA HF, and which HF iGates heard it
if ($action === 'hf_reach') {
    require_once __DIR__ . '/includes/hf-reach.php';       // p69: shared with the daily report and live status
    $days = (int)($_GET['days'] ?? $input['days'] ?? 7);
    if (!in_array($days, [1, 7, 30], true)) $days = 7;
    echo json_encode(['success' => true] + hf_reach_summary($days));
    exit;
}

if ($action === 'history') {
    // Return track history for all stations or specific callsign
    $call    = strtoupper($input['call'] ?? '');
    $history = readJson($HISTORY_FILE);
    if ($call && isset($history[$call])) {
        echo json_encode(['success'=>true,'history'=>[$call=>$history[$call]]]);
    } else {
        echo json_encode(['success'=>true,'history'=>$history]);
    }
    exit;
}

if ($action === 'messages') {
    $messages = readJson($MESSAGES_FILE);
    echo json_encode(['success'=>true,'messages'=>$messages]);
    exit;
}

if ($action === 'inbox') {
    // v1.6.1: messages to the station's APRS callsign, kept until deleted,
    // plus what the page sent (status: sent / acked / rejected / auto).
    echo json_encode(['success' => true, 'call' => aprsLogin()[0] ?: null,
        'inbox' => array_values(readJson($INBOX_FILE)),
        'sent'  => array_values(array_slice(readJson($SENT_FILE), 0, 100))]);
    exit;
}

if ($action === 'inbox_delete') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405); header('Allow: POST');
        echo json_encode(['success'=>false,'error'=>'inbox_delete must be a POST']); exit;
    }
    require_once __DIR__ . '/includes/web-login.php';
    bpq_require_web_login('Deleting APRS messages', true);
    $all  = !empty($input['all']);
    $ids  = array_map('strval', (array)($input['ids'] ?? []));
    $sentToo = !empty($input['sent']);
    $n = 0;
    $err = withInbox(function ($inbox, $sent) use ($all, $ids, $sentToo, &$n) {
        $keep = [];
        foreach ($inbox as $m) {
            if ($all || in_array((string)($m['id'] ?? ''), $ids, true)) { $n++; continue; }
            $keep[] = $m;
        }
        return [$keep, ($all || $sentToo) ? [] : $sent];
    });
    if ($err) { echo json_encode(['success'=>false,'error'=>$err['error']]); exit; }
    echo json_encode(['success'=>true,'deleted'=>$n]);
    exit;
}

if ($action === 'status') {
    $daemon = readJson($DAEMON_FILE);
    echo json_encode(['success'=>true,'daemon'=>$daemon,'running'=>daemonRunning()]);
    exit;
}

if ($action === 'sendmsg') {
    // Writes go out on the air as the station: POST only, so the web
    // server's "writes need the login" rule (limit_except GET) always
    // applies. A GET carrying a JSON body used to reach this branch.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        echo json_encode(['success'=>false,'error'=>'sendmsg must be a POST']);
        exit;
    }

    require_once __DIR__ . '/includes/web-login.php';
    bpq_require_web_login('Sending APRS messages', true);

    [$myCall, $myPass, $host, $port, $cfgErr] = aprsLogin();

    $to   = strtoupper(trim((string)($input['to']  ?? '')));
    $text = trim((string)($input['text'] ?? ''));
    $seq  = intval($input['seq'] ?? 1);

    if (!$to || $text === '') {
        echo json_encode(['success'=>false,'error'=>'Missing to or text']);
        exit;
    }
    // Addressee: callsign-SSID or a group/bulletin name, max 9 characters.
    if (!preg_match('/^[A-Z0-9]{1,6}(-[A-Z0-9]{1,2})?$/', $to)) {
        echo json_encode(['success'=>false,'error'=>'Invalid recipient callsign']);
        exit;
    }
    if (strlen($text) > 67) {
        echo json_encode(['success'=>false,'error'=>'Message too long']);
        exit;
    }
    // No control characters (a newline would start a second packet sent as
    // the station) and none of | ~ { which the APRS spec reserves.
    if (preg_match('/[\x00-\x1F\x7F|~{]/', $text)) {
        echo json_encode(['success'=>false,'error'=>'Message contains characters APRS does not allow (| ~ { or control characters)']);
        exit;
    }
    if ($seq < 1 || $seq > 99999) $seq = 1;
    // v1.6.1-p25: "Send via": auto (as before: APRS-IS, plus the radio when the
    // addressee was heard there), is, vhf, hf, all
    $via = (string)($input['via'] ?? 'auto');
    if (!in_array($via, ['auto', 'is', 'vhf', 'hf', 'all'], true)) $via = 'auto';
    if ($via !== 'auto') {
        $can = sendVia();
        $useV = in_array($via, ['vhf', 'all'], true) && $can['vhf'];
        $useH = in_array($via, ['hf', 'all'], true) && $can['hf'];
        if ($via === 'vhf' && !$useV) { echo json_encode(['success'=>false,'error'=>"Can't send on VHF: the sound modem isn't connected or transmit is off (Station > Modems)"]); exit; }
        if ($via === 'hf' && !$useH)  { echo json_encode(['success'=>false,'error'=>"Can't send on HF: VARA HF's KISS port isn't connected or transmit on HF is off (Station > Modems)"]); exit; }
        if ($via === 'is' && !$can['is']) { echo json_encode(['success'=>false,'error'=>$cfgErr ?? 'RF only is on (Station > Modems)']); exit; }
        if ($via === 'all' && !$can['is'] && !$useV && !$useH) { echo json_encode(['success'=>false,'error'=>'Nothing to send on: APRS-IS sending is off and neither radio is ready to transmit']); exit; }
        $rf = $useV || $useH;
        if (!in_array($via, ['is', 'all'], true) || !$can['is']) $cfgErr = $cfgErr ?? 'not sent on APRS-IS';
    } else {
    // v1.6.1: will the APRS service also send it on the radio (transmit on, addressee heard on RF)?
    $rf = rfWillSend($to) || hfWillSend($to);
    if (rfOnly()) {
        // v1.6.1-p2: RF only (Station > Modems): not on APRS-IS at all
        if (!$rf) {
            echo json_encode(['success'=>false,'error'=>"RF only is on (Station > Modems), and this message can't go on the radio: "
                . "the sound modem isn't connected, transmit isn't on for messages, or $to hasn't been heard on RF in the last hour "
                . '(choose "to every station" on the Modems page to send anyway).']);
            exit;
        }
        $cfgErr = 'RF only is on (Station > Modems)';
    }
    if ($cfgErr !== null && !$rf) {
        echo json_encode(['success'=>false,'error'=>$cfgErr]);
        exit;
    }
    }

    // Build APRS message packet
    // Format: SRCCALL>APRS,TCPIP*::DEST     :message text{seq}
    $dest    = str_pad($to, 9);
    $seqStr  = str_pad((string)$seq, 3, '0', STR_PAD_LEFT);
    $packet  = "{$myCall}>APRS,TCPIP*::{$dest}:{$text}{{$seqStr}\r\n";

    // Send via APRS-IS (v1.6.1: if that fails but the radio will carry it, carry on: RF only)
    $isErr = $cfgErr;
    if ($isErr === null) {
        $sock = @stream_socket_client("tcp://{$host}:{$port}", $e, $s, 10);
        if (!$sock) {
            $isErr = "Cannot connect to APRS-IS: $s";
        } else {
            stream_set_timeout($sock, 10);
            fgets($sock, 512); // banner
            fwrite($sock, "user {$myCall} pass {$myPass} vers BPQ-Dashboard 1.5\r\n");
            $resp = (string)fgets($sock, 512); // "# logresp CALL verified, server ..."
            if (!preg_match('/^#\s*logresp\s+\S+\s+verified\b/i', $resp)) {
                $isErr = 'APRS-IS did not accept the login' . ($resp !== '' ? ': ' . trim($resp) : ' (no reply)');
            } else {
                fwrite($sock, $packet);
                usleep(500000);
            }
            fclose($sock);
        }
    }
    if ($isErr !== null && !$rf) {
        echo json_encode(['success'=>false,'error'=>$isErr]);
        exit;
    }
    // v1.6.1: remember it, so the daemon can mark it acked when the reply-ack comes
    withInbox(function ($inbox, $sent) use ($to, $text, $seqStr, $via) {
        array_unshift($sent, ['to' => $to, 'text' => $text, 'msgno' => $seqStr, 'ts' => time(), 'status' => 'sent', 'via' => $via]);
        return [$inbox, array_slice($sent, 0, 500)];
    });

    $radio = $via === 'auto' ? 'the radio' : implode(' and ', array_filter([($useV ?? false) ? 'VHF' : '', ($useH ?? false) ? 'VARA HF' : '']));
    echo json_encode(['success'=>true,'packet'=>trim($packet), 'rf'=>$rf, 'is'=>$isErr === null, 'via'=>$via,
        'note'=>$isErr !== null ? ($via === 'auto' ? "Sent on the radio only ($isErr)" : "Queued for $radio" . ($via === 'all' ? "; not on APRS-IS ($isErr)" : ''))
                                : ($rf ? "Sent on APRS-IS and queued for $radio" : '')]);
    exit;
}

echo json_encode(['success'=>false,'error'=>'Unknown action: '.$action]);
