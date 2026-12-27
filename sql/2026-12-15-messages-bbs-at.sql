-- ============================================================================
-- bpq_messages.bbs_at: the @BBS a message is addressed to, as last listed by
-- the BBS (v1.6.1-p36, 2026-12-15)
--
-- Admin > Stalled Mail sorts undelivered personal and NTS mail into
-- "waiting to forward" (@ another BBS) and "waiting for pickup" (a user on
-- this BBS). The message-text job keeps it with BPQ's status letters.
-- The dashboard also adds it by itself the first time it is needed.
--
-- Safe to re-run: the column is added only while it is missing.
-- ============================================================================

SET @c := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bpq_messages'
             AND COLUMN_NAME = 'bbs_at');
SET @sql := IF(@c = 0,
    'ALTER TABLE bpq_messages ADD COLUMN bbs_at VARCHAR(80) NULL
        COMMENT ''The @BBS of the message as last listed (v1.6.1-p36)'' AFTER to_call',
    'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
