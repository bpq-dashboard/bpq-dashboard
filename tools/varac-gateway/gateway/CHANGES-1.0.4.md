# BPQ <-> VarAC Gateway 1.0.4: changes to N3MEL's 1.0.3

Built on Glenn's published 1.0.3 (his code, his layout); every change is marked
`1.0.4:` in the code and shown line by line in `diffs/`. LICENSE.md unchanged.
Tested 13 Dec 2026 against a simulated LinBPQ node, BBS and POP3 server and a
VarAC database, with 1.0.3 and 1.0.4 given the same messages.

## From Glenn's answers
- **VARNET** instead of VARACNET (BPQ keeps 6 characters of TO). VarAC users
  type `VARNET:W1AW`; `VARACNET:W1AW` is still accepted.
- **`SB VARNET@TPRFN`** as the default instead of `@USA`: hubs forward the
  TPRFN area only to TPRFN hubs and gateway stations. (The area name is a
  setting; TPRFN to agree the final name.)
- **Network bulletins off by default.** 5,000 bytes kept.
- **Daily limit:** `daily_limit_per_sender` (default 5 network bulletins per
  VarAC station per UTC day), counted only when the BBS accepts one.

## Found in testing 1.0.3
| Found | 1.0.4 |
| --- | --- |
| A line `/EXIT` (or `/ex now`) still ended the BBS message; `K 104` after it ran on the BBS | Any line starting with `/EX` (or `/AB`) becomes `> /EXIT`; other control characters removed |
| A real BPQ bulletin arrives as TO `VARACN` and wasn't recognised | Matched on the 6-character name (VARNET, or VARACN from older gateways) |
| Network bulletins were deleted from the BBS after staging | Kept on the BBS (they may still need to forward); the seen list stops a second copy |
| The seen list was a set trimmed at random | Kept in order, last 2,000 |
| Every message was downloaded each pass (with Retrieve Bulls, every bulletin) | Headers first with POP3 TOP; only VARAC/VARNET messages downloaded |
| A message with no text was staged empty and deleted | Left on the BBS, with a warning |
| `VARAC:K1ABC PACKET:W9XX` was staged as `PACKET:W9XX`, which the gateway would read back and post to the BBS | Staged as `PACKET -W9XX` |
| BBS titles repeated the PACKET: address | Title is just the subject words |
| A bulletin's staged subject/body kept the `TO: CALL` routing line | Removed from the top of the body |
| setup_gui rewrote [TPRFN_NETWORK] and dropped keys it has no field for | Keeps `daily_limit_per_sender`; defaults VARNET@TPRFN and off |

## Still open
- The TPRFN area name for VARNET (TPRFN suggested), and adding VARNET to the
  Forwarding Plan's TPRFN names: for Mark and the plan.
- A separate, non-sysop BBS account for the gateway (recommended).
