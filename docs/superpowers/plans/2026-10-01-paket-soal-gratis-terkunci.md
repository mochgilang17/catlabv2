# Paket Soal Gratis & Terkunci — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** User memilih paket soal dari halaman baru `/app/paket-soal`; paket soal 1–2 gratis (bebas, potong kuota gratis) dan 3–10 terkunci sampai user punya paket jual (Starter/Pro/Unlimited) yang membukanya; admin dapat mengatur `is_free` dan relasi paket jual ↔ paket soal.

**Architecture:** Tambah kolom `is_free` ke `exam_sets` dan tabel pivot `exam_set_package`. Akses paket soal ditentukan method `ExamSet::isAccessibleBy(User)`. `TestService::startTest()` memvalidasi akses sebelum membuat sesi. Halaman baru `user.paket-soal` (controller `User\ExamSetController`) menampilkan grid 1–10; dashboard tombolnya mengarah ke sana.

**Tech Stack:** Laravel 11, Blade + Tailwind (via Vite), Alpine.js, PHPUnit (`php artisan test`), MySQL dev / SQLite in-memory untuk test.

**Spec:** `docs/superpowers/specs/2026-10-01-paket-soal-gratis-terkunci-design.md`

## Global Constraints

- PHP 8.2+, Laravel 11. Ikuti gaya kode existing (`casts()` method, konstanta status/role di model).
- Semua teks UI & komentar dalam Bahasa Indonesia.
- Jangan sentuh mesin penilaian di `TestService::finishTest()`.
- Operasi kuota tetap idempotent & memakai `DB::transaction` + `lockForUpdate()`.
- Setiap perubahan class Tailwind wajib `npm run build`.
- Jalankan `./vendor/bin/pint` sebelum commit.
- Test boleh pakai `RefreshDatabase` (SQLite in-memory sudah aktif di `phpunit.xml`).
- Nama kolom & method harus konsisten persis: `is_free`, `exam_set_package`, `isAccessibleBy`, `accessibleExamSets`, `user.paket-soal`.

## Review Focus

- **User belum login** mengakses `/app/paket-soal` → harus redirect ke login (middleware `auth`), bukan 500.
- **ExamSet tanpa soal** dibuka user → `startTest()` harus menolak dengan pesan, bukan membuat tes kosong.
- **Kuota gratis habis & tidak punya paket** mencoba paket gratis → harus dapat pesan kuota habis, bukan test dibuat.
- **Paket berbayar expired** → paket soal 3–10 harus tetap terkunci.
- **User punya 2 paket, salah satu expired** → exam set tetap bisa diakses selama ada satu paket aktif yang membukanya.

---

### Task 1: Migrasi skema (is_free + pivot exam_set_package)

**Files:**
- Create: `database/migrations/2026_10_02_000001_add_is_free_to_exam_sets_table.php`
- Create: `database/migrations/2026_10_02_000002_create_exam_set_package_table.php`

**Interfaces:**
- Produces: kolom `exam_sets.is_free` (boolean default false); tabel `exam_set_package` dengan kolom `package_id`, `exam_set_id`.

- [ ] **Step 1: Tulis migrasi is_free**

```php
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('exam_sets', function (Blueprint $table) {
            $table->boolean('is_free')->default(false)->after('is_active');
        });
    }
    public function down(): void
    {
        Schema::table('exam_sets', function (Blueprint $table) {
            $table->dropColumn('is_free');
        });
    }
};
```

- [ ] **Step 2: Tulis migrasi pivot**

```php
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('exam_set_package', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->foreignId('exam_set_id')->constrained('exam_sets')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['package_id', 'exam_set_id']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('exam_set_package');
    }
};
```

- [ ] **Step 3: Jalankan migrasi**

Run: `php artisan migrate`
Expected: kedua migrasi "DONE", tabel `exam_set_package` terbentuk, `exam_sets` punya kolom `is_free`.

- [ ] **Step 4: Commit**

```bash
git add database/migrations/2026_10_02_000001_add_is_free_to_exam_sets_table.php database/migrations/2026_10_02_000002_create_exam_set_package_table.php
git commit -m "feat: migrasi is_free exam_sets + pivot exam_set_package"
```

