<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\QrCodeService;
use App\Libraries\ShortUrlCache;
use App\Libraries\UrlValidator;
use App\Models\QrCodeModel;
use App\Models\ShortUrlDetailModel;
use App\Models\ShortUrlModel;
use App\Models\UserModel;
use Config\Services;

class QrCodeController extends BaseController
{
    private function isSuperUser(): bool
    {
        return session()->get('isLoggedIn') && session()->get('user_role') === 'super_user';
    }

    public function index()
    {
        if (!$this->isSuperUser()) {
            return redirect()->to('/qrcode/list')->with('error', 'Bạn không có quyền truy cập trang quản trị này!');
        }

        $rawKeyword  = $this->request->getGet('keyword');
        $rawBeforeId = $this->request->getGet('before_id');

        $keyword  = is_string($rawKeyword) ? mb_substr(trim($rawKeyword), 0, 150) : '';
        $beforeId = (is_string($rawBeforeId) && ctype_digit($rawBeforeId)) ? (int) $rawBeforeId : null;

        $limit   = 20;
        $results = $this->searchQrCodes($keyword, $beforeId, $limit);

        $hasNext = false;
        $nextId  = null;

        if (count($results) > $limit) {
            $hasNext = true;
            array_pop($results);
            $nextId = end($results)['id'];
        }

        $data = [
            'historyList' => $results,
            'keyword'     => $keyword,
            'hasNext'     => $hasNext,
            'nextId'      => $nextId,
            'isAdminPage' => true,
        ];

        return view('admin/qrcode_list', $data);
    }

