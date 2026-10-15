<x-layouts.public title="Tentang Kami">
    <x-public-header />

    <!-- Hero Section -->
    <section class="relative bg-gradient-to-br from-sky-50 to-white py-20 overflow-hidden">
        <div class="max-w-7xl mx-auto px-6 text-center">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-100 text-sky-700 text-xs font-bold uppercase tracking-wider mb-4">
                Tentang Kami
            </span>
            <h1 class="text-4xl sm:text-5xl font-extrabold text-slate-900 tracking-tight">Dedikasi untuk <span class="text-sky-500">Masa Depan Anda</span></h1>
            <p class="mt-6 text-lg text-slate-600 max-w-2xl mx-auto">
                CATLAB hadir untuk mempermudah akses latihan tryout CPNS berkualitas dengan sistem yang akurat dan standar ujian BKN.
            </p>
        </div>
    </section>

    <!-- Section Tim Founder -->
    <section class="py-20 bg-white">
        <div class="mx-auto max-w-7xl px-6">
            <div class="text-center mb-16">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-100 text-sky-700 text-xs font-bold uppercase tracking-wider mb-3">
                    <x-icon name="users" class="w-3.5 h-3.5" /> Tim Kami
                </span>
                <h2 class="text-3xl font-bold text-slate-900">Tim di Balik CATLAB</h2>
                <p class="mt-3 text-slate-500">Profesional dan praktisi yang siap mendampingi perjalanan karier ASN Anda.</p>
            </div>

            <!-- Grid: Founder (2 kolom) + 2 Co-Founders (masing-masing 1 kolom) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8 max-w-5xl mx-auto">

                <!-- Founder (Tengah Atas, lebar 2 kolom) -->
                <div class="md:col-span-2 flex flex-col items-center p-8 sm:p-10 rounded-3xl bg-gradient-to-b from-sky-50 to-white border border-sky-100 shadow-lg text-center">
                    <div class="h-32 w-32 sm:h-36 sm:w-36 rounded-full overflow-hidden border-4 border-white shadow-md mb-6">
                        <img src="{{ asset('storage/foto/founder.png') }}" alt="dr. Iskandar Ahmaddien" class="h-full w-full object-cover object-top">
                    </div>
                    <span class="inline-flex items-center gap-1 rounded-full bg-sky-500 px-3 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white shadow-sm mb-3">
                        Founder
                    </span>
                    <h3 class="text-2xl font-extrabold text-slate-900">Dr. Iskandar Ahmaddien, S.ST., S.E., S.H.,M.M.</h3>
                    <p class="text-sm font-semibold text-sky-600 mt-1">ASN | Dosen | Founder</p>
                    <p class="mt-4 text-sm text-slate-600 leading-relaxed max-w-3xl">
                        Dr. Iskandar Ahmaddien merupakan seorang ASN yang menjabat sebagai Kepala Badan Pusat Statistik Kabupaten Nunukan sejak November 2023. Berlatar belakang pendidikan di bidang statistika, ekonomi, hukum, manajemen, dan administrasi publik. Berpengalaman dalam kepemimpinan organisasi, pengelolaan data statistik, pengadaan barang dan jasa, serta pengembangan sumber daya manusia. Beliau juga aktif dalam kegiatan akademik dan publikasi ilmiah, serta berkomitmen mendorong tata kelola statistik yang profesional, inovatif, dan berorientasi pada pelayanan publik.
                    </p>
                    <a href="https://www.linkedin.com/in/dr-iskandar-ahmaddien-435192194/" target="_blank" rel="noopener"
                       class="mt-6 inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-xs font-semibold text-sky-700 bg-sky-100 hover:bg-sky-200 transition-all">
                        <x-icon name="user-circle" class="w-4 h-4" />
                        Lihat Profil LinkedIn
                    </a>
                </div>

                <!-- Co-Founder 1 -->
                <div class="flex flex-col items-center p-8 rounded-3xl bg-slate-50 border border-slate-100 shadow-sm hover:shadow-xl transition-all duration-300 text-center">
                    <div class="h-32 w-32 rounded-full overflow-hidden border-4 border-white shadow-md mb-6">
                        <img src="{{ asset('storage/foto/co-founder_1.png') }}" alt="Septian Tegar Yuristiawan" class="h-full w-full object-cover object-top">
                    </div>
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500 px-3 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white shadow-sm mb-3">
                        Co-Founder
                    </span>
                    <h3 class="text-xl font-bold text-slate-900">Septian Tegar Yuristiawan, S.Tr.Stat</h3>
                    <p class="text-sm font-semibold text-sky-600 mt-1">Data Scientist | Statistician | Web Developer</p>
                    <p class="mt-4 text-sm text-slate-600 leading-relaxed">
                        Pegawai Badan Pusat Statistik Kabupaten Nunukan yang berfokus pada pengembangan teknologi informasi, analisis data, dan inovasi digital. Lulusan Politeknik Statistika STIS tahun 2024 ini aktif mengembangkan aplikasi berbasis web, kecerdasan buatan (AI), serta sistem informasi geografis untuk mendukung efisiensi proses statistik dan meningkatkan kualitas pelayanan data kepada masyarakat. Beberapa inovasinya meliputi VIRA, SNAPWANGI, dan EasyReport.
                    </p>
                    <a href="https://www.linkedin.com/in/septian-tegar-yuristiawan-b1ba9224a/" target="_blank" rel="noopener"
                       class="mt-6 inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-xs font-semibold text-sky-700 bg-sky-100 hover:bg-sky-200 transition-all">
                        <x-icon name="user-circle" class="w-4 h-4" />
                        Lihat Profil LinkedIn
                    </a>
                </div>

                <!-- Co-Founder 2 -->
                <div class="flex flex-col items-center p-8 rounded-3xl bg-slate-50 border border-slate-100 shadow-sm hover:shadow-xl transition-all duration-300 text-center">
                    <div class="h-32 w-32 rounded-full overflow-hidden border-4 border-white shadow-md mb-6">
                        <img src="{{ asset('storage/foto/co-founder_2.png') }}" alt="Mohammad Gilang" class="h-full w-full object-cover object-top">
                    </div>
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500 px-3 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white shadow-sm mb-3">
                        Co-Founder
                    </span>
                    <h3 class="text-xl font-bold text-slate-900">Moch. Gilang Elang Perkasa, S.T.</h3>
                    <p class="text-sm font-semibold text-sky-600 mt-1">Web Developer | Mobile Developer | IoT Engineer</p>
                    <p class="mt-4 text-sm text-slate-600 leading-relaxed">
                        Lulusan S1 Teknik Komputer Universitas Borneo Tarakan (2026) yang berfokus pada pengembangan perangkat lunak serta sistem informasi berbasis <i>web</i> dan <i>mobile</i>. Beberapa proyek yang telah dikembangkan meliputi sistem pemantau kualitas air dan penyaluran nutrisi hidroponik terintegrasi <i>IoT (Internet of Things)</i>, serta pengembangan aplikasi kesehatan berbasis Sistem Pendukung Keputusan (SPK) seperti Si-Tensi dan PRIMA.
                    </p>
                    <a href="https://www.linkedin.com/in/lang17" target="_blank" rel="noopener"
                       class="mt-6 inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-xs font-semibold text-sky-700 bg-sky-100 hover:bg-sky-200 transition-all">
                        <x-icon name="user-circle" class="w-4 h-4" />
                        Lihat Profil LinkedIn
                    </a>
                </div>
            </div>
        </div>
    </section>
    <!-- Footer -->
    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 py-8 sm:flex-row sm:px-6 lg:px-8 text-xs text-slate-500">
            <x-brand-logo />
            <p>&copy; {{ date('Y') }} {{ setting('site_name', config('catlab.name')) }}. Platform latihan & tryout CAT CPNS.</p>
        </div>
    </footer>
</x-layouts.public>
