<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use App\Support\Ytdlp;
use Symfony\Component\Process\Process;

class DownloadController extends Controller
{
    public function page(Request $request)
    {
        return view('download', ['url' => $request->query('url', '')]);
    }

    private function validUrl(Request $request): string
    {
        $data = $request->validate(['url' => ['required', 'url:http,https', 'max:2000']]);
        return $data['url'];
    }

    // Folder sementara untuk yt-dlp.exe (server Laragon kadang tidak mengirim TEMP/TMP)
    public static function tempEnv(): array
    {
        $tmp = storage_path('app'.DIRECTORY_SEPARATOR.'tmp');
        File::ensureDirectoryExists($tmp);

        return ['TEMP' => $tmp, 'TMP' => $tmp, 'TMPDIR' => $tmp];
    }

    // Cari ffmpeg: config/.env, folder bin/, PATH, lalu lokasi bawaan winget
    private function ffmpeg(): ?string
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
        $candidates = array_filter([
            $home ? $home.'\\Microsoft\\WinGet\\Links\\ffmpeg.exe' : null,
            'C:\\ffmpeg\\bin\\ffmpeg.exe',
            'C:\\Program Files\\ffmpeg\\bin\\ffmpeg.exe',
        ]);
        if ($home) {
            foreach (glob($home.'\\Microsoft\\WinGet\\Packages\\Gyan.FFmpeg*\\*\\bin\\ffmpeg.exe') ?: [] as $g) {
                $candidates[] = $g;
            }
        }
        foreach ($candidates as $c) {
            if (file_exists($c)) {
                return dirname($c);
            }
        }
        return null;
    }

    private function base(?string $ffmpeg = null): array
    {
        $cmd = [config('sedot.ytdlp'), '--no-playlist', '--no-warnings'];
        if ($ffmpeg) {
            array_push($cmd, '--ffmpeg-location', $ffmpeg);
        }
        return $cmd;
    }

    // Lokasi cache hasil cek link (berlaku 15 menit)
    private function infoPath(string $url): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'info'.DIRECTORY_SEPARATOR.sha1($url).'.json');
    }

    private function fail(string $message, string $detail = '')
    {
        return response()->view('download-error', ['message' => $message, 'detail' => Str::limit(trim($detail), 800)], 422);
    }

    public function info(Request $request)
    {
        $url = $this->validUrl($request);

        // Jalur cepat: YouTube & TikTok punya oEmbed resmi (judul + thumbnail < 1 detik).
        // Detail lengkap dibaca yt-dlp di belakang layar dan dipakai saat download.
        $oembed = match (true) {
            (bool) preg_match('~^https?://([a-z0-9-]+\.)?(youtube\.com|youtu\.be)/~i', $url) => 'https://www.youtube.com/oembed',
            (bool) preg_match('~^https?://([a-z0-9-]+\.)?tiktok\.com/~i', $url) => 'https://www.tiktok.com/oembed',
            default => null,
        };
        if ($oembed) {
            try {
                $o = \Illuminate\Support\Facades\Http::timeout(5)->get($oembed, ['url' => $url, 'format' => 'json']);
                if ($o->ok() && $o->json('title')) {
                    // Worker langsung membaca detail + mengunduh MP4 1080p duluan
                    Ytdlp::prefetch($url);

                    return response()->json([
                        'title' => $o->json('title'),
                        'thumbnail' => $o->json('thumbnail_url'),
                        'duration' => null,
                        'source' => str_contains($oembed, 'tiktok') ? 'TikTok' : 'YouTube',
                        'uploader' => $o->json('author_name'),
                        'ext' => null,
                        'is_media' => true,
                    ]);
                }
            } catch (\Throwable $e) {
                // gagal? lanjut ke jalur biasa
            }
        }

        $process = new Process([...Ytdlp::base(), '-J', $url], null, Ytdlp::tempEnv());
        $process->setTimeout(60);

        try {
            $process->run();
        } catch (\Throwable $e) {
            return response()->json(['error' => 'yt-dlp belum ter-install atau tidak ditemukan. Cek langkah instalasi.'], 500);
        }

        if (! $process->isSuccessful()) {
            return response()->json(['error' => 'Link tidak bisa dibaca. Pastikan link publik dan benar.', 'detail' => Str::limit($process->getErrorOutput(), 300)], 422);
        }

        $j = json_decode($process->getOutput(), true) ?: [];
        File::ensureDirectoryExists(dirname($this->infoPath($url)));
        File::put($this->infoPath($url), $process->getOutput());
        if (! empty($j['duration'])) {
            Ytdlp::prefetch($url);
        }

        return response()->json([
            'title' => $j['title'] ?? 'Tanpa judul',
            'thumbnail' => $j['thumbnail'] ?? null,
            'duration' => $j['duration_string'] ?? null,
            'source' => $j['extractor_key'] ?? 'Link',
            'uploader' => $j['uploader'] ?? null,
            'ext' => $j['ext'] ?? null,
            'is_media' => ! empty($j['duration']) || in_array($j['ext'] ?? '', ['mp4', 'webm', 'mp3', 'm4a', 'mkv']),
        ]);
    }

    public function download(Request $request)
    {
        $url = $this->validUrl($request);
        $format = $request->query('format', 'mp4');
        abort_unless(in_array($format, ['mp4', 'mp3', 'original']), 422);

        @set_time_limit(0);
        $dir = storage_path('app'.DIRECTORY_SEPARATOR.'sedot'.DIRECTORY_SEPARATOR.Str::uuid());

        $ffmpeg = $this->ffmpeg();
        if ($format === 'mp3' && ! $ffmpeg) {
            return $this->fail('Untuk MP3 dibutuhkan ffmpeg, tapi ffmpeg tidak ditemukan di laptop ini.', 'Taruh ffmpeg.exe dan ffprobe.exe di folder galbim\\bin (unduh dari gyan.dev/ffmpeg/builds).');
        }
        File::ensureDirectoryExists($dir);

        $args = [...$this->base($ffmpeg), '-o', $dir.DIRECTORY_SEPARATOR.'%(title).80s.%(ext)s', '--restrict-filenames'];
        if ($format === 'mp3') {
            array_push($args, '-x', '--audio-format', 'mp3', '--audio-quality', '0');
        } elseif ($format === 'mp4' && $ffmpeg) {
            // Utamakan H.264 (avc1) supaya bisa diputar di semua perangkat, bukan HEVC/AV1/VP9
            array_push($args, '-S', 'vcodec:h264,res:1080,acodec:m4a', '-f', 'bv*+ba/b', '--merge-output-format', 'mp4');
        } elseif ($format === 'mp4') {
            // tanpa ffmpeg: ambil satu file yang sudah berisi video + audio, utamakan H.264
            array_push($args, '-S', 'vcodec:h264,res:1080,ext:mp4', '-f', 'b');
        } else {
            // format asli: tetap utamakan H.264 kalau ada, supaya bisa diputar di mana saja
            array_push($args, '-S', 'vcodec:h264');
        }
        // Unduh beberapa potongan sekaligus (YouTube/TikTok memecah video jadi banyak potongan)
        array_push($args, '--concurrent-fragments', '8');

        // Kalau link baru saja dicek, pakai hasilnya: tidak perlu membuka halaman video lagi
        $cache = $this->infoPath($url);
        if (file_exists($cache) && time() - filemtime($cache) < 900) {
            array_push($args, '--load-info-json', $cache);
        } else {
            $args[] = $url;
        }

        $process = new Process($args, null, self::tempEnv());
        $process->setTimeout(900);
        try {
            $process->run();
        } catch (\Throwable $e) {
            File::deleteDirectory($dir);
            return $this->fail('yt-dlp tidak bisa dijalankan.', $e->getMessage());
        }

        // Kalau cache-nya basi (link video sudah kedaluwarsa), ulangi sekali dengan link asli
        if (! $process->isSuccessful() && in_array('--load-info-json', $args)) {
            $i = array_search('--load-info-json', $args);
            array_splice($args, $i, 2);
            $args[] = $url;
            @unlink($cache);
            File::cleanDirectory($dir);
            $process = new Process($args, null, self::tempEnv());
            $process->setTimeout(900);
            $process->run();
        }

        $files = File::files($dir);
        $files = array_filter($files, fn ($f) => ! preg_match('/\.(part|ytdl|temp)$/i', $f->getFilename()));
        if (! $process->isSuccessful() || empty($files)) {
            File::deleteDirectory($dir);
            return $this->fail('Gagal mengunduh. Coba format lain, atau coba lagi beberapa saat lagi.', $process->getErrorOutput()."\n".$process->getOutput());
        }

        $file = collect($files)->sortByDesc(fn ($f) => $f->getSize())->first();
        register_shutdown_function(fn () => File::deleteDirectory($dir));

        return response()->download($file->getPathname(), $file->getFilename());
    }

    // ===== Download di belakang layar (anti timeout Cloudflare 100 detik) =====

    public function start(Request $request)
    {
        $url = $this->validUrl($request);
        $format = $request->input('format', 'mp4');
        if (! in_array($format, ['mp4', 'mp3', 'original'])) {
            return response()->json(['error' => 'Format tidak dikenal.'], 422);
        }
        if ($format === 'mp3' && ! Ytdlp::ffmpeg()) {
            return response()->json(['error' => 'Untuk MP3 dibutuhkan ffmpeg, tapi ffmpeg tidak ditemukan.', 'detail' => 'Taruh ffmpeg.exe dan ffprobe.exe di folder galbim\\bin.'], 500);
        }

        $quality = (string) $request->input('quality', '1080');
        if (! in_array($quality, Ytdlp::QUALITIES, true)) {
            $quality = '1080';
        }

        // Pakai download yang sudah dimulai duluan kalau pilihannya sama
        $id = Ytdlp::findPrefetched($url, $format, $quality) ?? Ytdlp::createJob($url, $format, $quality);

        return response()->json(['id' => $id]);
    }

    public function status(string $id)
    {
        abort_unless(Str::isUuid($id), 404);
        $job = Ytdlp::readJob($id);
        if (! $job) {
            return response()->json(['status' => 'error', 'error' => 'Job tidak ditemukan.'], 404);
        }
        if ($job['status'] === 'queued') {
            Ytdlp::ensureWorker();
            if (time() - ($job['created'] ?? time()) > 90) {
                return response()->json(['status' => 'error', 'error' => 'Proses download tidak bisa dimulai di server.', 'detail' => 'Worker tidak menyala. Pastikan php.exe Laragon ditemukan (isi PHP_CLI_PATH di .env).']);
            }
        }

        return response()->json(array_intersect_key($job, array_flip(['status', 'progress', 'stage', 'error', 'detail', 'name'])));
    }

    public function file(string $id)
    {
        abort_unless(Str::isUuid($id), 404);
        $job = Ytdlp::readJob($id);
        abort_unless($job && $job['status'] === 'done' && file_exists($job['file']), 404);
        // File dihapus otomatis oleh worker setelah 30 menit (supaya bisa diunduh ulang)
        return response()->download($job['file'], $job['name']);
    }

    // Resolusi yang tersedia untuk sebuah link (dari hasil baca di belakang layar)
    public function formats(Request $request)
    {
        $url = $this->validUrl($request);
        $h = Ytdlp::heights($url);

        return response()->json(['ready' => $h !== null, 'heights' => $h ?? []]);
    }
}
