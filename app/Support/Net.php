<?php

namespace App\Support;

// Pengaman SSRF: link dari pengunjung tidak boleh mengarah ke jaringan internal server
// (localhost, 192.168.x.x, 10.x, docker, metadata cloud, dll).
class Net
{
    public static function isPublicIp(string $ip): bool
    {
        return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }

    public static function isPublicUrl(string $url): bool
    {
        $p = parse_url($url);
        if (! $p || ! in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || empty($p['host'])) {
            return false;
        }
        if (isset($p['user']) || isset($p['pass'])) {
            return false;
        }
        if (isset($p['port']) && ! in_array((int) $p['port'], [80, 443, 8080, 8443], true)) {
            return false;
        }
        $host = trim(strtolower($p['host']), '[]');
        if (in_array($host, ['localhost', 'localhost.localdomain'], true) || str_ends_with($host, '.local') || str_ends_with($host, '.test') || str_ends_with($host, '.internal')) {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return self::isPublicIp($host);
        }
        if (! str_contains($host, '.')) {
            return false;
        }
        $ips = @gethostbynamel($host) ?: [];
        $v6 = @dns_get_record($host, DNS_AAAA) ?: [];
        foreach ($v6 as $r) {
            if (! empty($r['ipv6'])) {
                $ips[] = $r['ipv6'];
            }
        }
        if (! $ips) {
            return false;
        }
        foreach ($ips as $ip) {
            if (! self::isPublicIp($ip)) {
                return false;
            }
        }

        return true;
    }

    // Opsi Guzzle: setiap redirect juga dicek supaya tidak dibelokkan ke alamat internal
    public static function safeHttpOptions(): array
    {
        return ['allow_redirects' => [
            'max' => 5,
            'protocols' => ['http', 'https'],
            'on_redirect' => function ($req, $res, $uri) {
                if (! self::isPublicUrl((string) $uri)) {
                    throw new \RuntimeException('Redirect to a disallowed address.');
                }
            },
        ]];
    }
}
