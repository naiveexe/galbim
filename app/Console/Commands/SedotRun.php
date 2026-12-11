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
        $args = [...Ytdlp::base($ffmpeg, $job['url']), '--newline', '--concurrent-fragments', '8',
            '-o', $dir.DIRECTORY_SEPARATOR.'%(title).80s.%(ext)s', '--restrict-filenames',
            ...Ytdlp::formatArgs($job['format'], $ffmpeg, $job['quality'] ?? '1080')];

        Ytdlp::writeJob($id, ['status' => 'running', 'stage' => 'Reading video...', 'progress' => 2]);
        $ok = false;
        $err = '';
        // Kalau link ini sudah diketahui hanya bisa lewat jalur cadangan, langsung pakai itu
        if (! \App\Support\Fallback::cached($job['url'])) {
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
                $p = new Process([...Ytdlp::base(null, $job['url']), '-J', $job['url']], null, Ytdlp::tempEnv());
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
        }

        // Cadangan: ambil alamat video langsung (Threads, sebagian Instagram/Facebook/X)
        if (! $ok && ($direct = \App\Support\Fallback::resolve($job['url']))) {
            File::cleanDirectory($dir);
            $name = preg_replace('/[^A-Za-z0-9_-]+/', '_', \Illuminate\Support\Str::ascii($direct['title'] ?? 'video'));
            $dargs = [...Ytdlp::base($ffmpeg), '--newline', '--concurrent-fragments', '8',
                '-o', $dir.DIRECTORY_SEPARATOR.(trim(substr($name, 0, 80), '_') ?: 'video').'.%(ext)s',
                ...Ytdlp::formatArgs($job['format'], $ffmpeg, 'best'), $direct['video']];
            $ok = $this->runYtdlp($id, $dargs, $err);
        }

        $files = array_filter(File::files($dir), fn ($f) => ! preg_match('/\.(part|ytdl|temp)$/i', $f->getFilename()));
        if (! $ok || empty($files)) {
            Ytdlp::writeJob($id, ['status' => 'error', 'error' => $this->friendlyError($err), 'detail' => mb_substr(trim($err), -800)]);
            return self::FAILURE;
        }

        $file = collect($files)->sortByDesc(fn ($f) => $f->getSize())->first();
        $path = $file->getPathname();
        if ($job['format'] !== 'mp3' && $ffmpeg !== false) {
            $path = $this->makePlayable($id, $path, $ffmpeg);
        }
        Ytdlp::writeJob($id, ['status' => 'done', 'progress' => 100, 'stage' => 'Selesai', 'file' => $path, 'name' => basename($path)]);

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
                    $label = $stream > 1 ? 'Downloading audio' : 'Downloading video';
                    Ytdlp::writeJob($id, ['status' => 'running', 'progress' => (float) $m[1], 'stage' => $label]);
                }
                if (str_contains($line, '[Merger]') || str_contains($line, '[ExtractAudio]') || str_contains($line, '[VideoConvertor]')) {
                    Ytdlp::writeJob($id, ['status' => 'running', 'progress' => 100, 'stage' => str_contains($line, 'ExtractAudio') ? 'Converting to MP3' : 'Merging video + audio']);
                }
            }
        });

        return $process->isSuccessful();
    }

    private function bin(?string $dir, string $name): string
    {
        $exe = PHP_OS_FAMILY === 'Windows' ? $name.'.exe' : $name;

        return $dir && file_exists($dir.DIRECTORY_SEPARATOR.$exe) ? $dir.DIRECTORY_SEPARATOR.$exe : $name;
    }

    // Pastikan video bisa diputar di PC, laptop, Android, dan iPhone:
    // MP4 + video H.264 (8-bit yuv420p) + suara AAC. Kalau sumbernya HEVC/VP9/AV1/Opus, diubah otomatis.
    private function makePlayable(string $id, string $path, ?string $ffmpegDir): string
    {
        $probe = new Process([$this->bin($ffmpegDir, 'ffprobe'), '-v', 'error', '-print_format', 'json', '-show_streams', '-show_format', $path], null, Ytdlp::tempEnv());
        $probe->setTimeout(60);
        $probe->run();
        $info = json_decode($probe->getOutput(), true);
        if (! $probe->isSuccessful() || ! is_array($info)) {
            return $path;
        }
        $v = collect($info['streams'] ?? [])->first(fn ($s) => ($s['codec_type'] ?? '') === 'video' && empty($s['disposition']['attached_pic']));
        $a = collect($info['streams'] ?? [])->first(fn ($s) => ($s['codec_type'] ?? '') === 'audio');
        if (! $v) {
            return $path; // hanya suara, biarkan apa adanya
        }
        $needV = ($v['codec_name'] ?? '') !== 'h264' || ($v['pix_fmt'] ?? '') !== 'yuv420p';
        $needA = $a && ! in_array($a['codec_name'] ?? '', ['aac', 'mp3'], true);
        $needMux = strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'mp4';
        if (! $needV && ! $needA && ! $needMux) {
            return $path;
        }

        $out = preg_replace('/\.[^.\\\\\/]+$/', '', $path).'.play.mp4';
        $args = [$this->bin($ffmpegDir, 'ffmpeg'), '-y', '-hide_banner', '-i', $path, '-map', '0:v:0', '-map', '0:a:0?'];
        if ($needV) {
            array_push($args, '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '20', '-pix_fmt', 'yuv420p',
                '-profile:v', 'high', '-vf', 'scale=trunc(iw/2)*2:trunc(ih/2)*2');
        } else {
            array_push($args, '-c:v', 'copy');
        }
        array_push($args, '-c:a', $needA ? 'aac' : 'copy');
        if ($needA) {
            array_push($args, '-b:a', '192k');
        }
        array_push($args, '-movflags', '+faststart', '-progress', 'pipe:1', '-nostats', $out);

        $dur = (float) ($info['format']['duration'] ?? 0);
        $stage = $needV ? 'Optimizing video so it plays on every device' : 'Optimizing audio';
        Ytdlp::writeJob($id, ['status' => 'running', 'progress' => 0, 'stage' => $stage]);
        $last = 0;
        $p = new Process($args, null, Ytdlp::tempEnv());
        $p->setTimeout(3600);
        $p->run(function ($type, $buf) use ($id, $dur, $stage, &$last) {
            if ($dur > 0 && preg_match_all('/out_time_us=(\d+)/', $buf, $m) && microtime(true) - $last > 0.5) {
                $last = microtime(true);
                $pct = min(99, round(end($m[1]) / 1e6 / $dur * 100, 1));
                Ytdlp::writeJob($id, ['status' => 'running', 'progress' => $pct, 'stage' => $stage]);
            }
        });
        if (! $p->isSuccessful() || ! file_exists($out) || filesize($out) < 1000) {
            @unlink($out);

            return $path;
        }
        @unlink($path);
        $final = preg_replace('/\.[^.\\\\\/]+$/', '', $path).'.mp4';
        if (@rename($out, $final)) {
            return $final;
        }

        return $out;
    }

    // Ubah pesan error yt-dlp jadi kalimat yang dimengerti pengguna
    private function friendlyError(?string $err): string
    {
        $e = strtolower((string) $err);

        return match (true) {
            str_contains($e, 'no video could be found'), str_contains($e, 'there is no video'), str_contains($e, 'no media found') => 'This post doesn’t contain a video. Make sure the link points to a post with a video.',
            str_contains($e, 'private'), str_contains($e, 'login required'), str_contains($e, 'log in'), str_contains($e, 'sign in to confirm'), str_contains($e, 'cookies') => 'This video is private or requires signing in, so it can’t be downloaded. Try a public video.',
            str_contains($e, 'unsupported url') => 'This site or link type isn’t supported yet.',
            str_contains($e, '404'), str_contains($e, 'not found'), str_contains($e, 'unavailable'), str_contains($e, 'removed') => 'This video was not found. It may have been deleted or the link is wrong.',
            str_contains($e, 'geo'), str_contains($e, 'country') => 'This video isn’t available in our server’s region.',
            str_contains($e, 'live event'), str_contains($e, 'is live') => 'Live streams can’t be downloaded while they’re still live.',
            str_contains($e, 'rate'), str_contains($e, '429'), str_contains($e, 'too many') => 'The site is limiting requests right now. Please try again in a few minutes.',
            default => 'Download failed. Try another format, or try again in a moment.',
        };
    }
}
