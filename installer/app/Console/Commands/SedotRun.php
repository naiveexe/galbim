<?php

namespace App\Console\Commands;

use App\Support\Ytdlp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

// Menjalankan download di belakang layar: php artisan sedot:run {id}
class SedotRun extends Command
{
    protected $signature = 'sedot:run {id}';
    protected $description = 'Unduh satu job download Galbim di belakang layar';

    public function handle(): int
    {
        $id = $this->argument('id');
        $job = Ytdlp::readJob($id);
        if (! $job) {
            return self::FAILURE;
        }
        $dir = Ytdlp::jobDir($id).DIRECTORY_SEPARATOR.'out';
        File::ensureDirectoryExists($dir);

        $ffmpeg = Ytdlp::ffmpeg();
        $args = [...Ytdlp::base($ffmpeg), '--newline', '--concurrent-fragments', '8',
            '-o', $dir.DIRECTORY_SEPARATOR.'%(title).80s.%(ext)s', '--restrict-filenames',
            ...Ytdlp::formatArgs($job['format'], $ffmpeg, $job['quality'] ?? '1080')];

        Ytdlp::writeJob($id, ['status' => 'running', 'stage' => 'Membaca video...', 'progress' => 2]);
        $cache = Ytdlp::infoPath($job['url']);
        $fresh = fn () => file_exists($cache) && time() - filemtime($cache) < 900;
        $lock = $cache.'.lock';
        // Kalau proses lain sedang membaca info link yang sama, tunggu hasilnya (maks 25 detik)
        for ($i = 0; ! $fresh() && file_exists($lock) && time() - filemtime($lock) < 60 && $i < 50; $i++) {
            usleep(500000);
        }
        // Belum ada? Baca sendiri sekali, simpan untuk dipakai lagi (resolusi, download berikutnya)
        if (! $fresh()) {
            File::ensureDirectoryExists(dirname($cache));
            touch($lock);
            $p = new Process([...Ytdlp::base(), '-J', $job['url']], null, Ytdlp::tempEnv());
            $p->setTimeout(120);
            $p->run();
            if ($p->isSuccessful() && str_starts_with(trim($p->getOutput()), '{')) {
                file_put_contents($cache.'.tmp', $p->getOutput());
                @rename($cache.'.tmp', $cache);
            }
            @unlink($lock);
        }
        $useCache = $fresh();
        $ok = $this->runYtdlp($id, $useCache ? [...$args, '--load-info-json', $cache] : [...$args, $job['url']], $err);

        if (! $ok && $useCache) {
            @unlink($cache);
            File::cleanDirectory($dir);
            $ok = $this->runYtdlp($id, [...$args, $job['url']], $err);
        }

        $files = array_filter(File::files($dir), fn ($f) => ! preg_match('/\.(part|ytdl|temp)$/i', $f->getFilename()));
        if (! $ok || empty($files)) {
            Ytdlp::writeJob($id, ['status' => 'error', 'error' => 'Gagal mengunduh. Coba format lain, atau coba lagi beberapa saat lagi.', 'detail' => mb_substr(trim($err), -800)]);
            return self::FAILURE;
        }

        $file = collect($files)->sortByDesc(fn ($f) => $f->getSize())->first();
        Ytdlp::writeJob($id, ['status' => 'done', 'progress' => 100, 'stage' => 'Selesai', 'file' => $file->getPathname(), 'name' => $file->getFilename()]);

        return self::SUCCESS;
    }

    private function runYtdlp(string $id, array $args, ?string &$err): bool
    {
        $err = '';
        $process = new Process($args, null, Ytdlp::tempEnv());
        $process->setTimeout(1800);
        $stream = 0;
        $last = 0;
        $process->run(function ($type, $buffer) use ($id, &$err, &$stream, &$last) {
            if ($type === Process::ERR) {
                $err .= $buffer;
            }
            foreach (preg_split('/\r?\n|\r/', $buffer) as $line) {
                if (str_contains($line, '[download] Destination:')) {
                    $stream++;
                }
                if (preg_match('/\[download\]\s+([\d.]+)%/', $line, $m) && microtime(true) - $last > 0.5) {
                    $last = microtime(true);
                    $label = $stream > 1 ? 'Mengunduh suara' : 'Mengunduh video';
                    Ytdlp::writeJob($id, ['status' => 'running', 'progress' => (float) $m[1], 'stage' => $label]);
                }
                if (str_contains($line, '[Merger]') || str_contains($line, '[ExtractAudio]') || str_contains($line, '[VideoConvertor]')) {
                    Ytdlp::writeJob($id, ['status' => 'running', 'progress' => 100, 'stage' => str_contains($line, 'ExtractAudio') ? 'Mengubah ke MP3' : 'Menggabungkan video + suara']);
                }
            }
        });

        return $process->isSuccessful();
    }
}