---

### Task 2: Relasi & helper akses di model

**Files:**
- Modify: `app/Models/ExamSet.php`
- Modify: `app/Models/Package.php`
- Modify: `app/Models/User.php`
- Test: `tests/Feature/ExamSetAccessTest.php`

**Interfaces:**
- Consumes: kolom `is_free`, tabel `exam_set_package` (Task 1).
- Produces:
  - `ExamSet::packages(): BelongsToMany`
  - `ExamSet::scopeFree($query)`
  - `ExamSet::isAccessibleBy(User $user): bool`
  - `Package::examSets(): BelongsToMany`
  - `User::examSetAccessList(): Collection` (koleksi `array{exam_set: ExamSet, accessible: bool}`)
  - `User::hasActivePackageForExamSet(ExamSet $examSet): bool`

- [ ] **Step 1: Tulis test yang gagal**

```php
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
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=ExamSetAccessTest`
Expected: FAIL (method `isAccessibleBy` belum ada / kolom `is_free` belum di-cast).

- [ ] **Step 3: Implementasi `ExamSet`**

Di `app/Models/ExamSet.php`: tambah `'is_free' => 'boolean'` ke `casts()`, tambah relasi/scope/helper:

```php
public function packages(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
{
    return $this->belongsToMany(Package::class, 'exam_set_package');
}

public function scopeFree($query)
{
    return $query->where('is_free', true);
}

/**
 * Apakah user boleh mengerjakan paket soal ini.
 * Gratis = semua user. Berbayar = butuh paket aktif yang membukanya.
 */
public function isAccessibleBy(User $user): bool
{
    if ($this->is_free) {
        return true;
    }

    return $user->hasActivePackageForExamSet($this);
}
```

- [ ] **Step 4: Implementasi `Package`**

Di `app/Models/Package.php`: tambah

```php
public function examSets(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
{
    return $this->belongsToMany(ExamSet::class, 'exam_set_package');
}
```

- [ ] **Step 5: Implementasi `User`**

Di `app/Models/User.php`: tambah

```php
/**
 * Cek apakah user punya UserPackage aktif yang membuka exam set ini.
 */
public function hasActivePackageForExamSet(ExamSet $examSet): bool
{
    $packageIds = $examSet->packages()->pluck('packages.id');

    if ($packageIds->isEmpty()) {
        return false;
    }

    return $this->userPackages()
        ->where('is_active', true)
        ->whereIn('package_id', $packageIds)
        ->where(function ($q) {
            $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
        })
        ->exists();
}

/**
 * Semua paket soal beserta status akses user (untuk halaman pilih paket).
 * @return \Illuminate\Support\Collection<int, array{exam_set: ExamSet, accessible: bool}>
 */
public function examSetAccessList(): \Illuminate\Support\Collection
{
    return ExamSet::active()
        ->orderBy('order')
        ->orderBy('id')
        ->get()
        ->map(fn (ExamSet $set) => ['exam_set' => $set, 'accessible' => $set->isAccessibleBy($this)]);
}
```

- [ ] **Step 6: Jalankan test, pastikan lulus**

Run: `php artisan test --filter=ExamSetAccessTest`
Expected: PASS (4 test).

- [ ] **Step 7: Pint & commit**

```bash
./vendor/bin/pint app/Models/ExamSet.php app/Models/Package.php app/Models/User.php
git add app/Models/ExamSet.php app/Models/Package.php app/Models/User.php tests/Feature/ExamSetAccessTest.php
git commit -m "feat: relasi & helper akses paket soal di model"
```

---

### Task 3: Enforcement akses di TestService::startTest

**Files:**
- Modify: `app/Services/TestService.php`
- Test: `tests/Feature/StartTestAccessTest.php`

**Interfaces:**
- Consumes: `ExamSet::isAccessibleBy()` (Task 2).
- Produces: `startTest()` melempar `RuntimeException` bila exam set tidak dapat diakses.

- [ ] **Step 1: Tulis test yang gagal**

