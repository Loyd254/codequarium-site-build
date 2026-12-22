<?php
// Serves the app shell for routes that are not pre rendered. Articles and events get a full
// server rendered head (title, description, canonical, Open Graph, JSON-LD) and their text,
// so search engines and AI crawlers that do not run JavaScript can read them.
require __DIR__ . '/cq-lib.php';
$shell = file_get_contents(__DIR__ . '/app.html');
$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$head = ''; $body = ''; $status = 200;
$crumbs = function (array $items) { $l = []; foreach ($items as $i => [$n, $u]) $l[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $n, 'item' => CQ_SITE . $u]; return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $l]; };
$ld = fn($o) => '<script type="application/ld+json">' . str_replace('<', '\u003c', json_encode($o, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . '</script>';
$meta = function ($title, $desc, $url, $img, $type) {
  $t = cq_h($title); $d = cq_h($desc); $i = cq_h($img ?: CQ_SITE . '/og-image.png');
  return "<title>$t</title><meta name=\"description\" content=\"$d\"><link rel=\"canonical\" href=\"$url\">"
    . "<meta property=\"og:type\" content=\"$type\"><meta property=\"og:site_name\" content=\"Code Quarium\"><meta property=\"og:title\" content=\"$t\"><meta property=\"og:description\" content=\"$d\"><meta property=\"og:url\" content=\"$url\"><meta property=\"og:image\" content=\"$i\">"
    . "<meta name=\"twitter:card\" content=\"summary_large_image\"><meta name=\"twitter:title\" content=\"$t\"><meta name=\"twitter:description\" content=\"$d\"><meta name=\"twitter:image\" content=\"$i\">"
    . '<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">';
};
$clean = fn($html) => preg_replace(['#<script\b[^>]*>.*?</script>#is', '#\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '#javascript:#i'], ['', '', ''], (string)$html);

if (preg_match('#^/insights/([a-z0-9-]+)$#', $path, $m)) {
  $rows = cq_get('blog_posts?select=slug,title,excerpt,content,content_format,category,cover_image,published_at,updated_at,read_minutes,seo_title,seo_description,tags,author&published=eq.true&slug=eq.' . $m[1] . '&limit=1');
  $p = $rows[0] ?? null;
  if ($p && (empty($p['published_at']) || strtotime($p['published_at']) <= time())) {
    $url = CQ_SITE . '/insights/' . $p['slug'];
    $author = $p['author'] ?: 'Code Quarium';
    $head = $meta(($p['seo_title'] ?: $p['title']) . ' | Code Quarium', $p['seo_description'] ?: ($p['excerpt'] ?: $p['title']), $url, $p['cover_image'], 'article')
      . '<meta property="article:published_time" content="' . cq_h($p['published_at']) . '"><meta property="article:modified_time" content="' . cq_h($p['updated_at']) . '">'
      . $ld(['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $p['title'], 'description' => $p['excerpt'], 'image' => $p['cover_image'] ?: CQ_SITE . '/og-image.png', 'datePublished' => $p['published_at'], 'dateModified' => $p['updated_at'], 'articleSection' => $p['category'], 'keywords' => implode(', ', $p['tags'] ?: []), 'mainEntityOfPage' => $url, 'author' => $author === 'Code Quarium' ? ['@id' => CQ_SITE . '/#org', '@type' => 'Organization', 'name' => 'Code Quarium'] : ['@type' => 'Person', 'name' => $author], 'publisher' => ['@id' => CQ_SITE . '/#org', '@type' => 'Organization', 'name' => 'Code Quarium', 'logo' => ['@type' => 'ImageObject', 'url' => CQ_SITE . '/logo-color.png']]])
      . $ld($crumbs([['Home', '/'], ['Insights', '/insights'], [$p['title'], '/insights/' . $p['slug']]]));
    $content = $p['content_format'] === 'markdown' ? '<pre style="white-space:pre-wrap">' . cq_h($p['content']) . '</pre>' : $clean($p['content']);
    $body = '<article id="seo-ssr" class="article"><div class="w"><p><a href="/insights">All insights</a></p><p>' . cq_h($p['category'] ?: 'Insight') . '</p><h1>' . cq_h($p['title']) . '</h1><p>' . cq_h(trim(($author !== 'Code Quarium' ? "$author · " : '') . cq_date($p['published_at']))) . '</p>' . ($p['cover_image'] ? '<img src="' . cq_h($p['cover_image']) . '" alt="">' : '') . '<div class="prose">' . $content . '</div></div></article>';
  } else { $status = 404; $head = '<meta name="robots" content="noindex">'; }
} elseif (preg_match('#^/events/([a-z0-9-]+)$#', $path, $m)) {
  $rows = cq_get('events?select=slug,title,summary,description,starts_at,ends_at,location,mode,price_kes,capacity,cover_image,registration_open,updated_at&published=eq.true&slug=eq.' . $m[1] . '&limit=1');
  $e = $rows[0] ?? null;
  if ($e) {
    $url = CQ_SITE . '/events/' . $e['slug'];
    $online = stripos($e['mode'] ?? '', 'online') !== false; $hybrid = stripos($e['mode'] ?? '', 'hybrid') !== false;
    $place = ['@type' => 'Place', 'name' => $e['location'] ?: 'Nairobi', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Nairobi', 'addressCountry' => 'KE']];
    $head = $meta($e['title'] . ' | Code Quarium events', $e['summary'] ?: $e['title'], $url, $e['cover_image'], 'website')
      . $ld(['@context' => 'https://schema.org', '@type' => 'Event', 'name' => $e['title'], 'description' => $e['summary'], 'startDate' => $e['starts_at'], 'endDate' => $e['ends_at'] ?: $e['starts_at'], 'eventStatus' => 'https://schema.org/EventScheduled', 'eventAttendanceMode' => 'https://schema.org/' . ($online ? 'OnlineEventAttendanceMode' : ($hybrid ? 'MixedEventAttendanceMode' : 'OfflineEventAttendanceMode')), 'location' => $online ? ['@type' => 'VirtualLocation', 'url' => $url] : $place, 'image' => $e['cover_image'] ?: CQ_SITE . '/og-image.png', 'organizer' => ['@id' => CQ_SITE . '/#org', '@type' => 'Organization', 'name' => 'Code Quarium', 'url' => CQ_SITE], 'offers' => ['@type' => 'Offer', 'url' => $url, 'price' => (int)$e['price_kes'], 'priceCurrency' => 'KES', 'availability' => 'https://schema.org/' . ($e['registration_open'] ? 'InStock' : 'SoldOut'), 'validFrom' => substr($e['updated_at'], 0, 10)]])
      . $ld($crumbs([['Home', '/'], ['Events', '/events'], [$e['title'], '/events/' . $e['slug']]]));
    $body = '<article id="seo-ssr" class="article"><div class="w"><p><a href="/events">All events</a></p><h1>' . cq_h($e['title']) . '</h1><p>' . cq_h(cq_date($e['starts_at'], 'l j F Y, H:i') . ' EAT · ' . ($e['mode'] ?: 'In person') . ($e['location'] ? ' · ' . $e['location'] : '') . ' · ' . ((int)$e['price_kes'] > 0 ? 'KES ' . number_format((int)$e['price_kes']) : 'Free')) . '</p><p>' . cq_h($e['summary']) . '</p><div class="prose" style="white-space:pre-wrap">' . cq_h($e['description']) . '</div></div></article>';
  } else { $status = 404; $head = '<meta name="robots" content="noindex">'; }
} elseif (preg_match('#^/admin(/|$)#', $path)) {
  $head = '<meta name="robots" content="noindex, nofollow">';
} else {
  $status = 404;
  $head = '<meta name="robots" content="noindex">';
}
if ($head) $shell = preg_replace('#<!--seo-head--><title>.*?</title><meta name="description"[^>]*>#s', $head, $shell, 1);
$shell = str_replace('<!--seo-body-->', $body, $shell);
http_response_code($status);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
echo $shell;
