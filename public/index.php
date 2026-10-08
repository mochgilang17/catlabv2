<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// ---------------------------------------------------------------------------
// Path adaptif untuk Hostinger Shared Hosting.
//
// Git deploy Hostinger menarik seluruh repo ke SATU folder (public_html),
// sehingga isi folder public/ ikut berada di root public_html. Akibatnya:
//   - Dev lokal / VPS  : index.php ada di <root>/public  -> app ada di '..'
//   - Hostinger shared : index.php ada di <root>         -> app ada di '.'
//
// Deteksi otomatis: jika ada folder vendor/ tepat di samping index.php,
// berarti kita di root (Hostinger). Jika tidak, kita di public/ (normal).
// ---------------------------------------------------------------------------
$basePath = is_dir(__DIR__.'/vendor') ? __DIR__ : dirname(__DIR__);

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $basePath.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $basePath.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
(require_once $basePath.'/bootstrap/app.php')
    ->handleRequest(Request::capture());
