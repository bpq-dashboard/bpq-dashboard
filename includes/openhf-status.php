<?php
/**
 * includes/openhf-status.php — open-hf-2800 HF modem status (BPQ Dashboard 1.6.1-p29)
 *
 * open-hf-2800 (NT7S, MIT, github.com/NT7S/open-hf-2800) runs as a background
 * service with a VARA-compatible TNC that LinBPQ attaches to as a VARA port.
 * It has no window. Its status comes from its local Layer 2 API (JSON lines,
 * default 127.0.0.1:7350): on connect it sends one LINK_STATUS snapshot; we
 * then ask GET_HEARD and hang up. Only those two read-only requests are ever
 * sent: nothing here can key, tune or change the modem. The answer is cached
 * for a few seconds so a busy Modems page opens one connection at a time.
 *
 * Which LinBPQ port is open-hf: a VARA-driver port whose TNC port is the
 * service's --tnc-ctrl-port, or whose ID contains "open-hf".
 *
 * Settings, config.php (all optional):
 *   'openhf' => [
 *       'enabled'  => 'auto',  // auto: when the service file or a port named open-hf is there; true; false
 *       'unit'     => '/etc/systemd/system/open-hf-2800.service',   // read for --api-port / --tnc-ctrl-port
 *       'api'      => '127.0.0.1:7350',   // default: --host/--api-port in the unit
 *   ],
 * /includes/ is 403 on the web; PHP require only.
 */

require_once __DIR__ . '/station-config.php';

function bpq_openhf_settings(): array {
    $c    = bpq_config_section('openhf');
    $unit = (string)($c['unit'] ?? '/etc/systemd/system/open-hf-2800.service');
    $u = ['api_host' => '127.0.0.1', 'api_port' => 7350, 'tnc_port' => 0, 'unit_found' => false, 'unit_name' => basename($unit, '.service')];
    if (@is_readable($unit)) {
        $txt = preg_replace('/\\\\\r?\n\s*/', ' ', (string)@file_get_contents($unit));
        if (preg_match('/^ExecStart=(.*)$/m', $txt, $m)) {
            $u['unit_found'] = true;
            if (preg_match('/--api-port[ =](\d+)/', $m[1], $x)) $u['api_port'] = (int)$x[1];
            if (preg_match('/--tnc-ctrl-port[ =](\d+)/', $m[1], $x)) $u['tnc_port'] = (int)$x[1];
            elseif (preg_match('/ohf-(daemon|modemd)/', $m[1])) $u['tnc_port'] = 8300;     // the modem's default
            if (preg_match('/--host[ =]([0-9.:a-zA-Z-]+)/', $m[1], $x)) $u['api_host'] = $x[1];
        }
    }
    if (!empty($c['api']) && preg_match('/^([^:]+):(\d+)$/', (string)$c['api'], $x)) {
        $u['api_host'] = $x[1]; $u['api_port'] = (int)$x[2];
    }
    $en = $c['enabled'] ?? 'auto';
    $u['enabled'] = $en === 'auto' ? null : (bool)$en;      // null: decided per port
    return $u;
}

/** Is LinBPQ port $bp (from bpq_linbpq_ports()) open-hf-2800? */
function bpq_openhf_is_port(array $bp, ?array $s = null): bool {
    $s = $s ?? bpq_openhf_settings();
    if ($s['enabled'] === false) return false;
    if (!str_starts_with((string)($bp['driver'] ?? ''), 'VARA')) return false;
    if (preg_match('/open[\s_-]*hf/i', (string)($bp['name'] ?? ''))) return true;
    return $s['tnc_port'] > 0 && (int)($bp['tnc_port'] ?? 0) === $s['tnc_port'];
}

/**
 * The modem's own view: ['ok' => true, 'status' => [...], 'heard' => [...]]
 * or ['ok' => false, 'error' => why]. Cached $ttl seconds in $cacheDir.
 */
