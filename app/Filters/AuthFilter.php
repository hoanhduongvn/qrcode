<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $isAjax  = ($request instanceof IncomingRequest) && $request->isAJAX();

        if (!$session->get('isLoggedIn') || !$session->get('user_id')) {
            if ($isAjax) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON(['status' => 'error', 'success' => false, 'message' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.']);
            }
            return redirect()->to('/auth/login')->with('error', 'Bạn cần đăng nhập trước!');
        }

        // Luôn đối chiếu lại trạng thái người dùng thực tế trong CSDL
        // để việc khóa tài khoản, hạ quyền hoặc xóa user có hiệu lực ngay lập tức
        $userModel = new UserModel();
        $user      = $userModel->find((int) $session->get('user_id'));

        if (!$user) {
            $session->destroy();
            if ($isAjax) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON(['status' => 'error', 'success' => false, 'message' => 'Tài khoản không còn tồn tại.']);
            }
            return redirect()->to('/auth/login')->with('error', 'Tài khoản không tồn tại hoặc đã bị xóa.');
        }

        // Đồng bộ lại quyền và trạng thái mới nhất vào session
        $session->set([
            'user_id'     => (int) $user['id'],
            'user_name'   => $user['name'],
            'user_email'  => $user['email'],
            'user_role'   => $user['role'] ?? 'user',
            'user_active' => (int) ($user['active'] ?? 0),
        ]);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
