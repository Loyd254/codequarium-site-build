<?php
// Shared helpers for the PHP routes. Reads only published, public rows with the publishable key.
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'cq-lib.php') { http_response_code(404); exit; }
const CQ_SITE = 'https://codequarium.tech';
const CQ_SB = 'https://xsocofrealvppzfpfbrz.supabase.co/rest/v1/';
const CQ_KEY = 'sb_publishable_RaX3TE6esxwi6jkqAaRbWQ_qWVBQgvM';

function cq_get(string $q, int $ttl = 600) {
  $file = sys_get_temp_dir() . '/cq_' . md5($q) . '.json';
  if (is_file($file) && time() - filemtime($file) < $ttl) return json_decode(file_get_contents($file), true) ?: [];
  $ch = curl_init(CQ_SB . $q);
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_HTTPHEADER => ['apikey: ' . CQ_KEY, 'Authorization: Bearer ' . CQ_KEY, 'Accept: application/json']]);
  $body = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  if ($code !== 200 || $body === false) return is_file($file) ? (json_decode(file_get_contents($file), true) ?: []) : [];
  @file_put_contents($file, $body);
  return json_decode($body, true) ?: [];
}
function cq_posts(): array { return cq_get('blog_posts?select=slug,title,excerpt,category,cover_image,updated_at,published_at,read_minutes,tags&published=eq.true&order=published_at.desc&limit=500'); }
function cq_events(): array { return cq_get('events?select=slug,title,summary,starts_at,ends_at,location,mode,price_kes,cover_image,updated_at,registration_open&published=eq.true&order=starts_at.desc&limit=500'); }
function cq_e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_XML1, 'UTF-8'); }
function cq_h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function cq_date($iso, string $fmt = 'j M Y'): string { if (!$iso) return ''; $d = new DateTime($iso); $d->setTimezone(new DateTimeZone('Africa/Nairobi')); return $d->format($fmt); }
