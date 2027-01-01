<?php
// Is takasi koprusu: ortagin paneli buraya yazar (aav-kopru.php). Yalniz imzali POST; digerlerine 404. Anahtar ve ad burada YAZMAZ.
@ini_set('display_errors', '0'); header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !is_string($_POST['v'] ?? null) || !is_file(__DIR__ . '/aav-kopru.php')) { http_response_code(404); exit; }
require __DIR__ . '/aav-ortak.php';
require __DIR__ . '/kopru-yukle.php';
@set_time_limit(40);
try { kpr_kapi(); } catch (Throwable $e) { error_log('kopru: ' . $e->getMessage() . ' ' . basename($e->getFile()) . ':' . $e->getLine()); if (!headers_sent()) http_response_code(500); echo '{"hata":"ic"}'; }
