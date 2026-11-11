<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ManualPaymentTest extends TestCase
{
    use RefreshDatabase;

    private ?Package $package = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Tujuan pembayaran harus terisi agar metode manual ditawarkan.
        Setting::set('dana_number', '081234567890');
        Setting::set('qris_image', 'settings/qris.png');
    }

    private function package(): Package
    {
        return $this->package ??= Package::create([
            'name' => 'Paket CPNS 30 Hari',
            'price' => 50000,
            'quota' => 10,
            'valid_days' => 30,
            'is_active' => true,
        ]);
    }

    private function checkout(User $user, string $method = 'transfer_bank'): Transaction
    {
        $this->actingAs($user)
            ->post(route('user.transactions.store', $this->package()), ['payment_method' => $method])
            ->assertRedirect();

        return Transaction::latest('id')->firstOrFail();
    }

    public function test_checkout_transfer_membuat_invoice_kode_unik_dan_total(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);

        $trx = $this->checkout($user);

        $this->assertMatchesRegularExpression('/^INV-\d{8}-\d{4}$/', $trx->invoice_number);
        $this->assertSame('pending', $trx->status);
        $this->assertSame('transfer_bank', $trx->payment_method);
        $this->assertGreaterThanOrEqual(1, $trx->unique_code);
        $this->assertLessThanOrEqual(999, $trx->unique_code);
        $this->assertEqualsWithDelta(50000, (float) $trx->amount, 0.01);
        $this->assertEqualsWithDelta(50000 + $trx->unique_code, $trx->totalPayable(), 0.01);
        $this->assertNotNull($trx->expires_at);
    }

    public function test_qris_tanpa_kode_unik_dan_checkout_ulang_tidak_duplikat(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);

        $first = $this->checkout($user, 'qris');
        $this->assertSame(0, $first->unique_code);
        $this->assertEqualsWithDelta(50000, $first->totalPayable(), 0.01);

        $this->actingAs($user)->post(route('user.transactions.store', $this->package()), ['payment_method' => 'qris']);
        $this->assertSame(1, Transaction::where('user_id', $user->id)->count());
    }

    public function test_kode_unik_berbeda_untuk_pesanan_aktif_yang_sama(): void
    {
        $package = $this->package();
        $codes = [];

        foreach (User::factory()->count(3)->create(['role' => 'user', 'is_active' => true]) as $user) {
            $this->actingAs($user)->post(route('user.transactions.store', $package), ['payment_method' => 'transfer_bank']);
            $codes[] = Transaction::where('user_id', $user->id)->value('unique_code');
        }

        $this->assertCount(3, array_unique($codes));
    }

    public function test_upload_bukti_mengubah_status_ke_waiting_verification(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $trx = $this->checkout($user);

        $this->actingAs($user)->post(route('user.transactions.proof.upload', $trx), [
            'proof' => UploadedFile::fake()->image('bukti.jpg', 600, 800),
            'reference' => 'DANA-123',
            'note' => 'Transfer dari istri',
        ])->assertRedirect();

        $trx->refresh();
        $this->assertSame('waiting_verification', $trx->status);
        $this->assertSame('DANA-123', $trx->payment_reference);
        $this->assertNotNull($trx->confirmed_at);
        $this->assertNotNull($trx->payment_proof_path);
        Storage::disk('local')->assertExists($trx->payment_proof_path);
    }

    public function test_upload_bukti_bukan_gambar_ditolak(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $trx = $this->checkout($user);

        $this->actingAs($user)->post(route('user.transactions.proof.upload', $trx), [
            'proof' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('proof');

        $this->assertSame('pending', $trx->fresh()->status);
    }

    public function test_pelanggan_tidak_bisa_akses_pesanan_orang_lain(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $other = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $trx = $this->checkout($owner);

        $this->actingAs($other)->get(route('user.transactions.show', $trx))->assertForbidden();
        $this->actingAs($other)->post(route('user.transactions.proof.upload', $trx), [
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertForbidden();
        $this->actingAs($other)->get(route('user.transactions.proof', $trx))->assertForbidden();
    }

    public function test_admin_approve_mengaktifkan_kuota_sekali_saja(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'user', 'is_active' => true, 'paid_quota' => 0]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $trx = $this->checkout($user);

        $this->actingAs($user)->post(route('user.transactions.proof.upload', $trx), [
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ]);

        $this->actingAs($admin)->post(route('admin.payments.approve', $trx))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.payments.approve', $trx))->assertRedirect();

        $this->assertSame('success', $trx->fresh()->status);
        $this->assertSame($admin->id, $trx->fresh()->verified_by);
        $this->assertSame(10, $user->fresh()->paid_quota);
        $this->assertSame(1, \App\Models\UserPackage::where('transaction_id', $trx->id)->count());
    }

    public function test_admin_tolak_wajib_alasan_dan_pelanggan_bisa_kirim_ulang(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $trx = $this->checkout($user);

        $this->actingAs($user)->post(route('user.transactions.proof.upload', $trx), [
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ]);

        $this->actingAs($admin)->post(route('admin.payments.reject', $trx), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin)->post(route('admin.payments.reject', $trx), ['reason' => 'Nominal tidak sesuai']);
        $trx->refresh();
        $this->assertSame('rejected', $trx->status);
        $this->assertSame('Nominal tidak sesuai', $trx->rejection_reason);

        $this->actingAs($user)->post(route('user.transactions.proof.upload', $trx), [
            'proof' => UploadedFile::fake()->image('bukti2.png'),
        ]);

        $this->assertSame('waiting_verification', $trx->fresh()->status);
        $this->assertNull($trx->fresh()->rejection_reason);
    }

    public function test_pesanan_kedaluwarsa_ditandai_expired_oleh_command(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $trx = $this->checkout($user);
        $trx->update(['expires_at' => now()->subMinute()]);

        Artisan::call('transactions:expire');

        $this->assertSame('expired', $trx->fresh()->status);
        $this->assertDatabaseHas('transaction_status_logs', [
            'transaction_id' => $trx->id,
            'to_status' => 'expired',
        ]);
    }

    public function test_metode_midtrans_tidak_memakai_kode_unik(): void
    {
        // Metode online hanya tersedia bila gateway benar-benar aktif.
        config(['catlab.midtrans.enabled' => true]);

        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);

        $trx = $this->checkout($user, 'midtrans');

        $this->assertFalse($trx->isManual());
        $this->assertSame(0, $trx->unique_code);
        $this->assertSame('pending', $trx->status);
    }

    public function test_metode_online_ditolak_bila_gateway_belum_aktif(): void
    {
        config(['catlab.midtrans.enabled' => false]);

        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);

        $this->actingAs($user)
            ->post(route('user.transactions.store', $this->package()), ['payment_method' => 'midtrans'])
            ->assertSessionHas('error');

        $this->assertSame(0, Transaction::count());
    }

    public function test_metode_tidak_dikenal_ditolak(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);

        foreach (['ewallet', 'virtual_account', 'ngawur'] as $method) {
            $this->actingAs($user)
                ->post(route('user.transactions.store', $this->package()), ['payment_method' => $method])
                ->assertSessionHas('error');
        }

        $this->assertSame(0, Transaction::count());
    }

    public function test_endpoint_simulasi_bayar_mati_secara_default(): void
    {
        config(['catlab.payment_simulation' => false]);

        $user = User::factory()->create(['role' => 'user', 'is_active' => true, 'paid_quota' => 0]);
        $trx = $this->checkout($user);

        $this->actingAs($user)->post(route('user.transactions.pay', $trx))->assertNotFound();

        $this->assertSame('pending', $trx->fresh()->status);
        $this->assertSame(0, $user->fresh()->paid_quota);
    }

    public function test_admin_hanya_melihat_transaksi_manual(): void
    {
        config(['catlab.midtrans.enabled' => true]);

        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $manual = $this->checkout($user, 'transfer_bank');
        $online = $this->checkout($user, 'midtrans');

        $response = $this->actingAs($admin)->get(route('admin.payments.index'));

        $response->assertOk();
        $response->assertSee($manual->invoice_number);
        $response->assertDontSee($online->invoice_number);
    }

    public function test_metode_manual_disembunyikan_bila_tujuan_pembayaran_belum_diisi(): void
    {
        Setting::where('key', 'dana_number')->delete();
        Setting::where('key', 'qris_image')->delete();

        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);

        $this->actingAs($user)->get(route('user.transactions.create', $this->package()))
            ->assertOk()
            ->assertDontSee('value="transfer_bank"', false)
            ->assertDontSee('value="qris"', false);
    }

    public function test_metode_manual_disembunyikan_bila_setting_disimpan_kosong(): void
    {
        // Admin menyimpan form Pengaturan dengan field kosong -> tersimpan ''.
        Setting::set('dana_number', '');
        Setting::set('qris_image', '');

        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);

        $this->actingAs($user)->get(route('user.transactions.create', $this->package()))
            ->assertOk()
            ->assertDontSee('value="transfer_bank"', false)
            ->assertDontSee('value="qris"', false);
    }

    public function test_gambar_qris_dirender_lewat_disk_publik(): void
    {
        Storage::fake('public');
        Setting::set('qris_image', 'settings/qris.png');

        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $trx = $this->checkout($user, 'qris');

        $this->actingAs($user)->get(route('user.transactions.show', $trx))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url('settings/qris.png'), false);
    }

    public function test_halaman_pembayaran_dan_admin_bisa_dirender(): void
    {
        Storage::fake('local');
        Setting::set('dana_number', '081234567890');
        Setting::set('dana_holder', 'CATLAB');

        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($user)->get(route('user.transactions.create', $this->package()))->assertOk();

        $trx = $this->checkout($user, 'transfer_bank');
        $this->actingAs($user)->get(route('user.transactions.show', $trx))
            ->assertOk()
            ->assertSee($trx->invoice_number)
            ->assertSee('081234567890')
            ->assertSee('CATLAB');

        $this->actingAs($user)->post(route('user.transactions.proof.upload', $trx), [
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ]);

        $this->actingAs($admin)->get(route('admin.payments.show', $trx))
            ->assertOk()
            ->assertSee($trx->invoice_number)
            ->assertSee('Setujui Pembayaran');
        $this->actingAs($admin)->get(route('admin.payments.proof', $trx))->assertOk();
    }
}
