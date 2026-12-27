<?php
/**
 * BPQ Dashboard — what the menu's indicator light shows (v1.6.1, asked by N3MEL)
 *
 *   GET alerts-api.php
 *
 * Counts only, never message text, subjects or senders:
 *   mail: unread personal BBS mail for the station's callsign (and SYSOP)
 *         and for the extra accounts set in BBS Mail → Settings → Accounts
 *         (bpq_messages.is_read, which BBS Mail / IMAP keep in step)
 *   aprs: the times of the APRS inbox's messages (cache/aprs/inbox.json),
 *         so the browser can count those newer than when it last opened
 *         the APRS Inbox (localStorage aprsInboxSeen, as the APRS page does)
 * config.php 'alerts' => false turns it off (the light then never shows).
 */
require_once __DIR__ . '/includes/station-config.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');

$cfg = bpq_config_all();
if (array_key_exists('alerts', $cfg) && $cfg['alerts'] === false) {
    echo json_encode(['ok' => true, 'enabled' => false]);
    exit;
}

$out = ['ok' => true, 'enabled' => true, 'mail' => null, 'aprs' => null];

// ── personal BBS mail ────────────────────────────────────────────────
$base = fn($c) => preg_replace('/-\d+$/', '', strtoupper(trim((string)$c)));
$station = $base(bpq_config_section('station')['callsign'] ?? '');
$mine = array_filter([$station, 'SYSOP']);
$accounts = [];
foreach ((array)(bpq_config_section('bbs_mail')['accounts'] ?? []) as $a) {
    $a = preg_replace('/[^A-Z0-9\/-]/', '', strtoupper((string)$a));
    if ($a !== '') $accounts[] = $a;
}
if (is_file(__DIR__ . '/tprfn-db.php')) {
    try {
        require_once __DIR__ . '/tprfn-db.php';
        $pdo = tprfn_db();
        $has = fn($t) => (int)$pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = " . $pdo->quote($t))->fetchColumn() > 0;
        if ($has('bpq_mail_prefs')) {
            $v = $pdo->query("SELECT value FROM bpq_mail_prefs WHERE name = 'accounts'")->fetchColumn();
            foreach ((array)((json_decode((string)$v, true) ?: [])['accounts'] ?? []) as $a) {
                $c = preg_replace('/[^A-Z0-9\/-]/', '', strtoupper((string)($a['call'] ?? '')));
                if ($c !== '') $accounts[] = $c;
            }
        }
        $accounts = array_values(array_unique(array_diff($accounts, $mine)));
        if ($has('bpq_messages')) {
            // base call of to_call (before any @, without -SSID)
            // v1.6.1-p9: mail deleted in BBS Mail (in Trash, or Trash emptied and
            // waiting to be killed on the BBS) or soft-deleted here isn't counted
            $sync = $has('bpq_mail_sync');
            $rows = $pdo->query("SELECT UPPER(SUBSTRING_INDEX(m.to_call, '@', 1)) AS t, COUNT(*) AS n
                                   FROM bpq_messages m"
                               . ($sync ? " LEFT JOIN bpq_mail_sync s ON s.message_id = m.id" : "") . "
                                  WHERE m.msg_type = 'P' AND m.is_read = 0 AND m.killed_on_bbs_at IS NULL AND m.is_archived = 1"
                               . ($sync ? " AND (s.mailbox IS NULL OR s.mailbox NOT IN ('Trash', '(killed)', '(gone)'))" : "") . "
                               GROUP BY t")->fetchAll(PDO::FETCH_ASSOC);
            $mineN = 0; $acc = [];
            foreach ($rows as $r) {
                $t = $base($r['t']);
                if (in_array($t, $mine, true)) $mineN += (int)$r['n'];
                elseif (in_array($t, $accounts, true)) $acc[$t] = ($acc[$t] ?? 0) + (int)$r['n'];
            }
            $out['mail'] = ['unread' => $mineN + array_sum($acc), 'station' => $mineN,
                            'accounts' => (object)$acc, 'call' => $station ?: null];
        }
    } catch (Throwable $e) {
        $out['mail'] = null;   // no database: no mail light
    }
}

// ── APRS inbox ────────────────────────────────────────────────────────
$inbox = __DIR__ . '/cache/aprs/inbox.json';
if (is_file($inbox)) {
    $list = json_decode((string)@file_get_contents($inbox), true);
    if (is_array($list)) {
        $ts = [];
        foreach (array_slice($list, 0, 100) as $m) if (isset($m['ts'])) $ts[] = (int)$m['ts'];
        $out['aprs'] = ['ts' => $ts];
    }
}

echo json_encode($out);
