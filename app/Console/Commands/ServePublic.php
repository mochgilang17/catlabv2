<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class ServePublic extends Command
{
    /**
     * Nama command beserta argumennya.
     *
     * @var string
     */
    protected $signature = 'serve:public
        {--host=127.0.0.1 : Host yang dipakai server Laravel}
        {--port=8001 : Port server Laravel (harus sama dengan APP_URL)}
        {--no-serve : Jangan jalankan server Laravel, hanya tunnel saja}';

    /**
     * Deskripsi command.
     *
     * @var string
     */
    protected $description = 'Jalankan server Laravel + Cloudflare Tunnel agar bisa diakses publik (untuk testing atasan)';

    /**
     * Folder penyimpanan binary cloudflared lokal sebagai fallback.
     */
    private function toolsDirectory(): string
    {
        return base_path('tools');
    }

    /**
     * Lokasi cloudflared.exe lokal (hasil unduhan fallback).
     */
    private function localBinaryPath(): string
    {
        return $this->toolsDirectory().DIRECTORY_SEPARATOR.'cloudflared.exe';
    }

    /**
     * Susun environment untuk proses server Laravel.
     *
     * ASSET_URL dikosongkan agar URL aset (CSS/JS) jadi relatif terhadap host
     * yang dipakai browser — penting saat diakses via Cloudflare Tunnel HTTPS.
     */
    private function buildServeEnv(): array
    {
        $env = getenv();
        $env['ASSET_URL'] = '';

        return $env;
    }

    /**
     * Cari executable cloudflared: PATH dulu, lalu binary lokal.
     */
    private function locateCloudflared(): ?string
    {
        // 1) Cek apakah tersedia di PATH sistem.
        $lookup = Process::fromShellCommandline('where cloudflared');
        $lookup->run();

        if ($lookup->isSuccessful()) {
            $lines = preg_split('/\R/', trim($lookup->getOutput()));

            foreach ($lines as $line) {
                $line = trim($line);

                if ($line !== '' && is_file($line)) {
                    return $line;
                }
            }
        }

        // 2) Fallback ke binary lokal di dalam project.
        if (is_file($this->localBinaryPath())) {
            return $this->localBinaryPath();
        }

        return null;
    }

    /**
     * Unduh cloudflared.exe ke dalam folder tools/ project.
     */
    private function downloadCloudflared(): ?string
    {
        $url = 'https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-windows-amd64.exe';
        $destination = $this->localBinaryPath();

        if (! is_dir($this->toolsDirectory()) && ! mkdir($this->toolsDirectory(), 0755, true) && ! is_dir($this->toolsDirectory())) {
            return null;
        }

        $this->info('Mengunduh cloudflared ke '.$destination.' ...');

        // Gunakan PowerShell Invoke-WebRequest untuk kompatibilitas Windows.
        $command = sprintf(
            'powershell -NoProfile -Command "Invoke-WebRequest -Uri \'%s\' -OutFile \'%s\'"',
            $url,
            $destination
        );

        $process = Process::fromShellCommandline($command);
        $process->setTimeout(300);
        $process->run(function ($type, $buffer) {
            // Tampilkan progres apa adanya.
            $this->output->write($buffer);
        });

        if (! $process->isSuccessful() || ! is_file($destination)) {
            return null;
        }

        return $destination;
    }

    /**
     * Jalankan proses cloudflared sebagai tunnel ke server lokal.
     *
     * @return array{0: Process|null, 1: string|null} [process, error message]
     */
    private function startTunnel(string $binary, string $target): array
    {
        $command = [$binary, 'tunnel', '--no-autoupdate', '--url', $target];

        $process = new Process($command);
        $process->setTimeout(null);
        $process->start();

        // Tunggu sampai cloudflared mencetak URL publik atau keluar lebih dulu.
        $publicUrl = null;
        $deadline = microtime(true) + 45;

        while (microtime(true) < $deadline) {
            if (! $process->isRunning()) {
                break;
            }

            $output = $process->getOutput().$process->getErrorOutput();

            if (preg_match('#https://[a-z0-9-]+\.trycloudflare\.com#i', $output, $matches)) {
                $publicUrl = $matches[0];
                break;
            }

            usleep(300000); // 300ms
        }

        if ($process->isRunning() && $publicUrl === null) {
            // Tunnel jalan tapi URL belum terbaca; tetap kembalikan proses.
            return [$process, 'timeout'];
        }

        if (! $process->isRunning() && $publicUrl === null) {
            return [null, trim($process->getErrorOutput()) ?: 'cloudflared berhenti tanpa URL publik.'];
        }

        return [$process, null];
    }

    /**
     * Eksekusi command.
     */
    public function handle(): int
    {
        $host = (string) $this->option('host');
        $port = (string) $this->option('port');
        $target = "http://{$host}:{$port}";

        $this->info('== CATLAB serve:public ==');

        // Cari cloudflared, unduh bila belum ada.
        $binary = $this->locateCloudflared();

        if ($binary === null) {
            $this->warn('cloudflared tidak ditemukan. Mencoba mengunduh otomatis...');
            $binary = $this->downloadCloudflared();
        }

        if ($binary === null) {
            $this->error('Gagal mendapatkan cloudflared.');
            $this->line('Install manual dengan salah satu cara berikut:');
            $this->line('  1) winget install --id Cloudflare.cloudflared');
            $this->line('  2) Unduh https://github.com/cloudflare/cloudflared/releases lalu letakkan cloudflared.exe di PATH atau folder tools/');
            $this->line('Setelah terpasang, jalankan ulang: php artisan serve:public');

            return self::FAILURE;
        }

        $this->info('cloudflared: '.$binary);

        // Jalankan server Laravel (opsional).
        $serveProcess = null;

        if (! $this->option('no-serve')) {
            $this->info("Menjalankan server Laravel di {$target} ...");
            $serveProcess = new Process([PHP_BINARY, 'artisan', 'serve', '--host='.$host, '--port='.$port], null, $this->buildServeEnv());
            $serveProcess->setTimeout(null);
            $serveProcess->start();

            // Beri waktu server siap sebelum tunnel menembak.
            usleep(1500000); // 1.5s

            if (! $serveProcess->isRunning()) {
                $this->error('Server Laravel gagal dijalankan:');
                $this->line($serveProcess->getErrorOutput());

                return self::FAILURE;
            }
        }

        $this->info("Membuka Cloudflare Tunnel ke {$target} ...");

        [$tunnelProcess, $error] = $this->startTunnel($binary, $target);

        if ($tunnelProcess === null) {
            $this->error('Gagal membuka tunnel: '.$error);
            $this->stopProcess($serveProcess);

            return self::FAILURE;
        }

        $output = $tunnelProcess->getOutput().$tunnelProcess->getErrorOutput();

        if (preg_match('#https://[a-z0-9-]+\.trycloudflare\.com#i', $output, $matches)) {
            $url = $matches[0];

            // Simpan URL terakhir ke file agar mudah disalin/dibagikan.
            @file_put_contents(storage_path('app/public-tunnel-url.txt'), $url.PHP_EOL);

            $this->newLine();
            $this->line('╔══════════════════════════════════════════════════════════╗');
            $this->line('║                                                          ║');
            $this->line('║   ✅ URL PUBLIK (bagikan ke atasan):                     ║');
            $this->line('║                                                          ║');
            $this->line(sprintf('║   %s%s║', $url, str_repeat(' ', max(0, 56 - strlen($url)))));
            $this->line('║                                                          ║');
            $this->line('╚══════════════════════════════════════════════════════════╝');
            $this->newLine();
            $this->line('Catatan: URL ini berubah setiap kali command dijalankan ulang.');
            $this->line('         URL berakhir .trycloudflare.com (free quick tunnel, tanpa akun).');
            $this->newLine();
        } else {
            $this->warn('Tunnel berjalan, tetapi URL publik belum terbaca otomatis.');
            $this->line('Cek output cloudflared di bawah untuk menemukan URL trycloudflare.com.');
        }

        $this->line('Tekan Ctrl+C untuk menghentikan server & tunnel.');

        // Streaming output kedua proses sampai salah satu berhenti / user Ctrl+C.
        return $this->tailProcesses($serveProcess, $tunnelProcess);
    }

    /**
     * Pantau kedua proses, teruskan outputnya, dan berhenti saat salah satu mati.
     */
    private function tailProcesses(?Process $serveProcess, Process $tunnelProcess): int
    {
        $servedOutput = '';
        $tunnelOutput = '';

        while (true) {
            if ($serveProcess !== null) {
                if (! $serveProcess->isRunning()) {
                    $this->error('Server Laravel berhenti.');

                    break;
                }

                $chunk = $serveProcess->getIncrementalOutput().$serveProcess->getIncrementalErrorOutput();

                if ($chunk !== '') {
                    $servedOutput .= $chunk;
                    $this->output->write($chunk);
                }
            }

            if (! $tunnelProcess->isRunning()) {
                $this->error('Cloudflare Tunnel berhenti.');

                break;
            }

            $chunk = $tunnelProcess->getIncrementalOutput().$tunnelProcess->getIncrementalErrorOutput();

            if ($chunk !== '') {
                $tunnelOutput .= $chunk;
                $this->output->write($chunk);
            }

            usleep(200000); // 200ms
        }

        $this->stopProcess($serveProcess);
        $this->stopProcess($tunnelProcess);

        // Hapus file URL karena tunnel sudah tidak aktif.
        @unlink(storage_path('app/public-tunnel-url.txt'));

        $this->info('Server & tunnel dihentikan.');

        return self::SUCCESS;
    }

    /**
     * Hentikan proses dengan aman bila masih berjalan.
     */
    private function stopProcess(?Process $process): void
    {
        if ($process !== null && $process->isRunning()) {
            $process->stop(3);
        }
    }
}