    /**
     * Tìm kiếm tối ưu theo index (FULLTEXT + UNIQUE short_code), tránh ghép OR LIKE làm mất index.
     * Chỉ dùng fallback LIKE khi từ khóa quá ngắn (< 3 ký tự) hoặc là chuỗi con giữa từ không khớp FULLTEXT.
     *
     * @return list<array<string, mixed>>
     */
    private function searchQrCodes(string $keyword, ?int $beforeId, int $limit): array
    {
        $fetchLimit = $limit + 1;

        if ($keyword === '') {
            $model   = new QrCodeModel();
            $builder = $model->select('qrcodes.*, qrcodes.user_name as name, short_urls.short_code, short_urls.total_clicks')
                ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left');

            if ($beforeId !== null && $beforeId > 0) {
                $builder->where('qrcodes.id <', $beforeId);
            }

            return $builder->orderBy('qrcodes.id', 'DESC')->findAll($fetchLimit);
        }

        // 1. Trích xuất ứng viên short_code (hỗ trợ cả trường hợp Admin dán nguyên URL rút gọn)
        $codeCandidate = $keyword;
        if (preg_match('#^https?://#i', $codeCandidate)) {
            $parsedPath    = trim((string) parse_url($codeCandidate, PHP_URL_PATH), '/');
            $codeCandidate = $parsedPath !== '' ? explode('/', $parsedPath)[0] : '';
        }

        $matchedShortIds = [];
        if ($codeCandidate !== '' && preg_match('/^[a-zA-Z0-9_-]{2,64}$/', $codeCandidate)) {
            $shortModel = new ShortUrlModel();
            $shortRows  = $shortModel->select('id')
                ->like('short_code', $codeCandidate, 'after') // Prefix match tận dụng UNIQUE INDEX short_code
                ->findAll(200);

            foreach ($shortRows as $sRow) {
                $matchedShortIds[] = (int) $sRow['id'];
            }
        }

        // 2. Tách từ cho InnoDB FULLTEXT (innodb_ft_min_token_size = 3) và các từ ngắn 1-2 ký tự
        $cleanTerms = preg_replace('/[+\-><()~*"@]+/', ' ', $keyword);
        $allWords   = array_values(array_filter(
            preg_split('/\s+/u', trim((string) $cleanTerms)) ?: [],
            static fn (string $w): bool => $w !== ''
        ));

        $ftWords    = [];
        $shortWords = [];
        foreach ($allWords as $w) {
            if (mb_strlen($w, 'UTF-8') >= 3) {
                $ftWords[] = $w;
            } else {
                $shortWords[] = $w;
            }
        }

        $mergedById = [];

        // Nhánh A: Tra cứu theo short_url_id đã khớp prefix index
        if (!empty($matchedShortIds)) {
            $modelA   = new QrCodeModel();
            $builderA = $modelA->select('qrcodes.*, qrcodes.user_name as name, short_urls.short_code, short_urls.total_clicks')
                ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
                ->whereIn('qrcodes.short_url_id', $matchedShortIds);

            if ($beforeId !== null && $beforeId > 0) {
                $builderA->where('qrcodes.id <', $beforeId);
            }

            foreach ($builderA->orderBy('qrcodes.id', 'DESC')->findAll($fetchLimit) as $row) {
                $mergedById[(int) $row['id']] = $row;
            }
        }

        // Nhánh B: Tra cứu bằng FULLTEXT INDEX (khớp tiền tố từng từ >= 3 ký tự, lọc AND thêm từ ngắn nếu có)
        if (!empty($ftWords)) {
            $modelB       = new QrCodeModel();
            $booleanQuery = implode(' ', array_map(static fn (string $w): string => '+' . $w . '*', $ftWords));
            $safeQuery    = $modelB->db->escape($booleanQuery);

            $builderB = $modelB->select('qrcodes.*, qrcodes.user_name as name, short_urls.short_code, short_urls.total_clicks')
                ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
                ->where("MATCH(qrcodes.title, qrcodes.user_name) AGAINST({$safeQuery} IN BOOLEAN MODE)", null, false);

            foreach ($shortWords as $sw) {
                $builderB->groupStart()
                    ->like('qrcodes.title', $sw)
                    ->orLike('qrcodes.user_name', $sw)
                    ->groupEnd();
            }

            if ($beforeId !== null && $beforeId > 0) {
                $builderB->where('qrcodes.id <', $beforeId);
            }

            foreach ($builderB->orderBy('qrcodes.id', 'DESC')->findAll($fetchLimit) as $row) {
                $mergedById[(int) $row['id']] = $row;
            }
        }

        if (!empty($mergedById)) {
            krsort($mergedById, SORT_NUMERIC);
            return array_slice(array_values($mergedById), 0, $fetchLimit);
        }

        // Fallback an toàn cho từ khóa ngắn (< 3 ký tự) hoặc tìm chuỗi con ở giữa từ
        $modelFallback   = new QrCodeModel();
        $builderFallback = $modelFallback->select('qrcodes.*, qrcodes.user_name as name, short_urls.short_code, short_urls.total_clicks')
            ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
            ->groupStart()
                ->like('qrcodes.title', $keyword)
                ->orLike('qrcodes.user_name', $keyword)
                ->orLike('short_urls.short_code', $keyword)
            ->groupEnd();

        if ($beforeId !== null && $beforeId > 0) {
            $builderFallback->where('qrcodes.id <', $beforeId);
        }

        return $builderFallback->orderBy('qrcodes.id', 'DESC')->findAll($fetchLimit);
    }

