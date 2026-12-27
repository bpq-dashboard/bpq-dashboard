# APRS page: what's there, what's planned

Agreed with K1AJD on 2026-11-28, after N3MEL started using the APRS page.

## There now (1.6.1)

- Map of APRS-IS stations within `aprs.range_km` (default 80 km), tracks, PHG, WX/mobile/fixed filters, Browse
- Station Info card, the station named by callsign + roles (Node · BBS · Winlink), optional beacon (position or object, symbol BBS / node / Winlink)
- Messaging: inbox kept until deleted, automatic acks, delivery status, optional auto-reply, the bell (p2, p11)
- Objects and items under their own names, kills honoured, ambiguous positions, overlay symbols (Winlink W) (p14, p17)
- Mic-E and compressed positions (p19)
- Sound modem on AGW: RF-heard stations ringed, 📻 RF filter, Modems panel + monitor, settings on the page (p12, p13); optional transmit of messages / acks / auto-reply / beacon, only to stations heard on RF, 8 a minute (p18). Tested on the air 2026-11-29 (dashboard on Linux, UZ7HO SoundModem on a Windows PC).

## Planned, in order

| # | Feature | Notes | Effort |
|---|---|---|---|
| 1 | Net check-ins by APRS | `CHECKIN name location` to the BBS call: acked, logged with time and position, listed for net control (CSV/copy for the net log). Fits N3MEL's PKTNET. | M |
| 2 | Info commands | `INFO` (frequencies, hours from BBS Info), `MAIL` (mail waiting for the sender's call on the BBS, count only), `HELP`. Same loop protection as the auto-reply. | S–M |
| 6 | Conversations view | Inbox grouped by station, with search | S |
| 5 | Watch list | Toast (and optional email/BBS note) when chosen calls are heard | S |
| 7 | Bulletins | Send BLN0–9, one-off or scheduled (net reminders), with an expiry | S |
| 8 | Partners on the map | TPRFN forwarding partners with their own icon, distance and bearing | S |
| 3 | New-mail notices | Opt-in per user and off by default: "2 new msgs on <BBS>" by APRS when BBS mail arrives. Sysop switch + per-user list; never message bodies. | M |
| 4 | Local RF feed | DONE in 1.6.1 as an AGW client (receive in p12, optional transmit in p18). | — |

Phase 1 (1.6.2): 1, 2, 6. Phase 2: 5, 7, 8. Phase 3: 3. (4 done in 1.6.1, as AGW.)

## Found along the way

- **Objects and items**: DONE in 1.6.1 (p14): keyed by name, kills honoured,
  ambiguous positions read; overlay symbols drawn (p17).
- **Winlink gateways**: shown through the Winlink system's own APRS objects
  (from WINLINK, path TCPIP*,qAS,WLNK), confirmed on ARSSYSTEM against aprs.fi
  2026-11-29. A layer from LinBPQ's node list / Winlink's API is still an idea
  for gateways that don't appear on APRS.

## Limits to keep in mind

- APRS message text: 67 characters; no `|`, `~`, `{` in text
- Nothing is sent on RF unless transmit is switched on (Station > Modems); then only what the dashboard builds, to stations heard on RF, 8 frames a minute, digipeating only when the 🔁 digipeater is switched on (patch 1.6.1-p3)
- Any automatic answer must never answer another automatic answer
