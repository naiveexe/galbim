<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

// Cadangan kalau yt-dlp gagal (Threads, sebagian Instagram/Facebook/X):
// cari alamat video langsung dari halaman publik atau API embed resminya.
class Fallback
{
    private const UAS = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
        'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1',
    ];

    public static function path(string $url): string
    {
        return storage_path('app'.DIRECTORY_SEPARATOR.'info'.DIRECTORY_SEPARATOR.sha1($url).'.direct.json');
    }

    public static function cached(string $url): ?array
    {
        $f = self::path($url);
        if (! file_exists($f) || time() - filemtime($f) > 1800) {
            return null;
        }

        return json_decode((string) file_get_contents($f), true) ?: null;
    }

    public static function resolve(string $url): ?array
    {
        if ($c = self::cached($url)) {
            return $c;
        }
        $r = null;
        try {
            if (preg_match('~^https?://(?:www\.|mobile\.)?(?:x|twitter)\.com/[^/]+/status(?:es)?/(\d+)~i', $url, $m)) {
                $r = self::twitter($m[1]);
            }
            if (! $r && preg_match('~^https?://(?:www\.)?instagram\.com/(?:[^/]+/)?(?:p|reel|reels|tv)/([A-Za-z0-9_-]+)~i', $url, $m)) {
                $r = self::scrape('https://www.instagram.com/p/'.$m[1].'/embed/captioned/') ?? self::scrape($url);
            }
            if (! $r && preg_match('~^https?://(?:www\.)?threads\.(?:net|com)/~i', $url)) {
                $r = self::scrape($url) ?? self::scrape(preg_replace('~threads\.net~i', 'threads.com', $url));
            }
            $r ??= self::scrape($url);
        } catch (\Throwable $e) {
            $r = null;
        }
        if ($r && ! empty($r['video']) && Net::isPublicUrl($r['video'])) {
            File::ensureDirectoryExists(dirname(self::path($url)));
            file_put_contents(self::path($url), json_encode($r));

            return $r;
        }

        return null;
    }

    // Judul + thumbnail saja (untuk tampilan cepat), tanpa harus menemukan videonya
    public static function meta(string $url): ?array
    {
        if (! Net::isPublicUrl($url)) {
            return null;
        }
        try {
            $res = Http::timeout(6)->withOptions(Net::safeHttpOptions())
                ->withHeaders(['User-Agent' => self::UAS[1], 'Accept-Language' => 'en-US,en;q=0.8'])->get($url);
            if (! $res->ok()) {
                return null;
            }
            $html = $res->body();
            $title = self::firstMatch($html, ['~<meta[^>]+property=["\']og:title["\'][^>]+content=["\']([^"\']+)~i', '~<meta[^>]+property=["\']og:description["\'][^>]+content=["\']([^"\']+)~i']);
            if (! $title) {
                return null;
            }

            return ['title' => mb_substr($title, 0, 120), 'thumbnail' => self::firstMatch($html, ['~<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)~i'])];
        } catch (\Throwable $e) {
            return null;
        }
    }

    // X / Twitter: API embed publik (dipakai widget tweet resmi)
    private static function twitter(string $id): ?array
    {
        $token = self::tweetToken($id);
        $res = Http::timeout(6)->connectTimeout(4)->withOptions(Net::safeHttpOptions())->withHeaders(['User-Agent' => self::UAS[0]])
            ->get('https://cdn.syndication.twimg.com/tweet-result', ['id' => $id, 'token' => $token, 'lang' => 'en']);
        if (! $res->ok()) {
            return null;
        }
        $j = $res->json();
        $media = $j['mediaDetails'] ?? ($j['quoted_tweet']['mediaDetails'] ?? []);
        foreach ($media as $md) {
            $vars = collect($md['video_info']['variants'] ?? [])->where('content_type', 'video/mp4')->sortByDesc('bitrate');
            if ($v = $vars->first()) {
                return [
                    'video' => $v['url'],
                    'title' => mb_substr(trim(preg_replace('~https://t\.co/\S+~', '', $j['text'] ?? '')) ?: 'X video', 0, 120),
                    'thumbnail' => $md['media_url_https'] ?? null,
                    'uploader' => $j['user']['name'] ?? null,
                    'source' => 'X',
                ];
            }
        }

        return null;
    }

    // Sama persis dengan rumus widget resmi: ((id / 1e15) * PI).toString(36) tanpa nol dan titik
    private static function tweetToken(string $id): string
    {
        $next = fn (float $x) => unpack('d', pack('q', unpack('q', pack('d', $x))[1] + 1))[1];
        $n = ((float) $id / 1e15) * M_PI;
        $int = floor($n);
        $frac = $n - $int;
        $delta = max(0.5 * ($next($n) - $n), $next(0.0));
        $digits = [];
        if ($frac >= $delta) {
            do {
                $frac *= 36;
                $delta *= 36;
                $d = (int) floor($frac);
                $digits[] = $d;
                $frac -= $d;
                if (($frac > 0.5 || ($frac == 0.5 && ($d & 1))) && $frac + $delta > 1) {
                    while (true) {
                        $last = array_pop($digits);
                        if ($last === null) {
                            $int += 1;
                            break;
                        }
                        if ($last + 1 < 36) {
                            $digits[] = $last + 1;
                            break;
                        }
                    }
                    break;
                }
            } while ($frac >= $delta);
        }
        $s = base_convert((string) (int) $int, 10, 36).'.'.implode('', array_map(fn ($d) => base_convert((string) $d, 10, 36), $digits));

        return preg_replace('/(0+|\.)/', '', $s);
    }

    // Baca halaman publik: og:video, video_versions (Threads/IG), playable_url (Facebook)
    private static function scrape(string $url): ?array
    {
        if (! Net::isPublicUrl($url)) {
            return null;
        }
        foreach (self::UAS as $ua) {
            $res = Http::timeout(6)->connectTimeout(4)->withOptions(Net::safeHttpOptions())
                ->withHeaders(['User-Agent' => $ua, 'Accept-Language' => 'en-US,en;q=0.8', 'Accept' => 'text/html,application/xhtml+xml'])
                ->get($url);
            if (! $res->ok()) {
                continue;
            }
            $html = $res->body();
            $video = self::firstMatch($html, [
                '~"video_versions"\s*:\s*\[\s*\{[^\]]*?"url"\s*:\s*"([^"]+)"~',
                '~"browser_native_hd_url"\s*:\s*"([^"]+)"~',
                '~"playable_url_quality_hd"\s*:\s*"([^"]+)"~',
                '~"browser_native_sd_url"\s*:\s*"([^"]+)"~',
                '~"playable_url"\s*:\s*"([^"]+)"~',
                '~"video_url"\s*:\s*"([^"]+)"~',
                '~<meta[^>]+property=["\']og:video(?::secure_url|:url)?["\'][^>]+content=["\']([^"\']+)~i',
                '~<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:video(?::secure_url|:url)?["\']~i',
                '~<meta[^>]+name=["\']twitter:player:stream["\'][^>]+content=["\']([^"\']+)~i',
            ]);
            if (! $video || ! str_starts_with($video, 'http')) {
                continue;
            }
            $title = self::firstMatch($html, [
                '~<meta[^>]+property=["\']og:title["\'][^>]+content=["\']([^"\']+)~i',
                '~<meta[^>]+property=["\']og:description["\'][^>]+content=["\']([^"\']+)~i',
                '~<title>([^<]+)</title>~i',
            ]);
            $thumb = self::firstMatch($html, ['~<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)~i', '~"display_url"\s*:\s*"([^"]+)"~']);
            $host = strtolower(parse_url($url, PHP_URL_HOST) ?? '');

            return [
                'video' => $video,
                'title' => mb_substr($title ?: 'Video', 0, 120),
                'thumbnail' => $thumb,
                'uploader' => null,
                'source' => match (true) {
                    str_contains($host, 'threads') => 'Threads',
                    str_contains($host, 'instagram') => 'Instagram',
                    str_contains($host, 'facebook') || str_contains($host, 'fb.watch') => 'Facebook',
                    default => 'Link',
                },
            ];
        }

        return null;
    }

    private static function firstMatch(string $html, array $patterns): ?string
    {
        foreach ($patterns as $p) {
            if (preg_match($p, $html, $m)) {
                $v = $m[1];
                $dec = json_decode('"'.$v.'"');
                $v = is_string($dec) ? $dec : str_replace(['\\/', '\\u0026'], ['/', '&'], $v);

                return html_entity_decode($v, ENT_QUOTES | ENT_HTML5);
            }
        }

        return null;
    }
}
