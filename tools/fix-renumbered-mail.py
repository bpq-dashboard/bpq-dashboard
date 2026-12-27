#!/usr/bin/env python3
"""
fix-renumbered-mail.py — undo the duplicates a BBS renumbering made
(BPQ Dashboard patch 1.6.1-p7, 2026-11-30)

When BPQ's BBS renumbers its messages (housekeeping, when the numbers get
high), every message keeps its text but gets a new number. The dashboard
knew messages by number, so it archived each one again as new
(bpq_messages), and bbs-mail-sync.py delivered it to the mail store a second
time: old mail, and mail you had deleted, came back.

This pairs each re-archived row with the row it duplicates (same type,
from, to, subject, date and size; within a group, oldest number with
oldest number) and then, for each pair:
  - removes the second copy from the mail store (found by its exact
    X-BBS-Number and From, delivered on the day of the renumbering);
  - deletes the duplicate row and gives the original row the new number,
    so its folder, read mark and mail-store copy carry on;
  - if you had deleted the original (Trash emptied) and the kill on the BBS
    failed because the number had changed, queues the kill again under the
    new number (fetch-message-bodies.php checks the header before K).
Groups whose counts don't match are listed and left alone.

--by-bid (patch 1.6.1-p13; also used when no burst is found): pairs by the
message's BID instead, for any message whose text the dashboard has: the
same BID, type, from, to and subject on an older row is the same message
under a new number (a partial renumbering, a single message, a bulletin
forwarded twice). Since p13 the dashboard does this itself as each
message's text is read; this cleans up what came back before.

--store-dups (patch 1.6.1-p14): the mail store itself: every message there
is known by its BID (Message-ID <BID@bbs.invalid>), so two copies with the
same one are the same message delivered twice (before p14 the daily
bulletin purge made old bulletins come back this way). Keeps the copy
saved first (the one you had read, filed or deleted), removes the others
and marks their archive rows read.

Run as root:
  sudo python3 tools/fix-renumbered-mail.py                 # dry run: what it would do
  sudo python3 tools/fix-renumbered-mail.py --apply
  sudo python3 tools/fix-renumbered-mail.py --by-bid [--apply]
  sudo python3 tools/fix-renumbered-mail.py --store-dups [--apply]
  --since '2026-11-30 11:43:00' --until '2026-11-30 11:44:00'   (default: found by itself)
"""
import argparse
import datetime as dt
import os
import re
import shutil
import subprocess
import sys
from collections import defaultdict

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(HERE, '..', 'scripts'))
import bpq_db_config  # noqa: E402

try:
    import pymysql
    import pymysql.cursors
except ImportError:
    sys.exit('needs python3-pymysql')

CFG = bpq_db_config.load_config_section('bbs_mail') or {}
STATION = str((bpq_db_config.load_config_section('station') or {}).get('callsign', '') or '').strip().upper()
MAIL_USER = str(CFG.get('user') or STATION.lower() or 'bbs').strip()
KEY = ('msg_type', 'from_call', 'to_call', 'subject', 'msg_date', 'size_bytes')


def connect():
    cfg = bpq_db_config.load_db_config({'charset': 'utf8mb4', 'cursorclass': pymysql.cursors.DictCursor,
                                        'autocommit': False})
    return pymysql.connect(**cfg)


def find_burst(cur):
    """The minute in the last 7 days when the most old-numbered messages were first seen at once."""
    cur.execute("SELECT DATE_FORMAT(first_seen_at, '%Y-%m-%d %H:%i:00') AS m, COUNT(*) AS n "
                "FROM bpq_messages WHERE first_seen_at > NOW() - INTERVAL 7 DAY "
                "GROUP BY m HAVING n >= 20 ORDER BY n DESC LIMIT 1")
    r = cur.fetchone()
    if not r:
        return None, None
    s = dt.datetime.strptime(r['m'], '%Y-%m-%d %H:%M:%S')
    return s, s + dt.timedelta(minutes=1)


