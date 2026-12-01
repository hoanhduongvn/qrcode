<?php

namespace App\Controllers;

use App\Libraries\UrlValidator;
use App\Models\ShortUrlDetailModel;
use App\Models\ShortUrlModel;
use CodeIgniter\Exceptions\PageNotFoundException;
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

        $shortModel = new ShortUrlModel();
        $urlData    = $shortModel->where('short_code', $code)->first();

        if (!$urlData) {
            // Chỉ tính giới hạn cho các lượt truy cập sai mã (404) để không ảnh hưởng Wi-Fi hội nghị quét mã thật
            $throttler = Services::throttler();
            if ($throttler->check('short_miss_' . $ipHash, 20, 60) === false) {
                cache()->save($blockKey, 1, 60);
                return $this->response->setStatusCode(429)
                    ->setBody('Quá nhiều yêu cầu không hợp lệ. Vui lòng thử lại sau ít phút.');
            }

            throw PageNotFoundException::forPageNotFound('Đường dẫn rút gọn không tồn tại hoặc đã hết hạn.');
        }

        $detailModel = new ShortUrlDetailModel();
        $urls        = $detailModel->where('short_url_id', $urlData['id'])
            ->orderBy('id', 'ASC')
            ->findAll();

        if (empty($urls)) {
            throw PageNotFoundException::forPageNotFound('Không tìm thấy tài liệu liên kết.');
        }

        // Lọc chỉ giữ lại các URL an toàn (http/https hợp lệ) trước khi chuyển hướng hoặc hiển thị
        $safeUrls = array_values(array_filter(
            $urls,
            static fn (array $item): bool => UrlValidator::isSafeExternalUrl((string) ($item['original_url'] ?? ''))
        ));

        if (empty($safeUrls)) {
            throw PageNotFoundException::forPageNotFound('Đường dẫn liên kết không hợp lệ hoặc đã bị vô hiệu hóa.');
        }

        // Tăng tổng lượt click toàn cục trực tiếp qua Query Builder
        $shortModel->builder()
            ->where('id', $urlData['id'])
            ->set('total_clicks', 'total_clicks + 1', false)
            ->update();

        // Nếu chỉ có 1 URL -> Chuyển hướng ngay lập tức
        if (count($safeUrls) === 1) {
            $detailModel->builder()
                ->where('id', $safeUrls[0]['id'])
                ->set('clicks', 'clicks + 1', false)
                ->update();

            return redirect()->to($safeUrls[0]['original_url']);
        }

        // Nếu có từ 2 URL trở lên -> Dùng đường dẫn trung gian /go/{code}/{detailId} để đếm lượt click từng link và đảm bảo an toàn tuyệt đối
        $trackedUrls = [];
        foreach ($safeUrls as $item) {
            $item['tracked_url'] = base_url('go/' . rawurlencode($urlData['short_code']) . '/' . (int) $item['id']);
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

        $shortModel = new ShortUrlModel();
        $urlData    = $shortModel->where('short_code', $code)->first();

        if (!$urlData) {
            throw PageNotFoundException::forPageNotFound('Đường dẫn rút gọn không tồn tại hoặc đã hết hạn.');
        }

        $detailModel = new ShortUrlDetailModel();
        $detail      = $detailModel->where('id', (int) $detailId)
            ->where('short_url_id', (int) $urlData['id'])
            ->first();

        if (!$detail || !UrlValidator::isSafeExternalUrl((string) ($detail['original_url'] ?? ''))) {
            throw PageNotFoundException::forPageNotFound('Tài liệu không tồn tại hoặc đường dẫn không hợp lệ.');
        }

        $detailModel->builder()
            ->where('id', $detail['id'])
            ->set('clicks', 'clicks + 1', false)
            ->update();

        return redirect()->to($detail['original_url']);
    }
}
