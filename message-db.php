<?php
/**
 * message-db.php — DB-backed storage layer for BBS messages, folders,
 * address book, and rules/unread settings.
 * Version: 2.0.0
 *
 * Replaces the old JSON-file storage in message-storage.php (v1.3.0) with
 * real tables in the existing `tprfn` MariaDB database. Schema:
 * see sql/2026-07-messages-schema.sql.
 *
 * Reuses the shared PDO connection + helpers from tprfn-db.php
 * (tprfn_db(), tprfn_query(), tprfn_query_one(), tprfn_execute()) —
 * the same DB helper network-api.php already uses for the
 * sessions/stations tables. This file does NOT open its own connection.
 */

require_once __DIR__ . '/tprfn-db.php';

// ===========================================================================
// Small shared helpers (kept local so this file has no other dependency
// beyond the DB helper above and PHP core).
// ===========================================================================

function msgdb_sanitize_folder_name($name) {
    $name = preg_replace('/[^a-zA-Z0-9 _-]/', '', (string)$name);
    return substr(trim($name), 0, 50);
}

function msgdb_sanitize($value) {
    if (!is_string($value)) return '';
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);
    $value = preg_replace('/\s+/', ' ', $value);
    return substr(trim($value), 0, 500);
}

function msgdb_validate_address($addr) {
    $addr = trim((string)$addr);
    // BBS-style address: WORD@WORD (callsign@bbs, or a bulletin distro
    // like WX@ALLUS). Keep this permissive — BPQ's own address rules vary
    // by network — just guard against empty/garbage input.
    return (bool)preg_match('/^[A-Z0-9][A-Z0-9\-\.]{0,29}@[A-Z0-9][A-Z0-9\-\.]{0,29}$/i', $addr);
}

function msgdb_gen_client_id() {
    return uniqid('msg_', true);
}

/** Normalize any parseable date string (ISO-8601 with 'T'/'Z'/offset,
 *  or anything strtotime() understands) into MySQL's DATETIME format
 *  'Y-m-d H:i:s'. MySQL rejects strings like '2026-01-19T10:56:12+00:00'
 *  or '2026-05-15T18:13:42.672Z' outright — this is what
 *  msgdb_save_message()/msgdb_save_messages() run every savedAt value
 *  through before it ever reaches a query. Falls back to "now" if the
 *  input can't be parsed at all, rather than failing the whole insert. */
function msgdb_to_mysql_datetime($value) {
    if (empty($value)) return date('Y-m-d H:i:s');
    $ts = strtotime($value);
    if ($ts === false) return date('Y-m-d H:i:s');
    return date('Y-m-d H:i:s', $ts);
}

/** Build a stable dedupe key when bbs_number is missing/non-unique (e.g.
 *  some bulletins reuse "0" or blank numbers across many messages). */
function msgdb_fallback_number($m) {
    return 'h_' . substr(sha1(($m['from'] ?? '') . '|' . ($m['to'] ?? '') . '|' .
        ($m['subject'] ?? '') . '|' . ($m['date'] ?? '') . '|' .
        substr((string)($m['body'] ?? ''), 0, 200)), 0, 16);
}

// ===========================================================================
// Folders
// ===========================================================================

function msgdb_get_folders() {
    $pdo = tprfn_db();
    $rows = tprfn_query($pdo, 'SELECT name FROM bpq_msg_folders ORDER BY is_system DESC, name ASC');
    return array_map(fn($r) => $r['name'], $rows);
}

function msgdb_create_folder($name) {
    $name = msgdb_sanitize_folder_name($name);
    if ($name === '') apiError('Invalid folder name');

    $pdo = tprfn_db();
    $existing = tprfn_query_one($pdo, 'SELECT id FROM bpq_msg_folders WHERE name = ?', [$name]);
    if ($existing) apiError('Folder already exists');

    $count = tprfn_query_one($pdo, 'SELECT COUNT(*) AS c FROM bpq_msg_folders');
    if (($count['c'] ?? 0) >= 200) apiError('Maximum folder limit reached (200)');

    tprfn_execute($pdo, 'INSERT INTO bpq_msg_folders (name, is_system) VALUES (?, 0)', [$name]);
    dashboardLog('info', 'Folder created', ['name' => $name]);

    return ['success' => true, 'message' => 'Folder created', 'folders' => msgdb_get_folders()];
}

function msgdb_delete_folder($name) {
    $name = msgdb_sanitize_folder_name($name);
    $protected = ['Inbox', 'Saved', 'Bulletins'];
    if (in_array($name, $protected)) apiError('Cannot delete default folders');

    $pdo = tprfn_db();
    $row = tprfn_query_one($pdo, 'SELECT id FROM bpq_msg_folders WHERE name = ? AND is_system = 0', [$name]);
    if (!$row) apiError('Folder not found');

    // Messages in this folder fall back to archive-only (folder_id NULL)
    // via ON DELETE SET NULL rather than being destroyed — nothing the
    // user has saved is silently deleted just because a folder went away.
    tprfn_execute($pdo, 'DELETE FROM bpq_msg_folders WHERE id = ?', [$row['id']]);
    dashboardLog('info', 'Folder deleted', ['name' => $name]);

    return ['success' => true, 'message' => 'Folder deleted', 'folders' => msgdb_get_folders()];
}

function msgdb_folder_id($name, $createIfMissing = true) {
    $pdo = tprfn_db();
    $row = tprfn_query_one($pdo, 'SELECT id FROM bpq_msg_folders WHERE name = ?', [$name]);
    if ($row) return (int)$row['id'];
    if (!$createIfMissing) return null;
    tprfn_execute($pdo, 'INSERT IGNORE INTO bpq_msg_folders (name, is_system) VALUES (?, 0)', [$name]);
    $row = tprfn_query_one($pdo, 'SELECT id FROM bpq_msg_folders WHERE name = ?', [$name]);
    return $row ? (int)$row['id'] : null;
}

// ─── "Keep after BBS kill" folders (2026-09-26) ─────────────────
//
// Per-folder opt-in: a folder with keep_on_kill = 1 keeps its database
// copy of a message when that message is killed on the live BBS,
// instead of the usual is_archived = 0 soft-delete. Lets the operator
// keep e.g. every "Bulletins - TODAY" bulletin while "Bulletins - WX"
// still disappears on Kill as before.
//
// Needs sql/2026-09-26-message-keep-and-bodies.sql. Until that's applied,
// everything below degrades to the old behaviour (no folder is ever
// "keep", kills soft-delete as before) rather than throwing — so
// deploying the PHP/HTML before the SQL can't break the Messages page.
function msgdb_keep_schema_ready() {
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        $pdo = tprfn_db();
        $a = tprfn_query($pdo, "SHOW COLUMNS FROM bpq_msg_folders LIKE 'keep_on_kill'");
        $b = tprfn_query($pdo, "SHOW COLUMNS FROM bpq_messages LIKE 'killed_on_bbs_at'");
        $ready = (count($a) > 0 && count($b) > 0);
    } catch (Throwable $e) {
        $ready = false;
    }
    return $ready;
}