```php
<?php
namespace Tests\Feature;

use App\Models\ExamSet;
use App\Models\Question;
use App\Models\User;
use App\Services\TestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StartTestAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeSetWithQuestion(array $attrs): ExamSet
    {
        $cat = \App\Models\Category::create(['name' => 'TWK', 'slug' => 'twk', 'scoring_type' => 'correct', 'is_active' => true]);
        $q = Question::create(['category_id' => $cat->id, 'question_text' => 'Soal?', 'scoring_type' => 'correct', 'is_active' => true]);
        $set = ExamSet::create(array_merge(['name' => 'S', 'slug' => 's', 'is_active' => true], $attrs));
        \App\Models\ExamSetQuestion::create(['exam_set_id' => $set->id, 'question_id' => $q->id, 'order' => 1]);
        return $set;
    }

    public function test_user_tidak_bisa_mulai_paket_terkunci(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true, 'free_quota' => 5]);
        $set = $this->makeSetWithQuestion(['is_free' => false]);

        $this->expectException(\RuntimeException::class);
        app(TestService::class)->startTest($user, $set->id);
    }

    public function test_user_bisa_mulai_paket_gratis(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true, 'free_quota' => 5]);
        $set = $this->makeSetWithQuestion(['is_free' => true]);

        $test = app(TestService::class)->startTest($user, $set->id);
        $this->assertSame('in_progress', $test->status);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=StartTestAccessTest`
Expected: `test_user_tidak_bisa_mulai_paket_terkunci` FAIL (tidak melempar exception).

- [ ] **Step 3: Implementasi validasi akses**

Di `app/Services/TestService.php`, dalam `startTest()` setelah baris `if (! $examSet) { ... }` dan sebelum `resolveQuota`, tambah:

