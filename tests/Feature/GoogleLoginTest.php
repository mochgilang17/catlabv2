<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGoogle(array $data = []): void
    {
        $google = (new SocialiteUser)->map(array_merge([
            'id' => '1029384756',
            'name' => 'Budi Santoso',
            'email' => 'budi@gmail.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/budi.png',
        ], $data));

        Socialite::shouldReceive('driver->user')->andReturn($google);
    }

    public function test_callback_membuat_akun_baru_terverifikasi(): void
    {
        $this->fakeGoogle();

        $this->get('/auth/google/callback')
            ->assertRedirect(route('user.dashboard', absolute: false));

        $user = User::where('email', 'budi@gmail.com')->firstOrFail();
        $this->assertSame('1029384756', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_callback_menautkan_akun_lama_dengan_email_sama(): void
    {
        $existing = User::factory()->unverified()->create(['email' => 'budi@gmail.com']);
        $this->fakeGoogle();

        $this->get('/auth/google/callback')
            ->assertRedirect(route('user.dashboard', absolute: false));

        $this->assertSame(1, User::where('email', 'budi@gmail.com')->count());
        $existing->refresh();
        $this->assertSame('1029384756', $existing->google_id);
        $this->assertNotNull($existing->email_verified_at);
    }

    public function test_akun_nonaktif_tidak_bisa_login_google(): void
    {
        User::factory()->create(['email' => 'budi@gmail.com', 'is_active' => false]);
        $this->fakeGoogle();

        $this->get('/auth/google/callback')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_tombol_google_tampil_di_halaman_login(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Masuk dengan Google');
    }

    public function test_redirect_google_memberi_pesan_bila_kredensial_kosong(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }
}
