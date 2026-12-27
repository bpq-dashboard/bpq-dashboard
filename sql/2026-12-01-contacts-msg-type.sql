-- ============================================================================
-- bpq_contacts.msg_type (v1.6.1-p10, 2026-12-01, asked by N3MEL)
--
-- A contact can say how mail to it is sent: P personal, B bulletin (a
-- bulletin address such as PKTNET@USA), T NTS traffic; '' = as the Write
-- window says. Choosing such a contact in BBS Mail's Write sets Type.
-- Safe to re-run (MariaDB IF NOT EXISTS).
-- ============================================================================
ALTER TABLE bpq_contacts ADD COLUMN IF NOT EXISTS msg_type CHAR(1) NOT NULL DEFAULT '' AFTER address;
