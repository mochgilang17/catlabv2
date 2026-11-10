<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\User;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/tentang-kami', [HomeController::class, 'about'])->name('about');

// Webhook Midtrans (diakses langsung oleh server Midtrans, tanpa middleware auth/csrf)
Route::post('/webhook/midtrans', [User\TransactionController::class, 'webhook'])->name('webhook.midtrans');

/*
|--------------------------------------------------------------------------
| Area User (role: user)
|--------------------------------------------------------------------------
*/
// Verifikasi email hanya diwajibkan bila diaktifkan di config
// (config/catlab.php -> email_verification / EMAIL_VERIFICATION_ENABLED).
$verificationEnabled = (bool) config('catlab.email_verification', true);

$userMiddleware = ['auth', 'active'];
if ($verificationEnabled) {
    $userMiddleware[] = 'verified';
}

Route::middleware($userMiddleware)
    ->prefix('app')
    ->name('user.')
    ->group(function () {
        Route::get('/dashboard', [User\DashboardController::class, 'index'])->name('dashboard');

        // Tes
        Route::get('/paket-soal', [User\ExamSetController::class, 'index'])->name('paket-soal');
        Route::get('/tes/mulai', [User\TestController::class, 'create'])->name('tests.create');
        Route::post('/tes/mulai', [User\TestController::class, 'store'])->name('tests.store');
        Route::get('/tes', [User\TestController::class, 'index'])->name('tests.index');
        Route::get('/tes/{test}/kerjakan', [User\TestController::class, 'take'])->name('tests.take');
        Route::post('/tes/{test}/jawab/{testQuestion}', [User\TestController::class, 'saveAnswer'])->name('tests.answer');
        Route::post('/tes/{test}/selesai', [User\TestController::class, 'finish'])->name('tests.finish');
        Route::get('/tes/{test}/hasil', [User\TestController::class, 'result'])->name('tests.result');
        Route::get('/tes/{test}/pembahasan', [User\TestController::class, 'review'])->name('tests.review');

        // Paket & pembelian
        Route::get('/paket', [User\PackageController::class, 'index'])->name('packages.index');
        Route::get('/pembelian', [User\TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/pembelian/beli/{package}', [User\TransactionController::class, 'create'])->name('transactions.create');
        Route::post('/pembelian/beli/{package}', [User\TransactionController::class, 'store'])->name('transactions.store');
        Route::get('/pembelian/{transaction}', [User\TransactionController::class, 'show'])->name('transactions.show');
        Route::get('/pembelian/{transaction}/status', [User\TransactionController::class, 'status'])->name('transactions.status');
        Route::get('/pembelian/{transaction}/bukti', [User\TransactionController::class, 'proof'])->name('transactions.proof');
        Route::post('/pembelian/{transaction}/bukti', [User\TransactionController::class, 'uploadProof'])
            ->middleware('throttle:10,1')->name('transactions.proof.upload');
        Route::post('/pembelian/{transaction}/bayar', [User\TransactionController::class, 'pay'])->name('transactions.pay');
        Route::post('/pembelian/{transaction}/batal', [User\TransactionController::class, 'cancel'])->name('transactions.cancel');

        // Profil
        Route::get('/profil', [User\ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profil', [User\ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profil/password', [User\ProfileController::class, 'updatePassword'])->name('profile.password');
    });

/*
|--------------------------------------------------------------------------
| Area Admin (role: admin)
|--------------------------------------------------------------------------
*/
// Admin juga wajib sudah verifikasi email (bila fitur verifikasi aktif).
$adminMiddleware = ['auth', 'admin'];
if ($verificationEnabled) {
    $adminMiddleware[] = 'verified';
}

Route::middleware($adminMiddleware)
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        // Kategori
        Route::resource('categories', Admin\CategoryController::class)->except('show');
        Route::post('categories/{category}/toggle', [Admin\CategoryController::class, 'toggle'])->name('categories.toggle');

        // Soal
        Route::get('questions/export/template', [Admin\QuestionController::class, 'exportTemplate'])->name('questions.export-template');
        Route::post('questions/import', [Admin\QuestionController::class, 'import'])->name('questions.import');
        Route::post('questions/import/confirm', [Admin\QuestionController::class, 'confirmImport'])->name('questions.import.confirm');
        Route::post('questions/bulk-destroy', [Admin\QuestionController::class, 'bulkDestroy'])->name('questions.bulk-destroy');
        Route::resource('questions', Admin\QuestionController::class)->except('show');
        Route::post('questions/{question}/toggle', [Admin\QuestionController::class, 'toggle'])->name('questions.toggle');

        // Paket
        Route::resource('packages', Admin\PackageController::class)->except('show');
        Route::post('packages/{package}/toggle', [Admin\PackageController::class, 'toggle'])->name('packages.toggle');

        Route::resource('exam-sets', Admin\ExamSetController::class)->except('show')->parameters(['exam-sets' => 'examSet']);
        Route::post('exam-sets/{examSet}/toggle', [Admin\ExamSetController::class, 'toggle'])->name('exam-sets.toggle');

        // User
        Route::resource('users', Admin\UserController::class);
        Route::post('users/{user}/toggle', [Admin\UserController::class, 'toggle'])->name('users.toggle');
        Route::post('users/{user}/quota', [Admin\UserController::class, 'addQuota'])->name('users.quota');

        // Transaksi
        Route::get('transactions', [Admin\TransactionController::class, 'index'])->name('transactions.index');
        Route::get('transactions/{transaction}', [Admin\TransactionController::class, 'show'])->name('transactions.show');
        Route::post('transactions/{transaction}/confirm', [Admin\TransactionController::class, 'confirm'])->name('transactions.confirm');
        Route::post('transactions/{transaction}/fail', [Admin\TransactionController::class, 'fail'])->name('transactions.fail');

        // Verifikasi Pembayaran (QRIS & transfer bank)
        Route::get('pembayaran', [Admin\PaymentVerificationController::class, 'index'])->name('payments.index');
        Route::get('pembayaran/{transaction}', [Admin\PaymentVerificationController::class, 'show'])->name('payments.show');
        Route::get('pembayaran/{transaction}/bukti', [Admin\PaymentVerificationController::class, 'proof'])->name('payments.proof');
        Route::post('pembayaran/{transaction}/approve', [Admin\PaymentVerificationController::class, 'approve'])->name('payments.approve');
        Route::post('pembayaran/{transaction}/reject', [Admin\PaymentVerificationController::class, 'reject'])->name('payments.reject');

        // Hasil tes
        Route::get('results', [Admin\ResultController::class, 'index'])->name('results.index');
        Route::get('results/{test}', [Admin\ResultController::class, 'show'])->name('results.show');

        // Pengaturan
        Route::get('settings', [Admin\SettingsController::class, 'index'])->name('settings.index');
        Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
        Route::match(['post', 'put', 'delete'], 'settings/{key}/remove', [Admin\SettingsController::class, 'removeImage'])->name('settings.remove-image');
    });

require __DIR__.'/auth.php';
