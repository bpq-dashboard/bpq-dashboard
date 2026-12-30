<?php
/**
 * includes/settings-schema.php — the config.php settings that Admin > Settings
 * may change (v1.6.1-p57, asked by K1AJD).
 *
 * Only what is listed here can be overridden from the web page; everything
 * else in config.php is never read or written by it. Deliberately left out:
 * passwords, tokens, passcodes, the ntfy topic and server, API keys, the
 * database, the BBS login, host names and ports, file paths, the login /
 * security / CORS settings, and anything with nested lists of records
 * (nws.auto_post.routes and .also, watched stations). Those stay in config.php.
 * Also left out: settings that already have their own editor whose saved
 * file wins over config.php (bpq_settings_elsewhere() below), so a change
 * here could never be overruled without the sysop seeing why.
 *
 * Each field: 'k' dotted path in config.php, 't' type, 'l' label, 'h' help,
 * 'd' the default the dashboard uses when config.php doesn't set it, plus
 * per type: int/float min/max; choice 'o' => [value => label]; list 'p' item
 * pattern (and 'n' => true for whole numbers); string 'p' pattern, 'max'.
 * Group 'when': when a change takes effect.
 * /includes/ is 403 on the web; PHP require only.
 */
declare(strict_types=1);

function bpq_settings_schema(): array {
    static $s = null;
    if ($s !== null) return $s;
    $call = '^[A-Z0-9]{1,6}(-\d{1,2})?$';
    $call0 = '^([A-Z0-9]{1,6}(-\d{1,2})?)?$';
    $tri = ['auto' => 'Auto (on when installed)', 'true' => 'On', 'false' => 'Off'];
    $s = [
      ['id' => 'station', 'title' => 'Station', 'when' => 'At once, on every page.', 'fields' => [
        ['k' => 'station.callsign', 't' => 'string', 'l' => 'Callsign', 'p' => '^[A-Z0-9]{3,7}$', 'max' => 7, 'd' => 'YOURCALL', 'h' => 'Your callsign, upper case. Used by the BBS tools and shown on pages.'],
        ['k' => 'station.node', 't' => 'string', 'l' => 'Node', 'p' => $call, 'max' => 10, 'd' => '', 'h' => 'Your BPQ node call with SSID, e.g. K1AJD-4.'],
        ['k' => 'station.hub', 't' => 'string', 'l' => 'VARA HF hub', 'p' => $call0, 'max' => 10, 'd' => '', 'h' => 'Your VARA HF hub SSID (e.g. K1AJD-7), if you run one.'],
        ['k' => 'station.network', 't' => 'string', 'l' => 'Network name', 'p' => '^[A-Za-z0-9 ._\-]{0,24}$', 'max' => 24, 'd' => '', 'h' => 'Shown under the menu logo, e.g. TPRFN.'],
        ['k' => 'station.grid', 't' => 'string', 'l' => 'Grid square', 'p' => '^([A-Ra-r]{2}[0-9]{2}([A-Xa-x]{2})?)?$', 'max' => 6, 'd' => '', 'h' => 'Maidenhead locator, 4 or 6 characters. Public pages show only the first 4.'],
        ['k' => 'station.lat', 't' => 'float', 'l' => 'Latitude', 'min' => -90, 'max' => 90, 'd' => 0.0, 'h' => 'Decimal degrees, north positive.'],
        ['k' => 'station.lon', 't' => 'float', 'l' => 'Longitude', 'min' => -180, 'max' => 180, 'd' => 0.0, 'h' => 'Decimal degrees, east positive (USA is negative).'],
        ['k' => 'station.email', 't' => 'string', 'l' => 'Email shown on About', 'p' => '^([^\s@<>"]+@[^\s@<>"]+\.[A-Za-z]{2,})?$', 'max' => 120, 'd' => '', 'h' => 'Shown on the About page and map popup. Leave empty to show none.'],
      ]],
      ['id' => 'pages', 'title' => 'Pages and features', 'when' => 'At once (reload the page).', 'fields' => [
        ['k' => 'pages.telnet', 't' => 'bool', 'l' => 'Telnet Client', 'd' => true, 'h' => 'Station > Telnet (bpq-telnet service).'],
        ['k' => 'pages.chat', 't' => 'bool', 'l' => 'Chat', 'd' => true, 'h' => 'Needs BPQ Chat in this LinBPQ.'],
        ['k' => 'pages.aprs', 't' => 'bool', 'l' => 'APRS map', 'd' => true, 'h' => 'Shows the APRS Map page in the menu. Turn off if you do not use APRS.'],
        ['k' => 'pages.vara', 't' => 'bool', 'l' => 'VARA HF Terminal', 'd' => true, 'h' => 'Shows the VARA HF Terminal page (keyboard chat over VARA HF) in the menu.'],
        ['k' => 'pages.vara_validator', 't' => 'bool', 'l' => 'VARA callsign check page', 'd' => false, 'h' => 'Shows the VARA callsign check page, which lists which stations may connect over VARA. Most stations leave it off.'],
        ['k' => 'pages.varac_gateway', 't' => 'bool', 'l' => 'Admin > VarAC Gateway', 'd' => false, 'h' => 'For the BPQ-VarAC gateway add-on.'],
        ['k' => 'features.bbs_read', 't' => 'bool', 'l' => 'Read BBS mail', 'd' => true, 'h' => 'Email Client and message lists.'],
        ['k' => 'features.bbs_write', 't' => 'bool', 'l' => 'Send BBS mail', 'd' => true, 'h' => 'Email Client sending.'],
        ['k' => 'features.nws_post', 't' => 'bool', 'l' => 'NWS page Post buttons', 'd' => true, 'h' => 'Posting by hand from the Weather page (not the automatic posting).'],
        ['k' => 'radio.enabled', 't' => 'bool', 'l' => 'Radio (flrig) pages', 'd' => true, 'h' => 'Off = Rig pages hidden and no frequency history.'],
        ['k' => 'radio.bpq_radio', 't' => 'int', 'l' => 'bpq32.cfg RADIO number for the scan list', 'min' => 0, 'max' => 32, 'd' => 0, 'h' => '0 = the first flrig RADIO block.'],
        ['k' => 'radio.max_power', 't' => 'int', 'l' => 'Highest power the Rig page may set (W)', 'min' => 0, 'max' => 1500, 'd' => 0, 'h' => '0 = the Rig page does not set power.'],
        ['k' => 'logging.enabled', 't' => 'bool', 'l' => 'Dashboard debug logging', 'd' => false, 'h' => 'Writes extra detail about what the pages do to the dashboard log. Only turn on while chasing a problem; it makes the log grow quickly.'],
        ['k' => 'rate_limit.enabled', 't' => 'bool', 'l' => 'Rate limit the APIs', 'd' => false, 'h' => 'Useful when the dashboard is on the open internet.'],
      ]],
      ['id' => 'public', 'title' => 'Live status for your web site', 'when' => 'Within a minute.', 'fields' => [
        ['k' => 'public_status.enabled', 't' => 'bool', 'l' => 'Share live status (public-status.php)', 'd' => false, 'h' => 'Counts, states and times only: no addresses, ports, passwords or message contents.'],
        ['k' => 'public_status.sessions', 't' => 'int', 'l' => 'Recent RF sessions listed', 'min' => 1, 'max' => 12, 'd' => 6, 'h' => 'How many recent radio sessions (who, when, how long) the live status shows on your web site.'],
      ]],
      ['id' => 'notify', 'title' => 'Phone alerts (ntfy)', 'when' => 'At the next check (every 2 minutes). The topic, server and token stay in config.php.', 'fields' => [
        ['k' => 'notify.enabled', 't' => 'bool', 'l' => 'Phone alerts on', 'd' => false, 'h' => 'Needs notify.ntfy_topic in config.php.'],
        ['k' => 'notify.watch.node', 't' => 'bool', 'l' => 'Watch: LinBPQ node', 'd' => true, 'h' => 'Alert when LinBPQ stops running or stops answering on its telnet port.'],
        ['k' => 'notify.watch.modems', 't' => 'bool', 'l' => 'Watch: modems', 'd' => true, 'h' => 'Alert when a radio modem LinBPQ uses (VARA HF, Data2G, Mercury, VHF packet) is not connected.'],
        ['k' => 'notify.watch.radio', 't' => 'bool', 'l' => 'Watch: radio (flrig)', 'd' => true, 'h' => 'Alert when flrig (the program that talks to the radio) stops answering.'],
        ['k' => 'notify.watch.partners', 't' => 'bool', 'l' => 'Watch: paused partners', 'd' => true, 'h' => 'Alert when the Connect Watchdog pauses a forwarding partner because its connects keep failing.'],
        ['k' => 'notify.watch.disk', 't' => 'bool', 'l' => 'Watch: disk space', 'd' => true, 'h' => 'Alert when free space on the computer\'s disk falls below the amount set under "Alert below free disk".'],
        ['k' => 'notify.watch.database', 't' => 'bool', 'l' => 'Watch: database', 'd' => true, 'h' => 'Alert when the dashboard\'s database stops answering.'],
        ['k' => 'notify.watch.devices', 't' => 'bool', 'l' => 'Watch: USB sound card / serial port', 'd' => true, 'h' => 'Alert when a USB sound card or USB serial cable the station used in the last week is missing, for example a Digirig that came unplugged.'],
        ['k' => 'notify.watch.vhf_heard', 't' => 'bool', 'l' => 'Watch: VHF port silent', 'd' => true, 'h' => 'Alert when a VHF/UHF packet port has heard no station for the hours set under "VHF port silent after".'],
        ['k' => 'notify.watch.hf_aprs', 't' => 'bool', 'l' => 'Watch: HF APRS beacon', 'd' => true, 'h' => 'Not going out (held), or not heard by any iGate. Only while HF beacons are on.'],
        ['k' => 'notify.grace_minutes', 't' => 'int', 'l' => 'Grace period (minutes)', 'min' => 0, 'max' => 240, 'd' => 10, 'h' => 'A problem must last this long before an alert.'],
        ['k' => 'notify.vhf_silent_hours', 't' => 'float', 'l' => 'VHF port silent after (hours)', 'min' => 0, 'max' => 720, 'd' => 12, 'h' => '0 = off.'],
        ['k' => 'notify.hf_unheard_hours', 't' => 'float', 'l' => 'HF APRS beacon not heard after (hours)', 'min' => 0, 'max' => 168, 'd' => 12, 'h' => 'Beacons sent this long and no iGate passed one on. 0 = off.'],
        ['k' => 'notify.netrom_watch', 't' => 'string', 'l' => 'NET/ROM neighbours to watch', 'p' => 'e.g. N0CALL-7 W1AW-7', 'max' => 200, 'd' => '', 'h' => 'Neighbour node calls, with SSID as in ROUTES, separated by spaces. An alert when one has not been linked for the minutes below. Empty = off. Admin > NET/ROM shows how steady each link is.'],
        ['k' => 'notify.netrom_down_minutes', 't' => 'int', 'l' => 'NET/ROM neighbour not linked after (minutes)', 'min' => 10, 'max' => 1440, 'd' => 30, 'h' => 'Checked every 10 minutes (netrom-history.timer), so use 20 or more.'],
        ['k' => 'notify.disk_min_gb', 't' => 'float', 'l' => 'Alert below free disk (GB)', 'min' => 0.1, 'max' => 10000, 'd' => 2, 'h' => 'Free disk space, in gigabytes, below which the disk alert is sent.'],
      ]],
      ['id' => 'daily', 'title' => 'Daily sysop report', 'when' => 'Next report (06:40).', 'fields' => [
        ['k' => 'daily_report.enabled', 't' => 'bool', 'l' => 'Send the daily report', 'd' => true, 'h' => 'One private BBS message a day with what needs attention.'],
        ['k' => 'daily_report.to', 't' => 'string', 'l' => 'Send to (BBS call)', 'p' => $call0, 'max' => 10, 'd' => '', 'h' => 'Empty = Stalled Mail notify_to, else your callsign.'],
        ['k' => 'daily_report.ntfy', 't' => 'bool', 'l' => 'Also a phone summary', 'd' => false, 'h' => 'Also sends a short version of the daily report to your phone.'],
        ['k' => 'daily_report.fold_stalled', 't' => 'bool', 'l' => 'Include Stalled Mail (no separate message)', 'd' => true, 'h' => 'Puts the Stalled Mail summary inside the daily report instead of sending it as its own message.'],
      ]],
      ['id' => 'nws', 'title' => 'NWS weather posting', 'when' => 'Next run (every 5 minutes). Routes and extra copies (routes, also) stay in config.php.', 'fields' => [
        ['k' => 'nws.post_destination', 't' => 'string', 'l' => 'Weather page Post address', 'p' => '^[A-Z0-9#.@\-]{0,40}$', 'max' => 40, 'd' => 'WX@ALLUS', 'h' => 'Default address for the Post buttons.'],
        ['k' => 'nws.auto_post.enabled', 't' => 'bool', 'l' => 'Post alerts automatically', 'd' => false, 'h' => 'Posts National Weather Service alerts for your area to the BBS as bulletins, without you doing anything. Off until you turn it on.'],
        ['k' => 'nws.auto_post.call_areas', 't' => 'list', 'l' => 'Call areas', 'p' => '^[0-9]$', 'd' => [], 'h' => 'FCC call districts, e.g. 4. Each goes to the route address below.'],
        ['k' => 'nws.auto_post.route_destination', 't' => 'string', 'l' => 'Address per call area', 'p' => '^[A-Za-z0-9#.@{}\-]{0,40}$', 'max' => 40, 'd' => 'WX@RN{n}BBS', 'h' => '{n} = the district number.'],
        ['k' => 'nws.auto_post.area', 't' => 'string', 'l' => 'Single state (old style)', 'p' => '^([A-Z]{2})?$', 'max' => 2, 'd' => '', 'h' => 'Only when no call areas are set.'],
        ['k' => 'nws.auto_post.destination', 't' => 'string', 'l' => 'Single-state address', 'p' => '^[A-Z0-9#.@\-]{0,40}$', 'max' => 40, 'd' => '', 'h' => 'Empty = WX@<state>.'],
        ['k' => 'nws.auto_post.events', 't' => 'list', 'l' => 'Events (names ending in)', 'p' => '^[A-Za-z ]{2,40}$', 'd' => ['Warning', 'Watch'], 'h' => 'e.g. Warning, Watch.'],
        ['k' => 'nws.auto_post.exclude', 't' => 'list', 'l' => 'Never post these', 'p' => '^[A-Za-z \/\-]{2,60}$', 'd' => [], 'h' => 'Exact event names, e.g. Red Flag Warning.'],
        ['k' => 'nws.auto_post.immediate', 't' => 'list', 'l' => 'Post at once (event words)', 'p' => '^[A-Za-z ]{2,40}$', 'd' => ['Tornado', 'Severe Thunderstorm', 'Flash Flood', 'Hurricane', 'Tropical Storm', 'Storm Surge', 'Extreme Wind', 'Tsunami', 'Blizzard', 'Ice Storm'], 'h' => 'Everything else waits for the digest.'],
        ['k' => 'nws.auto_post.digest_times', 't' => 'list', 'l' => 'Digest times', 'p' => '^([01][0-9]|2[0-3]):[0-5][0-9]$', 'd' => [], 'h' => 'HH:MM in the bulletin time zone, e.g. 06:00, 18:00. Empty = everything posts as it is issued.'],
        ['k' => 'nws.auto_post.changes_every_minutes', 't' => 'int', 'l' => 'Changes bulletin at most every (minutes)', 'min' => 0, 'max' => 1440, 'd' => 0, 'h' => 'Only with digest times. 0 = no changes bulletins between digests.'],
        ['k' => 'nws.auto_post.withdraw_when_over', 't' => 'list', 'l' => 'Withdraw when over', 'p' => '^[A-Za-z ]{2,40}$', 'd' => ['Tornado'], 'h' => 'Bulletins of these kinds are killed once NWS says the alert is over.'],
        ['k' => 'nws.auto_post.watch_hold_minutes', 't' => 'int', 'l' => 'Hold a watch for other offices (minutes)', 'min' => 0, 'max' => 120, 'd' => 10, 'h' => 'When several weather offices each issue part of the same watch, waits this long after the first part so they can be posted as one bulletin. 0 posts at once.'],
        ['k' => 'nws.auto_post.max_per_run', 't' => 'int', 'l' => 'Most bulletins per run', 'min' => 1, 'max' => 100, 'd' => 10, 'h' => 'The most weather bulletins posted in one run (every 5 minutes), so a big outbreak cannot flood the BBS.'],
        ['k' => 'nws.auto_post.max_bytes', 't' => 'int', 'l' => 'Longest bulletin (bytes)', 'min' => 500, 'max' => 20000, 'd' => 2500, 'h' => 'Longest weather bulletin, in bytes. Longer alerts are shortened, with a note saying where to read the rest.'],
        ['k' => 'nws.auto_post.digest_max_bytes', 't' => 'int', 'l' => 'Longest digest message (bytes)', 'min' => 1000, 'max' => 20000, 'd' => 4500, 'h' => 'A longer digest is sent in parts (1/2, 2/2), nothing left out. Keep it about 300 below the smallest bulletin limit in your partners\' connect scripts (MSGTYPES ... B5000 = 5000 bytes): BPQ never forwards a bulletin over that limit but keeps it counted in the queue.'],
        ['k' => 'nws.auto_post.timezone', 't' => 'choice', 'l' => 'Bulletin time zone', 'o' => ['America/New_York' => 'Eastern', 'America/Chicago' => 'Central', 'America/Denver' => 'Mountain', 'America/Phoenix' => 'Arizona', 'America/Los_Angeles' => 'Pacific', 'America/Anchorage' => 'Alaska', 'Pacific/Honolulu' => 'Hawaii', 'America/Puerto_Rico' => 'Atlantic (Puerto Rico)', 'UTC' => 'UTC'], 'd' => 'America/New_York', 'h' => 'The time zone used for the times written inside weather bulletins.'],
      ]],
      ['id' => 'hfpath', 'title' => 'HF path test', 'when' => 'Next run (every 15 minutes).', 'fields' => [
        ['k' => 'hf_path_test.enabled', 't' => 'bool', 'l' => 'HF path test on', 'd' => false, 'h' => 'Turns the HF path test on. It checks now and then that each partner can still be reached by radio. Off until you turn it on; then it only watches until "live" is also on.'],
        ['k' => 'hf_path_test.live', 't' => 'bool', 'l' => 'Live (transmit)', 'd' => false, 'h' => 'Off = watch only: says what it would test.'],
        ['k' => 'hf_path_test.partners', 't' => 'list', 'l' => 'Partners to test', 'p' => '^[A-Z0-9\-]{1,12}$', 'd' => [], 'h' => 'linmail.cfg partner names. Empty = every partner with an HF line.'],
        ['k' => 'hf_path_test.exclude', 't' => 'list', 'l' => 'Never test', 'p' => '^[A-Z0-9\-]{1,12}$', 'd' => [], 'h' => 'Partners never tested, one callsign per line.'],
        ['k' => 'hf_path_test.min_hours', 't' => 'int', 'l' => 'Test after (hours, from)', 'min' => 6, 'max' => 168, 'd' => 24, 'h' => 'With no successful HF session for between this…'],
        ['k' => 'hf_path_test.max_hours', 't' => 'int', 'l' => 'Test after (hours, to)', 'min' => 6, 'max' => 240, 'd' => 36, 'h' => '…and this many hours.'],
        ['k' => 'hf_path_test.max_tests_per_day', 't' => 'int', 'l' => 'Most test calls a day', 'min' => 1, 'max' => 48, 'd' => 8, 'h' => 'The most test calls in one day, all partners together.'],
        ['k' => 'hf_path_test.min_gap_minutes', 't' => 'int', 'l' => 'Least time between tests (minutes)', 'min' => 5, 'max' => 720, 'd' => 60, 'h' => 'The least time between two tests, so the radio is never kept busy with tests.'],
        ['k' => 'hf_path_test.busy_retries', 't' => 'int', 'l' => 'Retries when the channel is busy', 'min' => 1, 'max' => 10, 'd' => 3, 'h' => 'If the frequency is in use, how many times to try again before giving up for now.'],
        ['k' => 'hf_path_test.busy_wait_minutes', 't' => 'int', 'l' => 'Wait after busy (minutes)', 'min' => 1, 'max' => 60, 'd' => 5, 'h' => 'How long to wait after "channel busy" before trying again.'],
        ['k' => 'hf_path_test.notify_after', 't' => 'int', 'l' => 'Phone alert after failures in a row', 'min' => 1, 'max' => 10, 'd' => 2, 'h' => 'How many failed tests in a row to the same partner before your phone is told.'],
        ['k' => 'hf_path_test.timeout', 't' => 'int', 'l' => 'Connect timeout (seconds)', 'min' => 30, 'max' => 600, 'd' => 150, 'h' => 'How long a test waits for the partner to answer before calling it a failure.'],
      ]],
      ['id' => 'netsnap', 'title' => 'Network map picture', 'when' => 'Next run (every 30 minutes).', 'fields' => [
        ['k' => 'network_snapshot.enabled', 't' => 'bool', 'l' => 'Draw the network map picture', 'd' => true, 'h' => 'img/network-snapshot.webp for a home page, redrawn every 30 minutes (only where the network map runs).'],
        ['k' => 'network_snapshot.width', 't' => 'int', 'l' => 'Picture width (pixels)', 'min' => 600, 'max' => 2000, 'd' => 1000, 'h' => 'Width of the network map picture made for your web site, in pixels.'],
      ]],
      ['id' => 'aprsmail', 'title' => 'APRS mail-waiting notices', 'when' => 'Within 5 minutes.', 'fields' => [
        ['k' => 'aprs_mail_notify.enabled', 't' => 'bool', 'l' => 'Tell listed stations on APRS when personal mail waits for them', 'd' => false, 'h' => 'Sent on APRS-IS as the station\'s APRS call; iGates near them pass it on. Needs a verified APRS-IS login.'],
        ['k' => 'aprs_mail_notify.calls', 't' => 'list', 'l' => 'Calls to tell', 'p' => '^[A-Za-z0-9]{3,7}(-[0-9]{1,2})?$', 'd' => [], 'h' => 'Only these get notices. N0CALL = the SSID last heard from it (else no SSID); N0CALL-9 = always that one.'],
        ['k' => 'aprs_mail_notify.remind_hours', 't' => 'int', 'l' => 'Remind every (hours, 0 = never)', 'min' => 0, 'max' => 168, 'd' => 24, 'h' => 'While the mail is still unread. A new message is always told at once.'],
        ['k' => 'aprs_mail_notify.hint', 't' => 'string', 'l' => 'How to connect (added to the notice)', 'max' => 30, 'd' => '', 'h' => 'e.g. C K1AJD-4 3.596/7.1032. Whole words that fit in APRS\'s 67 characters.'],
      ]],
      ['id' => 'visitors', 'title' => 'Visitors', 'when' => 'Next run (every 10 minutes).', 'fields' => [
        ['k' => 'visitor_stats.enabled', 't' => 'bool', 'l' => 'Count visits to the web sites', 'd' => true, 'h' => 'Admin > Visitors, from nginx\'s logs. No IP addresses are kept.'],
        ['k' => 'visitor_stats.keep_days', 't' => 'int', 'l' => 'Keep page views for (days)', 'min' => 7, 'max' => 400, 'd' => 90, 'h' => 'Daily totals are kept for good.'],
        ['k' => 'visitor_stats.include_lan', 't' => 'bool', 'l' => 'Count visits from your own LAN', 'd' => false, 'h' => 'Counts visits from computers on your own home network too. Normally off, so your own visits do not count.'],
        ['k' => 'visitor_stats.exclude_ips', 't' => 'list', 'l' => 'Never count these addresses', 'p' => '^[0-9A-Fa-f.:]{2,45}(\\/[0-9]{1,3})?$', 'd' => [], 'h' => 'e.g. your phone\'s or your IPv6 network (2001:db8:1:2::/64). Not shown on any page.'],
      ]],
      ['id' => 'probe', 'title' => 'VHF test connects (link probe)', 'when' => 'Next run (every 5 minutes).', 'fields' => [
        ['k' => 'link_probe.enabled', 't' => 'bool', 'l' => 'Test connects on', 'd' => true, 'h' => 'For watched stations with "Test connect" set.'],
        ['k' => 'link_probe.offset_minutes', 't' => 'int', 'l' => 'Minutes into each slot', 'min' => 0, 'max' => 59, 'd' => 7, 'h' => 'How many minutes after the start of each time slot the VHF test connect is made (7 = 00:07, 04:07 ... UTC), to stay clear of other scheduled jobs.'],
        ['k' => 'link_probe.timeout', 't' => 'int', 'l' => 'Connect timeout (seconds)', 'min' => 30, 'max' => 600, 'd' => 150, 'h' => 'How long a VHF test connect waits for an answer before calling it a failure.'],
      ]],
      ['id' => 'wpguard', 'title' => 'White Pages guard', 'when' => 'Next run (every 15 minutes). Admin > White Pages Check shows what it would do.', 'fields' => [
        ['k' => 'wp_guard.enabled', 't' => 'bool', 'l' => 'Correct bad White Pages records automatically', 'd' => false, 'h' => 'Before your BBS sends its nightly WP update: deletes records named after a region (#NNJ), clears QTHs that are notes (via AREDN Mesh), mends home BBS addresses that are whole mail addresses, written backwards or have spaces. Through BPQ\'s own White Pages editor; the corrections go out to your partners as user-entered. Off: only a preview.'],
        ['k' => 'wp_guard.lookup_fixes', 't' => 'bool', 'l' => 'Also complete home BBS addresses from other records', 'd' => false, 'h' => 'A home BBS with no continent (N0CALL.#NNJ.NJ) completed with the full address other records give that BBS. Usually right, but a guess: off by default.'],
        ['k' => 'wp_guard.max_per_run', 't' => 'int', 'l' => 'Most changes a run', 'min' => 1, 'max' => 200, 'd' => 25, 'h' => 'The guard runs every 15 minutes; the rest wait for the next run.'],
      ]],
      ['id' => 'stalled', 'title' => 'Stalled Mail', 'when' => 'Next page load / daily summary.', 'fields' => [
        ['k' => 'stalled_mail.min_days', 't' => 'int', 'l' => 'Count messages older than (days)', 'min' => 1, 'max' => 365, 'd' => 15, 'h' => 'A message waiting to be forwarded or picked up for longer than this is listed as stalled.'],
        ['k' => 'stalled_mail.max_days', 't' => 'int', 'l' => 'List apart after (days)', 'min' => 2, 'max' => 730, 'd' => 30, 'h' => 'Messages waiting longer than this are counted in a separate "older" group, so very old mail does not crowd the list.'],
        ['k' => 'stalled_mail.notify_bbs', 't' => 'bool', 'l' => 'Daily summary as a BBS message', 'd' => true, 'h' => 'Sends the daily Stalled Mail summary to you as a BBS message.'],
        ['k' => 'stalled_mail.notify_to', 't' => 'string', 'l' => 'Summary to (BBS call)', 'p' => $call0, 'max' => 10, 'd' => '', 'h' => 'Empty = your callsign.'],
        ['k' => 'stalled_mail.notify_ntfy', 't' => 'bool', 'l' => 'Summary to the phone', 'd' => true, 'h' => 'Sends the daily Stalled Mail summary to your phone.'],
        ['k' => 'stalled_mail.send_when_empty', 't' => 'bool', 'l' => 'Send even when nothing is stalled', 'd' => false, 'h' => 'Sends the daily summary even on days when nothing is stalled, so you know it ran.'],
        ['k' => 'stalled_mail.ignore_to', 't' => 'list', 'l' => 'Never list mail to', 'p' => '^[A-Z0-9\-]{1,12}$', 'd' => ['WP'], 'h' => 'Mail to these addresses is never listed as stalled, one per line. WP (White Pages updates) is ignored by default.'],
      ]],
      ['id' => 'aprs', 'title' => 'APRS and packet ports', 'when' => 'After the APRS service restarts (sudo systemctl restart bpq-aprs).', 'fields' => [
        ['k' => 'aprs.range_km', 't' => 'int', 'l' => 'Map range (km)', 'min' => 5, 'max' => 2000, 'd' => 80, 'h' => 'How far around your station, in kilometres, the APRS map shows stations from the internet (APRS-IS). 80 km is about 50 miles.'],
        ['k' => 'aprs.filter', 't' => 'string', 'l' => 'APRS-IS server filter', 'p' => '^[A-Za-z0-9\/\-+.* ]{0,120}$', 'max' => 120, 'd' => '', 'h' => 'Empty = a circle of the map range around you.'],
        ['k' => 'vhf.ports', 't' => 'list', 'l' => 'VHF packet ports (BPQ port numbers)', 'p' => '^[0-9]{1,2}$', 'n' => true, 'd' => [], 'h' => 'LinBPQ port numbers of your VHF/UHF packet ports, one per line. Empty = the dashboard works them out itself; set them only if it gets them wrong.'],
        ['k' => 'vhf.varafm_ports', 't' => 'list', 'l' => 'VARA FM ports (BPQ port numbers)', 'p' => '^[0-9]{1,2}$', 'n' => true, 'd' => [], 'h' => 'LinBPQ port numbers of your VARA FM ports, one per line. Empty = worked out by the dashboard.'],
      ]],
      ['id' => 'modems', 'title' => 'Modems', 'when' => 'Next page load.', 'fields' => [
        ['k' => 'mercury.enabled', 't' => 'choice', 'l' => 'Mercury', 'o' => $tri, 'd' => 'auto', 'h' => 'Shows the Mercury modem on the pages: auto = only when Mercury is found on this computer (its log, its TNC port or a LinBPQ port), on = always, off = never.'],
        ['k' => 'mercury.in_headlines', 't' => 'bool', 'l' => 'Mercury in the headline figures', 'd' => false, 'h' => 'Counts Mercury sessions in the main HF figures (sessions, hours) on RF Connections. Off = shown separately.'],
        ['k' => 'data2g.enabled', 't' => 'choice', 'l' => 'Data2G', 'o' => $tri, 'd' => 'auto', 'h' => 'Shows the Data2G modem on the pages: auto = only when Data2G is found on this computer (its log, service or TNC port), on = always, off = never.'],
        ['k' => 'data2g.in_headlines', 't' => 'bool', 'l' => 'Data2G in the headline figures', 'd' => false, 'h' => 'Counts Data2G sessions in the main HF figures on RF Connections. Off = shown separately.'],
        ['k' => 'openhf.enabled', 't' => 'choice', 'l' => 'open-hf-2800', 'o' => $tri, 'd' => 'auto', 'h' => 'Shows the open-hf-2800 modem on the pages: auto = only when its service or a LinBPQ port named open-hf is found, on = always, off = never.'],
        ['k' => 'vara_validator.allow', 't' => 'list', 'l' => 'VARA callsign check: always accept', 'p' => $call, 'd' => [], 'h' => 'Callsigns the VARA callsign check always accepts, one per line.'],
        ['k' => 'vara_validator.deny', 't' => 'list', 'l' => 'VARA callsign check: always refuse', 'p' => $call, 'd' => ['NOCALL', 'TEST', 'N0CALL', 'INVALID'], 'h' => 'Callsigns the VARA callsign check always refuses, one per line (test and placeholder calls by default).'],
        ['k' => 'vara_remote.enabled', 't' => 'bool', 'l' => 'Send the VARA log to the TPRFN server', 'd' => false, 'h' => 'Its address stays in config.php.'],
      ]],
      ['id' => 'mail', 'title' => 'BBS mail and messages', 'when' => 'Next run / page load.', 'fields' => [
        ['k' => 'bbs.timeout', 't' => 'int', 'l' => 'BBS connection timeout (seconds)', 'min' => 5, 'max' => 300, 'd' => 30, 'h' => 'The BBS login itself stays in config.php.'],
        ['k' => 'messages.bulletin_list_recent', 't' => 'int', 'l' => 'Bulletins in the quick list', 'min' => 10, 'max' => 2000, 'd' => 100, 'h' => 'How many of the newest messages the background job asks the BBS for when it needs more than the quick list.'],
        ['k' => 'messages.bulletin_full_list_hours', 't' => 'int', 'l' => 'Full bulletin list every (hours)', 'min' => 1, 'max' => 168, 'd' => 24, 'h' => 'How often the background job asks the BBS for the complete bulletin list (it is long, so not every run).'],
        ['k' => 'messages.list_quick', 't' => 'int', 'l' => 'Messages in a quick listing', 'min' => 5, 'max' => 500, 'd' => 25, 'h' => 'How many of the newest messages the background job asks the BBS for on a normal run (every 5 minutes).'],
        ['k' => 'bbs_mail.bulletin_days', 't' => 'int', 'l' => 'Keep bulletins in the mail store (days)', 'min' => 1, 'max' => 3650, 'd' => 90, 'h' => 'How many days bulletins are kept in the Email Client\'s mail store. Personal mail and starred bulletins are not removed.'],
        ['k' => 'bbs_mail.wait_for_text_hours', 't' => 'int', 'l' => 'Wait for message text (hours)', 'min' => 1, 'max' => 720, 'd' => 48, 'h' => 'Then a message is copied without its text.'],
        ['k' => 'bbs_mail.bulletins', 't' => 'bool', 'l' => 'Copy bulletins to the mail store', 'd' => true, 'h' => 'Off = personal and NTS mail only.'],
        ['k' => 'system_logs.history_days', 't' => 'int', 'l' => 'Keep system-log history (days)', 'min' => 7, 'max' => 3650, 'd' => 90, 'h' => 'How many days of System Logs history the dashboard keeps.'],
        ['k' => 'backup.max_age_hours', 't' => 'int', 'l' => 'Warn when the last backup is older than (hours)', 'min' => 1, 'max' => 720, 'd' => 36, 'h' => 'System Audit warns when the last backup is older than this many hours.'],
        ['k' => 'varac_gateway.bulletin_name', 't' => 'string', 'l' => 'VarAC gateway bulletin name', 'p' => '^[A-Z0-9]{0,6}$', 'max' => 6, 'd' => 'VARNET', 'h' => 'The bulletin name your VarAC gateway uses, so the VarAC Gateway page can find its messages.'],
        ['k' => 'varac_gateway.days', 't' => 'int', 'l' => 'VarAC gateway page: days shown', 'min' => 1, 'max' => 365, 'd' => 14, 'h' => 'How many days the VarAC Gateway page shows.'],
      ]],
    ];
    return $s;
}

