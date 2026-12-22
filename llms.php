<?php
require __DIR__ . '/cq-lib.php';
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: public, max-age=1800');
header('X-Robots-Tag: noindex');
echo @file_get_contents(__DIR__ . '/llms.txt');
$posts = array_filter(cq_posts(), fn($p) => empty($p['published_at']) || strtotime($p['published_at']) <= time());
echo "\n## Latest insights (live)\n";
if (!$posts) echo "- None published yet. See " . CQ_SITE . "/insights\n";
foreach (array_slice($posts, 0, 30) as $p) echo '- [' . $p['title'] . '](' . CQ_SITE . '/insights/' . $p['slug'] . ')' . ($p['excerpt'] ? ': ' . preg_replace('/\s+/', ' ', $p['excerpt']) : '') . ' (' . cq_date($p['published_at']) . ")\n";
$now = time(); $upcoming = array_reverse(array_filter(cq_events(), fn($e) => strtotime($e['starts_at']) >= $now - 86400));
echo "\n## Upcoming events (live)\n";
if (!$upcoming) echo "- No upcoming events listed right now. See " . CQ_SITE . "/events\n";
foreach ($upcoming as $e) echo '- [' . $e['title'] . '](' . CQ_SITE . '/events/' . $e['slug'] . '): ' . cq_date($e['starts_at'], 'j M Y, H:i') . ' EAT, ' . ($e['mode'] ?: 'In person') . ($e['location'] ? ', ' . $e['location'] : '') . ', ' . ((int)$e['price_kes'] > 0 ? 'KES ' . number_format((int)$e['price_kes']) : 'free') . ($e['registration_open'] ? ', registration open' : ', registration closed') . ($e['summary'] ? '. ' . $e['summary'] : '') . "\n";
