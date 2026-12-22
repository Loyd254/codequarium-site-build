<?php
require __DIR__ . '/cq-lib.php';
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');
$r = json_decode(@file_get_contents(__DIR__ . '/routes.json'), true) ?: ['built' => date('Y-m-d'), 'pages' => ['/']];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
$posts = cq_posts(); $events = cq_events();
$latest = function (array $rows, string $fallback) { $d = $fallback; foreach ($rows as $x) { $u = substr($x['updated_at'] ?? '', 0, 10); if ($u > $d) $d = $u; } return $d; };
foreach ($r['pages'] as $p) {
  $last = $p === '/insights' ? $latest($posts, $r['built']) : ($p === '/events' ? $latest($events, $r['built']) : $r['built']);
  echo '  <url><loc>' . cq_e(CQ_SITE . $p) . '</loc><lastmod>' . $last . '</lastmod>';
  if ($p === '/') echo '<image:image><image:loc>' . CQ_SITE . '/og-image.png</image:loc><image:title>Code Quarium</image:title></image:image>';
  echo "</url>\n";
}
foreach ([['insights', $posts], ['events', $events]] as [$base, $rows]) {
  foreach ($rows as $x) {
    if (empty($x['slug'])) continue;
    if ($base === 'insights' && !empty($x['published_at']) && strtotime($x['published_at']) > time()) continue;
    echo '  <url><loc>' . cq_e(CQ_SITE . "/$base/" . $x['slug']) . '</loc><lastmod>' . substr($x['updated_at'] ?? $r['built'], 0, 10) . '</lastmod>';
    if (!empty($x['cover_image'])) echo '<image:image><image:loc>' . cq_e($x['cover_image']) . '</image:loc><image:title>' . cq_e($x['title']) . '</image:title></image:image>';
    echo "</url>\n";
  }
}
echo "</urlset>\n";