def store_copies(day):
    """{number: [(mailbox, uid, FROM upper)]} of mail-store messages saved since `day`."""
    doveadm = shutil.which('doveadm')
    if not doveadm:
        return None
    p = subprocess.run([doveadm, '-f', 'tab', 'fetch', '-u', MAIL_USER,
                        'mailbox uid hdr.x-bbs-number hdr.x-bbs-from',
                        'mailbox', '*', 'savedsince', day.strftime('%Y-%m-%d')],
                       capture_output=True, text=True, timeout=600)
    if p.returncode != 0:
        sys.exit('doveadm fetch failed: ' + p.stderr.strip()[:300])
    out = defaultdict(list)
    lines = p.stdout.splitlines()
    for line in lines[1:]:                      # first line: column names
        parts = line.split('\t')
        if len(parts) < 4:
            continue
        box, uid, num, frm = parts[0], parts[1], parts[2].strip(), parts[3].strip().upper()
        out[num].append((box, uid, frm))
    return out


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument('--apply', action='store_true', help='make the changes (default: dry run)')
    ap.add_argument('--since')
    ap.add_argument('--until')
    ap.add_argument('--by-bid', action='store_true', help='pair by BID (any message with text)')
    ap.add_argument('--store-dups', action='store_true', help='remove second copies (same BID) from the mail store')
    a = ap.parse_args()
    if os.geteuid() != 0:
        sys.exit('run as root (sudo): it reads the database settings and the mail store')

    conn = connect()
    cur = conn.cursor()
    if a.store_dups:
        return store_dups(a, conn, cur)
    if a.by_bid:
        return run_pairs(a, conn, cur, *bid_pairs(cur))
    if a.since:
        since = dt.datetime.fromisoformat(a.since)
        until = dt.datetime.fromisoformat(a.until) if a.until else since + dt.timedelta(minutes=1)
    else:
        since, until = find_burst(cur)
        if not since:
            print('No burst of re-archived messages found in the last 7 days: checking by BID instead.')
            return run_pairs(a, conn, cur, *bid_pairs(cur))
    print(f'Re-archived rows first seen {since:%Y-%m-%d %H:%M:%S} to {until:%H:%M:%S}'
          + ('' if a.apply else '   [DRY RUN: nothing is changed; add --apply]'))

    cols = 'id, bbs_number, ' + ', '.join(KEY)
    cur.execute(f"SELECT {cols} FROM bpq_messages WHERE first_seen_at >= %s AND first_seen_at < %s", (since, until))
    new = cur.fetchall()
    cur.execute(f"SELECT {cols} FROM bpq_messages WHERE first_seen_at < %s", (since,))
    old = cur.fetchall()
    num = lambda r: int(r['bbs_number']) if str(r['bbs_number'] or '').isdigit() else -1
    by_key = lambda rows: {k: sorted(v, key=num) for k, v in
                           _group(rows, lambda r: tuple((r[c] or '') if c != 'size_bytes' else r[c] for c in KEY)).items()}
    gn, go = by_key(new), by_key(old)

    pairs, odd = [], []
    for k, nrows in gn.items():
        # only old rows renumbered away: an old number above every new one in this group
        orows = [o for o in go.get(k, []) if num(o) > max(num(n) for n in nrows)]
        if not orows:
            continue                      # no original: a genuinely new message
        if len(orows) == len(nrows):
            pairs += list(zip(orows, nrows))
        else:
            odd.append((k, len(orows), len(nrows)))
    print(f'{len(new)} re-archived row(s); {len(pairs)} paired with the original; '
          f'{len(new) - len(pairs) - sum(n for _, _, n in odd)} without an original (left as new mail); '
          f'{len(odd)} group(s) with unequal counts (left alone)')
    for k, no, nn in odd[:20]:
        print(f'  unequal: {k[1]} "{k[3][:50]}" {k[4]}  originals {no}, new {nn}')
    return run_pairs(a, conn, cur, pairs, since)