function msgdb_get_keep_folders() {
    if (!msgdb_keep_schema_ready()) return [];
    $pdo = tprfn_db();
    $rows = tprfn_query($pdo, "SELECT name FROM bpq_msg_folders
                                WHERE keep_on_kill = 1 AND LOWER(name) <> 'trash'
                                ORDER BY name ASC");
    return array_map(fn($r) => $r['name'], $rows);
}

function msgdb_set_folder_keep($name, $keep) {
    if (!isFeatureEnabled('bbs_write')) apiError('Write operations disabled', 403);
    if (!msgdb_keep_schema_ready()) {
        apiError('Database not migrated yet — run sql/2026-09-26-message-keep-and-bodies.sql', 409);
    }
    $name = msgdb_sanitize_folder_name($name);
    if ($name === '') apiError('Invalid folder name');
    // Trash means "delete this" — pinning it as "keep" would be a
    // contradiction, and msgdb_purge_expired_bulletins() sweeps it anyway.
    if (strtolower($name) === 'trash') apiError('Trash cannot be set to keep messages');

    $folderId = msgdb_folder_id($name, true);
    if (!$folderId) apiError('Folder not found');
    $pdo = tprfn_db();
    tprfn_execute($pdo, 'UPDATE bpq_msg_folders SET keep_on_kill = ? WHERE id = ?', [$keep ? 1 : 0, $folderId]);
    dashboardLog('info', 'Folder keep-on-kill changed', ['name' => $name, 'keep' => (bool)$keep]);
    return ['success' => true, 'name' => $name, 'keep' => (bool)$keep, 'keepFolders' => msgdb_get_keep_folders()];
}

// ===========================================================================
// Messages
// ===========================================================================

function msgdb_row_to_message($r) {
    return [
        'id'           => $r['client_id'] ?: ('db_' . $r['id']),
        'dbId'         => (int)$r['id'],
        'number'       => $r['bbs_number'],
        'date'         => $r['msg_date'],
        'type'         => $r['msg_type'],
        'size'         => (int)$r['size_bytes'],
        'from'         => $r['from_call'],
        'to'           => $r['to_call'],
        'subject'      => $r['subject'],
        'body'         => $r['body'],
        'folder'       => $r['folder_name'] ?? null,
        'savedAt'      => $r['saved_at'],
        '_read'        => (bool)$r['is_read'],
        '_ruleMatched' => $r['rule_matched'],
        '_archivedAt'  => $r['first_seen_at'],
        // Killed on the BBS but kept because its folder is keep_on_kill.
        // Absent column (pre-migration) reads as false.
        '_goneFromBbs' => !empty($r['killed_on_bbs_at'] ?? null),
    ];
}

/**
 * Get messages, optionally filtered to one folder. Mirrors old getMessages()
 * contract — only returns FILED messages (folder_id NOT NULL) by default,
 * same as the old "Saved" messages.json did. Use msgdb_get_archive() for the
 * full auto-archived history regardless of filing status.
 */
function msgdb_get_messages($folder = null) {
    $pdo = tprfn_db();
    $sql = "SELECT m.*, f.name AS folder_name FROM bpq_messages m
            JOIN bpq_msg_folders f ON f.id = m.folder_id
            WHERE m.is_archived = 1";
    $params = [];
    if ($folder !== null) {
        $sql .= ' AND f.name = ?';
        $params[] = msgdb_sanitize_folder_name($folder);
    }
    $sql .= ' ORDER BY m.saved_at DESC, m.id DESC';
    $rows = tprfn_query($pdo, $sql, $params);
    $messages = array_map('msgdb_row_to_message', $rows);

    return ['success' => true, 'messages' => $messages, 'count' => count($messages)];
}

/**
 * Save/file a message into a folder (user action: "Save to folder").
 * Upserts on (bbs_number, msg_type, from_call) so re-saving an
 * already-archived message just files it, rather than duplicating it.
 */
function msgdb_save_message($message, $folder = 'Saved') {
    if (!isFeatureEnabled('bbs_write')) apiError('Write operations disabled', 403);

    $folder = msgdb_sanitize_folder_name($folder) ?: 'Saved';
    if (!is_array($message) || empty($message)) apiError('Invalid message data');

    $folderId = msgdb_folder_id($folder, true);

    $bbsNumber = $message['number'] ?? null;
    $type      = substr($message['type'] ?? 'P', 0, 1);
    $from      = msgdb_sanitize($message['from'] ?? 'Unknown') ?: 'Unknown';
    $dedupeKey = $bbsNumber ?: msgdb_fallback_number($message);

    $pdo = tprfn_db();
    $existing = tprfn_query_one($pdo,
        'SELECT id, client_id FROM bpq_messages WHERE bbs_number = ? AND msg_type = ? AND from_call = ?',
        [$dedupeKey, $type, $from]
    );

    $clientId = $message['id'] ?? ($existing['client_id'] ?? msgdb_gen_client_id());
    $ruleMatched = $message['_ruleMatched'] ?? null;
    $isRead = !empty($message['_read']) ? 1 : 0;
    $savedAt = msgdb_to_mysql_datetime($message['savedAt'] ?? null);

    if ($existing) {
        // v1.5.96: is_read only goes UP here. Filing (rules, retries,
        // folder moves) sent this browser's idea of read, and a browser
        // that hadn't seen the read reset it to unread for everyone.
        // Only markUnread clears it.
        // body: only overwrite when the caller actually has one. Filing a
        // message whose body isn't loaded in that browser (e.g. rule-based
        // auto-filing, which runs before bodies are fetched) used to blank
        // a body already saved by msgdb_save_bodies(). (2026-09-26)
        tprfn_execute($pdo, "UPDATE bpq_messages SET
                client_id = ?, msg_date = ?, size_bytes = ?, to_call = ?,
                subject = ?, body = COALESCE(NULLIF(?, ''), body), folder_id = ?, rule_matched = ?,
                is_read = GREATEST(is_read, ?), saved_at = ?
            WHERE id = ?", [
            $clientId,
            $message['date'] ?? date('d-M'),
            (int)($message['size'] ?? 0),
            msgdb_sanitize($message['to'] ?? ''),
            msgdb_sanitize($message['subject'] ?? 'No Subject'),
            $message['body'] ?? '',
            $folderId,
            $ruleMatched,
            $isRead,
            $savedAt,
            $existing['id'],
        ]);
        return ['success' => true, 'message' => 'Message updated', 'id' => $clientId];
    }

    tprfn_execute($pdo, "INSERT INTO bpq_messages
            (client_id, bbs_number, msg_type, msg_date, size_bytes, from_call,
             to_call, subject, body, folder_id, rule_matched, is_read, saved_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", [
        $clientId,
        $dedupeKey,
        $type,
        $message['date'] ?? date('d-M'),
        (int)($message['size'] ?? 0),
        $from,
        msgdb_sanitize($message['to'] ?? ''),
        msgdb_sanitize($message['subject'] ?? 'No Subject'),
        $message['body'] ?? '',
        $folderId,
        $ruleMatched,
        $isRead,
        $savedAt,
    ]);

    dashboardLog('info', 'Message saved', ['id' => $clientId, 'folder' => $folder]);
    return ['success' => true, 'message' => 'Message saved', 'id' => $clientId];
}

