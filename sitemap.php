<?php
require __DIR__ . '/include/origin.php';
header('Content-Type: application/xml; charset=utf-8');
$origin = rtrim(mango_origin(), '/');
$today = gmdate('Y-m-d');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc><?= htmlspecialchars($origin, ENT_XML1) ?>/</loc>
    <lastmod><?= $today ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>1.0</priority>
  </url>
</urlset>