def store_dups(a, conn, cur):
    doveadm = shutil.which('doveadm')
    if not doveadm:
        print('doveadm not found: no mail store on this computer.')
        return 0
    p = subprocess.run([doveadm, '-f', 'tab', 'fetch', '-u', MAIL_USER,
                        'mailbox uid date.saved hdr.message-id hdr.x-bbs-number hdr.subject', 'all'],
                       capture_output=True, text=True, timeout=900)
    if p.returncode != 0:
        sys.exit('doveadm fetch failed: ' + p.stderr.strip()[:300])
    by_id = defaultdict(list)
    for line in p.stdout.splitlines()[1:]:
        parts = line.split('\t')
        if len(parts) < 6:
            continue
        box, uid, saved, mid, num, subj = (x.strip() for x in parts[:6])
        # only BID-based ids: <number.type.from@...> (no text yet) can repeat after a renumbering
        if not mid.endswith('@bbs.invalid>') or re.match(r'^<\d+\.[PBT]\.', mid):
            continue
        by_id[mid].append((saved, box, uid, num, subj))
    groups = {k: sorted(v) for k, v in by_id.items() if len(v) > 1}
    extra = sum(len(v) - 1 for v in groups.values())
    print(f'Mail store of {MAIL_USER}: {len(groups)} message(s) there more than once, {extra} extra cop(ies)'
          + ('' if a.apply else '   [DRY RUN: nothing is changed; add --apply]'))
    for mid, v in list(groups.items())[:25]:
        keep = v[0]
        print(f'  {v[0][4][:44]:<44} keep {keep[1]} (saved {keep[0][:10]}), remove ' +
              ', '.join(f'{b} #{n}' for _, b, _, n, _ in v[1:]))
    if len(groups) > 25:
        print(f'  ... and {len(groups) - 25} more')
    if not a.apply:
        if groups:
            print('To remove them: sudo python3 ' + os.path.abspath(__file__) + ' --store-dups --apply')
        return 0
    removed = 0
    for mid, v in groups.items():
        for saved, box, uid, num, _ in v[1:]:
            r = subprocess.run([doveadm, 'expunge', '-u', MAIL_USER, 'mailbox', box, 'uid', uid],
                               capture_output=True, text=True, timeout=120)
            if r.returncode != 0:
                print(f'    could not remove {box} uid {uid}: {r.stderr.strip()[:120]}')
                continue
            removed += 1
            if num and num != v[0][3]:
                cur.execute("UPDATE bpq_messages m JOIN bpq_mail_sync s ON s.message_id = m.id SET m.is_read = 1 "
                            "WHERE s.msgid = %s AND m.bbs_number = %s", (mid, num))
    conn.commit()
    print(f'Done: {removed} extra cop(ies) removed from the mail store.')
    return 0


def bid_of(text):
    for line in (text or '').splitlines()[:25]:
        m = re.match(r'^[\s>|]*bid:\s*([A-Za-z0-9_.\-$]+)', line, re.I)
        if m:
            return m.group(1).upper()
    return ''


def bid_pairs(cur):
    """(original, duplicate) pairs with the same BID, type, from, to and
    subject: the oldest row is the original; every later one a duplicate."""
    cur.execute("SELECT id, bbs_number, msg_type, from_call, to_call, subject, msg_date, size_bytes, first_seen_at, "
                "LEFT(body, 2000) AS head FROM bpq_messages WHERE body LIKE %s", ('%id:%',))
    groups = defaultdict(list)
    for r in cur.fetchall():
        b = bid_of(r['head'])
        if len(b) >= 3:
            groups[(r['msg_type'], r['from_call'], r['to_call'], r['subject'], b)].append(r)
    pairs = []
    for rows in groups.values():
        if len(rows) > 1:
            rows.sort(key=lambda r: r['id'])
            pairs += [(rows[0], n) for n in rows[1:]]
    pairs.sort(key=lambda p: p[1]['id'])
    print(f'By BID: {len(pairs)} duplicate row(s) of messages already here'
          + ('' if pairs else ' - nothing to do.'))
    since = min((n['first_seen_at'] for _, n in pairs), default=None)
    return pairs, since


