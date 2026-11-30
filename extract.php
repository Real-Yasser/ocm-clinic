<?php
// One-time deploy extractor. ?token=...&zip=app.zip  (zips sit next to this file; vendor*.zip go into vendor/)
$tokenFile = __DIR__ . '/.deploy-token';
if (!is_file($tokenFile) || !hash_equals(trim(file_get_contents($tokenFile)), (string)($_GET['token'] ?? ''))) { http_response_code(404); exit('Not found'); }
$zip = basename((string)($_GET['zip'] ?? ''));
if ($zip === '' || !is_file(__DIR__ . '/' . $zip)) { http_response_code(400); exit('bad zip'); }
$dest = str_starts_with($zip, 'vendor') ? __DIR__ . '/vendor' : __DIR__;
if (!is_dir($dest)) { mkdir($dest, 0755, true); }
$z = new ZipArchive();
if ($z->open(__DIR__ . '/' . $zip) !== true) { http_response_code(500); exit('cannot open'); }
$z->extractTo($dest);
$z->close();
header('Content-Type: text/plain');
echo "extracted $zip\n";
