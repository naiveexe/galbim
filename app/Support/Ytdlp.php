<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

// Semua pengaturan yt-dlp + ffmpeg dikumpulkan di sini
class Ytdlp
{
    public static function tempEnv(): array
    {
        $tmp = storage_path('app'.DIRECTORY_SEPARATOR.'tmp');
        File::ensureDirectoryExists($tmp);

        return ['TEMP' => $tmp, 'TMP' => $tmp, 'TMPDIR' => $tmp];
    }

    public static function ffmpeg(): ?string
    {
        if ($ff = config('sedot.ffmpeg')) {
            return $ff;
        }
        $where = new Process(PHP_OS_FAMILY === 'Windows' ? ['where', 'ffmpeg'] : ['which', 'ffmpeg']);
        $where->run();
        if ($where->isSuccessful()) {
            return dirname(trim(strtok($where->getOutput(), "\r\n")));
        }
        $home = getenv('LOCALAPPDATA') ?: (getenv('USERPROFILE') ? getenv('USERPROFILE').'\\AppData\\Local' : null);
        $candidates = array_filter([$home ? $home.'\\Microsoft\\WinGet\\Links\\ffmpeg.exe' : null, 'C:\\ffmpeg\\bin\\ffmpeg.exe']);
        foreach ($candidates as $c) {
            if (file_exists($c)) {
                return dirname($c);
            }
        }

        return null;
    }

    public static function base(?string $ffmpeg = null, ?string $url = null): array
    {
        $cmd = [config('sedot.ytdlp'), '--no-playlist', '--no-warnings', '--socket-timeout', '20', '--retries', '3'];
        // Opsional: cookies akun (file Netscape) untuk situs yang kadang minta login, mis. Instagram.
        // Taruh di storage/app/cookies/instagram.txt, facebook.txt, x.txt, threads.txt
        if ($url && ($site = self::site($url))) {
            $ck = storage_path('app'.DIRECTORY_SEPARATOR.'cookies'.DIRECTORY_SEPARATOR.$site.'.txt');
            if (is_readable($ck)) {
                array_push($cmd, '--cookies', $ck);
            }
        }
        if ($ffmpeg) {
            array_push($cmd, '--ffmpeg-location', $ffmpeg);
        }
        // Deno membantu yt-dlp memecahkan "teka-teki" YouTube supaya tidak diperlambat
        $deno = base_path('bin'.DIRECTORY_SEPARATOR.(PHP_OS_FAMILY === 'Windows' ? 'deno.exe' : 'deno'));
        if (file_exists($deno)) {
            array_push($cmd, '--js-runtimes', 'deno:'.$deno);
        }

        return $cmd;
    }

    public static function site(string $url): ?string
    {
        $h = strtolower((string) parse_url($url, PHP_URL_HOST));

        return match (true) {
            str_contains($h, 'instagram.com') => 'instagram',
            str_contains($h, 'facebook.com') || str_contains($h, 'fb.watch') => 'facebook',
            str_contains($h, 'twitter.com') || $h === 'x.com' || str_ends_with($h, '.x.com') => 'x',
            str_contains($h, 'threads.') => 'threads',
            default => null,
        };
    }

    public const QUALITIES = ['best', '1080', '720', '480', '360'];

    public static function formatArgs(string $format, ?string $ffmpeg, string $quality = '1080'): array
    {
        if ($format === 'mp3') {
            return ['-x', '--audio-format', 'mp3', '--audio-quality', '0'];
        }
        if ($format === 'original') {
            return ['-S', 'vcodec:h264,res,fps'];
        }
        // MP4. Tanpa ffmpeg hanya bisa ambil file yang sudah berisi video + suara
        if (! $ffmpeg) {
            return ['-S', 'vcodec:h264,res:'.($quality === 'best' ? '2160' : $quality).',fps,ext:mp4', '-f', 'b'];
        }
        if ($quality === 'best') {
            // Resolusi & fps tertinggi apa pun codec-nya (bisa VP9/AV1 di atas 1080p)
            return ['-S', 'res,fps,vcodec:h264,acodec:m4a,br', '-f', 'bv*+ba/b', '--merge-output-format', 'mp4'];
        }
        // Resolusi tertinggi sampai batas pilihan, fps tertinggi, codec H.264 supaya bisa diputar di mana saja
        return ['-S', 'res:'.$quality.',vcodec:h264,fps,acodec:m4a,br', '-f', 'bv*+ba/b', '--merge-output-format', 'mp4'];
    }

    // Daftar tinggi resolusi (720, 1080, ...) dari cache info, kalau sudah tersedia
    public static function heights(string $url): ?array
    {
        $f = self::infoPath($url);
        if (! file_exists($f)) {
            return null;
        }
        $j = json_decode(file_get_contents($f), true) ?: [];
        $h = [];
        foreach ($j['formats'] ?? [] as $fm) {
            if (($fm['vcodec'] ?? 'none') !== 'none' && ! empty($fm['height'])) {
                $h[] = (int) min($fm['height'], $fm['width'] ?? $fm['height']);
            }
        }
        $h = array_values(array_unique($h));
        rsort($h);

        return $h;
    }

