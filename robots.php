<?php
require __DIR__ . '/include/origin.php';
header('Content-Type: text/plain; charset=utf-8');
$origin = mango_origin();
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
echo <<<TXT
User-agent: Yandex
Allow: /
Disallow: /admin.html
Disallow: /admin.php
Disallow: /login.html
Disallow: /login.php
Disallow: /api/
Disallow: /data/
Disallow: /include/
Disallow: /config.php
Clean-param: utm_source&utm_medium&utm_campaign&utm_content&utm_term&yclid&ysclid&_openstat
Host: {$host}

User-agent: Googlebot
Allow: /
Disallow: /admin.html
Disallow: /admin.php
Disallow: /login.html
Disallow: /login.php
Disallow: /api/
Disallow: /data/
Disallow: /include/

User-agent: *
Allow: /
Disallow: /admin.html
Disallow: /admin.php
Disallow: /login.html
Disallow: /login.php
Disallow: /api/
Disallow: /data/
Disallow: /include/
Disallow: /config.php

Sitemap: {$origin}/sitemap.xml
TXT;
