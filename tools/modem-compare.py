#!/usr/bin/env python3
"""
modem-compare.py — VARA HF vs Data2G: a read-only report for analysis (v1.6.1-p26)

Speeds use the time the link was up: VARA HF's own Session Time (duration_sec)
and, for Data2G, link_sec (Data2G's own count); Data2G's duration_sec runs from
the call being placed, so it would understate its speed.

Reads only: the dashboard database (rf_connections, rf_messages, net_mheard)
and bpq32.cfg's PORT blocks (ID / DRIVER / bandwidth lines only). Writes one
text report and one CSV of sessions to /tmp. Prints no passwords, no IP
addresses (masked), nothing from config.php but the database login it uses.

  sudo python3 /var/www/<site>/tools/modem-compare.py            # last 90 days
  sudo python3 /var/www/<site>/tools/modem-compare.py --days 30
"""
import argparse, csv, os, re, sys, time
from datetime import datetime, timedelta, timezone

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.join(os.path.dirname(HERE), 'scripts'))
import bpq_db_config  # noqa: E402

try:
    import pymysql
    import pymysql.cursors
except ImportError:
    sys.exit('needs python3-pymysql (sudo apt install python3-pymysql)')

ap = argparse.ArgumentParser()
ap.add_argument('--days', type=int, default=90)
ap.add_argument('--out', default='/tmp')
a = ap.parse_args()

since = (datetime.now(timezone.utc) - timedelta(days=a.days)).strftime('%Y-%m-%d %H:%M:%S')
stamp = time.strftime('%Y%m%d-%H%M')
host = os.uname().nodename
txt_path = os.path.join(a.out, f'modem-compare-{host}-{stamp}.txt')
csv_path = os.path.join(a.out, f'modem-compare-{host}-{stamp}-sessions.csv')
IP = re.compile(r'\b\d{1,3}(?:\.\d{1,3}){3}\b')
MODEMS = ('vara', 'data2g')

db = pymysql.connect(**bpq_db_config.load_db_config({'cursorclass': pymysql.cursors.DictCursor, 'charset': 'utf8mb4'}))
cur = db.cursor()
out = []
cur.execute("SELECT COUNT(*) n FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() "
            "AND TABLE_NAME = 'rf_connections' AND COLUMN_NAME = 'link_sec'")
HAS_LINK = cur.fetchone()['n'] > 0
# seconds the link was up: VARA's Session Time; Data2G's own link time when recorded
LS = "(CASE WHEN modem='data2g' THEN COALESCE(link_sec, duration_sec) ELSE duration_sec END)" if HAS_LINK else 'duration_sec'


def q(sql, args=()):
    cur.execute(sql, args)
    return cur.fetchall()


def table(title, rows, cols=None):
    out.append('')
    out.append('===== ' + title + ' =====')
    if not rows:
        out.append('(none)')
        return
    cols = cols or list(rows[0].keys())
    cells = [[('' if r.get(c) is None else str(r.get(c))) for c in cols] for r in rows]
    w = [max(len(c), *(len(x[i]) for x in cells)) for i, c in enumerate(cols)]
    out.append('  '.join(c.ljust(w[i]) for i, c in enumerate(cols)))
    out.append('  '.join('-' * w[i] for i in range(len(cols))))
    for x in cells:
        out.append('  '.join(v.ljust(w[i]) for i, v in enumerate(x)))


M = "modem IN ('vara','data2g') AND session_start >= %s"

out.append('Speeds use link-up time (Data2G link_sec)' if HAS_LINK else 'Note: no link_sec column; Data2G speeds include call set-up time')
out.insert(0, '')
out.insert(0, f'VARA HF vs Data2G — {host} — {datetime.now(timezone.utc):%Y-%m-%d %H:%MZ} — last {a.days} days (since {since}Z)')

# ── LinBPQ ports (no addresses, no passwords) ─────────────────────────
cfg = os.path.join(bpq_db_config.load_config_section('paths').get('linbpq') or '', 'bpq32.cfg')
for c in (cfg, '/opt/linbpq/bpq32.cfg', '/usr/local/linbpq/bpq32.cfg'):
    if c and os.path.isfile(c):
        cfg = c
        break
ports, blk = [], None
try:
    for line in open(cfg, errors='replace'):
        s = line.split(';', 1)[0].strip()
        u = s.upper()
        if u.startswith('PORT') and not u.startswith('PORTNUM'):
            blk = []
        elif u.startswith('ENDPORT'):
            if blk and any(re.match(r'(DRIVER|DLLNAME)\s*=\s*VARA', x, re.I) for x in blk):
                ports.append(blk)
            blk = None
        elif blk is not None and s and re.match(r'(PORTNUM|ID|DRIVER|DLLNAME|BW|BANDWIDTH|MAXFRAME|PACLEN|INTERLOCK|SESSIONTIMELIMIT|L2TIMEOUT)\b', u):
            blk.append(IP.sub('x.x.x.x', s))
