<?php

namespace App\Models;

use CodeIgniter\Model;

class ShortUrlModel extends Model
{
    protected $table            = 'short_urls';
    protected $primaryKey       = 'id';
    protected $allowedFields    = ['user_id', 'short_code', 'total_clicks', 'created_at'];
    protected $useTimestamps    = false;
    protected $useAutoIncrement = true;

    public const MIN_CUSTOM_LENGTH = 4;
    public const MAX_CUSTOM_LENGTH = 64;

    private const CODE_ALPHABET = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const RESERVED_CODES = [
        'auth', 'qrcode', 'qrcodes', 'admin', 'administrator', 'go', 'css', 'js', 'img', 'images',
        'assets', 'public', 'app', 'system', 'vendor', 'writable', 'key', 'keys', 'index', 'index.php',
        'robots', 'robots.txt', 'favicon', 'favicon.ico', 'favicon.png', 'sitemap', 'sitemap.xml',
        'login', 'logout', 'register', 'signup', 'signin', 'oauth', 'google', 'google-callback',
        'sso', 'profile', 'account', 'user', 'users', 'api', 'dashboard', 'settings', 'config',
        'phpmyadmin', 'wp-admin', 'wp-login', 'cpanel', 'webmail', 'help', 'support', 'error', '404', '500',
    ];

    /**
     * Sinh mã rút gọn ngẫu nhiên mật mã học (mặc định 6 ký tự), không thể đoán tuần tự theo ID
     * và tận dụng trực tiếp UNIQUE INDEX để kiểm tra trùng lặp.
     */
    public function generateUniqueShortCode(int $length = 6): string
    {
        $alphabet   = self::CODE_ALPHABET;
        $maxIndex   = strlen($alphabet) - 1;
        $maxRetries = 15;

        for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= $alphabet[random_int(0, $maxIndex)];
            }

            if (in_array(strtolower($code), self::RESERVED_CODES, true)) {
                continue;
            }

            // Truy vấn trực tiếp cột short_code để tận dụng UNIQUE INDEX (tương thích cả collation ci và ascii_bin)
            $exists = $this->select('id')->where('short_code', $code)->first();
            if (!$exists) {
                return $code;
            }
        }

        return bin2hex(random_bytes(6));
    }

    /**
     * Kiểm duyệt mã rút gọn tùy chỉnh (4-64 ký tự, chỉ a-z, A-Z, 0-9, -, _; chặn từ khóa hệ thống và trùng DB).
     *
     * @return array{valid: bool, code: string, error: ?string}
     */
    public function validateCustomShortCode(string $rawCode, ?int $excludeShortUrlId = null): array
    {
        $code = trim($rawCode);
        $len  = strlen($code);

        if ($len < self::MIN_CUSTOM_LENGTH || $len > self::MAX_CUSTOM_LENGTH) {
            return [
                'valid' => false,
                'code'  => $code,
                'error' => 'Mã rút gọn phải có độ dài từ ' . self::MIN_CUSTOM_LENGTH . ' đến ' . self::MAX_CUSTOM_LENGTH . ' ký tự.',
            ];
        }

        if (!preg_match('/^[a-zA-Z0-9](?:[a-zA-Z0-9_-]{2,62})[a-zA-Z0-9]$/', $code)) {
            return [
                'valid' => false,
                'code'  => $code,
                'error' => 'Mã rút gọn chỉ được chứa chữ cái không dấu (a-z, A-Z), số (0-9), dấu gạch ngang (-) hoặc gạch dưới (_), và phải bắt đầu/kết thúc bằng chữ hoặc số.',
            ];
        }

        if (in_array(strtolower($code), self::RESERVED_CODES, true)) {
            return [
                'valid' => false,
                'code'  => $code,
                'error' => 'Mã rút gọn này trùng với từ khóa dành riêng của hệ thống. Vui lòng chọn mã khác.',
            ];
        }

        $builder = $this->select('id')->where('short_code', $code);
        if ($excludeShortUrlId !== null && $excludeShortUrlId > 0) {
            $builder->where('id !=', $excludeShortUrlId);
        }

        if ($builder->first()) {
            return [
                'valid' => false,
                'code'  => $code,
                'error' => 'Mã rút gọn này đã có người sử dụng. Vui lòng chọn một mã khác.',
            ];
        }

        return [
            'valid' => true,
            'code'  => $code,
            'error' => null,
        ];
    }
}
