<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $isAjax  = ($request instanceof IncomingRequest) && $request->isAJAX();

        if (!$session->get('isLoggedIn') || $session->get('user_role') !== 'super_user') {
            if ($isAjax) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON(['status' => 'error', 'success' => false, 'message' => 'Bạn không có quyền thực hiện thao tác này!']);
            }
            return redirect()->to('/qrcode')->with('error', 'Bạn không có quyền truy cập trang quản trị này!');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