except OSError:
    pass
out.append('')
out.append('===== LinBPQ VARA-driver ports (bpq32.cfg, addresses masked) =====')
out += ['  ' + ' | '.join(p) for p in ports] or ['(bpq32.cfg not readable)']

# ── overall ──────────────────────────────────────────────────────────
table('Sessions by modem and direction', q(f"""
  SELECT modem, direction, COUNT(*) sessions,
         SUM(status='success') ok, ROUND(100*SUM(status='success')/COUNT(*),1) ok_pct,
         ROUND(AVG(CASE WHEN status='success' THEN {LS} END)) avg_s,
         ROUND(AVG(avg_snr_db),1) avg_snr,
         SUM(COALESCE(tx_bytes,0)) tx_b, SUM(COALESCE(rx_bytes,0)) rx_b,
         ROUND(SUM(COALESCE(tx_bytes,0)+COALESCE(rx_bytes,0)) /
               NULLIF(SUM(CASE WHEN status='success' THEN {LS} END),0),1) bytes_per_s,
         MAX(tx_max_bps) tx_max_bps, MAX(rx_max_bps) rx_max_bps,
         COUNT(DISTINCT base_call) stations
  FROM rf_connections WHERE {M} GROUP BY modem, direction ORDER BY modem, direction""", (since,)))

table('Outcome by modem (status / failure reason)', q(f"""
  SELECT modem, status, COALESCE(failure_reason, end_reason, '') reason, COUNT(*) n
  FROM rf_connections WHERE {M} GROUP BY modem, status, reason ORDER BY modem, n DESC""", (since,)))

table('By band', q(f"""
  SELECT modem, COALESCE(band,'?') band, COUNT(*) sessions, SUM(status='success') ok,
         ROUND(100*SUM(status='success')/COUNT(*),1) ok_pct, ROUND(AVG(avg_snr_db),1) avg_snr,
         ROUND(SUM(COALESCE(tx_bytes,0)+COALESCE(rx_bytes,0)) /
               NULLIF(SUM(CASE WHEN status='success' THEN {LS} END),0),1) bytes_per_s
  FROM rf_connections WHERE {M} GROUP BY modem, band ORDER BY band, modem""", (since,)))

table('VARA bandwidth / Data2G waveform', q(f"""
  SELECT modem, COALESCE(CAST(bandwidth AS CHAR),'') bw, COALESCE(link_mode,'') mode, COUNT(*) sessions,
         SUM(status='success') ok, ROUND(AVG(avg_snr_db),1) avg_snr,
         ROUND(SUM(COALESCE(tx_bytes,0)+COALESCE(rx_bytes,0)) /
               NULLIF(SUM(CASE WHEN status='success' THEN {LS} END),0),1) bytes_per_s
  FROM rf_connections WHERE {M} GROUP BY modem, bw, mode ORDER BY modem, sessions DESC""", (since,)))

table('SNR bands (successful sessions)', q(f"""
  SELECT modem, CASE WHEN avg_snr_db IS NULL THEN 'n/a' WHEN avg_snr_db < 0 THEN '< 0'
                     WHEN avg_snr_db < 5 THEN '0-5' WHEN avg_snr_db < 10 THEN '5-10'
                     WHEN avg_snr_db < 15 THEN '10-15' ELSE '15+' END snr, COUNT(*) sessions,
         ROUND(SUM(COALESCE(tx_bytes,0)+COALESCE(rx_bytes,0)) / NULLIF(SUM({LS}),0),1) bytes_per_s
  FROM rf_connections WHERE {M} AND status='success' GROUP BY modem, snr ORDER BY modem, FIELD(snr,'< 0','0-5','5-10','10-15','15+','n/a')""", (since,)))

table('By partner station', q(f"""
  SELECT base_call, modem, COUNT(*) sessions, SUM(status='success') ok,
         ROUND(100*SUM(status='success')/COUNT(*),1) ok_pct, ROUND(AVG(avg_snr_db),1) avg_snr,
         SUM(COALESCE(tx_bytes,0)+COALESCE(rx_bytes,0)) bytes,
         ROUND(SUM(COALESCE(tx_bytes,0)+COALESCE(rx_bytes,0)) /
               NULLIF(SUM(CASE WHEN status='success' THEN {LS} END),0),1) bytes_per_s,
         MAX(session_start) last
  FROM rf_connections WHERE {M} GROUP BY base_call, modem ORDER BY base_call, modem""", (since,)))

