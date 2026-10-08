<?php

namespace Tests\Feature;

use App\Models\ExamSet;
use App\Models\Package;
use App\Models\User;
use App\Models\UserPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamSetAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_exam_set_gratis_dapat_diakses_semua_user(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $set = ExamSet::create(['name' => 'Paket Gratis', 'slug' => 'gratis', 'is_free' => true, 'is_active' => true]);

        $this->assertTrue($set->isAccessibleBy($user));
    }

    public function test_exam_set_berbayar_terkunci_tanpa_paket(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $set = ExamSet::create(['name' => 'Paket Berbayar', 'slug' => 'berbayar', 'is_free' => false, 'is_active' => true]);

        $this->assertFalse($set->isAccessibleBy($user));
    }

    public function test_exam_set_berbayar_terbuka_kalau_punya_paket_aktif(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $set = ExamSet::create(['name' => 'Paket Berbayar', 'slug' => 'berbayar', 'is_free' => false, 'is_active' => true]);
        $package = Package::create(['name' => 'Starter', 'slug' => 'starter', 'price' => 1000, 'quota' => 5, 'valid_days' => 30, 'is_active' => true]);
        $package->examSets()->attach($set->id);
        UserPackage::create(['user_id' => $user->id, 'package_id' => $package->id, 'quota' => 5, 'quota_used' => 0, 'starts_at' => now(), 'expires_at' => now()->addDays(30), 'is_active' => true]);

        $this->assertTrue($set->fresh()->isAccessibleBy($user->fresh()));
    }

    public function test_exam_set_berbayar_tetap_terkunci_kalau_paket_expired(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $set = ExamSet::create(['name' => 'Paket Berbayar', 'slug' => 'berbayar', 'is_free' => false, 'is_active' => true]);
        $package = Package::create(['name' => 'Starter', 'slug' => 'starter', 'price' => 1000, 'quota' => 5, 'valid_days' => 30, 'is_active' => true]);
        $package->examSets()->attach($set->id);
        UserPackage::create(['user_id' => $user->id, 'package_id' => $package->id, 'quota' => 5, 'quota_used' => 0, 'starts_at' => now()->subDays(40), 'expires_at' => now()->subDays(10), 'is_active' => true]);

        $this->assertFalse($set->fresh()->isAccessibleBy($user->fresh()));
    }
}
