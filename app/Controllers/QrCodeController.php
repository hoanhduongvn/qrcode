<?php

namespace App\Controllers;

use App\Libraries\QrCodeService;
use App\Libraries\ShortUrlCache;
use App\Libraries\UrlValidator;
use App\Models\QrCodeModel;
use App\Models\ShortUrlDetailModel;
use App\Models\ShortUrlModel;
use Config\Services;

class QrCodeController extends BaseController
{
    protected int $perPage;
    protected string $baseUrl;

    public function __construct()
    {
        $this->perPage = 20;
        $this->baseUrl = rtrim(base_url(), '/');
    }

    private function isUserActive(): bool
    {
        return (int) session()->get('user_active') === 1;
    }

    private function buildQrFingerprint(int $userId, string $title, string $style, array $validLinks): string
    {
        $normalizedLinks = array_map(
            static fn (array $l): array => [
                'name' => trim((string) ($l['name'] ?? '')),
                'url'  => trim((string) ($l['url'] ?? '')),
            ],
            $validLinks
        );

        return hash('sha256', (string) json_encode([
            'user_id' => $userId,
            'title'   => mb_strtolower(trim($title), 'UTF-8'),
            'style'   => $style,
            'links'   => $normalizedLinks,
        ]));
    }

    private function findRecentDuplicateQr(int $userId, string $title, string $style, array $validLinks, int $windowSeconds = 300): ?array
    {
        $qrModel     = new QrCodeModel();
        $detailModel = new ShortUrlDetailModel();
        $since       = date('Y-m-d H:i:s', time() - $windowSeconds);

        $candidates = $qrModel->select('qrcodes.*, short_urls.short_code')
            ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
            ->where('qrcodes.user_id', $userId)
            ->where('qrcodes.title', $title)
            ->where('qrcodes.style', $style)
            ->groupStart()
                ->where('qrcodes.created_at >=', $since)
                ->orWhere('qrcodes.updated_at >=', $since)
            ->groupEnd()
            ->orderBy('qrcodes.id', 'DESC')
            ->findAll(5);

        if (empty($candidates)) {
            return null;
        }

        $shortUrlIds = [];
        foreach ($candidates as $row) {
            if (!empty($row['short_url_id'])) {
                $shortUrlIds[] = (int) $row['short_url_id'];
            }
        }
        if (empty($shortUrlIds)) {
            return null;
        }

        // Gộp 1 truy vấn whereIn thay vì N+1 truy vấn trong vòng lặp
        $allDetails = $detailModel->select('short_url_id, link_name, original_url')
            ->whereIn('short_url_id', array_values(array_unique($shortUrlIds)))
            ->orderBy('id', 'ASC')
            ->findAll();

        $detailsByShortId = [];
        foreach ($allDetails as $d) {
            $detailsByShortId[(int) $d['short_url_id']][] = [
                'name' => (string) ($d['link_name'] ?? ''),
                'url'  => (string) ($d['original_url'] ?? ''),
            ];
        }

        $targetSig = $this->buildQrFingerprint($userId, $title, $style, $validLinks);

        foreach ($candidates as $row) {
            $sid = (int) ($row['short_url_id'] ?? 0);
            if ($sid <= 0) {
                continue;
            }

            $rowLinks = $detailsByShortId[$sid] ?? [];
            if ($this->buildQrFingerprint($userId, (string) $row['title'], (string) $row['style'], $rowLinks) === $targetSig) {
                return $row;
            }
        }

        return null;
    }

    public function index()
    {
        $userId  = (int) session()->get('user_id');
        $qrModel = new QrCodeModel();

        $historyList = $qrModel->select('qrcodes.*, short_urls.short_code, short_urls.total_clicks')
            ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
            ->where('qrcodes.user_id', $userId)
            ->orderBy('qrcodes.created_at', 'DESC')
            ->limit(10)
            ->find();

        foreach ($historyList as &$item) {
            $shortCode        = $item['short_code'] ?? '';
            $finalContent     = $shortCode !== '' ? $this->baseUrl . '/' . $shortCode : $this->baseUrl;
            $item['qr_image'] = QrCodeService::generateSvg($finalContent, $item['style']);
        }
        unset($item);

        $data = [
            'historyList' => $historyList,
            'qrCode_img'  => '',
            'qr_title'    => '',
            'qr_links'    => [['name' => '', 'url' => '']],
            'qr_style'    => 'rounded_finder',
            'editItem'    => null,
        ];

        return view('qrcode', $data);
    }