table('Stations reached on BOTH modems (same station, same period)', q(f"""
  SELECT base_call,
     SUM(modem='vara') vara_n,   ROUND(100*SUM(modem='vara' AND status='success')/NULLIF(SUM(modem='vara'),0),1) vara_ok_pct,
     ROUND(AVG(CASE WHEN modem='vara' THEN avg_snr_db END),1) vara_snr,
     ROUND(SUM(CASE WHEN modem='vara' THEN COALESCE(tx_bytes,0)+COALESCE(rx_bytes,0) END) /
           NULLIF(SUM(CASE WHEN modem='vara' AND status='success' THEN {LS} END),0),1) vara_Bps,
     SUM(modem='data2g') d2g_n,  ROUND(100*SUM(modem='data2g' AND status='success')/NULLIF(SUM(modem='data2g'),0),1) d2g_ok_pct,
     ROUND(AVG(CASE WHEN modem='data2g' THEN avg_snr_db END),1) d2g_snr,
     ROUND(SUM(CASE WHEN modem='data2g' THEN COALESCE(tx_bytes,0)+COALESCE(rx_bytes,0) END) /
           NULLIF(SUM(CASE WHEN modem='data2g' AND status='success' THEN {LS} END),0),1) d2g_Bps
  FROM rf_connections WHERE {M} GROUP BY base_call
  HAVING vara_n > 0 AND d2g_n > 0 ORDER BY base_call""", (since,)))

table('By hour (UTC)', q(f"""
  SELECT HOUR(session_start) hr, SUM(modem='vara') vara, SUM(modem='vara' AND status='success') vara_ok,
         SUM(modem='data2g') data2g, SUM(modem='data2g' AND status='success') d2g_ok
  FROM rf_connections WHERE {M} GROUP BY hr ORDER BY hr""", (since,)))

table('By week', q(f"""
  SELECT YEARWEEK(session_start, 3) wk, MIN(DATE(session_start)) from_day,
         SUM(modem='vara') vara, SUM(modem='vara' AND status='success') vara_ok,
         SUM(modem='data2g') data2g, SUM(modem='data2g' AND status='success') d2g_ok
  FROM rf_connections WHERE {M} GROUP BY wk ORDER BY wk""", (since,)))

# ── messages forwarded over each ─────────────────────────────────────
try:
    table('Messages forwarded, by medium and type (rf_messages)', q("""
      SELECT COALESCE(medium,'(none)') medium, direction, msg_type, COUNT(*) msgs, SUM(size_bytes) bytes,
             COUNT(DISTINCT partner) partners
      FROM rf_messages WHERE msg_time >= %s GROUP BY medium, direction, msg_type
      ORDER BY medium, direction, msg_type""", (since,)))
    table('Messages by partner and medium', q("""
      SELECT partner, COALESCE(medium,'(none)') medium, SUM(direction='out') sent, SUM(direction='in') rcvd,
             SUM(size_bytes) bytes, MAX(msg_time) last
      FROM rf_messages WHERE msg_time >= %s AND COALESCE(medium,'') IN ('VARA','DATA2G','Data2G','')
      GROUP BY partner, medium ORDER BY partner, medium""", (since,)))
except pymysql.MySQLError as e:
    out.append(f'(rf_messages: {e.args[-1]})')

# ── sessions CSV ──────────────────────────────────────────────────────
rows = q(f"""SELECT session_start, session_end, duration_sec, {'link_sec' if HAS_LINK else 'NULL'} AS link_sec, modem, direction, callsign, band, freq_khz, bandwidth,
                    link_mode, avg_snr_db, tx_bytes, rx_bytes, tx_max_bps, rx_max_bps, status, failure_reason, end_reason
             FROM rf_connections WHERE {M} ORDER BY session_start""", (since,))
with open(csv_path, 'w', newline='') as f:
    w = csv.writer(f)
    w.writerow(['session_start', 'session_end', 'duration_sec', 'link_sec', 'modem', 'direction', 'callsign', 'band', 'freq_khz',
                'bandwidth', 'link_mode', 'avg_snr_db', 'tx_bytes', 'rx_bytes', 'tx_max_bps', 'rx_max_bps',
                'status', 'failure_reason', 'end_reason'])
    for r in rows:
        w.writerow([r[k] for k in ('session_start', 'session_end', 'duration_sec', 'link_sec', 'modem', 'direction', 'callsign',
                                   'band', 'freq_khz', 'bandwidth', 'link_mode', 'avg_snr_db', 'tx_bytes', 'rx_bytes',
                                   'tx_max_bps', 'rx_max_bps', 'status', 'failure_reason', 'end_reason')])

with open(txt_path, 'w') as f:
    f.write('\n'.join(IP.sub('x.x.x.x', x) for x in out) + '\n')
db.close()
print(f'Report:   {txt_path}')
print(f'Sessions: {csv_path}  ({len(rows)} rows)')
print('Nothing secret in either (no passwords; addresses masked). Read them first, then send both.')
