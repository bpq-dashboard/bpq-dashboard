<?php
/**
 * scripts/aprs-mail-waiting.php - personal mail waiting for pickup, per call, as JSON
 * (v1.6.1-p67, for the APRS "mail waiting" notices in bpq-aprs-daemon.py).
 *
 * Reads what Admin > Stalled Mail reads (bpq_messages, BPQ's status letters as last
 * listed by the message-text job, every 5 minutes): personal (P) messages BPQ still
 * shows N (unread) that are addressed to someone on this BBS. Prints
 *   {"ok":true,"calls":{"N0CALL":[{"n":"5122","from":"NA1N","age":0}, ...]}}
 * Command line only.
 */
if (php_sapi_name() !== 'cli') { http_response_code(403); exit; }
$webRoot = dirname(__DIR__);
require_once $webRoot . '/includes/station-config.php';
require_once $webRoot . '/tprfn-db.php';
require_once $webRoot . '/includes/stalled-mail.php';
try {
    $rep = stalled_mail_report(tprfn_db(), 0, 90);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]); exit;
}
if (empty($rep['ok'])) { echo json_encode(['ok' => false, 'error' => (string)($rep['error'] ?? '')]); exit; }
$calls = [];
foreach ($rep['rows'] as $r) {
    if (($r['type'] ?? '') !== 'P') continue;
    if (!in_array($r['kind'] ?? '', ['pickup', 'unknown'], true)) continue;
    if (($r['kind'] ?? '') === 'unknown' && ($r['at'] ?? '') !== '') continue;
    $to = strtoupper((string)$r['to']);
    if (!preg_match('/^[A-Z0-9]{3,7}(-\d{1,2})?$/', $to)) continue;
    $calls[$to][] = ['n' => (string)$r['number'], 'from' => (string)$r['from'], 'age' => (int)$r['age']];
}
echo json_encode(['ok' => true, 'calls' => $calls]);