def run_pairs(a, conn, cur, pairs, since):
    if not pairs:
        return 0

    copies = store_copies(since) if pairs else {}
    if copies is None:
        print('doveadm not found: the mail store is not touched (database only).')
        copies = {}
    ids = [o['id'] for o, _ in pairs] + [n['id'] for _, n in pairs]
    sync = {}
    if ids:
        cur.execute("SELECT message_id, mailbox FROM bpq_mail_sync WHERE message_id IN (" + ','.join(['%s'] * len(ids)) + ")", ids)
        sync = {r['message_id']: r['mailbox'] for r in cur.fetchall()}
    kills = {}
    try:
        if ids:
            cur.execute("SELECT message_id, result FROM bpq_bbs_kills WHERE message_id IN (" + ','.join(['%s'] * len(ids)) + ")", ids)
            kills = {r['message_id']: r['result'] for r in cur.fetchall()}
    except pymysql.MySQLError:
        pass

    expunged = requeued = 0
    doveadm = shutil.which('doveadm')
    for o, n in pairs:
        frm = (n['from_call'] or '').upper()
        dups = [(b, u) for b, u, f in copies.get(str(n['bbs_number']), [])
                if f and frm and (f == frm or frm in f or f in frm)]
        deleted_before = sync.get(o['id']) in ('(killed)', '(gone)') or kills.get(o['id']) in ('gone', 'other', 'error')
        line = (f"  #{o['bbs_number']:>5} -> #{n['bbs_number']:<5} {o['msg_type']} {frm[:22]:<22} {(o['subject'] or '')[:40]:<40} "
                f"copies to remove: {len(dups)}{'  (you had deleted it: kill again)' if deleted_before else ''}")
        print(line)
        if not a.apply:
            continue
        for box, uid in dups:
            r = subprocess.run([doveadm, 'expunge', '-u', MAIL_USER, 'mailbox', box, 'uid', uid],
                               capture_output=True, text=True, timeout=120)
            if r.returncode == 0:
                expunged += 1
            else:
                print(f'    could not remove {box} uid {uid}: {r.stderr.strip()[:120]}')
        cur.execute("DELETE FROM bpq_mail_sync WHERE message_id = %s", (n['id'],))
        try:
            cur.execute("DELETE FROM bpq_bbs_kills WHERE message_id = %s", (n['id'],))
        except pymysql.MySQLError:
            pass
        cur.execute("DELETE FROM bpq_messages WHERE id = %s", (n['id'],))
        cur.execute("UPDATE bpq_messages SET bbs_number = %s WHERE id = %s", (n['bbs_number'], o['id']))
        if deleted_before:
            try:
                cur.execute("UPDATE bpq_bbs_kills SET bbs_number = %s, done_at = NULL, result = NULL, tries = 0 "
                            "WHERE message_id = %s", (n['bbs_number'], o['id']))
                if cur.rowcount:
                    requeued += 1
            except pymysql.MySQLError:
                pass
    if a.apply:
        conn.commit()
        print(f'Done: {len(pairs)} duplicate row(s) merged, {expunged} mail-store cop(ies) removed, '
              f'{requeued} kill(s) on the BBS queued again (done within 5 minutes).')
    else:
        print('Dry run only. To make these changes: sudo python3 ' + os.path.abspath(__file__) + ' --apply')
    conn.close()
    return 0


def _group(rows, keyf):
    g = defaultdict(list)
    for r in rows:
        g[keyf(r)].append(r)
    return g


if __name__ == '__main__':
    sys.exit(main())