    public function list()
    {
        $userId     = (int) session()->get('user_id');
        $qrModel    = new QrCodeModel();
        $rawKeyword = $this->request->getGet('keyword');
        $keyword    = is_string($rawKeyword) ? mb_substr(trim($rawKeyword), 0, 150) : '';

        $builder = $qrModel->select('qrcodes.*, short_urls.short_code, short_urls.total_clicks')
            ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
            ->where('qrcodes.user_id', $userId);

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('qrcodes.title', $keyword)
                ->orLike('short_urls.short_code', $keyword)
                ->groupEnd();
        }

        $historyList = $builder->orderBy('qrcodes.created_at', 'DESC')
            ->paginate($this->perPage, 'qrs');

        foreach ($historyList as &$item) {
            $shortCode        = $item['short_code'] ?? '';
            $finalContent     = $shortCode !== '' ? $this->baseUrl . '/' . $shortCode : $this->baseUrl;
            $item['qr_image'] = QrCodeService::generateSvg($finalContent, $item['style']);
        }
        unset($item);

        $qrModel->pager->setPath('qrcode/list', 'qrs');

        $data = [
            'title'       => 'Danh Sách Mã QR - QR Studio',
            'historyList' => $historyList,
            'pager'       => $qrModel->pager,
            'keyword'     => $keyword,
        ];

