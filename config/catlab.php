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
    'payment_methods' => [
        'transfer_bank' => 'Transfer Bank',
        'qris' => 'QRIS',
        'ewallet' => 'E-Wallet',
        'virtual_account' => 'Virtual Account',
    ],

    // Batas waktu pembayaran (menit) sebelum transaksi expired
    'payment_expiry_minutes' => (int) env('CATLAB_PAYMENT_EXPIRY', 1440),
];