    public static function infoPath(string $url): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'info'.DIRECTORY_SEPARATOR.sha1($url).'.json');
    }

    public static function jobDir(string $id): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'jobs'.DIRECTORY_SEPARATOR.$id);
    }

    public static function readJob(string $id): ?array
    {
        $f = self::jobDir($id).DIRECTORY_SEPARATOR.'job.json';

        return file_exists($f) ? json_decode(file_get_contents($f), true) : null;
    }

    public static function writeJob(string $id, array $data): void
    {
        File::ensureDirectoryExists(self::jobDir($id));
        $old = self::readJob($id) ?? [];
        file_put_contents(self::jobDir($id).DIRECTORY_SEPARATOR.'job.json', json_encode(array_merge($old, $data)), LOCK_EX);
    }

    // Cari php.exe untuk menjalankan artisan di belakang layar
    public static function phpBinary(): string
    {
        if ($p = env('PHP_CLI_PATH')) {
            return $p;
        }
        $bin = PHP_BINARY;
        if ($bin && preg_match('/php(-cgi)?\.exe$/i', $bin)) {
            $cli = preg_replace('/php-cgi\.exe$/i', 'php.exe', $bin);
            if (file_exists($cli)) {
                return $cli;
            }
        }
        $found = glob('C:/laragon/bin/php/*/php.exe') ?: [];
        rsort($found);

        return $found[0] ?? 'php';
    }

    // Jalankan "php artisan ..." di belakang layar tanpa ikut memegang koneksi web
    public static function spawnArtisan(array $args): void
    {
        $php = self::phpBinary();
        if (PHP_OS_FAMILY === 'Windows') {
            $q = fn ($v) => "'".str_replace("'", "''", $v)."'";
            $list = implode(', ', array_map($q, ['artisan', ...$args]));
            $ps = 'Start-Process -WindowStyle Hidden -WorkingDirectory '.$q(base_path()).' -FilePath '.$q($php).' -ArgumentList @('.$list.')';
            $p = new Process(['powershell', '-NoProfile', '-NonInteractive', '-ExecutionPolicy', 'Bypass', '-Command', $ps], null, self::tempEnv());
            $p->setTimeout(30);
            $p->run();
        } else {
            exec(implode(' ', array_map('escapeshellarg', [$php, base_path('artisan'), ...$args])).' > /dev/null 2>&1 &');
        }
    }

    // ===== Antrean untuk worker yang selalu siaga =====

    private static function dir(string $name): string
    {
        $d = storage_path('app'.DIRECTORY_SEPARATOR.$name);
        File::ensureDirectoryExists($d);

        return $d;
    }

    public static function workerAlive(): bool
    {
        $beat = self::dir('worker').DIRECTORY_SEPARATOR.'beat';

        return file_exists($beat) && time() - filemtime($beat) < 6;
    }

    // Nyalakan worker kalau belum hidup (hanya sekali, bukan tiap permintaan)
    public static function ensureWorker(): void
    {
        if (self::workerAlive()) {
            return;
        }
        $lock = self::dir('worker').DIRECTORY_SEPARATOR.'starting';
        if (file_exists($lock) && time() - filemtime($lock) < 15) {
            return;
        }
        touch($lock);
        self::spawnArtisan(['sedot:worker']);
    }

    // Masukkan tugas ke antrean: type = run (download) atau warm (baca info)
    public static function dispatch(string $type, string $arg): void
    {
        $f = self::dir('queue').DIRECTORY_SEPARATOR.sprintf('%.6f', microtime(true)).'-'.substr(sha1($arg), 0, 8).'.task';
        file_put_contents($f, $type.'|'.$arg, LOCK_EX);
        self::ensureWorker();
    }

    public static function createJob(string $url, string $format, string $quality, bool $prefetch = false): string
    {
        $id = (string) \Illuminate\Support\Str::uuid();
        self::writeJob($id, ['url' => $url, 'format' => $format, 'quality' => $quality, 'status' => 'queued',
            'progress' => 0, 'stage' => 'Waiting in queue...', 'created' => time(), 'prefetch' => $prefetch]);
        self::dispatch('run', $id);

        return $id;
    }

    public static function prefetchPath(string $url, string $format, string $quality): string
    {
        return self::dir('prefetch').DIRECTORY_SEPARATOR.sha1($url.'|'.$format.'|'.$quality);
    }

    // Mulai download duluan (MP4 1080p) begitu link dicek
    public static function prefetch(string $url, string $quality = '1080'): void
    {
        $pf = self::prefetchPath($url, 'mp4', $quality);
        if (file_exists($pf) && time() - filemtime($pf) < 900) {
            return;
        }
        file_put_contents($pf, self::createJob($url, 'mp4', $quality, true));
    }

    // Ambil job download duluan yang cocok, kalau ada dan belum gagal
    public static function findPrefetched(string $url, string $format, string $quality): ?string
    {
        $pf = self::prefetchPath($url, $format, $quality);
        if (! file_exists($pf) || time() - filemtime($pf) > 900) {
            return null;
        }
        $id = trim((string) file_get_contents($pf));
        $job = self::readJob($id);

        return ($job && $job['status'] !== 'error' && (($job['status'] !== 'done') || file_exists($job['file'] ?? ''))) ? $id : null;
    }
}