        return view('qrcode_list', $data);
    }

    public function previewAjax()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Access denied']);
        }

        $payload  = $this->request->getJSON(true);
        $rawStyle = is_array($payload) ? ($payload['qr_style'] ?? null) : $this->request->getPost('qr_style');
        $rawEdit  = is_array($payload) ? ($payload['edit_id'] ?? null) : $this->request->getPost('edit_id');

        $style    = QrCodeService::normalizeStyle(is_string($rawStyle) ? $rawStyle : null);
        $content  = $this->baseUrl . '/preview-sample';
        $isSample = true;

        // Nếu đang ở chế độ chỉnh sửa QR đã tồn tại -> dùng đúng short_code thật thuộc quyền sở hữu của user
        if (is_numeric($rawEdit) && (int) $rawEdit > 0) {
            $userId  = (int) session()->get('user_id');
            $qrModel = new QrCodeModel();
            $item    = $qrModel->select('qrcodes.id, short_urls.short_code')
                ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
                ->where('qrcodes.id', (int) $rawEdit)
                ->where('qrcodes.user_id', $userId)
                ->first();

            if ($item && !empty($item['short_code'])) {
                $content  = $this->baseUrl . '/' . $item['short_code'];
                $isSample = false;
            }
        }

        $svgMarkup = QrCodeService::generateSvg($content, $style);

        return $this->response->setJSON([
            'status'    => 'success',
            'is_sample' => $isSample,
            'qr_image'  => $svgMarkup,
            'csrf_hash' => csrf_hash(),
        ]);
    }

    public function getJson($id)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Access denied']);
        }

        if (!session()->get('isLoggedIn')) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Unauthorized']);
        }

        $userId  = (int) session()->get('user_id');
        $qrModel = new QrCodeModel();

        $item = $qrModel->select('qrcodes.*, short_urls.short_code')
            ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
            ->where('qrcodes.id', (int) $id)
            ->where('qrcodes.user_id', $userId)
            ->first();

        if (!$item) {
            return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Not found']);
        }

        $shortCode    = $item['short_code'] ?? '';
        $finalContent = $shortCode !== '' ? $this->baseUrl . '/' . $shortCode : $this->baseUrl;
        $svgMarkup    = QrCodeService::generateSvg($finalContent, $item['style']);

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

        if (!$this->isUserActive()) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'    => 'error',
                'message'   => 'Tài khoản của bạn chưa được kích hoạt quyền chỉnh sửa mã rút gọn.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $userId    = (int) session()->get('user_id');
        $throttler = Services::throttler();
        if ($throttler->check('qr_shortcode_' . $userId, 15, 60) === false) {
            return $this->response->setStatusCode(429)->setJSON([
                'status'    => 'error',
                'message'   => 'Bạn thao tác đổi mã quá nhanh. Vui lòng chờ 1 phút rồi thử lại.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $qrModel       = new QrCodeModel();
        $shortUrlModel = new ShortUrlModel();

        $item = $qrModel->select('qrcodes.*, short_urls.short_code')
            ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
            ->where('qrcodes.id', (int) $id)
            ->where('qrcodes.user_id', $userId)
            ->first();

        if (!$item || empty($item['short_url_id'])) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'    => 'error',
                'message'   => 'Không tìm thấy mã QR hoặc bạn không có quyền chỉnh sửa.',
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
        if ($newCode === (string) ($item['short_code'] ?? '')) {
            $fullUrl = $this->baseUrl . '/' . $newCode;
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
            log_message('error', 'updateShortCode error: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'status'    => 'error',
                'message'   => 'Đã xảy ra lỗi hệ thống khi cập nhật mã rút gọn.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $qrModel->update((int) $id, ['updated_at' => date('Y-m-d H:i:s')]);

        ShortUrlCache::forget($item['short_code'] ?? '');
        ShortUrlCache::forget($finalCode);

        $newFullUrl = $this->baseUrl . '/' . $finalCode;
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

    public function create()
    {
        if (!$this->isUserActive()) {
            return redirect()->to('/qrcode')->with('error', 'Bạn chưa có quyền tạo qrCode. Hãy liên hệ với Admin.');
        }

        $userId = (int) session()->get('user_id');

        // Chống spam tạo hàng loạt: giới hạn tối đa 10 mã QR / phút mỗi tài khoản
        $throttler = Services::throttler();
        if ($throttler->check('qr_create_' . $userId, 10, 60) === false) {
            return redirect()->to(base_url('qrcode'))
                ->with('error', 'Bạn tạo mã QR quá nhanh. Vui lòng chờ một lát rồi thử lại.');
        }

        $rawTitle  = $this->request->getPost('qr_title');
        $rawLinks  = $this->request->getPost('qr_links_json');
        $rawStyle  = $this->request->getPost('qr_style');

        if (!is_string($rawTitle) || !is_string($rawLinks) || ($rawStyle !== null && !is_string($rawStyle))) {
            return redirect()->back()->with('error', 'Dữ liệu đầu vào không hợp lệ!');
        }

        $title = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $rawTitle) ?? '');
        if ($title === '' || mb_strlen($title) > 255) {
            return redirect()->back()->with('error', 'Tiêu đề qrCode không được để trống và tối đa 255 ký tự!');
        }

        $linkCheck = UrlValidator::validateAndNormalizeLinks($rawLinks, 5);
        if (!$linkCheck['valid']) {
            return redirect()->back()->with('error', $linkCheck['error']);
        }

        $validLinks  = $linkCheck['links'];
        $style       = QrCodeService::normalizeStyle($rawStyle);
        $fingerprint = $this->buildQrFingerprint($userId, $title, $style, $validLinks);

        // Chống tạo trùng lặp (bấm đúp hoặc gửi lại đúng nội dung vừa tạo)
        $sessionDup = (
            session()->get('last_qr_fingerprint') === $fingerprint
            && (time() - (int) session()->get('last_qr_time')) <= 300
        );
        $dbDup = $sessionDup ? null : $this->findRecentDuplicateQr($userId, $title, $style, $validLinks, 300);

        if ($sessionDup || $dbDup !== null) {
            $existingId = $dbDup !== null ? (int) $dbDup['id'] : (int) session()->get('last_qr_id');
            if ($existingId > 0) {
                return redirect()->to(base_url('qrcode/edit/' . $existingId))
                    ->with('error', 'Mã QR với nội dung này vừa được tạo! Bạn có thể chỉnh sửa trực tiếp bên dưới hoặc bấm "+ Tạo mã mới".');
            }

            return redirect()->to(base_url('qrcode'))
                ->with('error', 'Mã QR với nội dung này vừa được tạo! Vui lòng kiểm tra trong danh sách mã QR gần đây.');
        }

        $qrModel       = new QrCodeModel();
        $shortUrlModel = new ShortUrlModel();
        $detailModel   = new ShortUrlDetailModel();
        $db            = \Config\Database::connect();

        $shortCode    = '';
        $newQrId      = 0;
        $createdOk    = false;
        $maxDbRetries = 5;

        for ($attempt = 0; $attempt < $maxDbRetries; $attempt++) {
            $shortCode = $shortUrlModel->generateUniqueShortCode(6);
            $db->transBegin();

            try {
                $now           = date('Y-m-d H:i:s');
                $insertedShort = $shortUrlModel->insert([
                    'user_id'      => $userId,
                    'short_code'   => $shortCode,
                    'total_clicks' => 0,
                    'created_at'   => $now,
                ]);

                if ($insertedShort === false) {
                    $err = $db->error();
                    $db->transRollback();
                    if ((int) ($err['code'] ?? 0) === 1062) {
                        continue; // Hiếm gặp race condition trùng short_code -> tự sinh mã mới và thử lại
                    }
                    break;
                }

                $shortId = (int) $shortUrlModel->getInsertID();

                foreach ($validLinks as $link) {
                    $detailModel->insert([
                        'short_url_id' => $shortId,
                        'link_name'    => $link['name'],
                        'original_url' => $link['url'],
                        'clicks'       => 0,
                    ]);
                }

                $qrModel->insert([
                    'user_id'      => $userId,
                    'short_url_id' => $shortId,
                    'title'        => $title,
                    'style'        => $style,
                    'user_name'    => (string) session()->get('user_name'),
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
                $newQrId = (int) $qrModel->getInsertID();

                if ($db->transStatus() === false) {
                    $db->transRollback();
                    break;
                }

                $db->transCommit();
                $createdOk = true;
                break;
            } catch (\Throwable $e) {
                $db->transRollback();
                $isDuplicateKey = ((int) $e->getCode() === 1062) || str_contains($e->getMessage(), 'Duplicate entry');
                if ($isDuplicateKey && $attempt < $maxDbRetries - 1) {
                    continue;
                }
                log_message('error', 'QR create failed: ' . $e->getMessage());
                break;
            }
        }

        if (!$createdOk) {
            return redirect()->back()->with('error', 'Đã xảy ra lỗi hệ thống khi tạo mã QR!');
        }

        session()->set([
            'last_qr_id'          => $newQrId,
            'last_qr_fingerprint' => $fingerprint,
            'last_qr_time'        => time(),
        ]);

        return redirect()->to(base_url('qrcode/edit/' . $newQrId))
            ->with('success', 'Tạo mã QR thành công!');
    }

    public function update($id)
    {
        if (!$this->isUserActive()) {
            return redirect()->to('/qrcode')->with('error', 'Tài khoản của bạn chưa được kích hoạt quyền chỉnh sửa qrCode.');
        }

        $userId        = (int) session()->get('user_id');
        $qrModel       = new QrCodeModel();
        $shortUrlModel = new ShortUrlModel();
        $detailModel   = new ShortUrlDetailModel();

        $item = $qrModel->select('qrcodes.*, short_urls.short_code')
            ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
            ->where('qrcodes.id', (int) $id)
            ->where('qrcodes.user_id', $userId)
            ->first();
        if (!$item) {
            return redirect()->to('/qrcode')->with('error', 'Không tìm thấy mã QR hoặc bạn không có quyền chỉnh sửa!');
        }

        $rawTitle = $this->request->getPost('qr_title');
        $rawLinks = $this->request->getPost('qr_links_json');
        $rawStyle = $this->request->getPost('qr_style');

        if (!is_string($rawTitle) || !is_string($rawLinks) || ($rawStyle !== null && !is_string($rawStyle))) {
            return redirect()->back()->with('error', 'Dữ liệu đầu vào không hợp lệ!');
        }

        $title = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $rawTitle) ?? '');
        if ($title === '' || mb_strlen($title) > 255) {
            return redirect()->back()->with('error', 'Tiêu đề qrCode không được để trống và tối đa 255 ký tự!');
        }

        $linkCheck = UrlValidator::validateAndNormalizeLinks($rawLinks, 5);
        if (!$linkCheck['valid']) {
            return redirect()->back()->with('error', $linkCheck['error']);
        }

        $validLinks = $linkCheck['links'];
        $style      = QrCodeService::normalizeStyle($rawStyle);
        $db         = \Config\Database::connect();

        $db->transStart();

        if (!empty($item['short_url_id'])) {
            // Đồng bộ link con giữ nguyên ID và số lượt clicks cho các URL không đổi
            $detailModel->syncLinks((int) $item['short_url_id'], $validLinks);
        }

        $sessionName    = (string) session()->get('user_name');
        $latestUserName = $sessionName !== '' ? $sessionName : $item['user_name'];

        $qrModel->update((int) $id, [
            'title'      => $title,
            'style'      => $style,
            'user_name'  => $latestUserName,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Đã xảy ra lỗi khi cập nhật mã QR!');
        }

        ShortUrlCache::forget($item['short_code'] ?? '');

        $fingerprint = $this->buildQrFingerprint($userId, $title, $style, $validLinks);

        session()->set([
            'last_qr_id'          => (int) $id,
            'last_qr_fingerprint' => $fingerprint,
            'last_qr_time'        => time(),
        ]);

        return redirect()->to(base_url('qrcode/edit/' . (int) $id))
            ->with('success', 'Đã cập nhật thành công!');
    }

    public function edit($id)
    {
        $userId      = (int) session()->get('user_id');
        $qrModel     = new QrCodeModel();
        $detailModel = new ShortUrlDetailModel();

        $item = $qrModel->select('qrcodes.*, short_urls.short_code')
            ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
            ->where('qrcodes.id', (int) $id)
            ->where('qrcodes.user_id', $userId)
            ->first();

        if (!$item) {
            return redirect()->to('/qrcode')->with('error', 'Không tìm thấy / Yêu cầu không hợp lệ!');
        }

        $details = !empty($item['short_url_id'])
            ? $detailModel->where('short_url_id', (int) $item['short_url_id'])->orderBy('id', 'ASC')->findAll()
            : [];
        $formattedLinks = [];
        foreach ($details as $d) {
            $formattedLinks[] = [
                'name' => $d['link_name'],
                'url'  => $d['original_url'],
            ];
        }
        if (empty($formattedLinks)) {
            $formattedLinks[] = ['name' => '', 'url' => ''];
        }

        $shortCode    = $item['short_code'] ?? '';
        $finalContent = $shortCode !== '' ? $this->baseUrl . '/' . $shortCode : $this->baseUrl;
        $svgMarkup    = QrCodeService::generateSvg($finalContent, $item['style']);

        $historyList = $qrModel->select('qrcodes.*, short_urls.short_code, short_urls.total_clicks')
            ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
            ->where('qrcodes.user_id', $userId)
            ->orderBy('qrcodes.created_at', 'DESC')
            ->limit(10)
            ->find();

        foreach ($historyList as &$hItem) {
            $hShortCode        = $hItem['short_code'] ?? '';
            $hContent          = $hShortCode !== '' ? $this->baseUrl . '/' . $hShortCode : $this->baseUrl;
            $hItem['qr_image'] = QrCodeService::generateSvg($hContent, $hItem['style']);
        }
        unset($hItem);

        $data = [
            'historyList' => $historyList,
            'qrCode_img'  => $svgMarkup,
            'qr_title'    => $item['title'],
            'qr_links'    => $formattedLinks,
            'qr_style'    => $item['style'],
            'editItem'    => $item,
        ];

        return view('qrcode', $data);
    }

    public function delete($id)
    {
        if (!$this->isUserActive()) {
            return redirect()->to('/qrcode')->with('error', 'Tài khoản của bạn chưa được kích hoạt quyền xóa qrCode.');
        }

        $userId        = (int) session()->get('user_id');
        $qrModel       = new QrCodeModel();
        $shortUrlModel = new ShortUrlModel();

        $item = $qrModel->select('qrcodes.*, short_urls.short_code')
            ->join('short_urls', 'short_urls.id = qrcodes.short_url_id', 'left')
            ->where('qrcodes.id', (int) $id)
            ->where('qrcodes.user_id', $userId)
            ->first();
        if (!$item) {
            return redirect()->to('/qrcode')->with('error', 'Yêu cầu không hợp lệ!');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $qrModel->delete((int) $id);
        if (!empty($item['short_url_id'])) {
            $shortUrlModel->delete((int) $item['short_url_id']);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('/qrcode')->with('error', 'Đã xảy ra lỗi khi xóa mã QR!');
        }

        ShortUrlCache::forget($item['short_code'] ?? '');

        // Xóa dấu vân tay tạo gần nhất để người dùng có thể tạo lại nếu vừa xóa nhầm
        session()->remove(['last_qr_id', 'last_qr_fingerprint', 'last_qr_time']);

        return redirect()->to('/qrcode')->with('success', 'Đã xóa thành công!');
    }
}
