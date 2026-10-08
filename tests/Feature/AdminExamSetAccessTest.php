<?php

namespace Tests\Feature;

use App\Models\ExamSet;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminExamSetAccessTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    public function test_admin_dapat_menyimpan_is_free_dan_relasi_paket(): void
    {
        $package = Package::create(['name' => 'Starter', 'slug' => 'starter', 'price' => 1000, 'quota' => 5, 'valid_days' => 30, 'is_active' => true]);

        $this->actingAs($this->admin())
            ->post(route('admin.exam-sets.store'), [
                'name' => 'Paket X',
                'is_free' => 0,
                'package_ids' => [$package->id],
                'question_ids' => [],
            ])
            ->assertRedirect(route('admin.exam-sets.index'));

        $set = ExamSet::where('name', 'Paket X')->first();
        $this->assertNotNull($set);
        $this->assertFalse($set->is_free);
        $this->assertTrue($set->packages->contains($package->id));
    }

    public function test_admin_dapat_menandai_paket_gratis(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.exam-sets.store'), [
                'name' => 'Paket Gratis',
                'is_free' => 1,
                'question_ids' => [],
            ])
            ->assertRedirect(route('admin.exam-sets.index'));

        $this->assertTrue(ExamSet::where('name', 'Paket Gratis')->first()->is_free);
    }
}