function msgdb_save_messages($messages, $folder = 'Saved') {
    if (!isFeatureEnabled('bbs_write')) apiError('Write operations disabled', 403);
    if (!is_array($messages)) apiError('Invalid messages data');

    $saved = 0;
    $errors = [];
    foreach ($messages as $msg) {
        try {
            msgdb_save_message($msg, $folder);
            $saved++;
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
    return ['success' => true, 'saved' => $saved, 'errors' => $errors];
}

/**
 * File many messages in ONE request (2026-10-04, action=fileMessages).
 * $items = [ { message: {...}, folder: "Bulletins - WX" }, ... ], up to
 * 200 per call. Same per-message logic as msgdb_save_message(); replaces
 * the page's one-POST-per-message filing, which tripped nginx's rate
 * limit. Returns one result per item, in order, so the page knows which
 * filings the server actually confirmed:
 *   results[i] = { ok: true, id } | { ok: false, error }
 * A duplicate-key error (the archive request inserted the same row a
 * moment earlier) is retried once, which then takes the update path.
 */
function msgdb_file_messages($items) {
    if (!isFeatureEnabled('bbs_write')) apiError('Write operations disabled', 403);
    if (!is_array($items)) apiError('Invalid items');
    $items = array_slice(array_values($items), 0, 200);

    $results = [];
    $filed = 0;
    foreach ($items as $it) {
        $msg    = is_array($it) ? ($it['message'] ?? null) : null;
        $folder = is_array($it) ? (string)($it['folder'] ?? '') : '';
        // Checked here because msgdb_save_message() would apiError() —
        // and die() — on these, which would abort the whole batch.
        if (!is_array($msg) || empty($msg) || msgdb_sanitize_folder_name($folder) === '') {
            $results[] = ['ok' => false, 'error' => 'Invalid item'];
            continue;
        }
        for ($attempt = 0; ; $attempt++) {
            try {
                $r = msgdb_save_message($msg, $folder);
                $results[] = ['ok' => true, 'id' => $r['id'] ?? null];
                $filed++;
                break;
            } catch (PDOException $e) {
                if ($attempt === 0 && $e->getCode() === '23000') continue;   // duplicate key: retry as update
                $results[] = ['ok' => false, 'error' => 'Database error'];
                dashboardLog('warning', 'fileMessages item failed', ['error' => $e->getMessage()]);
                break;
            }
        }
    }
    return ['success' => true, 'filed' => $filed, 'received' => count($items), 'results' => $results];
}

/**
 * Auto-archive raw messages fetched straight from BPQ (Personal/NTS/
 * Bulletin), independent of user filing. This is what makes "all messages"
 * durable — every message getMail() ever pulls down gets INSERT-IGNORE'd
 * here immediately, so the archive outlives BPQ's own mailbox retention.
 * Never overwrites a message the user has already filed/edited.
 */
/**
 * v1.6.1-p14: tombstones. The daily bulletin purge (14 days by first seen)
 * deletes rows while the BBS still lists the bulletins (BPQ keeps them
 * about a month), so the next full LB archived them again as NEW and the
 * mail store got them again: old bulletins came back every evening. A
 * purged message leaves a small tombstone (number, type, from, subject,
 * BID) for 180 days: the archive skips a listed message that matches one,
 * and a message whose text shows a tombstoned BID (an old bulletin
 * forwarded to the BBS again once BPQ forgot its BID) is dropped too.
 */
function msgdb_tombstones_ready($pdo) {
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS bpq_msg_tombstones (
            id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            bbs_number  VARCHAR(20)  NOT NULL,
            msg_type    CHAR(1)      NOT NULL DEFAULT 'B',
            from_call   VARCHAR(64)  NOT NULL DEFAULT '',
            to_call     VARCHAR(64)  NOT NULL DEFAULT '',
            subject     VARCHAR(500) NOT NULL DEFAULT '',
            bid         VARCHAR(40)  NULL,
            purged_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_key (bbs_number, msg_type, from_call),
            KEY idx_bid (bid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $ok = true;
    } catch (Throwable $e) {
        $ok = false;
    }
    return $ok;
}

/** Record tombstones for the rows a purge is about to delete ($where uses aliases m and f). */
function msgdb_tombstone_purge($pdo, $where) {
    if (!msgdb_tombstones_ready($pdo)) return 0;
    try {
        $n = $pdo->exec("INSERT IGNORE INTO bpq_msg_tombstones (bbs_number, msg_type, from_call, to_call, subject, bid)
            SELECT m.bbs_number, m.msg_type, m.from_call, LEFT(m.to_call, 64), LEFT(m.subject, 500),
                   NULLIF(UPPER(LEFT(TRIM(SUBSTRING(REGEXP_SUBSTR(m.body, '(?i)bid:[ ]*[A-Za-z0-9_.$-]+'), 5)), 40)), '')
              FROM bpq_messages m LEFT JOIN bpq_msg_folders f ON f.id = m.folder_id
             WHERE m.bbs_number IS NOT NULL AND ($where)");
        $pdo->exec("DELETE FROM bpq_msg_tombstones WHERE purged_at < NOW() - INTERVAL 180 DAY");
        return (int)$n;
    } catch (Throwable $e) {
        if (function_exists('dashboardLog')) dashboardLog('warning', 'Tombstones before purge failed', ['error' => $e->getMessage()]);
        return 0;
    }
}

/** The BID (BPQ's message ID) from a message's text ("Bid: 1234_N0CALL"), or ''. */
function msgdb_bid_from_text($text) {
    foreach (array_slice(preg_split('/\r?\n|\r/', (string)$text), 0, 25) as $line) {
        if (preg_match('/^[\s>|]*bid:\s*([A-Za-z0-9_.\-$]+)/i', $line, $m)) return $m[1];
    }
    return '';
}

/**
 * v1.6.1-p13: a message whose text has just been saved is checked against
 * the archive by its BID. BPQ keeps a message's BID when it renumbers and
 * refuses a second message with the same BID, so the same BID, sender,
 * recipient, type and subject on an older row is the same message under a
 * new number (a renumbering of any kind, or a bulletin forwarded twice).
 * The new row is folded into the original: the original takes the new
 * number and keeps its read / filed / deleted state and its mail-store copy
 * (nothing is delivered again); a kill queued for it is queued again under
 * the new number. Returns the original's id, or 0 when nothing matched.
 */
function msgdb_merge_same_bid($pdo, $newId, $text = null) {
    try {
        $st = $pdo->prepare("SELECT id, bbs_number, msg_type, from_call, to_call, subject, body FROM bpq_messages WHERE id = ?");
        $st->execute([(int)$newId]);
        $n = $st->fetch(PDO::FETCH_ASSOC);
        if (!$n) return 0;
        $bid = msgdb_bid_from_text($text ?? $n['body']);
        if (strlen($bid) < 3) return 0;
        $like = '%' . addcslashes($bid, '%_\\') . '%';
        $st = $pdo->prepare("SELECT id, bbs_number, body FROM bpq_messages
            WHERE id <> ? AND msg_type = ? AND from_call = ? AND to_call = ? AND subject = ?
              AND body LIKE ? ORDER BY id LIMIT 5");
        $st->execute([$n['id'], $n['msg_type'], $n['from_call'], $n['to_call'], $n['subject'], $like]);
        $o = null;
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $c) {
            if (strcasecmp(msgdb_bid_from_text($c['body']), $bid) === 0) { $o = $c; break; }
        }
        if (!$o) {
            // v1.6.1-p14: purged here before (tombstone with this BID): an old
            // message the BBS took in again. Drop it, with a tombstone for its
            // new number so the listing doesn't archive it again.
            if (!msgdb_tombstones_ready($pdo)) return 0;
            $st = $pdo->prepare("SELECT id FROM bpq_msg_tombstones WHERE bid = ? AND msg_type = ? AND from_call = ? AND subject = ? LIMIT 1");
            $st->execute([strtoupper($bid), $n['msg_type'], $n['from_call'], $n['subject']]);
            $tid = (int)$st->fetchColumn();
            if (!$tid) return 0;
            $pdo->beginTransaction();
            try {
                foreach (['bpq_mail_sync', 'bpq_bbs_kills'] as $t) {
                    try { $pdo->prepare("DELETE FROM $t WHERE message_id = ?")->execute([$n['id']]); } catch (Throwable $e) { /* table not there */ }
                }
                $pdo->prepare("DELETE FROM bpq_messages WHERE id = ?")->execute([$n['id']]);
                // a tombstone for the new number too (the old one may still be listed)
                $pdo->prepare("INSERT IGNORE INTO bpq_msg_tombstones (bbs_number, msg_type, from_call, to_call, subject, bid)
                               VALUES (?, ?, ?, LEFT(?, 64), LEFT(?, 500), ?)")
                    ->execute([$n['bbs_number'], $n['msg_type'], $n['from_call'], $n['to_call'], $n['subject'], strtoupper($bid)]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            return -$tid;
        }
        $has = function ($t) use ($pdo) {
            return (bool)$pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = " . $pdo->quote($t))->fetchColumn();
        };
        $pdo->beginTransaction();
        try {
            if ($has('bpq_mail_sync')) $pdo->prepare("DELETE FROM bpq_mail_sync WHERE message_id = ?")->execute([$n['id']]);
            $kills = $has('bpq_bbs_kills');
            if ($kills) $pdo->prepare("DELETE FROM bpq_bbs_kills WHERE message_id = ?")->execute([$n['id']]);
            $pdo->prepare("DELETE FROM bpq_messages WHERE id = ?")->execute([$n['id']]);
            $pdo->prepare("UPDATE bpq_messages SET bbs_number = ? WHERE id = ?")->execute([$n['bbs_number'], $o['id']]);
            if ($kills) {
                // Deleted before (a kill was queued): kill it under its new number
                $pdo->prepare("UPDATE bpq_bbs_kills SET bbs_number = ?, done_at = NULL, result = NULL, tries = 0
                               WHERE message_id = ?")->execute([$n['bbs_number'], $o['id']]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return (int)$o['id'];
    } catch (Throwable $e) {
        if (function_exists('dashboardLog')) dashboardLog('warning', 'BID check failed', ['id' => $newId, 'error' => $e->getMessage()]);
        return 0;
    }
}

function msgdb_archive_messages($messages, $listMax = 0) {
    if (!is_array($messages) || empty($messages)) {
        return ['success' => true, 'archived' => 0];
    }
    $pdo = tprfn_db();
    $archived = 0;
    $renumbered = 0;
    $bulletinKeys = [];   // (dedupeKey, from) of every bulletin in this batch

    // v1.6.1-p7: BPQ's BBS can renumber its messages (housekeeping, when the
    // numbers get high): same message, new, lower number. Known only by
    // number, every one was archived again as new and the mail store got a
    // second copy (deleted mail came back). Newest first, so each message
    // takes the highest-numbered identical original still above every
    // number in this listing (originals renumbered away; one moved here is
    // then inside the range and can't be taken twice).
    $maxNum = (int)$listMax;      // the whole listing's highest number, when the caller sends it in chunks
    foreach ($messages as $m) {
        if (is_array($m) && ctype_digit((string)($m['number'] ?? ''))) $maxNum = max($maxNum, (int)$m['number']);
    }
    usort($messages, fn($a, $b) => (int)(is_array($b) ? ($b['number'] ?? 0) : 0) <=> (int)(is_array($a) ? ($a['number'] ?? 0) : 0));
    $exists = $pdo->prepare("SELECT id FROM bpq_messages WHERE bbs_number = ? AND msg_type = ? AND from_call = ? LIMIT 1");
    $orig = $pdo->prepare("SELECT id, bbs_number FROM bpq_messages
        WHERE msg_type = ? AND from_call = ? AND to_call = ? AND subject = ? AND msg_date = ? AND size_bytes = ?
          AND bbs_number REGEXP '^[0-9]+$' AND CAST(bbs_number AS UNSIGNED) > ?
          AND first_seen_at > NOW() - INTERVAL 200 DAY
        ORDER BY CAST(bbs_number AS UNSIGNED) DESC LIMIT 1");

    $skippedPurged = 0;
    $tomb = msgdb_tombstones_ready($pdo)
        ? $pdo->prepare("SELECT 1 FROM bpq_msg_tombstones WHERE bbs_number = ? AND msg_type = ? AND from_call = ? AND subject = ? LIMIT 1")
        : null;
    foreach ($messages as $m) {
        if (!is_array($m)) continue;
        $type      = substr($m['type'] ?? 'P', 0, 1);
        $from      = msgdb_sanitize($m['from'] ?? 'Unknown') ?: 'Unknown';
        $dedupeKey = $m['number'] ?? msgdb_fallback_number($m);

        if ($maxNum && ctype_digit((string)($m['number'] ?? ''))) {
            try {
                $exists->execute([$dedupeKey, $type, $from]);
                if (!$exists->fetchColumn()) {
                    $orig->execute([$type, $from, msgdb_sanitize($m['to'] ?? ''), msgdb_sanitize($m['subject'] ?? 'No Subject'),
                                    $m['date'] ?? date('d-M'), (int)($m['size'] ?? 0), $maxNum]);
                    $o = $orig->fetch(PDO::FETCH_ASSOC);
                    if ($o) {
                        // the same message under its new number: keep its row
                        // (folder, read mark, text, mail-store copy)
                        tprfn_execute($pdo, 'UPDATE bpq_messages SET bbs_number = ? WHERE id = ?', [$dedupeKey, $o['id']]);
                        try {     // a kill queued or lost under the old number goes to the new one
                            tprfn_execute($pdo, "UPDATE bpq_bbs_kills SET bbs_number = ?, done_at = NULL, result = NULL, tries = 0
                                WHERE message_id = ? AND (done_at IS NULL OR result IN ('gone', 'other'))", [$dedupeKey, $o['id']]);
                        } catch (Throwable $e) { /* no kill table before v1.5.70 */ }
                        $renumbered++;
                        if ($type === 'B') $bulletinKeys[] = [$dedupeKey, $from];
                        continue;
                    }
                }
            } catch (Throwable $e) {
                if (function_exists('dashboardLog')) dashboardLog('warning', 'Renumber check failed', ['error' => $e->getMessage()]);
            }
        }

        // v1.6.1-p14: purged here already (the BBS still lists it): not new
        if ($tomb) {
            try {
                $tomb->execute([$dedupeKey, $type, $from, msgdb_sanitize($m['subject'] ?? 'No Subject')]);
                if ($tomb->fetchColumn()) { $skippedPurged++; continue; }
            } catch (Throwable $e) { $tomb = null; }
        }

        // INSERT IGNORE: if this (bbs_number, msg_type, from_call) already
        // exists — whether archive-only or already filed by the user —
        // leave it completely alone. Archiving must never clobber a saved
        // message's folder/read-state/edits.
        $stmt = $pdo->prepare("INSERT IGNORE INTO bpq_messages
                (client_id, bbs_number, msg_type, msg_date, size_bytes,
                 from_call, to_call, subject, body, folder_id, is_read)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, 0)");
        $ok = $stmt->execute([
            $m['id'] ?? msgdb_gen_client_id(),
            $dedupeKey,
            $type,
            $m['date'] ?? date('d-M'),
            (int)($m['size'] ?? 0),
            $from,
            msgdb_sanitize($m['to'] ?? ''),
            msgdb_sanitize($m['subject'] ?? 'No Subject'),
            $m['body'] ?? '',
        ]);
        if ($ok && $stmt->rowCount() > 0) $archived++;
        if ($type === 'B') $bulletinKeys[] = [$dedupeKey, $from];
    }

    // 2026-10-04: file bulletins into their "Bulletins - GROUP" folder
    // here, server-side, in the same request that archives them. Filing
    // used to depend only on the page's separate per-message saveMessage
    // POSTs, which nginx's rate limit (tprfn_api, 5 r/s, burst 40) refused
    // with 503 whenever a Get Mail had a few hundred bulletins to file;
    // the page never retried, so the rows stayed unfiled and the 14-day
    // purge deleted them even in 📌 pinned groups.
    // Only touches unfiled, still-archived rows, and only files into a
    // group folder that already exists, so it never overrides a user's
    // own filing or a rule's choice, and never creates folders. Any
    // failure here is logged and ignored: archiving must not fail.
    $filed = 0;
    if (!empty($bulletinKeys)) {
        try {
            $file = $pdo->prepare("UPDATE bpq_messages m
                JOIN bpq_msg_folders f ON f.name = CONCAT('Bulletins - ', UPPER(TRIM(m.to_call)))
                SET m.folder_id = f.id,
                    m.rule_matched = COALESCE(m.rule_matched, CONCAT('Bulletin group ', UPPER(TRIM(m.to_call))))
                WHERE m.msg_type = 'B' AND m.folder_id IS NULL AND m.is_archived = 1
                  AND m.bbs_number = ? AND m.from_call = ?");
            foreach ($bulletinKeys as $k) {
                $file->execute($k);
                $filed += $file->rowCount();
            }
        } catch (Throwable $e) {
            dashboardLog('warning', 'Bulletin auto-filing failed', ['error' => $e->getMessage()]);
        }
    }

    if ($renumbered && function_exists('dashboardLog')) dashboardLog('info', 'BBS renumbered messages: moved to their new numbers', ['count' => $renumbered]);
    return ['success' => true, 'archived' => $archived, 'renumbered' => $renumbered, 'filed' => $filed,
            'skipped_purged' => $skippedPurged, 'received' => count($messages)];
}

/**
 * Persist message BODIES into bpq_messages (2026-09-26).
 *
 * Get Mail's listing only returns header lines, so archiveMessages
 * creates every row with an empty body; the body arrives later (preview
 * click or eager prefetch) and until now only ever went to that one
 * browser's localStorage. This fills it in server-side.
 *
 * Rows are matched on the same dedup key msgdb_archive_messages() used
 * to create them — (number-or-fallback, type, from) — and a body is only
 * written where the stored one is empty, so this is idempotent and can
 * never clobber anything.
 *
 * $insertMissing = true (live body fetches): if the row doesn't exist yet
 * (e.g. the archiveMessages POST failed), create it, body included.
 * $insertMissing = false (one-time localStorage backfill): update only —
 * never resurrect a row the bulletin retention purge already removed.
 */
function msgdb_save_bodies($messages, $insertMissing = true) {
    if (!is_array($messages) || empty($messages)) {
        return ['success' => true, 'saved' => 0, 'received' => 0];
    }
    $messages = array_slice($messages, 0, 200);   // hard cap per request
    $pdo = tprfn_db();
    $saved = 0;

    $upd = $pdo->prepare("UPDATE bpq_messages SET body = ?
        WHERE bbs_number = ? AND msg_type = ? AND from_call = ?
          AND (body IS NULL OR body = '')");

    foreach ($messages as $m) {
        if (!is_array($m)) continue;
        $body = (string)($m['body'] ?? '');
        if (trim($body) === '') continue;
        // 2026-10-12: BPQ's "Message N not found" reply is not message text
        // (the page used to save it as the body; 1722, 2199, … on K1AJD).
        if (preg_match('/^\s*Message\s+\d+\s+not found/i', $body)) continue;
        if (strlen($body) > 1048576) $body = substr($body, 0, 1048576);   // 1 MB sanity cap
        $m['body'] = $body;

        if ($insertMissing) {
            // INSERT IGNORE carries the body in, if the row is new.
            $r = msgdb_archive_messages([$m]);
            if (($r['archived'] ?? 0) > 0) { $saved++; continue; }
        }
        $type      = substr($m['type'] ?? 'P', 0, 1);
        $from      = msgdb_sanitize($m['from'] ?? 'Unknown') ?: 'Unknown';
        $dedupeKey = $m['number'] ?? msgdb_fallback_number($m);
        $upd->execute([$body, $dedupeKey, $type, $from]);
        if ($upd->rowCount() > 0) $saved++;
    }
    return ['success' => true, 'saved' => $saved, 'received' => count($messages)];
}

/**
 * Browse the full archive (filed or not), newest first, optionally
 * filtered by type (P/T/B), a search term, and paginated. This is the
 * new capability that lets Personal/NTS/Bulletins show history beyond
 * whatever BPQ's own mailbox currently still holds.
 */
function msgdb_get_archive($type = null, $q = null, $limit = 200, $offset = 0) {
    $pdo = tprfn_db();
    $sql = "SELECT m.*, f.name AS folder_name FROM bpq_messages m
            LEFT JOIN bpq_msg_folders f ON f.id = m.folder_id
            WHERE m.is_archived = 1";
    $params = [];

    if ($type !== null && $type !== '') {
        $sql .= ' AND m.msg_type = ?';
        $params[] = substr($type, 0, 1);
    }
    if ($q !== null && $q !== '') {
        $sql .= ' AND (m.subject LIKE ? OR m.from_call LIKE ? OR m.to_call LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like);
    }
    $limit  = max(1, min(1000, (int)$limit));
    $offset = max(0, (int)$offset);
    $sql .= " ORDER BY m.first_seen_at DESC, m.id DESC LIMIT $limit OFFSET $offset";

    $rows = tprfn_query($pdo, $sql, $params);
    return ['success' => true, 'messages' => array_map('msgdb_row_to_message', $rows), 'count' => count($rows)];
}

function msgdb_delete_message($id) {
    if (!isFeatureEnabled('bbs_write')) apiError('Write operations disabled', 403);
    $pdo = tprfn_db();
    $affected = tprfn_execute($pdo, 'DELETE FROM bpq_messages WHERE client_id = ?', [$id]);
    if ($affected === 0) apiError('Message not found');
    dashboardLog('info', 'Saved message deleted', ['id' => $id]);
    return ['success' => true, 'message' => 'Message deleted'];
}

// Soft-deletes a message from the archive by clearing is_archived (a
// column that's existed in the schema since day one for exactly this,
// but was never wired up — always 1 until now). Used when the user
// Kills a message on the live BBS: without this, the row stays fully
// "archived" in the database with nothing recording that it was
// killed, so a page reload (loadInboxesFromDatabase()) or another
// browser would pull it right back in from the archive. Matched by
// bbs_number (+ type) rather than client_id, since a killed message
// may never have been loaded into this browser's session at all —
// e.g. killed via the live BBS listing before ever being archived
// under a client_id this browser assigned.
function msgdb_kill_message($number, $type = null) {
    if (!isFeatureEnabled('bbs_write')) apiError('Write operations disabled', 403);
    if ($number === null || $number === '') apiError('Message number required');
    $pdo = tprfn_db();

    $typeSql = '';
    $params  = [$number];
    if ($type !== null && $type !== '') {
        $typeSql  = ' AND m.msg_type = ?';
        $params[] = substr($type, 0, 1);
    }

    // Keep-on-kill folders (2026-09-26): rows filed in a folder the user
    // pinned 📌 stay archived — just stamped killed_on_bbs_at — instead
    // of being soft-deleted. Everything else is soft-deleted as before.
    $kept = 0;
    if (msgdb_keep_schema_ready()) {
        $keepWhere = "m.bbs_number = ?$typeSql AND m.is_archived = 1
                      AND f.keep_on_kill = 1 AND LOWER(f.name) <> 'trash'";
        $row = tprfn_query_one($pdo,
            "SELECT COUNT(*) AS c FROM bpq_messages m
             JOIN bpq_msg_folders f ON f.id = m.folder_id
             WHERE $keepWhere", $params);
        $kept = (int)($row['c'] ?? 0);
        if ($kept > 0) {
            tprfn_execute($pdo,
                "UPDATE bpq_messages m JOIN bpq_msg_folders f ON f.id = m.folder_id
                 SET m.killed_on_bbs_at = COALESCE(m.killed_on_bbs_at, NOW())
                 WHERE $keepWhere", $params);
        }
        $affected = tprfn_execute($pdo,
            "UPDATE bpq_messages m LEFT JOIN bpq_msg_folders f ON f.id = m.folder_id
             SET m.is_archived = 0
             WHERE m.bbs_number = ?$typeSql
               AND (f.id IS NULL OR f.keep_on_kill = 0 OR LOWER(f.name) = 'trash')",
            $params);
    } else {
        $affected = tprfn_execute($pdo,
            "UPDATE bpq_messages m SET m.is_archived = 0 WHERE m.bbs_number = ?$typeSql",
            $params);
    }
    // Not finding a row isn't an error here — the message may have been
    // killed before it was ever archived (e.g. archiving failed or
    // hadn't run yet). Nothing to soft-delete in that case, and that's fine.
    return ['success' => true, 'updated' => $affected, 'kept' => $kept];
}

// ─── Retention policy ──────────────────────────────────────────
//
// (Revised 2026-09-26 — was: "unfiled bulletins older than 30 days".)
//
// Personal mail and NTS traffic are kept indefinitely — the msg_type
// filter is hardcoded to 'B', not configurable per-call, specifically
// so a bug elsewhere can't widen it to Personal/NTS.
//
// Why it changed: every bulletin is auto-filed into its
// "Bulletins - GROUP" folder by the page's rules sweep, and the old
// policy treated ANY filing as "keep forever" — so in practice nothing
// but Trash was ever purged, and every group folder grew without limit.
// The 📌 keep flag (bpq_msg_folders.keep_on_kill) is now the explicit
// "keep this group" signal instead.
//
// A bulletin is permanently DELETED when:
//   - it's in Trash (any age — Trash is a delete signal), OR
//   - it's older than $days (first_seen_at) AND it is either
//       * unfiled, and its group's "Bulletins - GROUP" folder is not
//         pinned 📌 (2026-10-04: unfiled-but-pinned-group is kept), or
//       * in a "Bulletins - GROUP" auto-folder that is NOT pinned 📌.
// KEPT indefinitely: bulletins in (or belonging to) a pinned 📌 group, and bulletins in
// any folder you made yourself ("My Folders" — no "Bulletins - " prefix),
// since putting one there is a deliberate choice.
//
// Before sql/2026-09-26-message-keep-and-bodies.sql is applied there's
// no way to know which folders are pinned, so it falls back to the old,
// conservative rule (unfiled only) rather than risk deleting a group
// the user meant to keep.
//
// Real DELETE, not the is_archived soft-delete used by Kill — the point
// is reclaiming space. Shared with scripts/purge-old-bulletins.php (the
// daily systemd timer) via msgdb_bulletin_purge_where(), so the button
// in Settings and the timer can never drift apart.
const MSGDB_BULLETIN_RETENTION_DAYS = 14;

// Pure SQL builder — no auth/logging calls, so the CLI purge script can
// use it without the web bootstrap. Expects aliases m (bpq_messages)
// and f (LEFT JOINed bpq_msg_folders).
function msgdb_bulletin_purge_where($days) {
    $days = max(1, min(3650, (int)$days));
    $expired = "m.first_seen_at < DATE_SUB(NOW(), INTERVAL $days DAY)";
    if (msgdb_keep_schema_ready()) {
        // 2026-10-04: an UNFILED bulletin whose group folder is pinned 📌
        // is kept too. Filing used to fail silently (rate limit), and
        // those rows were purged even though the user had pinned the
        // group. The group is the same one the page files into:
        // "Bulletins - " + UPPER(TRIM(to_call)).
        $scope = "((m.folder_id IS NULL AND NOT EXISTS (
                        SELECT 1 FROM bpq_msg_folders kf
                        WHERE kf.keep_on_kill = 1
                          AND kf.name = CONCAT('Bulletins - ', UPPER(TRIM(m.to_call)))))
                   OR (f.name LIKE 'Bulletins - %' AND f.keep_on_kill = 0))";
    } else {
        $scope = "m.folder_id IS NULL";
    }
    return "m.msg_type = 'B'
            AND (LOWER(f.name) = 'trash' OR ($expired AND $scope))";
}

function msgdb_purge_expired_bulletins($days = MSGDB_BULLETIN_RETENTION_DAYS) {
    if (!isFeatureEnabled('bbs_write')) apiError('Write operations disabled', 403);
    $pdo = tprfn_db();
    $days = max(1, min(3650, (int)$days));
    msgdb_tombstone_purge($pdo, msgdb_bulletin_purge_where($days));
    $affected = tprfn_execute($pdo,
        "DELETE m FROM bpq_messages m
         LEFT JOIN bpq_msg_folders f ON f.id = m.folder_id
         WHERE " . msgdb_bulletin_purge_where($days));
    dashboardLog('info', 'Bulletin retention purge ran', ['deleted' => $affected, 'days' => $days]);
    return ['success' => true, 'deleted' => $affected, 'days' => $days];
}

// Clears a message's folder_id (returns it to "archived, not filed"
// status) WITHOUT deleting the underlying archived row — unlike
// msgdb_delete_message() above, which is a real, permanent delete.
// Used anywhere a message needs to come OUT of a folder but stay
// recoverable in Personal/NTS/Bulletins (e.g. emptying a folder).
function msgdb_unfile_message($id) {
    if (!isFeatureEnabled('bbs_write')) apiError('Write operations disabled', 403);
    $pdo = tprfn_db();
    $affected = tprfn_execute($pdo, 'UPDATE bpq_messages SET folder_id = NULL WHERE client_id = ?', [$id]);
    if ($affected === 0) apiError('Message not found');
    return ['success' => true, 'message' => 'Message unfiled'];
}

function msgdb_move_message($id, $newFolder) {
    if (!isFeatureEnabled('bbs_write')) apiError('Write operations disabled', 403);
    $newFolder = msgdb_sanitize_folder_name($newFolder);
    if ($newFolder === '') apiError('Invalid folder name');

    $folderId = msgdb_folder_id($newFolder, true);
    $pdo = tprfn_db();
    $affected = tprfn_execute($pdo, 'UPDATE bpq_messages SET folder_id = ? WHERE client_id = ?', [$folderId, $id]);
    if ($affected === 0) apiError('Message not found');
    return ['success' => true, 'message' => 'Message moved'];
}

function msgdb_mark_read($id, $number, $folder) {
    $pdo = tprfn_db();
    if ($id) {
        $affected = tprfn_execute($pdo,
            'UPDATE bpq_messages SET is_read = 1, rule_matched = NULL WHERE client_id = ?', [$id]);
        if ($affected > 0) return ['success' => true];
    }
    if ($number) {
        $folder = msgdb_sanitize_folder_name($folder ?: 'Saved');
        $affected = tprfn_execute($pdo, "UPDATE bpq_messages m
                JOIN bpq_msg_folders f ON f.id = m.folder_id
                SET m.is_read = 1, m.rule_matched = NULL
                WHERE m.bbs_number = ? AND f.name = ?", [$number, $folder]);
        if ($affected > 0) return ['success' => true];
        // Also try archive-only rows (folder_id NULL) matched by number alone
        $affected = tprfn_execute($pdo,
            'UPDATE bpq_messages SET is_read = 1, rule_matched = NULL WHERE bbs_number = ?', [$number]);
        if ($affected > 0) return ['success' => true];
    }
    return ['success' => false, 'error' => 'Message not found'];
}

// v1.5.68: Mark unread (the mail store follows within 2 minutes)
function msgdb_mark_unread($id, $number) {
    $pdo = tprfn_db();
    if ($id && tprfn_execute($pdo, 'UPDATE bpq_messages SET is_read = 0 WHERE client_id = ?', [$id]) > 0) return ['success' => true];
    if ($number && tprfn_execute($pdo, 'UPDATE bpq_messages SET is_read = 0 WHERE bbs_number = ?', [$number]) > 0) return ['success' => true];
    return ['success' => false, 'error' => 'Message not found'];
}

// v1.5.68: read marks changed from the mail store (a mail app) since $since
// (the "now" this returned last time). Empty until the mail store is set up.
function msgdb_read_changes($since) {
    $pdo = tprfn_db();
    $now = (string)$pdo->query('SELECT NOW()')->fetchColumn();
    $has = (int)$pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                             AND TABLE_NAME = 'bpq_mail_sync' AND COLUMN_NAME = 'read_changed_at'")->fetchColumn();
    if (!$has || !preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $since)) {
        return ['success' => true, 'now' => $now, 'changes' => []];
    }
    $rows = tprfn_query($pdo, 'SELECT m.client_id AS id, m.bbs_number AS number, m.msg_type AS type,
                                      m.from_call AS `from`, m.is_read AS is_read
                                 FROM bpq_mail_sync s JOIN bpq_messages m ON m.id = s.message_id
                                WHERE s.read_changed_at >= ? ORDER BY s.read_changed_at LIMIT 2000', [$since]);
    $out = array_map(fn($r) => ['id' => $r['id'], 'number' => ($r['number'] !== null && $r['number'] !== '') ? (int)$r['number'] : null,
                                'type' => $r['type'], 'from' => $r['from'], 'read' => (bool)$r['is_read']], $rows);
    return ['success' => true, 'now' => $now, 'changes' => $out];
}

function msgdb_mark_read_bulk($reads) {
    if (!is_array($reads) || empty($reads)) return ['success' => true, 'updated' => 0];
    $updated = 0;
    foreach ($reads as $r) {
        $res = msgdb_mark_read($r['id'] ?? null, $r['number'] ?? null, $r['folder'] ?? null);
        if (!empty($res['success'])) $updated++;
    }
    return ['success' => true, 'updated' => $updated];
}

// ===========================================================================
// Address book
// ===========================================================================

function msgdb_get_addresses() {
    $pdo = tprfn_db();
    $rows = tprfn_query($pdo, 'SELECT address FROM bpq_addresses ORDER BY address ASC');
    return ['success' => true, 'addresses' => array_map(fn($r) => $r['address'], $rows)];
}

function msgdb_save_address($address) {
    if (!isFeatureEnabled('bbs_write')) apiError('Write operations disabled', 403);
    if (!msgdb_validate_address($address)) apiError('Invalid address format');

    $address = strtoupper(trim($address));
    $pdo = tprfn_db();

    $count = tprfn_query_one($pdo, 'SELECT COUNT(*) AS c FROM bpq_addresses');
    $existing = tprfn_query_one($pdo, 'SELECT id FROM bpq_addresses WHERE address = ?', [$address]);
    if ($existing) {
        return ['success' => true, 'message' => 'Address already saved', 'addresses' => msgdb_get_addresses()['addresses']];
    }
    if (($count['c'] ?? 0) >= 50) apiError('Maximum address limit reached (50)');

    tprfn_execute($pdo, 'INSERT IGNORE INTO bpq_addresses (address) VALUES (?)', [$address]);
    return ['success' => true, 'message' => 'Address saved', 'addresses' => msgdb_get_addresses()['addresses']];
}

function msgdb_delete_address($address) {
    if (!isFeatureEnabled('bbs_write')) apiError('Write operations disabled', 403);
    $address = strtoupper(trim($address));
    $pdo = tprfn_db();
    tprfn_execute($pdo, 'DELETE FROM bpq_addresses WHERE address = ?', [$address]);
    return ['success' => true, 'message' => 'Address deleted', 'addresses' => msgdb_get_addresses()['addresses']];
}

// ===========================================================================
// Settings blob store (rules engine config, unread map)
// ===========================================================================

function msgdb_get_setting($key, $default) {
    $pdo = tprfn_db();
    $row = tprfn_query_one($pdo, 'SELECT setting_value FROM bpq_msg_settings WHERE setting_key = ?', [$key]);
    if (!$row) return $default;
    $decoded = json_decode($row['setting_value'], true);
    return $decoded === null && $row['setting_value'] !== 'null' ? $default : $decoded;
}

function msgdb_set_setting($key, $value) {
    $pdo = tprfn_db();
    $json = json_encode($value);
    tprfn_execute($pdo, "INSERT INTO bpq_msg_settings (setting_key, setting_value)
            VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
        [$key, $json]);
    return true;
}

// ===========================================================================
// Stats / export / import
// ===========================================================================

function msgdb_get_stats() {
    $pdo = tprfn_db();
    $msgCount = tprfn_query_one($pdo, 'SELECT COUNT(*) AS c FROM bpq_messages WHERE folder_id IS NOT NULL');
    $archCount = tprfn_query_one($pdo, 'SELECT COUNT(*) AS c FROM bpq_messages');
    $folderCount = tprfn_query_one($pdo, 'SELECT COUNT(*) AS c FROM bpq_msg_folders');
    $addrCount = tprfn_query_one($pdo, 'SELECT COUNT(*) AS c FROM bpq_addresses');

    return ['success' => true, 'stats' => [
        'messages'        => (int)($msgCount['c'] ?? 0),   // filed/saved messages, matches old semantics
        'archivedTotal'    => (int)($archCount['c'] ?? 0),  // NEW: everything ever archived
        'folders'         => (int)($folderCount['c'] ?? 0),
        'addresses'       => (int)($addrCount['c'] ?? 0),
        'storage'         => 'database',
    ]];
}

function msgdb_export_data() {
    return [
        'success' => true,
        'export' => [
            'version'    => '2.0.0',
            'exportedAt' => date('c'),
            'folders'    => msgdb_get_folders(),
            'messages'   => msgdb_get_messages()['messages'],
            'addresses'  => msgdb_get_addresses()['addresses'],
        ],
    ];
}

function msgdb_import_data($data) {
    if (!isFeatureEnabled('bbs_write')) apiError('Write operations disabled', 403);
    if (!is_array($data) || !isset($data['export'])) apiError('Invalid import data format');

    $export = $data['export'];
    $imported = ['folders' => 0, 'messages' => 0, 'addresses' => 0];

    if (!empty($export['folders']) && is_array($export['folders'])) {
        foreach ($export['folders'] as $f) {
            msgdb_folder_id(msgdb_sanitize_folder_name($f), true);
            $imported['folders']++;
        }
    }
    if (!empty($export['messages']) && is_array($export['messages'])) {
        foreach ($export['messages'] as $m) {
            msgdb_save_message($m, $m['folder'] ?? 'Saved');
            $imported['messages']++;
        }
    }
    if (!empty($export['addresses']) && is_array($export['addresses'])) {
        foreach ($export['addresses'] as $a) {
            try { msgdb_save_address($a); $imported['addresses']++; } catch (Throwable $e) {}
        }
    }

    dashboardLog('info', 'Data imported', $imported);
    return ['success' => true, 'message' => 'Data imported', 'imported' => $imported];
}