/** Settings with their own editor elsewhere (shown on the page as pointers). */
function bpq_settings_elsewhere(): array {
    return [
        ['what' => 'Connect Watchdog (failed attempts, pause length, restart sharing, never-pause list)', 'where' => '⚙ Dashboard Settings → Watchdog', 'file' => 'data/settings.json'],
        ['what' => 'Propagation scheduler and storm monitor', 'where' => '⚙ Dashboard Settings', 'file' => 'data/settings.json'],
        ['what' => 'Sound modem (AGW): on/off, address, ports, transmit', 'where' => 'Station → Modems → ⚙ Settings', 'file' => 'data/agw-settings.json'],
        ['what' => "VARA HF's KISS port (APRS over HF), iGate, HF transmit", 'where' => 'Station → Modems → VARA HF APRS ⚙', 'file' => 'data/kiss-hf-settings.json'],
        ['what' => 'Watched stations, test connects, live MHeard', 'where' => 'Maintenance → Watched stations', 'file' => 'data/system-logs.json'],
        ['what' => 'Forwarding partners for RF Connections', 'where' => 'RF Connections, or the Maintenance partners editor', 'file' => 'data/stations/partners.json'],
    ];
}

/** Field definitions by dotted path. */
function bpq_settings_fields(): array {
    static $f = null;
    if ($f !== null) return $f;
    $f = [];
    foreach (bpq_settings_schema() as $g) foreach ($g['fields'] as $x) $f[$x['k']] = $x + ['group' => $g['id']];
    return $f;
}
