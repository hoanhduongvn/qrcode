<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    private const CACHE_PREFIX = 'auth_user_v1_';
    private const CACHE_TTL    = 30; // 30 giây (vẫn xóa ngay lập tức khi Admin khóa/sửa/xóa user)

    public static function forgetUserCache(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        try {
            cache()->delete(self::CACHE_PREFIX . $userId);
        } catch (\Throwable $e) {
            log_message('warning', 'AuthFilter cache delete failed: ' . $e->getMessage());
        }
    }

    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $isAjax  = ($request instanceof IncomingRequest) && $request->isAJAX();
        $userId  = (int) $session->get('user_id');

        if (!$session->get('isLoggedIn') || $userId <= 0) {
            if ($isAjax) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON(['status' => 'error', 'success' => false, 'message' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.']);
            }
            return redirect()->to('/auth/login')->with('error', 'Bạn cần đăng nhập trước!');
        }

        // Đọc thông tin phân quyền/trạng thái từ cache ngắn hạn (30s) để giảm tải DB trên các request AJAX liên tiếp;
        // UserController sẽ xóa cache ngay lập tức khi Admin sửa, khóa hoặc xóa tài khoản.
        $user = $this->loadUserSnapshot($userId);

        if (!$user) {
            $session->destroy();
            if ($isAjax) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON(['status' => 'error', 'success' => false, 'message' => 'Tài khoản không còn tồn tại.']);
            }
            return redirect()->to('/auth/login')->with('error', 'Tài khoản không tồn tại hoặc đã bị xóa.');
        }

        $nextData = [
            'user_id'     => (int) $user['id'],
            'user_name'   => (string) $user['name'],
            'user_email'  => (string) $user['email'],
            'user_role'   => (string) ($user['role'] ?? 'user'),
            'user_active' => (int) ($user['active'] ?? 0),
        ];

        // Chỉ ghi lại session khi thông tin thực sự thay đổi
        $changed = false;
        foreach ($nextData as $key => $val) {
            if ($session->get($key) !== $val) {
                $changed = true;
                break;
            }
        }

        if ($changed) {
            $session->set($nextData);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    /**
     * @return array{id: int, name: string, email: string, role: string, active: int}|null
     */
    private function loadUserSnapshot(int $userId): ?array
    {
        $cacheKey = self::CACHE_PREFIX . $userId;

        try {
            $cached = cache($cacheKey);
            if (is_array($cached) && isset($cached['id'])) {
                return $cached;
            }
        } catch (\Throwable $e) {
            log_message('warning', 'AuthFilter cache read failed: ' . $e->getMessage());
        }

        $userModel = new UserModel();
        $row       = $userModel->select('id, name, email, role, active')->find($userId);

        if (!$row) {
            return null;
        }

        $snapshot = [
            'id'     => (int) $row['id'],
            'name'   => (string) $row['name'],
            'email'  => (string) $row['email'],
            'role'   => (string) ($row['role'] ?? 'user'),
            'active' => (int) ($row['active'] ?? 0),
        ];

        try {
            cache()->save($cacheKey, $snapshot, self::CACHE_TTL);
        } catch (\Throwable $e) {
            log_message('warning', 'AuthFilter cache write failed: ' . $e->getMessage());
        }

        return $snapshot;
    }
}
