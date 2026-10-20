<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Mail;

/**
 * Tes kirim email lewat konfigurasi SMTP di .env
 *
 * Pemakaian:
 *   php scripts/test-mail.php alamat-tujuan@gmail.com
 *
 * Jika berhasil, email akan masuk ke inbox tujuan (cek juga folder Spam).
 */
require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$to = $argv[1] ?? null;

if (! $to) {
    echo "Pemakaian: php scripts/test-mail.php alamat-tujuan@gmail.com\n";
    exit(1);
}

echo "Konfigurasi mail:\n";
echo '  MAIL_MAILER   : '.config('mail.default')."\n";
echo '  MAIL_HOST     : '.config('mail.mailers.smtp.host')."\n";
echo '  MAIL_PORT     : '.config('mail.mailers.smtp.port')."\n";
echo '  MAIL_USERNAME : '.(config('mail.mailers.smtp.username') ?: '(KOSONG)')."\n";
echo '  MAIL_PASSWORD : '.(config('mail.mailers.smtp.password') ? '******** (terisi)' : '(KOSONG)')."\n";
echo '  MAIL_FROM     : '.config('mail.from.address')."\n\n";

if (config('mail.default') === 'log') {
    echo "PERINGATAN: MAIL_MAILER masih 'log' -> email hanya ditulis ke storage/logs/laravel.log\n";
    echo "Ubah ke 'smtp' di .env, lalu jalankan: php artisan config:clear\n";
    exit(1);
}

if (! config('mail.mailers.smtp.username') || ! config('mail.mailers.smtp.password')) {
    echo "GAGAL: MAIL_USERNAME / MAIL_PASSWORD belum diisi di .env\n";
    exit(1);
}

try {
    Mail::raw(
        "Ini email uji dari CATLAB.\n\nJika kamu menerima pesan ini, konfigurasi SMTP sudah berjalan.\nWaktu: ".now()->translatedFormat('d F Y, H:i:s'),
        function ($message) use ($to) {
            $message->to($to)->subject('Uji SMTP CATLAB');
        }
    );

    echo "BERHASIL: email uji terkirim ke {$to}\n";
    echo "Cek inbox (dan folder Spam/Promosi).\n";
} catch (Throwable $e) {
    echo "GAGAL mengirim email.\n";
    echo 'Error: '.$e->getMessage()."\n";
    exit(1);
}
