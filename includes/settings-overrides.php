<?php
/**
 * includes/settings-overrides.php — Admin > Settings changes, kept apart from
 * config.php (v1.6.1-p57, asked by K1AJD).
 *
 * The Settings page saves to data/settings-overrides.json; every config
 * reader (includes/station-config.php, includes/bootstrap.php and the Python
 * scripts through bpq_db_config.py) lays those values over config.php.
 * config.php itself is never written, so its passwords stay where they are
 * and the web server needs no write access to it.
 *
 * Only paths listed in includes/settings-schema.php are applied, and only
 * values that pass that field's check: a damaged or hand-edited overrides
 * file can never set a password, a path, a host or the login settings.
 * Delete data/settings-overrides.json to go back to config.php alone.
 * /includes/ is 403 on the web; PHP require only.
 */
declare(strict_types=1);

require_once __DIR__ . '/settings-schema.php';

function bpq_overrides_file(): string {
    return dirname(__DIR__) . '/data/settings-overrides.json';
}

/** Check and normalise one value for a field. Returns [ok, value or error]. */
function bpq_setting_check(array $f, $v): array {
    switch ($f['t']) {
        case 'bool':
            if (is_bool($v)) return [true, $v];
            if (in_array($v, [1, 0, '1', '0', 'true', 'false'], true)) return [true, in_array($v, [1, '1', 'true'], true)];
            return [false, 'must be on or off'];
        case 'int':
            if (is_string($v) && preg_match('/^-?\d+$/', trim($v))) $v = (int)trim($v);
            if (!is_int($v)) return [false, 'must be a whole number'];
            if ($v < $f['min'] || $v > $f['max']) return [false, "must be {$f['min']} to {$f['max']}"];
            return [true, $v];
        case 'float':
            if (is_string($v) && is_numeric(trim($v))) $v = (float)trim($v);
            if (is_int($v)) $v = (float)$v;
            if (!is_float($v) || !is_finite($v)) return [false, 'must be a number'];
            if ($v < $f['min'] || $v > $f['max']) return [false, "must be {$f['min']} to {$f['max']}"];
            return [true, $v];
        case 'string':
            if (!is_string($v)) return [false, 'must be text'];
            $v = trim($v);
            if (strlen($v) > ($f['max'] ?? 200)) return [false, 'too long'];
            if (preg_match('/[\x00-\x1f\x7f]/', $v)) return [false, 'has control characters'];
            if (isset($f['p']) && !preg_match('/' . $f['p'] . '/', $v)) return [false, 'is not in the expected form'];
            return [true, $v];
        case 'choice':
            $k = is_bool($v) ? ($v ? 'true' : 'false') : (string)$v;
            if (!array_key_exists($k, $f['o'])) return [false, 'is not one of the choices'];
            return [true, $k === 'true' ? true : ($k === 'false' ? false : $k)];
        case 'list':
            if (is_string($v)) $v = preg_split('/\s*[,\n]\s*/', trim($v), -1, PREG_SPLIT_NO_EMPTY);
            if (!is_array($v) || count($v) > 50) return [false, 'must be a list (up to 50)'];
            $out = [];
            foreach (array_values($v) as $item) {
                if (!is_string($item) && !is_int($item)) return [false, 'has an item that is not text'];
                $item = trim((string)$item);
                if ($item === '') continue;
                if (isset($f['p']) && !preg_match('/' . $f['p'] . '/', $item)) return [false, "item '" . substr($item, 0, 30) . "' is not in the expected form"];
                $out[] = !empty($f['n']) ? (int)$item : $item;
            }
            return [true, array_values(array_unique($out, SORT_REGULAR))];
    }
    return [false, 'unknown type'];
}

/** The saved overrides that pass their checks: [dotted path => value]. */
function bpq_overrides_load(?string $file = null): array {
    static $cache = [];
    $file ??= bpq_overrides_file();
    if (isset($cache[$file])) return $cache[$file];
    $out = [];
    $raw = is_readable($file) ? @file_get_contents($file) : false;
    $j = $raw !== false ? json_decode((string)$raw, true) : null;
    $vals = is_array($j['values'] ?? null) ? $j['values'] : [];
    $fields = bpq_settings_fields();
    foreach ($vals as $k => $v) {
        if (!is_string($k) || !isset($fields[$k])) continue;      // not on the list: ignored
        [$ok, $val] = bpq_setting_check($fields[$k], $v);
        if ($ok) $out[$k] = $val;
    }
    return $cache[$file] = $out;
}

