<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$compiler = app('blade.compiler');
$path = resource_path('views/public/home.blade.php');
$php = $compiler->compileString(file_get_contents($path));
file_put_contents(storage_path('app/compiled_home.php'), $php);
echo "Compiled to storage/app/compiled_home.php\n";
