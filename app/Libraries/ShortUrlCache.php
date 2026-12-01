<?php

namespace App\Libraries;

/**
 * Cache tra cứu short_code -> danh sách URL đích đã kiểm duyệt.
 * Dùng trừu tượng cache() của CodeIgniter nên chạy tốt với FileHandler hiện tại
 * và tự động hưởng lợi ngay nếu sau này chuyển sang Redis/APCu.
 */
class ShortUrlCache
{
    public const DEFAULT_TTL = 300; // 5 phút

    private const KEY_PREFIX = 'short_url_v1_';

    /**
     * Tạo khóa cache chuẩn hóa theo collation không phân biệt hoa/thường (utf8mb4_0900_ai_ci)
     * và chỉ chứa ký tự [a-z0-9_] an toàn với mọi cache handler.
     */
    private static function makeKey(string $code): string
    {
        return self::KEY_PREFIX . md5(strtolower(trim($code)));
    }

    /**
     * @return array{id: int, short_code: string, urls: list<array{id: int, link_name: string, original_url: string}>}|null
     */
    public static function getByCode(string $code): ?array
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        try {
            $cached = cache(self::makeKey($code));
            if (
                is_array($cached)
                && isset($cached['id'], $cached['short_code'], $cached['urls'])
                && is_array($cached['urls'])
                && !empty($cached['urls'])
            ) {
                return $cached;
            }
        } catch (\Throwable $e) {
            log_message('warning', 'ShortUrlCache read failed: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Lưu thông tin short_url cùng danh sách URL an toàn đã kiểm duyệt.
     *
     * @param list<array<string, mixed>> $safeUrls
     * @return array{id: int, short_code: string, urls: list<array{id: int, link_name: string, original_url: string}>}
     */
    public static function put(int $shortUrlId, string $shortCode, array $safeUrls, int $ttl = self::DEFAULT_TTL): array
    {
        $normalizedUrls = [];
        foreach ($safeUrls as $item) {
            $normalizedUrls[] = [
                'id'           => (int) ($item['id'] ?? 0),
                'link_name'    => (string) ($item['link_name'] ?? ''),
                'original_url' => (string) ($item['original_url'] ?? ''),
            ];
        }

        $payload = [
            'id'         => $shortUrlId,
            'short_code' => $shortCode,
            'urls'       => $normalizedUrls,
        ];

        if ($shortCode !== '' && !empty($normalizedUrls)) {
            try {
                cache()->save(self::makeKey($shortCode), $payload, $ttl);
            } catch (\Throwable $e) {
                log_message('warning', 'ShortUrlCache write failed: ' . $e->getMessage());
            }
        }

        return $payload;
    }

    public static function forget(?string $code): void
    {
        $code = trim((string) $code);
        if ($code === '') {
            return;
        }

        try {
            cache()->delete(self::makeKey($code));
        } catch (\Throwable $e) {
            log_message('warning', 'ShortUrlCache delete failed: ' . $e->getMessage());
        }
    }

    /**
     * @param iterable<string|null> $codes
     */
    public static function forgetMany(iterable $codes): void
    {
        foreach ($codes as $code) {
            self::forget($code);
        }
    }
}
