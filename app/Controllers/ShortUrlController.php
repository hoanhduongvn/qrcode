<?php

namespace App\Controllers;

use App\Libraries\ShortUrlCache;
use App\Libraries\UrlValidator;
use App\Models\ShortUrlDetailModel;
use App\Models\ShortUrlModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;
use Config\Services;

class ShortUrlController extends BaseController
{
    public function redirectLink($code = null)
    {
        if (!is_string($code) || trim($code) === '') {
            return redirect()->to(base_url());
        }

        // Loại bỏ sớm các request tệp tĩnh từ trình duyệt/iOS (favicon.ico, apple-touch-icon.png...)
        // hoặc chuỗi sai định dạng shortcode trước khi truy vấn DB và KHÔNG tính vào bộ đếm chặn IP (tránh khóa nhầm Wi-Fi hội nghị)
        if (
            strlen($code) > ShortUrlModel::MAX_CUSTOM_LENGTH
            || !preg_match('/^[a-zA-Z0-9_-]+$/', $code)
        ) {
            throw PageNotFoundException::forPageNotFound('Đường dẫn rút gọn không tồn tại hoặc đã hết hạn.');
        }

        // Chặn IP đang bị khóa tạm thời do dò quét mã shortlink không tồn tại
        $ipHash   = md5((string) $this->request->getIPAddress());
        $blockKey = 'short_scan_block_' . $ipHash;
        if (cache($blockKey)) {
            return $this->response->setStatusCode(429)
                ->setBody('Quá nhiều yêu cầu không hợp lệ. Vui lòng thử lại sau ít phút.');
        }

        // Ưu tiên đọc từ cache (giảm 2 câu SELECT + vòng lọc URL khi nhiều người quét cùng mã)
        $resolved = $this->resolveShortUrl($code);

        if ($resolved === null) {
            // Chỉ tính giới hạn cho các lượt truy cập sai mã (404) để không ảnh hưởng Wi-Fi hội nghị quét mã thật
            $throttler = Services::throttler();
            if ($throttler->check('short_miss_' . $ipHash, 20, 60) === false) {
                cache()->save($blockKey, 1, 60);
                return $this->response->setStatusCode(429)
                    ->setBody('Quá nhiều yêu cầu không hợp lệ. Vui lòng thử lại sau ít phút.');
            }

            throw PageNotFoundException::forPageNotFound('Đường dẫn rút gọn không tồn tại hoặc đã hết hạn.');
        }

        $shortUrlId = $resolved['id'];
        $shortCode  = $resolved['short_code'];
        $safeUrls   = $resolved['urls'];

        // Nếu chỉ có 1 URL -> gộp 2 lệnh UPDATE thành 1 truy vấn duy nhất và trì hoãn sau khi gửi phản hồi 302
        if (count($safeUrls) === 1) {
            $detailId = (int) $safeUrls[0]['id'];
            $this->scheduleClickUpdate($shortUrlId, $detailId);

            return redirect()->to($safeUrls[0]['original_url'])
                ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        // Nếu có từ 2 URL trở lên -> đếm tổng lượt quét sau khi trả HTML trang trung gian
        $this->scheduleClickUpdate($shortUrlId, null);

        $trackedUrls = [];
        foreach ($safeUrls as $item) {
            $item['tracked_url'] = base_url('go/' . rawurlencode($shortCode) . '/' . (int) $item['id']);
            $trackedUrls[]       = $item;
        }

        $data = [
            'urls'        => $trackedUrls,
            'defaultLink' => $trackedUrls[0]['tracked_url'],
        ];

        return view('redirect_landing', $data);
    }

    /**
     * Chuyển hướng an toàn tới một link con từ trang trung gian và ghi nhận lượt click chi tiết.
     */
    public function redirectDetail($code = null, $detailId = null)
    {
        if (
            !is_string($code)
            || $code === ''
            || strlen($code) > ShortUrlModel::MAX_CUSTOM_LENGTH
            || !preg_match('/^[a-zA-Z0-9_-]+$/', $code)
            || !ctype_digit((string) $detailId)
        ) {
            throw PageNotFoundException::forPageNotFound('Đường dẫn tài liệu không hợp lệ.');
        }

        $targetDetailId = (int) $detailId;
        $resolved       = $this->resolveShortUrl($code);

        if ($resolved === null) {
            throw PageNotFoundException::forPageNotFound('Đường dẫn rút gọn không tồn tại hoặc đã hết hạn.');
        }

        $matchedDetail = null;
        foreach ($resolved['urls'] as $item) {
            if ((int) $item['id'] === $targetDetailId) {
                $matchedDetail = $item;
                break;
            }
        }

        if ($matchedDetail === null) {
            throw PageNotFoundException::forPageNotFound('Tài liệu không tồn tại hoặc đường dẫn không hợp lệ.');
        }

        $this->scheduleClickUpdate(null, (int) $matchedDetail['id']);

        return redirect()->to($matchedDetail['original_url'])
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * Tra cứu short_code cùng danh sách URL an toàn (ưu tiên cache, fallback CSDL và tự làm ấm cache).
     *
     * @return array{id: int, short_code: string, urls: list<array{id: int, link_name: string, original_url: string}>}|null
     */
    private function resolveShortUrl(string $code): ?array
    {
        $cached = ShortUrlCache::getByCode($code);
        if ($cached !== null) {
            return $cached;
        }

        $shortModel = new ShortUrlModel();
        $urlData    = $shortModel->select('id, short_code')
            ->where('short_code', $code)
            ->first();

        if (!$urlData) {
            return null;
        }

        $detailModel = new ShortUrlDetailModel();
        $urls        = $detailModel->select('id, link_name, original_url')
            ->where('short_url_id', (int) $urlData['id'])
            ->orderBy('id', 'ASC')
            ->findAll();

        if (empty($urls)) {
            throw PageNotFoundException::forPageNotFound('Không tìm thấy tài liệu liên kết.');
        }

        // Lọc chỉ giữ lại các URL an toàn (http/https công khai hợp lệ) trước khi lưu cache & chuyển hướng
        $safeUrls = array_values(array_filter(
            $urls,
            static fn (array $item): bool => UrlValidator::isSafeExternalUrl((string) ($item['original_url'] ?? ''))
        ));

        if (empty($safeUrls)) {
            throw PageNotFoundException::forPageNotFound('Đường dẫn liên kết không hợp lệ hoặc đã bị vô hiệu hóa.');
        }

        return ShortUrlCache::put((int) $urlData['id'], (string) $urlData['short_code'], $safeUrls);
    }

    /**
     * Ghi nhận lượt click tối ưu:
     * - Gộp cập nhật short_urls + short_url_details thành 1 truy vấn SQL duy nhất khi chuyển hướng trực tiếp.
     * - Trên PHP-FPM, dùng fastcgi_finish_request() để trả phản hồi HTTP ngay lập tức rồi mới cập nhật CSDL.
     */
    private function scheduleClickUpdate(?int $shortUrlId, ?int $detailId): void
    {
        $updater = static function () use ($shortUrlId, $detailId): void {
            try {
                if (function_exists('fastcgi_finish_request')) {
                    ignore_user_abort(true);
                    fastcgi_finish_request();
                }

                $db = Database::connect();

                if ($shortUrlId !== null && $detailId !== null) {
                    $db->query(
                        'UPDATE short_urls s
                         INNER JOIN short_url_details d ON d.short_url_id = s.id
                         SET s.total_clicks = s.total_clicks + 1, d.clicks = d.clicks + 1
                         WHERE s.id = ? AND d.id = ?',
                        [$shortUrlId, $detailId]
                    );
                } elseif ($shortUrlId !== null) {
                    $db->query(
                        'UPDATE short_urls SET total_clicks = total_clicks + 1 WHERE id = ?',
                        [$shortUrlId]
                    );
                } elseif ($detailId !== null) {
                    $db->query(
                        'UPDATE short_url_details SET clicks = clicks + 1 WHERE id = ?',
                        [$detailId]
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'Click counter update failed: ' . $e->getMessage());
            }
        };

        if (is_cli()) {
            $updater();
            return;
        }

        register_shutdown_function($updater);
    }
}