```php
if (! $examSet->isAccessibleBy($lockedUser)) {
    throw new RuntimeException('Paket soal ini terkunci. Beli paket untuk membukanya.');
}
```

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test --filter=StartTestAccessTest`
Expected: PASS (2 test).

- [ ] **Step 5: Pint & commit**

```bash
./vendor/bin/pint app/Services/TestService.php
git add app/Services/TestService.php tests/Feature/StartTestAccessTest.php
git commit -m "feat: tolak mulai tes untuk paket soal terkunci"
```

---

### Task 4: Halaman pilih paket soal + route

**Files:**
- Create: `app/Http/Controllers/User/ExamSetController.php`
- Modify: `routes/web.php` (grup user)
- Test: `tests/Feature/PaketSoalPageTest.php`

**Interfaces:**
- Consumes: `User::examSetAccessList()` (Task 2).
- Produces: route `GET /app/paket-soal` name `user.paket-soal` → view `user.tests.paket-soal` dengan variabel `$examSets` (`Collection<array{exam_set, accessible}>`).

- [ ] **Step 1: Tulis test yang gagal**

```php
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
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=PaketSoalPageTest`
Expected: FAIL (route belum ada → 404).

- [ ] **Step 3: Buat controller**

```php
<?php
namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamSetController extends Controller
{
    /**
     * Halaman pilih paket soal (grid 1–10, gratis vs terkunci).
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('user.tests.paket-soal', [
            'examSets' => $user->examSetAccessList(),
            'quotaLeft' => $user->totalQuotaLeft(),
        ]);
    }
}
```

- [ ] **Step 4: Tambah route**

Di `routes/web.php`, dalam grup `user.` (setelah baris `Route::get('/tes/mulai', ...)`), tambah:

```php
Route::get('/paket-soal', [User\ExamSetController::class, 'index'])->name('paket-soal');
```

- [ ] **Step 5: Buat view dasar (agar test 200 lulus)**

Buat `resources/views/user/tests/paket-soal.blade.php` dengan layout user + grid sederhana:

```blade
<x-layouts.user title="Pilih Paket Soal">
    <div class="mb-6">
        <a href="{{ route('user.dashboard') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#1e3c72] hover:underline">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Dashboard
        </a>
    </div>
    <h1 class="mb-6 text-xl font-bold text-slate-800">Pilih Paket Soal</h1>

    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($examSets as $item)
            @php($set = $item['exam_set'])
            @php($accessible = $item['accessible'])
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-base font-bold text-slate-800">{{ $set->name }}</h3>
                @if($set->is_free)
                    <span class="mt-2 inline-block rounded-full bg-emerald-100 px-3 py-0.5 text-[10px] font-bold uppercase text-emerald-700">Gratis</span>
                @else
                    <span class="mt-2 inline-block rounded-full bg-slate-100 px-3 py-0.5 text-[10px] font-bold uppercase text-slate-500">Premium</span>
                @endif

                <div class="mt-5">
                    @if($accessible)
                        <form method="POST" action="{{ route('user.tests.store') }}">
                            @csrf
                            <input type="hidden" name="exam_set_id" value="{{ $set->id }}">
                            <button type="submit" class="w-full rounded-lg bg-emerald-500 px-4 py-2.5 text-sm font-bold text-white">Mulai</button>
                        </form>
                    @else
                        <a href="{{ route('user.packages.index') }}" class="flex w-full items-center justify-center gap-2 rounded-lg bg-amber-500 px-4 py-2.5 text-sm font-bold text-white">
                            <x-icon name="lock-closed" class="h-4 w-4" /> Buka dengan Paket
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <p class="col-span-full text-center text-sm text-slate-400">Belum ada paket soal.</p>
        @endforelse
    </div>
</x-layouts.user>
```

> **Catatan:** ikon `lock-closed` belum ada di `resources/views/components/icon.blade.php`. **Tambah** entri berikut ke array `$icons`:

```php
'lock-closed' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />',
```

- [ ] **Step 6: Jalankan test, pastikan lulus**

Run: `php artisan test --filter=PaketSoalPageTest`
Expected: PASS (2 test).

- [ ] **Step 7: Pint, build, commit**

```bash
./vendor/bin/pint app/Http/Controllers/User/ExamSetController.php routes/web.php resources/views/components/icon.blade.php
npm run build
git add app/Http/Controllers/User/ExamSetController.php routes/web.php resources/views/user/tests/paket-soal.blade.php resources/views/components/icon.blade.php public/build
git commit -m "feat: halaman pilih paket soal (gratis vs terkunci)"
```

---

### Task 5: Arahkan tombol dashboard ke halaman paket soal

**Files:**
- Modify: `resources/views/user/dashboard.blade.php`

**Interfaces:**
- Consumes: route `user.paket-soal` (Task 4).

- [ ] **Step 1: Cari tombol "Mulai" yang ada**

Run: `Select-String -Path resources/views/user/dashboard.blade.php -Pattern "tests.create|Mulai"`
Expected: menemukan tautan/route tombol mulai tes.

- [ ] **Step 2: Ubah target tombol**

Ganti setiap `route('user.tests.create')` (atau `route('user.tests.store')`) pada tombol/ajakan mulai tes di dashboard menjadi `route('user.paket-soal')`. Pertahankan teks & gaya tombol.

- [ ] **Step 3: Verifikasi tidak ada sisa tautan lama**

Run: `Select-String -Path resources/views/user/dashboard.blade.php -Pattern "tests.create"`
Expected: tidak ada hasil (atau hanya ditempatkan sengaja). Bila kosong, lulus.

- [ ] **Step 4: Commit**

```bash
git add resources/views/user/dashboard.blade.php
git commit -m "feat: tombol dashboard menuju halaman pilih paket soal"
```

---

### Task 6: Admin atur is_free & relasi paket pada ExamSet

**Files:**
- Modify: `app/Http/Requests/Admin/ExamSetRequest.php`
- Modify: `app/Http/Controllers/Admin/ExamSetController.php`
- Modify: `resources/views/admin/exam-sets/_form.blade.php`

**Interfaces:**
- Consumes: relasi `Package::examSets()` (Task 2).
- Produces: field `is_free` dan `package_ids[]` dapat disimpan dari form admin.

- [ ] **Step 1: Tambah aturan validasi**

Di `app/Http/Requests/Admin/ExamSetRequest.php`, tambah ke `rules()`:

```php
'is_free' => ['nullable', 'boolean'],
'package_ids' => ['nullable', 'array'],
'package_ids.*' => ['integer', 'exists:packages,id'],
```

Dan di `prepareForValidation()` tambah `'is_free' => $this->boolean('is_free')`.

- [ ] **Step 2: Simpan is_free + sinkronkan relasi di controller**

Di `app/Http/Controllers/Admin/ExamSetController.php`:
- Pada `store()`: setelah `unset($data['question_ids'])`, tambah `$packageIds = $request->input('package_ids', []); unset($data['package_ids']);`. Dalam `DB::transaction`, setelah `syncQuestions`, panggil `$examSet->packages()->sync($packageIds);`
- Pada `update()`: lakukan hal sama (ambil `package_ids`, unset dari `$data`, panggil `$examSet->packages()->sync($packageIds);` di dalam transaksi).
- Pada `create()` dan `edit()`: kirim `'packages' => \App\Models\Package::orderBy('name')->get()` ke view.

- [ ] **Step 3: Tambah kontrol di form**

Di `resources/views/admin/exam-sets/_form.blade.php`, tambah checkbox `is_free` dan multi-select `package_ids`:

```blade
<div class="mt-4">
    <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
        <input type="checkbox" name="is_free" value="1" @checked(old('is_free', $examSet->is_free ?? false)) class="rounded border-slate-300">
        Paket soal ini GRATIS untuk semua user
    </label>
</div>

<div class="mt-4">
    <label class="mb-1 block text-sm font-medium text-slate-700">Dibuka oleh Paket (pilih paket jual)</label>
    <select name="package_ids[]" multiple class="w-full rounded-lg border-slate-300 text-sm">
        @foreach($packages as $package)
            <option value="{{ $package->id }}" @selected(in_array($package->id, old('package_ids', isset($examSet) && $examSet ? $examSet->packages->pluck('id')->all() : [])))>{{ $package->name }}</option>
        @endforeach
    </select>
</div>
```

- [ ] **Step 4: Verifikasi dengan render admin**

Run: `php artisan test --filter=ExamSetAccessTest` (tetap lulus) lalu buka `/admin/exam-sets/create` secara manual lewat `php artisan serve` → pastikan checkbox & select muncul.

- [ ] **Step 5: Pint & commit**

```bash
./vendor/bin/pint app/Http/Requests/Admin/ExamSetRequest.php app/Http/Controllers/Admin/ExamSetController.php
git add app/Http/Requests/Admin/ExamSetRequest.php app/Http/Controllers/Admin/ExamSetController.php resources/views/admin/exam-sets/_form.blade.php
git commit -m "feat: admin atur is_free & relasi paket pada paket soal"
```

---

### Task 7: Seeder 10 paket soal + relasi paket

**Files:**
- Modify: `database/seeders/DatabaseSeeder.php`

**Interfaces:**
- Consumes: kolom `is_free`, pivot `exam_set_package`.

- [ ] **Step 1: Ganti `seedExamSets()`**

Ganti isi method `seedExamSets()` agar membuat 10 paket soal: 1–2 `is_free = true`, 3–10 `is_free = false`. Paket 1 tetap berisi semua soal aktif (seperti sekarang). Paket 2–10 boleh kosong.

```php
protected function seedExamSets(): void
{
    for ($i = 1; $i <= 10; $i++) {
        ExamSet::updateOrCreate(
            ['slug' => 'paket-soal-'.$i],
            [
                'name' => 'Paket Soal '.$i,
                'description' => $i <= 2 ? 'Paket latihan gratis.' : 'Paket soal premium.',
                'is_free' => $i <= 2,
                'is_active' => true,
                'order' => $i,
            ]
        );
    }

    // Paket Soal 1 diisi semua soal aktif.
    $set1 = ExamSet::where('slug', 'paket-soal-1')->first();
    $set1->examSetQuestions()->delete();
    foreach (Question::active()->orderBy('category_id')->orderBy('id')->pluck('id') as $index => $questionId) {
        $set1->examSetQuestions()->create(['question_id' => $questionId, 'order' => $index + 1]);
    }
}
```

- [ ] **Step 2: Hubungkan paket jual ke paket soal 3–10**

Di akhir method `run()` (setelah loop `$packages`), tambah:

```php
// Starter/Pro/Unlimited membuka paket soal 3–10.
$premiumSetIds = ExamSet::whereIn('order', range(3, 10))->pluck('id');
foreach (Package::all() as $package) {
    $package->examSets()->sync($premiumSetIds);
}
```

- [ ] **Step 3: Jalankan seeder (TANPA fresh — data existing harus aman)**

Run: `php artisan migrate` (bila kolom/pivot belum ada) lalu `php artisan db:seed`
Expected: 10 exam set, paket jual terhubung ke 8 paket soal premium. **User existing & data tes TIDAK terhapus** (seeder memakai `updateOrCreate`).

> **PENTING:** JANGAN pakai `migrate:fresh` — itu akan menghapus user asli & hasil tes yang sudah ada. Cukup `db:seed`.

- [ ] **Step 4: Verifikasi cepat**

Run: `php artisan test --filter=ExamSetAccessTest`
Expected: PASS (test tidak bergantung seeder).

- [ ] **Step 5: Commit**

```bash
git add database/seeders/DatabaseSeeder.php
git commit -m "feat: seeder 10 paket soal (1-2 gratis, 3-10 premium)"
```

---

### Task 8: Pembersihan bug tombol mulai tes (modal Alpine + exam_set_id)

**Files:**
- Modify: `resources/views/user/tests/create.blade.php`

**Interfaces:**
- Consumes: halaman `user.tests.create` tetap ada (dipakai sebagai referensi), route `user.tests.store`.

- [ ] **Step 1: Tambah input exam_set_id + fallback tanpa Alpine**

Di `resources/views/user/tests/create.blade.php`:
- Tambah `<input type="hidden" name="exam_set_id" value="{{ $examSetId ?? '' }}">` di dalam form POST (nilai `examSetId` dikirim controller — lihat Step 2).
- Ubah tombol "Mulai Ujian Sekarang" agar tetap berfungsi bila Alpine gagal: ganti `type="button" @click="$dispatch('open-confirm')"` menjadi `type="submit"`. Hapus ketergantungan modal untuk memulai (modal Alpine boleh tetap ada sebagai konfirmasi opsional, tapi submit tidak boleh bergantung padanya).

- [ ] **Step 2: Kirim examSetId dari controller**

Di `app/Http/Controllers/User/TestController.php::create()`, tambah `'examSetId' => $request->integer('exam_set_id') ?: null` ke array view `user.tests.create`.

- [ ] **Step 3: Uji alur end-to-end**

Run: `php artisan serve`, lalu login sebagai user → buka `/app/paket-soal` → klik "Mulai" pada paket gratis → harus masuk ke halaman pengerjaan tes (bukan diam / error).

- [ ] **Step 4: Commit**

```bash
git add resources/views/user/tests/create.blade.php app/Http/Controllers/User/TestController.php
git commit -m "fix: tombol mulai tes tidak bergantung Alpine + kirim exam_set_id"
```

---

### Task 9: Verifikasi akhir

**Files:** (tidak ada file baru)

- [ ] **Step 1: Jalankan seluruh test**

Run: `php artisan test`
Expected: seluruh test baru PASS. (Catatan: 9 test bawaan Breeze mungkin gagal karena rute `/profile` tidak ada — itu **pre-existing**, bukan regresi. Pastikan tidak ada test baru yang gagal.)

- [ ] **Step 2: Pint seluruh repo**

Run: `./vendor/bin/pint`
Expected: tidak ada error tak terperbaiki.

- [ ] **Step 3: Build aset**

Run: `npm run build`
Expected: build sukses.

- [ ] **Step 4: Render manual**

Run: `php artisan serve`, login user → `/app/paket-soal` menampilkan 10 paket: 1–2 "Gratis" + tombol Mulai, 3–10 "Premium" + tombol Buka dengan Paket.

- [ ] **Step 5: Commit (bila ada sisa perubahan)**

```bash
git add -A
git commit -m "chore: verifikasi akhir paket soal"
```
