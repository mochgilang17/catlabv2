<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaketSoalPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/app/paket-soal')->assertRedirect('/login');
    }

    public function test_user_dapat_membuka_halaman_paket_soal(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true, 'free_quota' => 5]);
        $this->actingAs($user)->get('/app/paket-soal')->assertStatus(200);
    }
}
