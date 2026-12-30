<?php
/**
 * includes/notify.php — v1.6.1-p21: push notifications to the sysop's phone
 * through ntfy (https://ntfy.sh or your own ntfy server).
 *
 * config.php:
 *   'notify' => [
 *       'enabled'     => true,
 *       'ntfy_server' => 'https://ntfy.sh',
 *       'ntfy_topic'  => 'BPQ-Dashboard-YOURCALL-x7f3q9',   // private: anyone who knows it can read it
 *       'ntfy_token'  => '',                                // access token for a protected topic (optional)
 *       'watch'       => ['node' => true, 'modems' => true, 'radio' => true, 'partners' => true,
 *                         'disk' => true, 'database' => true, 'devices' => true, 'vhf_heard' => true,
 *                         'hf_aprs' => true],         // p69: HF APRS beacon going out and heard
 *       'vhf_silent_hours' => 12,   // VHF port heard nobody this long (0 = off), p23
 *       'hf_unheard_hours' => 12,   // HF APRS beacons sent this long and no iGate heard one (0 = off), p69
 *       'netrom_watch' => 'KE4QCM-7 N3MEL-7',   // NET/ROM neighbours that should stay linked (empty = off), 1.6.2-p3
 *       'netrom_down_minutes' => 30,            // ... alert when one has not been linked this long
 *       'grace_minutes' => 10,      // a problem must last this long before you hear about it
 *       'disk_min_gb'   => 2,
 *   ],
 *
 * Messages carry names and times only: never addresses, ports, passwords or paths.
 * /includes/ is 403 on the web; PHP require only.
 */
require_once __DIR__ . '/station-config.php';

function bpq_notify_settings(): array {
    $c = bpq_config_section('notify');
    $w = (array)($c['watch'] ?? []);
    $on = fn($k) => !array_key_exists($k, $w) || (bool)$w[$k];
    $topic = trim((string)($c['ntfy_topic'] ?? ''));
    return [
        'enabled' => !empty($c['enabled']) && $topic !== '',
        'server'  => rtrim(trim((string)($c['ntfy_server'] ?? '')) ?: 'https://ntfy.sh', '/'),
        'topic'   => $topic,
        'token'   => trim((string)($c['ntfy_token'] ?? '')),
        'watch'   => ['node' => $on('node'), 'modems' => $on('modems'), 'radio' => $on('radio'),
                      'partners' => $on('partners'), 'disk' => $on('disk'), 'database' => $on('database'),
                      'devices' => $on('devices'), 'vhf_heard' => $on('vhf_heard'),          // p23
                      'hf_aprs' => $on('hf_aprs')],                                          // p69
        'grace'   => max(0, min(240, (int)($c['grace_minutes'] ?? 10))),
        'disk_gb' => max(0.1, (float)($c['disk_min_gb'] ?? 2)),
        'vhf_silent_h' => max(0, min(720, (float)($c['vhf_silent_hours'] ?? 12))),   // p23; 0 = off
        'hf_unheard_h' => max(0, min(168, (float)($c['hf_unheard_hours'] ?? 12))),   // p69; 0 = off
        'netrom_watch' => array_values(array_unique(array_filter(preg_split('/[\s,;]+/', strtoupper(is_array($c['netrom_watch'] ?? null) ? implode(' ', $c['netrom_watch']) : (string)($c['netrom_watch'] ?? ''))),
                              fn($x) => (bool)preg_match('/^[A-Z0-9]{1,6}(-\d{1,2})?$/', $x)))),   // 1.6.2-p3; empty = off
        'netrom_down_m' => max(10, min(1440, (int)($c['netrom_down_minutes'] ?? 30))),
    ];
}

/** The topic with its middle hidden, for pages and logs. */
function bpq_notify_topic_hint(string $topic): string {
    $n = strlen($topic);
    if ($n <= 6) return str_repeat('•', $n);
    return substr($topic, 0, min(14, $n - 4)) . '…' . substr($topic, -2);
}

/**
 * Send one notification. $priority 1-5 (3 = default, 4 = high, 5 = urgent);
 * $tags: ntfy emoji short codes (e.g. 'warning', 'white_check_mark').
 * Returns ['ok' => bool, 'error' => string|null].
 */
function bpq_notify_send(string $title, string $message, int $priority = 3, array $tags = []): array {
    $s = bpq_notify_settings();
    if ($s['topic'] === '') return ['ok' => false, 'error' => "no ntfy topic in config.php 'notify'"];
    if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $s['topic'])) return ['ok' => false, 'error' => 'the ntfy topic may hold only letters, digits, - and _ (up to 64)'];
    if (!preg_match('#^https?://[A-Za-z0-9.-]+(:\d+)?(/[A-Za-z0-9._/-]*)?$#', $s['server'])) return ['ok' => false, 'error' => 'ntfy_server is not a web address'];
    $url = $s['server'] . '/' . $s['topic'];
    $clean = fn($t) => trim(preg_replace('/[\r\n]+/', ' ', $t));
    $headers = [
        'Title: ' . mb_substr($clean($title), 0, 120),
        'Priority: ' . max(1, min(5, $priority)),
        'Content-Type: text/plain; charset=utf-8',
    ];
    $tags = array_values(array_filter(array_map(fn($t) => preg_replace('/[^a-z0-9_+-]/', '', strtolower((string)$t)), $tags)));
    if ($tags) $headers[] = 'Tags: ' . implode(',', $tags);
    if ($s['token'] !== '') $headers[] = 'Authorization: Bearer ' . $clean($s['token']);
    $body = mb_substr($message, 0, 3000);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers,
                                CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => false]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => implode("\r\n", $headers),
                                                 'content' => $body, 'timeout' => 15, 'ignore_errors' => true]]);
        $resp = @file_get_contents($url, false, $ctx);
        $code = 0; $err = '';
        foreach ($http_response_header ?? [] as $h) if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) $code = (int)$m[1];
        if ($resp === false) $err = 'no answer';
    }
    if ($code >= 200 && $code < 300) return ['ok' => true, 'error' => null];
    $why = $code ? "ntfy answered HTTP $code" : ('could not reach ntfy' . ($err ? ": $err" : ''));
    if ($code === 401 || $code === 403) $why .= ' (topic protected: check ntfy_token)';
    if ($code === 429) $why .= ' (too many messages: ntfy.sh limits a topic)';
    return ['ok' => false, 'error' => $why];
}
