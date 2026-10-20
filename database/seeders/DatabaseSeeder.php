<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ExamSet;
use App\Models\Package;
use App\Models\Question;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---------------------------------------------------------------
        // Admin
        // ---------------------------------------------------------------
        User::updateOrCreate(
            ['email' => 'admin@catlab.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
                'email_verified_at' => now(),
                'free_quota' => 0,
                'free_quota_used' => 0,
            ]
        );

        // ---------------------------------------------------------------
        // User contoh
        // ---------------------------------------------------------------
        User::updateOrCreate(
            ['email' => 'user@catlab.test'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'role' => User::ROLE_USER,
                'is_active' => true,
                'email_verified_at' => now(),
                'free_quota' => 5,
                'free_quota_used' => 0,
            ]
        );

        // ---------------------------------------------------------------
        // Kategori & Subkategori
        // ---------------------------------------------------------------
        $tree = [
            ['name' => 'TWK', 'scoring_type' => 'correct', 'desc' => 'Tes Wawasan Kebangsaan', 'children' => [
                'Nasionalisme', 'Integritas', 'Bela Negara', 'Pilar Negara', 'Bahasa Indonesia',
            ]],
            ['name' => 'TIU', 'scoring_type' => 'correct', 'desc' => 'Tes Intelegensia Umum', 'children' => [
                'Verbal', 'Numerik', 'Figural', 'Analitis', 'Logika',
            ]],
            ['name' => 'TKP', 'scoring_type' => 'weighted', 'desc' => 'Tes Karakteristik Pribadi', 'children' => [
                'Pelayanan Publik', 'Jejaring Kerja', 'Sosial Budaya', 'Teknologi Informasi', 'Profesionalisme',
            ]],
        ];

        $parentMap = [];
        $subMap = [];

        foreach ($tree as $i => $node) {
            $parent = Category::updateOrCreate(
                ['slug' => Str::slug($node['name'])],
                [
                    'name' => $node['name'],
                    'description' => $node['desc'],
                    'scoring_type' => $node['scoring_type'],
                    'parent_id' => null,
                    'order' => $i,
                    'is_active' => true,
                ]
            );
            $parentMap[$node['name']] = $parent;

            foreach ($node['children'] as $j => $childName) {
                $child = Category::updateOrCreate(
                    ['slug' => Str::slug($node['name'].'-'.$childName)],
                    [
                        'name' => $childName,
                        'parent_id' => $parent->id,
                        'scoring_type' => $node['scoring_type'],
                        'order' => $j,
                        'is_active' => true,
                    ]
                );
                $subMap[$node['name'].'/'.$childName] = $child;
            }
        }

        // ---------------------------------------------------------------
        // Soal contoh
        // ---------------------------------------------------------------
        $this->seedQuestions($parentMap, $subMap);

        // ---------------------------------------------------------------
        // Paket soal contoh (Paket Soal 1)
        // ---------------------------------------------------------------
        $this->seedExamSets();

        // ---------------------------------------------------------------
        // Paket
        // ---------------------------------------------------------------
        $packages = [
            ['name' => 'Paket Starter', 'price' => 15000, 'quota' => 10, 'valid_days' => 30, 'desc' => 'Cocok untuk latihan ringan sebelum tes.'],
            ['name' => 'Paket Pro', 'price' => 35000, 'quota' => 30, 'valid_days' => 60, 'desc' => 'Pilihan terbaik untuk persiapan intensif.'],
            ['name' => 'Paket Unlimited', 'price' => 75000, 'quota' => 100, 'valid_days' => 120, 'desc' => 'Untuk yang serius menembus CPNS.'],
        ];

        foreach ($packages as $i => $p) {
            Package::updateOrCreate(
                ['slug' => Str::slug($p['name'])],
                [
                    'name' => $p['name'],
                    'description' => $p['desc'],
                    'price' => $p['price'],
                    'quota' => $p['quota'],
                    'valid_days' => $p['valid_days'],
                    'category_ids' => null,
                    'is_active' => true,
                    'order' => $i,
                ]
            );
        }

        // ---------------------------------------------------------------
        // Hubungkan paket jual ke paket soal premium (3–10)
        // Starter/Pro/Unlimited sama-sama membuka paket soal 3–10.
        // ---------------------------------------------------------------
        $premiumSetIds = ExamSet::whereBetween('order', [3, 10])->pluck('id');
        foreach (Package::all() as $package) {
            $package->examSets()->sync($premiumSetIds);
        }

        // ---------------------------------------------------------------
        // Pengaturan default
        // ---------------------------------------------------------------
        foreach ([
            'site_name' => 'CATLAB',
            'site_tagline' => 'Platform Latihan & Tryout CAT CPNS',
            'free_quota' => '5',
            'questions_per_test' => '40',
            'default_duration' => '60',
            'payment_expiry_minutes' => '1440',
        ] as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v]);
        }
    }

    protected function seedQuestions(array $parentMap, array $subMap): void
    {
        // Soal pilihan ganda (TWK)
        $mcQuestions = [
            ['sub' => 'TWK/Nasionalisme', 'q' => 'Sikap yang mencerminkan nilai nasionalisme dalam kehidupan berbangsa adalah...',
                'opts' => [
                    ['A', 'Mengutamakan kepentingan pribadi di atas kepentingan bersama', false],
                    ['B', 'Menghargai keberagaman suku, agama, dan budaya bangsa', true],
                    ['C', 'Membatasi interaksi dengan kelompok yang berbeda', false],
                    ['D', 'Menganggap budaya sendiri paling unggul', false],
                    ['E', 'Menolak produk dalam negeri', false],
                ],
                'exp' => 'Nasionalisme ditunjukkan dengan menghargai keberagaman dan menjaga persatuan bangsa.'],
            ['sub' => 'TWK/Integritas', 'q' => 'Seorang ASN menemukan rekan kerja yang menerima gratifikasi. Sikap yang tepat adalah...',
                'opts' => [
                    ['A', 'Membiarkan karena bukan urusan pribadi', false],
                    ['B', 'Menegur dan melaporkan melalui kanal yang sesuai', true],
                    ['C', 'Ikut menerima agar tidak dianggap berbeda', false],
                    ['D', 'Menjauhi rekan tersebut tanpa melaporkan', false],
                    ['E', 'Menyebarkan informasi ke media sosial', false],
                ],
                'exp' => 'Integritas ASN mengharuskan menolak dan melaporkan gratifikasi sesuai ketentuan.'],
            ['sub' => 'TIU/Numerik', 'q' => 'Jika 3x + 5 = 20, maka nilai x adalah...',
                'opts' => [
                    ['A', '3', false],
                    ['B', '4', false],
                    ['C', '5', true],
                    ['D', '6', false],
                    ['E', '7', false],
                ],
                'exp' => '3x + 5 = 20 → 3x = 15 → x = 5.'],
            ['sub' => 'TIU/Verbal', 'q' => 'Sinonim dari kata "kompeten" adalah...',
                'opts' => [
                    ['A', 'Lemah', false],
                    ['B', 'Cakap', true],
                    ['C', 'Ragu', false],
                    ['D', 'Malas', false],
                    ['E', 'Bingung', false],
                ],
                'exp' => 'Kompeten bermakna cakap, mampu, atau memiliki kemampuan.'],
        ];

        foreach ($mcQuestions as $item) {
            [$parent, $sub] = explode('/', $item['sub']);
            $question = Question::updateOrCreate(
                ['question_text' => $item['q']],
                [
                    'category_id' => $parentMap[$parent]->id,
                    'subcategory_id' => $subMap[$item['sub']]->id ?? null,
                    'explanation' => $item['exp'],
                    'scoring_type' => 'correct',
                    'is_active' => true,
                ]
            );

            $question->options()->delete();
            foreach ($item['opts'] as $idx => [$label, $text, $correct]) {
                $question->options()->create([
                    'label' => $label,
                    'option_text' => $text,
                    'is_correct' => $correct,
                    'weight' => 0,
                    'order' => $idx,
                ]);
            }
        }

        // Soal berbobot (TKP)
        $weightedQuestions = [
            ['sub' => 'TKP/Pelayanan Publik', 'q' => 'Anda melayani banyak warga yang mengantre. Seorang warga mengeluh karena menunggu lama. Tindakan Anda...',
                'opts' => [
                    ['A', 'Menyuruhnya kembali besok', 1],
                    ['B', 'Memintanya bersabar tanpa penjelasan', 2],
                    ['C', 'Menjelaskan alur layanan dan mempercepat proses sesuai prosedur', 5],
                    ['D', 'Mengabaikan keluhan karena bukan prioritas', 1],
                    ['E', 'Menyalahkan sistem di depan warga', 2],
                ],
                'exp' => 'Pelayanan publik yang baik mengutamakan komunikasi dan penyelesaian sesuai prosedur.'],
            ['sub' => 'TKP/Jejaring Kerja', 'q' => 'Dalam tim kerja, Anda ditunjuk memimpin proyek dan menemui konflik antar anggota. Sikap Anda...',
                'opts' => [
                    ['A', 'Menghindari konflik dan berharap selesai sendiri', 1],
                    ['B', 'Memihak anggota yang paling dekat', 2],
                    ['C', 'Memfasilitasi komunikasi dan mencari solusi bersama', 5],
                    ['D', 'Melaporkan langsung agar diambil alih atasan', 2],
                    ['E', 'Mengganti anggota tanpa diskusi', 3],
                ],
                'exp' => 'Pemimpin yang baik memfasilitasi dialog dan menyelesaikan konflik secara konstruktif.'],
        ];

        foreach ($weightedQuestions as $item) {
            [$parent, $sub] = explode('/', $item['sub']);
            $question = Question::updateOrCreate(
                ['question_text' => $item['q']],
                [
                    'category_id' => $parentMap[$parent]->id,
                    'subcategory_id' => $subMap[$item['sub']]->id ?? null,
                    'explanation' => $item['exp'],
                    'scoring_type' => 'weighted',
                    'is_active' => true,
                ]
            );

            $question->options()->delete();
            foreach ($item['opts'] as $idx => [$label, $text, $weight]) {
                $question->options()->create([
                    'label' => $label,
                    'option_text' => $text,
                    'is_correct' => $weight >= 4,
                    'weight' => $weight,
                    'order' => $idx,
                ]);
            }
        }
    }

    protected function seedExamSets(): void
    {
        // 10 paket soal: 1–2 gratis, 3–10 premium (terbuka via paket jual).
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

        $questionIds = Question::active()->orderBy('category_id')->orderBy('id')->pluck('id');

        foreach ($questionIds as $index => $questionId) {
            $set1->examSetQuestions()->create([
                'question_id' => $questionId,
                'order' => $index + 1,
            ]);
        }
    }
}