    public function getJson($id)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Access denied']);
        }

        // Bắt buộc kiểm tra đăng nhập và quyền super_user (chống IDOR không cần đăng nhập)
        if (!$this->isSuperUser()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Forbidden']);
        }

        $qrModel = new QrCodeModel();
        $item    = $qrModel->select('qrcodes.*, short_urls.short_code')
            ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
            ->where('qrcodes.id', (int) $id)
            ->first();

        if (!$item) {
            return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Not found']);
        }

        $shortCode = (string) ($item['short_code'] ?? '');
        $qrContent = rtrim(base_url(), '/') . ($shortCode !== '' ? '/' . $shortCode : '');
        $svgMarkup = QrCodeService::generateSvg($qrContent, $item['style']);

        return $this->response->setJSON([
            'status'          => 'success',
            'title'           => $item['title'],
            'safe_title'      => QrCodeService::sanitizeFileName($item['title']),
            'qr_image_base64' => $svgMarkup,
        ]);
    }

    public function updateShortCode($id)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Access denied']);
        }

        if (!$this->isSuperUser()) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'    => 'error',
                'message'   => 'Forbidden',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $adminId   = (int) session()->get('user_id');
        $throttler = Services::throttler();
        if ($throttler->check('admin_qr_shortcode_' . $adminId, 30, 60) === false) {
            return $this->response->setStatusCode(429)->setJSON([
                'status'    => 'error',
                'message'   => 'Bạn thao tác quá nhanh. Vui lòng chờ một lát rồi thử lại.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $qrModel       = new QrCodeModel();
        $shortUrlModel = new ShortUrlModel();

        $item = $qrModel->select('qrcodes.*, short_urls.short_code')
            ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
            ->where('qrcodes.id', (int) $id)
            ->first();

        if (!$item || empty($item['short_url_id'])) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'    => 'error',
                'message'   => 'Không tìm thấy mã QR cần cập nhật.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $payload = $this->request->getJSON(true);
        $rawCode = is_array($payload) ? ($payload['short_code'] ?? null) : $this->request->getPost('short_code');

        if (!is_string($rawCode)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'    => 'error',
                'message'   => 'Dữ liệu mã rút gọn không hợp lệ.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $newCode = trim($rawCode);
        $baseUrl = rtrim(base_url(), '/');

        if ($newCode === (string) ($item['short_code'] ?? '')) {
            $fullUrl = $baseUrl . '/' . $newCode;
            return $this->response->setJSON([
                'status'     => 'success',
                'message'    => 'Mã rút gọn giữ nguyên không thay đổi.',
                'short_code' => $newCode,
                'full_url'   => $fullUrl,
                'qr_image'   => QrCodeService::generateSvg($fullUrl, (string) $item['style']),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $check = $shortUrlModel->validateCustomShortCode($newCode, (int) $item['short_url_id']);
        if (!$check['valid']) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'    => 'error',
                'message'   => $check['error'],
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $finalCode = $check['code'];
        $db        = \Config\Database::connect();

        try {
            $updated = $shortUrlModel->update((int) $item['short_url_id'], ['short_code' => $finalCode]);
            if ($updated === false) {
                $err = $db->error();
                if ((int) ($err['code'] ?? 0) === 1062) {
                    return $this->response->setStatusCode(409)->setJSON([
                        'status'    => 'error',
                        'message'   => 'Mã rút gọn này vừa có người khác sử dụng. Vui lòng chọn mã khác.',
                        'csrf_hash' => csrf_hash(),
                    ]);
                }
                return $this->response->setStatusCode(500)->setJSON([
                    'status'    => 'error',
                    'message'   => 'Không thể cập nhật mã rút gọn. Vui lòng thử lại.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }
        } catch (\Throwable $e) {
            $isDup = ((int) $e->getCode() === 1062) || str_contains($e->getMessage(), 'Duplicate entry');
            if ($isDup) {
                return $this->response->setStatusCode(409)->setJSON([
                    'status'    => 'error',
                    'message'   => 'Mã rút gọn này vừa có người khác sử dụng. Vui lòng chọn mã khác.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            log_message('error', 'Admin updateShortCode error: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'status'    => 'error',
                'message'   => 'Đã xảy ra lỗi hệ thống khi cập nhật mã rút gọn.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $qrModel->update((int) $id, ['updated_at' => date('Y-m-d H:i:s')]);

        ShortUrlCache::forget($item['short_code'] ?? '');
        ShortUrlCache::forget($finalCode);

        $newFullUrl = $baseUrl . '/' . $finalCode;
        $newSvg     = QrCodeService::generateSvg($newFullUrl, (string) $item['style']);

        return $this->response->setJSON([
            'status'     => 'success',
            'message'    => 'Đã cập nhật mã rút gọn thành công!',
            'short_code' => $finalCode,
            'full_url'   => $newFullUrl,
            'qr_image'   => $newSvg,
            'csrf_hash'  => csrf_hash(),
        ]);
    }

    public function edit($id = null)
    {
        if (!$this->isSuperUser()) {
            return redirect()->to('/qrcode/list')->with('error', 'Bạn không có quyền truy cập!');
        }

        $qrModel     = new QrCodeModel();
        $detailModel = new ShortUrlDetailModel();
        $userModel   = new UserModel();

        $item = $qrModel->select('qrcodes.*, short_urls.short_code')
            ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
            ->where('qrcodes.id', (int) $id)
            ->first();
        if (!$item) {
            return redirect()->to('admin/qrcode/list')->with('error', 'Không tìm thấy mã QR cần sửa!');
        }

        $shortId = $item['short_url_id'] ?? null;
        $links   = [];
        if ($shortId) {
            $links = $detailModel->where('short_url_id', (int) $shortId)->orderBy('id', 'ASC')->findAll();
        }

        if ($this->request->getMethod() === 'POST') {
            $rawTitle = $this->request->getPost('title');
            $rawStyle = $this->request->getPost('style');
            $rawLinks = $this->request->getPost('qr_links_json');

            if (!is_string($rawTitle) || !is_string($rawLinks) || ($rawStyle !== null && !is_string($rawStyle))) {
                return redirect()->back()->with('error', 'Dữ liệu đầu vào không hợp lệ!');
            }

            $newTitle = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $rawTitle) ?? '');
            if ($newTitle === '' || mb_strlen($newTitle) > 255) {
                return redirect()->back()->with('error', 'Tiêu đề qrCode không được để trống và tối đa 255 ký tự!');
            }

            $linkCheck = UrlValidator::validateAndNormalizeLinks($rawLinks, 5);
            if (!$linkCheck['valid']) {
                return redirect()->back()->with('error', $linkCheck['error']);
            }

            $validLinks = $linkCheck['links'];
            $newStyle   = QrCodeService::normalizeStyle($rawStyle);
            $db         = \Config\Database::connect();

            $db->transStart();

            if ($shortId) {
                // Đồng bộ link con giữ nguyên ID và số lượt clicks cho các URL không đổi
                $detailModel->syncLinks((int) $shortId, $validLinks);
            }

            $owner          = $userModel->find((int) $item['user_id']);
            $latestUserName = $owner ? $owner['name'] : $item['user_name'];

            $qrModel->update((int) $id, [
                'title'      => $newTitle,
                'style'      => $newStyle,
                'user_name'  => $latestUserName,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Đã xảy ra lỗi khi cập nhật mã QR!');
            }

            ShortUrlCache::forget($item['short_code'] ?? '');

            return redirect()->to('admin/qrcode/list')->with('success', 'Cập nhật mã QR thành công!');
        }

        $data = [
            'item'        => $item,
            'links'       => $links,
            'isAdminPage' => true,
        ];

        return view('admin/qrcode_edit', $data);
    }

    public function delete($id)
    {
        if (!$this->isSuperUser()) {
            return redirect()->to('/qrcode/list')->with('error', 'Hành động không được phép!');
        }

        $qrModel       = new QrCodeModel();
        $shortUrlModel = new ShortUrlModel();

        $item = $qrModel->select('qrcodes.*, short_urls.short_code')
            ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
            ->where('qrcodes.id', (int) $id)
            ->first();
        if (!$item) {
            return redirect()->to('admin/qrcode/list')->with('error', 'Không tìm thấy mã QR cần xóa.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $qrModel->delete((int) $id);
        if (!empty($item['short_url_id'])) {
            $shortUrlModel->delete((int) $item['short_url_id']);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('admin/qrcode/list')->with('error', 'Đã xảy ra lỗi khi xóa mã QR!');
        }

        ShortUrlCache::forget($item['short_code'] ?? '');

        return redirect()->to('admin/qrcode/list')->with('success', 'Đã xóa mã QR khỏi hệ thống thành công!');
    }
}
