<?php

declare(strict_types=1);

namespace App;

final class ReturnVisitorCapture
{
    public static function recordForOrder(int $orderId, string $phase = 'checkout'): void
    {
        if ($orderId <= 0) {
            return;
        }

        $phase = $phase === 'return' ? 'return' : 'checkout';

        $snapshot = self::buildSnapshot();
        $snapshot['phase'] = $phase;
        $countryCode = null;
        $geo = $snapshot['geo'] ?? null;
        if (is_array($geo) && !empty($geo['countryCode'])) {
            $countryCode = strtoupper(substr((string)$geo['countryCode'], 0, 2));
        }

        $manager = new OrderManager();
        $manager->recordReturnVisitor($orderId, [
            'ip'           => (string)($snapshot['ip'] ?? ''),
            'country_code' => $countryCode,
            'meta'         => $snapshot,
            'phase'        => $phase,
        ]);
    }

    /**
     * Checkout visit is preferred (captured when customer opens payment redirect).
     *
     * @return array<string, mixed>|null
     */
    public static function primaryVisitFromOrder(array $order): ?array
    {
        $meta = self::decodeOrderMeta($order);
        if ($meta === null) {
            return null;
        }

        $visits = $meta['visits'] ?? null;
        if (is_array($visits)) {
            if (!empty($visits['checkout']) && is_array($visits['checkout'])) {
                return $visits['checkout'];
            }
            if (!empty($visits['return']) && is_array($visits['return'])) {
                return $visits['return'];
            }
        }

        if (!empty($meta['ip'])) {
            return $meta;
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public static function buildSnapshot(): array
    {
        $ip = get_client_ip();
        $ua = trim((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
        $parsed = self::parseUserAgent($ua);

        $snapshot = [
            'ip'               => $ip,
            'user_agent'       => $ua,
            'accept_language'  => trim((string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')),
            'referer'          => trim((string)($_SERVER['HTTP_REFERER'] ?? '')),
            'request_method'   => trim((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            'request_uri'      => trim((string)($_SERVER['REQUEST_URI'] ?? '')),
            'sec_ch_ua'        => trim((string)($_SERVER['HTTP_SEC_CH_UA'] ?? '')),
            'sec_ch_ua_mobile' => trim((string)($_SERVER['HTTP_SEC_CH_UA_MOBILE'] ?? '')),
            'sec_ch_ua_platform' => trim((string)($_SERVER['HTTP_SEC_CH_UA_PLATFORM'] ?? '')),
            'browser'          => $parsed['browser'],
            'browser_version'  => $parsed['browser_version'],
            'os'               => $parsed['os'],
            'device_type'      => $parsed['device_type'],
            'is_mobile'        => $parsed['is_mobile'],
            'captured_at'      => gmdate('Y-m-d H:i:s'),
            'geo'              => self::lookupGeo($ip),
        ];

        return $snapshot;
    }

    public static function countryFlag(?string $countryCode): string
    {
        $code = strtoupper(trim((string)$countryCode));
        if ($code === '' || strlen($code) !== 2 || !ctype_alpha($code)) {
            return '🌐';
        }
        $a = 0x1F1E6 + (ord($code[0]) - 65);
        $b = 0x1F1E6 + (ord($code[1]) - 65);

        return mb_chr($a, 'UTF-8') . mb_chr($b, 'UTF-8');
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function decodeOrderMeta(array $order): ?array
    {
        $raw = $order['return_visitor_meta'] ?? null;
        if ($raw === null || $raw === '') {
            return null;
        }
        if (is_array($raw)) {
            return $raw;
        }
        $decoded = json_decode((string)$raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @return array{browser: string, browser_version: string, os: string, device_type: string, is_mobile: bool}
     */
    private static function parseUserAgent(string $ua): array
    {
        $browser = 'Unknown';
        $version = '';
        $os = 'Unknown';
        $isMobile = (bool)preg_match('/Mobile|Android|iPhone|iPad|iPod|webOS|BlackBerry|IEMobile|Opera Mini/i', $ua);

        if (preg_match('/Edg\/([0-9.]+)/', $ua, $m)) {
            $browser = 'Edge';
            $version = $m[1];
        } elseif (preg_match('/Chrome\/([0-9.]+)/', $ua, $m) && !str_contains($ua, 'Edg/')) {
            $browser = 'Chrome';
            $version = $m[1];
        } elseif (preg_match('/Firefox\/([0-9.]+)/', $ua, $m)) {
            $browser = 'Firefox';
            $version = $m[1];
        } elseif (preg_match('/Version\/([0-9.]+).*Safari/', $ua, $m)) {
            $browser = 'Safari';
            $version = $m[1];
        } elseif (preg_match('/Safari\/([0-9.]+)/', $ua, $m)) {
            $browser = 'Safari';
            $version = $m[1];
        }

        if (preg_match('/Windows NT ([0-9.]+)/', $ua, $m)) {
            $os = 'Windows ' . $m[1];
        } elseif (preg_match('/Android ([0-9.]+)/', $ua, $m)) {
            $os = 'Android ' . $m[1];
        } elseif (preg_match('/iPhone OS ([0-9_]+)/', $ua, $m)) {
            $os = 'iOS ' . str_replace('_', '.', $m[1]);
        } elseif (preg_match('/iPad.*OS ([0-9_]+)/', $ua, $m)) {
            $os = 'iPadOS ' . str_replace('_', '.', $m[1]);
        } elseif (str_contains($ua, 'Mac OS X')) {
            $os = 'macOS';
        } elseif (str_contains($ua, 'Linux')) {
            $os = 'Linux';
        }

        $device = $isMobile ? 'mobile' : 'desktop';
        if (str_contains($ua, 'iPad') || str_contains($ua, 'Tablet')) {
            $device = 'tablet';
        }

        return [
            'browser'          => $browser,
            'browser_version'  => $version,
            'os'               => $os,
            'device_type'      => $device,
            'is_mobile'        => $isMobile,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function lookupGeo(string $ip): ?array
    {
        if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        $url = 'http://ip-api.com/json/' . rawurlencode($ip)
            . '?fields=status,message,country,countryCode,regionName,city,isp,org,proxy,hosting,timezone';

        $ctx = stream_context_create([
            'http' => [
                'timeout' => 2,
                'user_agent' => 'PrideBazarGateway/1.0',
            ],
        ]);

        $raw = @file_get_contents($url, false, $ctx);
        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $data = json_decode($raw, true);
        if (!is_array($data) || ($data['status'] ?? '') !== 'success') {
            return null;
        }

        return [
            'country'     => (string)($data['country'] ?? ''),
            'countryCode' => (string)($data['countryCode'] ?? ''),
            'region'      => (string)($data['regionName'] ?? ''),
            'city'        => (string)($data['city'] ?? ''),
            'isp'         => (string)($data['isp'] ?? ''),
            'org'         => (string)($data['org'] ?? ''),
            'proxy'       => (bool)($data['proxy'] ?? false),
            'hosting'     => (bool)($data['hosting'] ?? false),
            'timezone'    => (string)($data['timezone'] ?? ''),
        ];
    }
}