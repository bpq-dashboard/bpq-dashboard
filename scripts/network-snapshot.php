<?php
/**
 * scripts/network-snapshot.php — a picture of the TPRFN network map for a
 * station's home page (v1.6.1-p60, asked by K1AJD).
 *
 * Every 30 minutes (network-snapshot.timer, as the web user) it reads what the
 * live map reads — network-api.php ?action=overview (hubs, hub-to-hub S/N),
 * ?action=all_stations (stations and their hub) and callsign-lookup.php
 * (station positions) — and draws the map the way the live map does: hubs
 * blue, stations yellow, lines coloured by average S/N (green >= 10 dB, blue
 * 0-10, amber -10-0, orange -15 to -10, red below -15, grey none) and
 * thicker for more sessions. Written to img/network-snapshot.webp (and
 * img/network-snapshot.json: when, how many hubs, stations, links).
 *
 * The OpenStreetMap background is fetched once (about 35 tiles at zoom 5,
 * kept in cache/osm-tiles/ and reused for 30 days, as the OSM tile policy
 * asks) and the © OpenStreetMap credit is drawn on the picture.
 *
 *   php scripts/network-snapshot.php            build it now
 *   php scripts/network-snapshot.php --quiet    (the timer)
 * Settings: config.php 'network_snapshot' => ['enabled' => true, 'bbox' =>
 * [west, south, east, north], 'width' => 1000]. Needs php-gd (installed by
 * install.sh). Does nothing on a station without the network map's syslog.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$ROOT = dirname(__DIR__);
require_once $ROOT . '/includes/station-config.php';
$quiet = in_array('--quiet', $argv, true);
$say = function (string $m) use ($quiet) {
    @file_put_contents(bpq_app_log('network-snapshot.log'), gmdate('Y-m-d H:i:s') . "Z $m\n", FILE_APPEND);
    if (!$quiet) echo "$m\n";
};
$cfg = bpq_config_section('network_snapshot');
if (array_key_exists('enabled', $cfg) && !$cfg['enabled']) exit(0);
if (!function_exists('imagecreatetruecolor') || !function_exists('imagewebp')) {
    // p61: this PHP has no GD; use another installed PHP that has it (e.g. php8.4 beside a php8.3 default)
    if (!getenv('NSNAP_REEXEC')) {
        foreach (array_reverse(glob('/usr/bin/php[0-9].[0-9]*') ?: []) as $alt) {
            if (!is_executable($alt) || realpath($alt) === realpath(PHP_BINARY)) continue;
            exec(escapeshellarg($alt) . ' -r ' . escapeshellarg('exit(function_exists("imagewebp") && extension_loaded("pdo_mysql") ? 0 : 1);') . ' 2>/dev/null', $o_, $rc);
            if ($rc === 0) {
                putenv('NSNAP_REEXEC=1');
                passthru(escapeshellarg($alt) . ' ' . implode(' ', array_map('escapeshellarg', $argv)), $rc2);
                exit($rc2);
            }
        }
    }
    $say('PHP GD with WebP is needed: sudo apt-get install php' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '-gd (check first with apt-get install -s)'); exit(1);
}
[$W0, $S0, $E0, $N0] = array_map('floatval', (array)($cfg['bbox'] ?? [-125.5, 24.5, -65.5, 49.5]));
$OUTW = max(600, min(2000, (int)($cfg['width'] ?? 1000)));
$Z = 5;

// ── data, exactly as the live map gets it ──────────────────────────────────
function run_php(string $root, string $file, array $get): ?array {
    $code = '$_GET = json_decode($argv[1], true); $_SERVER["REQUEST_METHOD"] = "GET"; chdir($argv[2]); include $argv[3];';
    $cmd = escapeshellarg(PHP_BINARY) . ' -d display_errors=0 -r ' . escapeshellarg($code) . ' '
         . escapeshellarg(json_encode($get)) . ' ' . escapeshellarg($root) . ' ' . escapeshellarg($file) . ' 2>/dev/null';
    $out = shell_exec($cmd);
    $j = is_string($out) ? json_decode($out, true) : null;
    return is_array($j) ? $j : null;
}
$ov = run_php($ROOT, 'network-api.php', ['action' => 'overview']);
if (!$ov || empty($ov['nodes'])) { $say('no network data (network-api overview gave none): nothing drawn'); exit(0); }
$st = run_php($ROOT, 'network-api.php', ['action' => 'all_stations']);
$stations = ($st['success'] ?? false) ? (array)$st['stations'] : [];

$base = fn(string $c) => strtoupper(preg_replace('/-\d+$/', '', $c));
$pos = [];                                    // base call => [lat, lon]
$hubs = [];
foreach ($ov['nodes'] as $n) {
    if (empty($n['isHub'])) continue;
    $hubs[$n['id']] = true;
    if (!empty($n['lat']) && !empty($n['lon'])) $pos[$base($n['id'])] = [(float)$n['lat'], (float)$n['lon']];
}
$need = [];
foreach ($stations as $s) { $b = $base((string)$s['id']); if (!isset($pos[$b])) $need[$b] = true; }
foreach (array_keys($hubs) as $h) { $b = $base($h); if (!isset($pos[$b])) $need[$b] = true; }
foreach (array_chunk(array_keys($need), 40) as $chunk) {
    $lk = run_php($ROOT, 'callsign-lookup.php', ['calls' => implode(',', $chunk)]);
    foreach ((array)($lk['data'] ?? []) as $call => $loc) {
        $la = (float)($loc['lat'] ?? 0); $lo = (float)($loc['lon'] ?? 0);
        if ($la != 0.0 || $lo != 0.0) $pos[strtoupper((string)$call)] = [$la, $lo];
    }
}
$edges = [];                                  // [from, to, count, snr, hubToHub]
foreach ((array)$ov['edges'] as $e) $edges[] = [$e['from'], $e['to'], (int)$e['count'], $e['avg_snr'], true];
foreach ($stations as $s) if (!empty($s['hub'])) $edges[] = [$s['hub'], $s['id'], (int)($s['connections'] ?? 1), $s['avg_snr'] ?? null, false];

// ── projection (Web Mercator, zoom $Z pixels) ─────────────────────────────
$px = fn(float $lon) => ($lon + 180) / 360 * 256 * (1 << $Z);
$py = function (float $lat) use ($Z) { $r = deg2rad($lat); return (1 - log(tan($r) + 1 / cos($r)) / M_PI) / 2 * 256 * (1 << $Z); };
$x0 = $px($W0); $x1 = $px($E0); $y0 = $py($N0); $y1 = $py($S0);
$scale = $OUTW / ($x1 - $x0);
$OUTH = (int)round(($y1 - $y0) * $scale);

// ── background: OSM tiles, fetched once and kept ──────────────────────────
$tileDir = "$ROOT/cache/osm-tiles/$Z";
@mkdir($tileDir, 0750, true);
$call = (string)(bpq_station()['callsign'] ?? '');
$ua = 'BPQ-Dashboard network snapshot' . ($call !== '' ? " ($call)" : '') . ' +https://github.com/bpq-dashboard/bpq-dashboard';
$baseFile = "$ROOT/cache/network-basemap-" . md5(json_encode([$W0, $S0, $E0, $N0, $OUTW])) . '.png';
$fresh = is_file($baseFile) && time() - filemtime($baseFile) < 30 * 86400;
if ($fresh) {
    $bg = @imagecreatefrompng($baseFile);
} else {
    $tw = (int)ceil($x1 - $x0); $th = (int)ceil($y1 - $y0);
    $raw = imagecreatetruecolor($tw, $th);
    imagefill($raw, 0, 0, imagecolorallocate($raw, 170, 211, 223));   // sea colour where a tile is missing
    $missing = 0; $fetched = 0;
    for ($tx = (int)floor($x0 / 256); $tx <= (int)floor(($x1 - 1) / 256); $tx++) {
        for ($ty = (int)floor($y0 / 256); $ty <= (int)floor(($y1 - 1) / 256); $ty++) {
            $f = "$tileDir/{$tx}_{$ty}.png";
            if (!is_file($f) || time() - filemtime($f) > 30 * 86400) {
                $ctx = stream_context_create(['http' => ['timeout' => 20, 'header' => "User-Agent: $ua\r\n"]]);
                $png = @file_get_contents("https://tile.openstreetmap.org/$Z/$tx/$ty.png", false, $ctx);
                if ($png !== false && strncmp($png, "\x89PNG", 4) === 0) { @file_put_contents($f, $png); $fetched++; usleep(200000); }
            }
            $im = is_file($f) ? @imagecreatefrompng($f) : false;
            if (!$im) { $missing++; continue; }
            imagecopy($raw, $im, (int)round($tx * 256 - $x0), (int)round($ty * 256 - $y0), 0, 0, 256, 256);
            imagedestroy($im);
        }
    }
    $bg = imagecreatetruecolor($OUTW, $OUTH);
    imagecopyresampled($bg, $raw, 0, 0, 0, 0, $OUTW, $OUTH, $tw, $th);
    imagedestroy($raw);
    if ($missing === 0) imagepng($bg, $baseFile, 6);
    $say("background: $fetched tile(s) fetched" . ($missing ? ", $missing missing (sea colour used; tried again next run)" : ', kept for 30 days'));
}
if (!$bg) { $say('background could not be read'); exit(1); }

// ── overlay, drawn at 2x and scaled down (smooth lines) ───────────────────
$K = 2;
$ovl = imagecreatetruecolor($OUTW * $K, $OUTH * $K);
imagealphablending($ovl, false);
imagefill($ovl, 0, 0, imagecolorallocatealpha($ovl, 0, 0, 0, 127));
imagesavealpha($ovl, true);
imagealphablending($ovl, true);
$xy = fn(array $p) => [($px($p[1]) - $x0) * $scale * $K, ($py($p[0]) - $y0) * $scale * $K];
$hex = function ($im, string $h, int $alpha = 0) { return imagecolorallocatealpha($im, hexdec(substr($h, 1, 2)), hexdec(substr($h, 3, 2)), hexdec(substr($h, 5, 2)), $alpha); };
$snrColor = function ($s): string {
    if ($s === null) return '#9ca3af';
    $s = (float)$s;
    return $s >= 10 ? '#22c55e' : ($s >= 0 ? '#3b82f6' : ($s >= -10 ? '#f59e0b' : ($s >= -15 ? '#f97316' : '#ef4444')));
};
$drawn = 0; $located = [];
usort($edges, fn($a, $b) => $a[4] <=> $b[4]);   // station lines first, hub-to-hub on top
foreach ($edges as [$f, $t, $cnt, $snr, $hh]) {
    $pf = $pos[$base((string)$f)] ?? null; $pt = $pos[$base((string)$t)] ?? null;
    if (!$pf || !$pt) continue;
    [$ax, $ay] = $xy($pf); [$bx, $by] = $xy($pt);
    $wpx = max(3, min(8, $cnt / 3 + 2));              // the live map's line weight
    imagesetthickness($ovl, (int)round($wpx * $K));
    imageline($ovl, (int)$ax, (int)$ay, (int)$bx, (int)$by, $hex($ovl, $snrColor($snr), 25));   // ~0.8 opacity
    $drawn++;
    $located[$base((string)$f)] = true; $located[$base((string)$t)] = true;
}
imagesetthickness($ovl, 1);
$dot = function (array $p, string $fill, string $border, int $size) use ($ovl, $xy, $hex, $K) {
    [$x, $y] = $xy($p);
    $d = ($size + 4) * $K;                            // 2 px border, as on the live map
    imagefilledellipse($ovl, (int)$x, (int)$y + $K, $d + $K, $d + $K, $hex($ovl, '#000000', 100));   // soft shadow
    imagefilledellipse($ovl, (int)$x, (int)$y, $d, $d, $hex($ovl, $border));
    imagefilledellipse($ovl, (int)$x, (int)$y, $size * $K, $size * $K, $hex($ovl, $fill));
};
$nSt = 0;
foreach ($stations as $s) {                          // stations (yellow), then hubs (blue) on top
    $b = $base((string)$s['id']);
    if (isset($hubs[$s['id']]) || !isset($pos[$b])) continue;
    foreach (array_keys($hubs) as $h) if ($base($h) === $b) continue 2;
    $dot($pos[$b], '#fbbf24', '#b45309', 10); $nSt++;
}
$nHub = 0;
foreach (array_keys($hubs) as $h) { $b = $base($h); if (isset($pos[$b])) { $dot($pos[$b], '#3b82f6', '#1e40af', 12); $nHub++; } }

imagealphablending($bg, true);
imagecopyresampled($bg, $ovl, 0, 0, 0, 0, $OUTW, $OUTH, $OUTW * $K, $OUTH * $K);
imagedestroy($ovl);

// credit and time
$font = null;
foreach (['/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf'] as $ff) if (is_file($ff)) { $font = $ff; break; }
$label = function (string $text, string $corner) use ($bg, $font, $OUTW, $OUTH, $hex) {
    $size = 9;
    if ($font) { $bb = imagettfbbox($size, 0, $font, $text); $tw = $bb[2] - $bb[0]; $th = 12; }
    else { $tw = imagefontwidth(2) * strlen($text); $th = imagefontheight(2); }
    $x = $corner === 'br' ? $OUTW - $tw - 10 : 6; $y = $corner === 'br' ? $OUTH - $th - 6 : 6;
    imagefilledrectangle($bg, $x - 4, $y - 2, $x + $tw + 4, $y + $th + 3, $hex($bg, '#ffffff', 24));
    $ink = $hex($bg, '#333333');
    if ($font) imagettftext($bg, $size, 0, $x, $y + $th - 1, $ink, $font, $text); else imagestring($bg, 2, $x, $y, $text, $ink);
};
$label('© OpenStreetMap contributors', 'br');
$label('Updated ' . gmdate('Y-m-d H:i') . ' UTC', 'tl');

$out = "$ROOT/img/network-snapshot.webp";
@mkdir(dirname($out), 0755, true);
$tmp = "$out.tmp";
if (!imagewebp($bg, $tmp, 80) || !@rename($tmp, $out)) { $say("could not write $out"); exit(1); }
@chmod($out, 0644);
imagedestroy($bg);
@file_put_contents("$ROOT/img/network-snapshot.json", json_encode(['generated_at' => gmdate('c'), 'hubs' => $nHub,
    'stations' => $nSt, 'links' => $drawn, 'width' => $OUTW, 'height' => $OUTH]));
$say("snapshot written: $nHub hubs, $nSt stations, $drawn links ({$OUTW}x{$OUTH}, " . round(filesize($out) / 1024) . ' KB)');
