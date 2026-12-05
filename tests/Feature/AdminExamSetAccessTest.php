<?php

namespace Tests\Feature;

use App\Models\ExamSet;
use App\Models\Package;
use App\Models\User;
use DOMDocument;
use DOMXPath;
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

    public function test_admin_dapat_memilih_beberapa_paket_dan_mengosongkan_pilihan_saat_edit(): void
    {
        $first = Package::create(['name' => 'Dasar', 'price' => 1000, 'quota' => 5, 'valid_days' => 30, 'is_active' => true]);
        $second = Package::create(['name' => 'Lanjutan', 'price' => 2000, 'quota' => 10, 'valid_days' => 30, 'is_active' => true]);
        $examSet = ExamSet::create(['name' => 'Paket X']);
        $editUrl = route('admin.exam-sets.edit', $examSet);
        $updateUrl = route('admin.exam-sets.update', $examSet);

        $this->actingAs($this->admin())
            ->put($updateUrl, ['name' => $examSet->name, 'package_ids' => [$first->id, $second->id]])
            ->assertRedirect(route('admin.exam-sets.index'));

        $this->assertEqualsCanonicalizing([$first->id, $second->id], $examSet->packages()->get()->modelKeys());

        $this->assertSame(2, $this->checkedPackageCount($this->get($editUrl)->assertOk()->getContent()));

        $this->from($editUrl)->put($updateUrl, ['name' => ''])
            ->assertRedirect($editUrl)
            ->assertSessionHasErrors('name');

        $this->assertSame(0, $this->checkedPackageCount($this->get($editUrl)->assertOk()->getContent()));

        $this->put($updateUrl, ['name' => $examSet->name])
            ->assertRedirect(route('admin.exam-sets.index'));

        $this->assertTrue($examSet->packages()->doesntExist());
    }

    private function checkedPackageCount(string $html): int
    {
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return (int) (new DOMXPath($document))->evaluate('count(//input[@type="checkbox" and @name="package_ids[]" and @checked])');
    }
}