/** config.php's array with the overrides laid over it. */
function bpq_overrides_apply(array $cfg, ?string $file = null): array {
    foreach (bpq_overrides_load($file) as $path => $v) {
        $ref = &$cfg;
        $parts = explode('.', $path);
        $last = array_pop($parts);
        foreach ($parts as $p) {
            if (!isset($ref[$p]) || !is_array($ref[$p])) $ref[$p] = [];
            $ref = &$ref[$p];
        }
        $ref[$last] = $v;
        unset($ref);
    }
    return $cfg;
}

/** A value at a dotted path in an array, or $miss. */
function bpq_dot_get(array $a, string $path, $miss = null) {
    foreach (explode('.', $path) as $p) {
        if (!is_array($a) || !array_key_exists($p, $a)) return $miss;
        $a = $a[$p];
    }
    return $a;
}

/**
 * Save changes: [path => value] sets an override, [path => null] removes it.
 * Returns ['ok' => bool, 'errors' => [path => message], 'saved' => [...]].
 */
function bpq_overrides_save(array $changes, string $who = ''): array {
    $fields = bpq_settings_fields();
    $errors = [];
    $clean = [];
    foreach ($changes as $k => $v) {
        if (!is_string($k) || !isset($fields[$k])) { $errors[(string)$k] = 'not a setting this page can change'; continue; }
        if ($v === null) { $clean[$k] = null; continue; }
        [$ok, $val] = bpq_setting_check($fields[$k], $v);
        if ($ok) $clean[$k] = $val; else $errors[$k] = $fields[$k]['l'] . ' ' . $val;
    }
    if ($errors) return ['ok' => false, 'errors' => $errors];

    $file = bpq_overrides_file();
    $dir = dirname($file);
    if (!is_dir($dir) || !is_writable($dir)) {
        return ['ok' => false, 'errors' => ['_' => "The web server can't write to $dir."]];
    }
    $lk = @fopen("$file.lock", 'c');
    if ($lk) flock($lk, LOCK_EX);
    $raw = is_readable($file) ? @file_get_contents($file) : false;
    $j = $raw !== false ? json_decode((string)$raw, true) : null;
    $vals = [];
    foreach ((is_array($j['values'] ?? null) ? $j['values'] : []) as $k => $v) {   // keep only valid entries on the list
        if (!is_string($k) || !isset($fields[$k])) continue;
        [$okv, $nv] = bpq_setting_check($fields[$k], $v);
        if ($okv) $vals[$k] = $nv;
    }
    $log = [];
    foreach ($clean as $k => $v) {
        $before = array_key_exists($k, $vals) ? json_encode($vals[$k]) : 'config.php';
        if ($v === null) unset($vals[$k]); else $vals[$k] = $v;
        $log[] = "$k: $before -> " . ($v === null ? 'config.php' : json_encode($v));
    }
    ksort($vals);
    $out = ['_about' => 'Admin > Settings overrides of config.php (BPQ Dashboard). Only settings listed in includes/settings-schema.php are used. Delete this file to go back to config.php alone.',
            'updated_at' => gmdate('Y-m-d\TH:i:s\Z'), 'updated_by' => substr(preg_replace('/[^\w.@\-]/', '', $who), 0, 40),
            'values' => (object)$vals];
    if (is_file($file)) @copy($file, "$file.prev");
    $tmp = "$file.tmp";
    $okw = @file_put_contents($tmp, json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n") !== false && @rename($tmp, $file);
    if ($okw) @chmod($file, 0644);   // no secrets in it; root and service users read it too
    if ($lk) { flock($lk, LOCK_UN); fclose($lk); }
    if (!$okw) return ['ok' => false, 'errors' => ['_' => "Could not write $file."]];
    if (function_exists('bpq_app_log')) {
        @file_put_contents(bpq_app_log('settings.log'), gmdate('Y-m-d H:i:s') . 'Z ' . ($who ?: '?') . ': ' . implode('; ', $log) . "\n", FILE_APPEND | LOCK_EX);
    }
    @unlink(dirname($file, 2) . '/cache/public-status.json');   // live status picks the change up at once
    return ['ok' => true, 'errors' => [], 'saved' => array_keys($clean)];
}
