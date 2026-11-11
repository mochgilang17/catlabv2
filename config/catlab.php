<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Branding
    |--------------------------------------------------------------------------
    */
    'name' => 'CATLAB',
    'tagline' => 'Platform Latihan & Tryout CAT CPNS',
    'description' => 'Latihan dan simulasi tes CAT CPNS dengan sistem penilaian real, pembahasan lengkap, dan analisis hasil per kategori.',

    /*
    |--------------------------------------------------------------------------
    | Aturan Tes
    |--------------------------------------------------------------------------
    */
    'free_quota' => (int) env('CATLAB_FREE_QUOTA', 5),

    // Jumlah soal per subtes saat sesi tes dibuat
    'questions_per_test' => [
        'total' => (int) env('CATLAB_QUESTIONS_TOTAL', 40),
    ],

    // Durasi default sesi tes (menit)
    'default_duration' => (int) env('CATLAB_DURATION', 60),

    /*
    |--------------------------------------------------------------------------
    | Metode pembayaran (simulasi manual)
    |--------------------------------------------------------------------------
    */
    // Hanya metode yang benar-benar terimplementasi. Metode tanpa tampilan
    // checkout tidak boleh didaftarkan di sini: backend akan menerimanya dan
    // pelanggan bisa lolos dari pembayaran.
    'payment_methods' => [
        'midtrans' => 'Midtrans (Online)',
        'transfer_bank' => 'Transfer DANA',
        'qris' => 'QRIS',
    ],

    // Metode online yang butuh payment gateway aktif.
    'online_methods' => ['midtrans'],

    // Simulasi "pembayaran langsung lunas" tanpa gateway (endpoint /bayar).
    // Default MATI. Jangan aktifkan di produksi: siapa pun bisa menandai
    // transaksinya sendiri sebagai lunas dan mendapat kuota gratis.
    'payment_simulation' => (bool) env('CATLAB_PAYMENT_SIMULATION', false),

    // Batas waktu pembayaran (menit) sebelum transaksi expired
    'payment_expiry_minutes' => (int) env('CATLAB_PAYMENT_EXPIRY', 1440),

    /*
    |--------------------------------------------------------------------------
    | Pembayaran Manual (QRIS statis & transfer bank)
    |--------------------------------------------------------------------------
    | Metode di bawah diverifikasi manual oleh admin. Nomor rekening & gambar
    | QRIS diatur dari menu Pengaturan admin (tabel settings), bukan dari sini.
    */
    'manual' => [
        'methods' => ['transfer_bank', 'qris'],
        // QRIS memakai nominal asli; set true bila ingin kode unik juga.
        'qris_unique_code' => (bool) env('CATLAB_QRIS_UNIQUE_CODE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Verifikasi Email
    |--------------------------------------------------------------------------
    | Set false untuk menonaktifkan kewajiban verifikasi email (mis. sebelum
    | SMTP dikonfigurasi). User bisa langsung memakai aplikasi setelah daftar.
    |*/
    'email_verification' => (bool) env('EMAIL_VERIFICATION_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Midtrans Payment Gateway
    |--------------------------------------------------------------------------
    | Set enabled ke true jika kredensial sudah siap digunakan.
    |*/
    'midtrans' => [
        'enabled' => (bool) env('MIDTRANS_ENABLED', false),
        'server_key' => env('MIDTRANS_SERVER_KEY', ''),
        'client_key' => env('MIDTRANS_CLIENT_KEY', ''),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        'is_sanitized' => true,
        'is_3ds' => true,
    ],
];
