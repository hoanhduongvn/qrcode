<?php

namespace App\Libraries;

class UrlValidator
{
    public const MAX_URL_LENGTH  = 2048;
    public const MAX_NAME_LENGTH = 100;
    public const MAX_JSON_BYTES  = 65536;

    /**
     * Kiểm tra một URL có hợp lệ và an toàn để lưu/chuyển hướng hay không.
     * Chỉ chấp nhận http:// hoặc https:// tới tên miền/IP công khai hợp lệ,
     * chặn hoàn toàn javascript:, data:, file:, localhost, IP nội bộ và vòng lặp tự trỏ.
     */
    public static function isSafeExternalUrl(string $url): bool
    {
        $url = trim($url);

        if ($url === '' || strlen($url) > self::MAX_URL_LENGTH) {
            return false;
        }

        // Chặn ký tự điều khiển, xuống dòng, null byte
        if (preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return false;
        }

        $parts = @parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        // Chặn userinfo dạng http://user:pass@host (thường bị lợi dụng cho phishing URL)
        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $host = strtolower(trim($parts['host'], '[]'));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }

        // Chặn vòng lặp chuyển hướng tự trỏ về chính tên miền hệ thống
        $selfHost = strtolower((string) parse_url(base_url(), PHP_URL_HOST));
        if ($selfHost !== '' && $host === $selfHost) {
            return false;
        }

        // Nếu host là địa chỉ IP -> chặn dải IP private/reserved (chống SSRF / truy cập mạng nội bộ)
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }
        } else {
            // Host là tên miền: bắt buộc có ít nhất 1 dấu chấm và đúng ký tự hostname hợp lệ
            if (!str_contains($host, '.') || !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/i', $host)) {
                return false;
            }
        }

        // Hỗ trợ đường dẫn có ký tự tiếng Việt / Unicode khi kiểm tra với FILTER_VALIDATE_URL
        $encodedForFilter = preg_replace_callback('/[^\x21-\x7E]/', static fn ($m) => rawurlencode($m[0]), $url);
        if (filter_var($encodedForFilter, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        return true;
    }

    /**
     * Giải mã, kiểm duyệt và chuẩn hóa danh sách liên kết JSON từ form QR.
     *
     * @return array{valid: bool, links: list<array{name: string, url: string}>, error: ?string}
     */
    public static function validateAndNormalizeLinks(?string $linksJson, int $maxLinks = 5): array
    {
        if (!is_string($linksJson) || trim($linksJson) === '') {
            return ['valid' => false, 'links' => [], 'error' => 'Vui lòng nhập ít nhất một đường dẫn URL hợp lệ!'];
        }

        if (strlen($linksJson) > self::MAX_JSON_BYTES) {
            return ['valid' => false, 'links' => [], 'error' => 'Dữ liệu danh sách liên kết vượt quá dung lượng cho phép!'];
        }

        $decoded = json_decode($linksJson, true);
        if (!is_array($decoded)) {
            return ['valid' => false, 'links' => [], 'error' => 'Định dạng danh sách liên kết không hợp lệ!'];
        }

        $validLinks = [];
        foreach ($decoded as $index => $item) {
            if (!is_array($item)) {
                return ['valid' => false, 'links' => [], 'error' => 'Cấu trúc liên kết không hợp lệ!'];
            }

            $rawUrl  = $item['url'] ?? '';
            $rawName = $item['name'] ?? '';

            if (!is_string($rawUrl) || !is_string($rawName)) {
                return ['valid' => false, 'links' => [], 'error' => 'Kiểu dữ liệu URL hoặc tên tài liệu không hợp lệ!'];
            }

            $url = trim($rawUrl);
            if ($url === '') {
                continue;
            }

            if (!self::isSafeExternalUrl($url)) {
                return [
                    'valid' => false,
                    'links' => [],
                    'error' => 'URL thứ ' . (count($validLinks) + 1) . ' không hợp lệ hoặc không an toàn! Chỉ chấp nhận đường dẫn http:// hoặc https:// công khai.',
                ];
            }

            $cleanName = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $rawName) ?? '');
            if ($cleanName === '') {
                $cleanName = 'Tài liệu ' . (count($validLinks) + 1);
            }
            if (mb_strlen($cleanName) > self::MAX_NAME_LENGTH) {
                $cleanName = mb_substr($cleanName, 0, self::MAX_NAME_LENGTH);
            }

            $validLinks[] = [
                'name' => $cleanName,
                'url'  => $url,
            ];

            if (count($validLinks) > $maxLinks) {
                return ['valid' => false, 'links' => [], 'error' => "Chỉ được phép gắn tối đa {$maxLinks} đường dẫn tài liệu!"];
            }
        }

        if (empty($validLinks)) {
            return ['valid' => false, 'links' => [], 'error' => 'Vui lòng nhập ít nhất một đường dẫn URL hợp lệ!'];
        }

        return ['valid' => true, 'links' => $validLinks, 'error' => null];
    }
}
