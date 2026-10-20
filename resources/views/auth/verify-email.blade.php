<x-layouts.auth title="Verifikasi Email" heading="Verifikasi Email Anda" subheading="Satu langkah lagi untuk mulai latihan">
    <div class="text-sm text-slate-600">
        Terima kasih sudah mendaftar! Sebelum mulai, silakan verifikasi alamat email Anda
        dengan mengklik tautan yang baru saja kami kirimkan ke
        <span class="font-semibold text-slate-800">{{ auth()->user()->email }}</span>.
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700">
            Tautan verifikasi baru telah dikirim ke alamat email yang Anda daftarkan.
        </div>
    @endif

    @if (session('error'))
        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <div class="mt-5 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-500">
        Tidak menerima email? Cek folder <span class="font-semibold">Spam</span> atau
        <span class="font-semibold">Promosi</span>, lalu kirim ulang tautan di bawah ini.
    </div>

    <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit"
                    class="w-full rounded-lg px-5 py-2.5 text-sm font-bold text-white shadow-sm transition-all hover:-translate-y-0.5 sm:w-auto"
                    style="background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);">
                Kirim Ulang Email Verifikasi
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="w-full rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-100 sm:w-auto">
                Keluar
            </button>
        </form>
    </div>
</x-layouts.auth>
