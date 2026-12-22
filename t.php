<?php
// Privacy friendly page view counter. No cookies. The IP address is used only to look up
// country and town and to make a daily rotating visitor hash; it is never stored.
require __DIR__ . '/cq-lib.php';
header('Content-Type: text/plain');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 400);
if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse|monitor|curl|wget|python|scrapy/i', $ua)) { http_response_code(204); exit; }
$path = '/' . ltrim(substr((string)($in['p'] ?? '/'), 0, 290), '/');
if (strpos($path, '/admin') === 0) { http_response_code(204); exit; }
$event = in_array($in['e'] ?? 'view', ['view', 'read_more', 'cta'], true) ? $in['e'] : 'view';

http_response_code(204);
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); else { ignore_user_abort(true); flush(); }

$ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_REAL_IP'] ?? trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')[0]) ?: ($_SERVER['REMOTE_ADDR'] ?? '');
// daily salt kept only on the server
$saltFile = sys_get_temp_dir() . '/cq_salt_' . gmdate('Ymd');
if (!is_file($saltFile)) @file_put_contents($saltFile, bin2hex(random_bytes(16)));
$salt = @file_get_contents($saltFile) ?: 'cq';
$visitor = substr(hash('sha256', $salt . $ip . $ua), 0, 32);

// geo: CDN headers first, then a cached lookup
$geo = ['country' => null, 'country_code' => $_SERVER['HTTP_CF_IPCOUNTRY'] ?? $_SERVER['HTTP_X_COUNTRY_CODE'] ?? null, 'region' => null, 'city' => null];
$gfile = sys_get_temp_dir() . '/cq_geo_' . substr(hash('sha256', 'g' . $ip), 0, 24) . '.json';
if (is_file($gfile) && time() - filemtime($gfile) < 7 * 86400) {
  $geo = json_decode(file_get_contents($gfile), true) ?: $geo;
} elseif ($ip && !preg_match('/^(10\.|127\.|192\.168\.|::1)/', $ip)) {
  $ch = curl_init('https://ipwho.is/' . rawurlencode($ip) . '?fields=success,country,country_code,region,city');
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 3]);
  $g = json_decode((string)curl_exec($ch), true); curl_close($ch);
  if (!empty($g['success'])) {
    $geo = ['country' => $g['country'] ?? null, 'country_code' => $g['country_code'] ?? null, 'region' => $g['region'] ?? null, 'city' => $g['city'] ?? null];
    @file_put_contents($gfile, json_encode($geo));
  }
}

// device, browser and system from the user agent
$device = preg_match('/iPad|Tablet|Tab(?!le)/i', $ua) ? 'Tablet' : (preg_match('/Mobi|Android|iPhone/i', $ua) ? 'Mobile' : 'Desktop');
$browser = preg_match('/Edg\//', $ua) ? 'Edge' : (preg_match('/OPR\/|Opera/', $ua) ? 'Opera' : (preg_match('/SamsungBrowser/', $ua) ? 'Samsung Internet' : (preg_match('/Chrome\//', $ua) ? 'Chrome' : (preg_match('/Firefox\//', $ua) ? 'Firefox' : (preg_match('/Safari\//', $ua) ? 'Safari' : 'Other')))));
$os = preg_match('/Android/', $ua) ? 'Android' : (preg_match('/iPhone|iPad|iOS/', $ua) ? 'iOS' : (preg_match('/Windows/', $ua) ? 'Windows' : (preg_match('/Mac OS X|Macintosh/', $ua) ? 'macOS' : (preg_match('/Linux/', $ua) ? 'Linux' : 'Other'))));

$ref = (string)($in['r'] ?? '');
$refHost = $ref ? strtolower(preg_replace('/^www\./', '', (string)parse_url($ref, PHP_URL_HOST))) : null;
if ($refHost === 'codequarium.tech') $refHost = null;
$row = [
  'path' => $path,
  'title' => substr((string)($in['t'] ?? ''), 0, 290) ?: null,
  'ref_host' => $refHost ? substr($refHost, 0, 190) : null,
  'utm_source' => isset($in['u']) && $in['u'] !== '' ? substr(preg_replace('/[^a-z0-9_.\- ]/i', '', (string)$in['u']), 0, 90) : null,
  'country' => $geo['country'], 'country_code' => $geo['country_code'], 'region' => $geo['region'], 'city' => $geo['city'],
  'device' => $device, 'browser' => $browser, 'os' => $os,
  'visitor' => $visitor,
  'session' => substr(preg_replace('/[^a-z0-9]/i', '', (string)($in['s'] ?? '')), 0, 60) ?: $visitor,
  'event' => $event,
];
$ch = curl_init(CQ_SB . 'page_views');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($row),
  CURLOPT_HTTPHEADER => ['apikey: ' . CQ_KEY, 'Authorization: Bearer ' . CQ_KEY, 'Content-Type: application/json', 'Prefer: return=minimal']]);
curl_exec($ch); curl_close($ch);