function bpq_openhf_status(string $cacheDir, int $ttl = 4): array {
    $s = bpq_openhf_settings();
    $file = rtrim($cacheDir, '/') . '/openhf-status.json';
    $c = @json_decode((string)@file_get_contents($file), true);
    if (is_array($c) && isset($c['at']) && time() - (int)$c['at'] < $ttl) return $c;

    $out = ['ok' => false, 'at' => time(), 'api' => $s['api_host'] . ':' . $s['api_port']];
    $test = (PHP_SAPI === 'cli' || PHP_SAPI === 'cli-server') ? (string)getenv('OPENHF_TEST_API') : '';
    $host = $s['api_host']; $port = $s['api_port'];
    if ($test !== '' && preg_match('/^([^:]+):(\d+)$/', $test, $x)) { $host = $x[1]; $port = (int)$x[2]; }
    if (!in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
        $out['error'] = "the modem's API is set to $host, not this computer";
    } else {
        $fp = @stream_socket_client("tcp://$host:$port", $en, $es, 1.5);
        if (!$fp) {
            $out['error'] = "the modem isn't answering on $host:$port (not running?)";
        } else {
            stream_set_timeout($fp, 1);
            // it pushes a LINK_STATUS on connect; ask the heard list straight away
            fwrite($fp, "{\"cmd\":\"GET_HEARD\",\"max_age_sec\":86400}\n");
            $status = null; $heard = null; $deadline = microtime(true) + 3.0;
            while (microtime(true) < $deadline && ($status === null || $heard === null)) {
                $line = fgets($fp, 1 << 20);
                if ($line === false) {
                    if (stream_get_meta_data($fp)['eof']) break;
                    if ($status === null) fwrite($fp, "{\"cmd\":\"STATUS\"}\n");    // snapshot missed: ask
                    continue;
                }
                $j = json_decode($line, true);
                if (!is_array($j)) continue;
                if ($status === null && ($j['event'] ?? '') === 'LINK_STATUS') $status = $j;
                elseif (($j['cmd'] ?? '') === 'GET_HEARD' && !empty($j['ok'])) $heard = is_array($j['heard'] ?? null) ? $j['heard'] : [];
            }
            fclose($fp);
            if ($status === null) $out['error'] = 'the modem answered but sent no status';
            else {
                $keep = ['callsign', 'state', 'peer', 'last_disconnect_reason', 'tx_gear', 'tx_bps', 'narrow_only', 'unattended',
                    'regulatory_blocks', 'channel_busy', 'dial_freq_hz', 'rx_snr_db', 'rx_evm_db', 'heard_count',
                    'frames_tx', 'frames_rx', 'bytes_tx_app', 'bytes_rx_app', 'id_due_in_sec', 'id_count',
                    'cat_live', 'cat_rig_name', 'rx_audio_drops', 'rx_scans_shed', 'rx_scans_shed_recent', 'tx_hold'];
                $st = array_intersect_key($status, array_flip($keep));
                if (isset($status['tx_check']['state'])) $st['tx_check'] = (string)$status['tx_check']['state'];
                $h = [];
                foreach (array_slice($heard ?? [], 0, 40) as $r) {
                    if (!is_array($r) || empty($r['callsign'])) continue;
                    $h[] = ['call' => (string)$r['callsign'], 'at' => (string)($r['last_seen_utc'] ?? ''),
                        'snr' => isset($r['snr_db']) ? round((float)$r['snr_db'], 1) : null,
                        'gear' => (string)($r['gear'] ?? ''), 'mhz' => isset($r['rf_freq_hz']) && $r['rf_freq_hz'] ? round($r['rf_freq_hz'] / 1e6, 4) : null];
                }
                $out = ['ok' => true, 'at' => time(), 'api' => "$host:$port", 'status' => $st, 'heard' => $h, 'heard_ok' => $heard !== null];
            }
        }
    }
    $tmp = $file . '.' . getmypid();
    if (@file_put_contents($tmp, json_encode($out)) !== false) @rename($tmp, $file);
    return $out;
}
