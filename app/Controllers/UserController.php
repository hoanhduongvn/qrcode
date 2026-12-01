<?php

namespace App\Controllers;

use App\Filters\AuthFilter;
use App\Libraries\ShortUrlCache;
use App\Models\QrCodeModel;
use App\Models\ShortUrlModel;
use App\Models\UserModel;
use Config\Services;

class UserController extends BaseController
{
    private const ALLOWED_ROLES = ['user', 'super_user'];

    private function checkSuperUser()
    {
        if (session()->get('user_role') !== 'super_user') {
            return redirect()->to('/qrcode')->with('error', 'Bạn không có quyền truy cập trang quản trị này.');
        }

        return null;
    }

    // Danh sách người dùng
    public function index()
    {
        if ($res = $this->checkSuperUser()) {
            return $res;
        }

        $rawKeyword  = $this->request->getGet('keyword');
        $rawBeforeId = $this->request->getGet('before_id');

        $keyword  = is_string($rawKeyword) ? mb_substr(trim($rawKeyword), 0, 150) : '';
        $beforeId = (is_string($rawBeforeId) && ctype_digit($rawBeforeId)) ? (int) $rawBeforeId : null;

        $userModel = new UserModel();
        $builder   = $userModel->select('id, name, email, role, active, created_at');

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('name', $keyword)
                ->orLike('email', $keyword)
                ->groupEnd();
        }

        if ($beforeId !== null && $beforeId > 0) {
            $builder->where('id <', $beforeId);
        }

        $limit   = 20;
        $results = $builder->orderBy('id', 'DESC')->findAll($limit + 1);

        $hasNext = false;
        $nextId  = null;

        if (count($results) > $limit) {
            $hasNext = true;
            array_pop($results);
            $nextId = end($results)['id'];
        }

        $data = [
            'users'   => $results,
            'keyword' => $keyword,
            'hasNext' => $hasNext,
            'nextId'  => $nextId,
        ];

        return view('admin/users/index', $data);
    }

    // Thêm người dùng mới (Chỉ Super User)
    public function create()
    {
        if ($res = $this->checkSuperUser()) {
            return $res;
        }

        if ($this->request->getMethod() === 'POST') {
            $rawName     = $this->request->getPost('name');
            $rawEmail    = $this->request->getPost('email');
            $rawPassword = $this->request->getPost('password');
            $rawRole     = $this->request->getPost('role');

            if (!is_string($rawName) || !is_string($rawEmail) || !is_string($rawPassword) || !is_string($rawRole)) {
                return redirect()->back()->with('error', 'Dữ liệu đầu vào không hợp lệ!');
            }

            $name  = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $rawName) ?? '');
            $email = strtolower(trim($rawEmail));
            $role  = trim($rawRole);

            $validation = Services::validation();
            $validation->setRules(
                [
                    'name'     => 'required|string|min_length[2]|max_length[100]',
                    'email'    => 'required|string|valid_email|max_length[150]|is_unique[users.email]',
                    'password' => 'required|string|min_length[8]|max_length[72]|regex_match[/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/]',
                    'role'     => 'required|in_list[user,super_user]',
                ],
                [
                    'name' => [
                        'required'   => 'Vui lòng nhập họ và tên.',
                        'min_length' => 'Họ và tên phải có ít nhất 2 ký tự.',
                        'max_length' => 'Họ và tên không được vượt quá 100 ký tự.',
                    ],
                    'email' => [
                        'required'    => 'Vui lòng nhập địa chỉ email.',
                        'valid_email' => 'Địa chỉ email không đúng định dạng.',
                        'max_length'  => 'Địa chỉ email quá dài.',
                        'is_unique'   => 'Địa chỉ email này đã tồn tại trong hệ thống.',
                    ],
                    'password' => [
                        'required'    => 'Vui lòng nhập mật khẩu.',
                        'min_length'  => 'Mật khẩu phải có ít nhất 8 ký tự.',
                        'max_length'  => 'Mật khẩu không được vượt quá 72 ký tự.',
                        'regex_match' => 'Mật khẩu phải chứa ít nhất 1 chữ hoa, 1 chữ thường và 1 chữ số.',
                    ],
                    'role' => [
                        'in_list' => 'Phân quyền không hợp lệ.',
                    ],
                ]
            );

            if (!$validation->run(['name' => $name, 'email' => $email, 'password' => $rawPassword, 'role' => $role])) {
                $errors = $validation->getErrors();
                return redirect()->back()
                    ->with('old_name', $name)
                    ->with('old_email', $email)
                    ->with('old_role', $role)
                    ->with('error', reset($errors));
            }

            $userModel = new UserModel();
            $userModel->save([
                'name'     => $name,
                'email'    => $email,
                'password' => password_hash($rawPassword, PASSWORD_BCRYPT),
                'role'     => $role,
                'active'   => 1,
            ]);

            return redirect()->to('/admin/users')->with('success', 'Thêm tài khoản người dùng thành công!');
        }

        return view('admin/users/create');
    }

    // Sửa thông tin / Reset mật khẩu người dùng
    public function edit($id = null)
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/auth/login');
        }

        $targetId      = (int) $id;
        $currentUserId = (int) session()->get('user_id');
        $userRole      = (string) session()->get('user_role');
        $isSuperUser   = ($userRole === 'super_user');
        $isSelf        = ($currentUserId === $targetId);

        if (!$isSuperUser && !$isSelf) {
            return redirect()->to(base_url('qrcode'))->with('error', 'Bạn chỉ có quyền chỉnh sửa hồ sơ cá nhân của chính mình.');
        }

        $userModel = new UserModel();
        $user      = $userModel->find($targetId);

        if (!$user) {
            $redirectUrl = $isSuperUser ? '/admin/users' : '/qrcode';
            return redirect()->to($redirectUrl)->with('error', 'Không tìm thấy người dùng!');
        }

        if ($this->request->getMethod() === 'POST') {
            $rawName        = $this->request->getPost('name');
            $rawEmail       = $this->request->getPost('email');
            $rawPassword    = $this->request->getPost('password');
            $rawCurrentPass = $this->request->getPost('current_password');
            $rawConfPass    = $this->request->getPost('conf_password');
            $rawRole        = $this->request->getPost('role');

            if (
                !is_string($rawName)
                || ($rawPassword !== null && !is_string($rawPassword))
                || ($rawCurrentPass !== null && !is_string($rawCurrentPass))
                || ($rawConfPass !== null && !is_string($rawConfPass))
                || ($isSuperUser && (!is_string($rawEmail) || ($rawRole !== null && !is_string($rawRole))))
            ) {
                return redirect()->back()->with('error', 'Dữ liệu đầu vào không hợp lệ!');
            }

            $newName     = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $rawName) ?? '');
            $newPassword = (string) ($rawPassword ?? '');

            $rules = [
                'name' => 'required|string|min_length[2]|max_length[100]',
            ];
            $messages = [
                'name' => [
                    'required'   => 'Vui lòng nhập họ và tên.',
                    'min_length' => 'Họ và tên phải có ít nhất 2 ký tự.',
                    'max_length' => 'Họ và tên không được vượt quá 100 ký tự.',
                ],
            ];
            $validateData = ['name' => $newName];

            $updateData = ['name' => $newName];

            // Quy tắc ATTT #2: Chỉ Super User mới có quyền thay đổi Email và Phân quyền
            if ($isSuperUser) {
                $newEmail = strtolower(trim((string) $rawEmail));
                $rules['email'] = "required|string|valid_email|max_length[150]|is_unique[users.email,id,{$targetId}]";
                $messages['email'] = [
                    'required'    => 'Vui lòng nhập địa chỉ email.',
                    'valid_email' => 'Địa chỉ email không đúng định dạng.',
                    'max_length'  => 'Địa chỉ email quá dài.',
                    'is_unique'   => 'Địa chỉ email này đã được sử dụng bởi tài khoản khác.',
                ];
                $validateData['email'] = $newEmail;
                $updateData['email']   = $newEmail;

                // Nếu Admin đổi email sang địa chỉ khác -> hủy liên kết google_id cũ để chủ email mới có thể đăng nhập Google
                if ($newEmail !== strtolower(trim((string) ($user['email'] ?? '')))) {
                    $updateData['google_id'] = null;
                }

                if ($rawRole !== null && $rawRole !== '') {
                    $newRole = trim($rawRole);
                    if (!in_array($newRole, self::ALLOWED_ROLES, true)) {
                        return redirect()->back()->with('error', 'Phân quyền không hợp lệ!');
                    }
                    // Chặn Super User tự hạ quyền của chính mình để tránh mất quyền quản trị hệ thống
                    if ($isSelf && $newRole !== 'super_user') {
                        return redirect()->back()->with('error', 'Bạn không thể tự hạ quyền Quản trị viên của chính mình!');
                    }
                    $updateData['role'] = $newRole;
                }
            }

            // Validate khi có yêu cầu đổi / cấp lại mật khẩu
            if ($newPassword !== '') {
                $rules['password'] = 'required|string|min_length[8]|max_length[72]|regex_match[/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/]';
                $messages['password'] = [
                    'min_length'  => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
                    'max_length'  => 'Mật khẩu mới không được vượt quá 72 ký tự.',
                    'regex_match' => 'Mật khẩu mới phải chứa ít nhất 1 chữ hoa, 1 chữ thường và 1 chữ số.',
                ];
                $validateData['password'] = $newPassword;

                // Quy tắc ATTT #2: Nếu người dùng tự đổi mật khẩu của chính mình và tài khoản đã có mật khẩu -> bắt buộc xác nhận mật khẩu hiện tại
                if ($isSelf && !empty($user['password'])) {
                    $currentPassword = (string) ($rawCurrentPass ?? '');
                    if ($currentPassword === '' || strlen($currentPassword) > 72 || !password_verify($currentPassword, $user['password'])) {
                        return redirect()->back()->with('error', 'Mật khẩu hiện tại không chính xác!');
                    }
                }

                // Nếu là tự đổi mật khẩu (hồ sơ cá nhân), yêu cầu khớp xác nhận mật khẩu mới
                if ($isSelf) {
                    $rules['conf_password'] = 'required|string|matches[password]';
                    $messages['conf_password'] = [
                        'required' => 'Vui lòng nhập xác nhận mật khẩu mới.',
                        'matches'  => 'Xác nhận mật khẩu mới không khớp.',
                    ];
                    $validateData['conf_password'] = (string) ($rawConfPass ?? '');
                }

                $updateData['password'] = password_hash($newPassword, PASSWORD_BCRYPT);
            }

            $validation = Services::validation();
            $validation->setRules($rules, $messages);
            if (!$validation->run($validateData)) {
                $errors = $validation->getErrors();
                return redirect()->back()->with('error', reset($errors));
            }

            $db = \Config\Database::connect();
            $db->transStart();

            $userModel->update($targetId, $updateData);
            $db->table('qrcodes')->where('user_id', $targetId)->update(['user_name' => $newName]);

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Đã xảy ra lỗi khi cập nhật tài khoản!');
            }

            AuthFilter::forgetUserCache($targetId);

            if ($isSelf) {
                session()->set('user_name', $newName);
                if (isset($updateData['email'])) {
                    session()->set('user_email', $updateData['email']);
                }
            }

            $redirectUrl = $isSuperUser ? base_url('admin/users') : base_url('admin/users/edit/' . $targetId);
            return redirect()->to($redirectUrl)->with('success', 'Cập nhật tài khoản thành công!');
        }

        $data = [
            'user'        => $user,
            'isSuperUser' => $isSuperUser,
            'isSelf'      => $isSelf,
            'hasPassword' => !empty($user['password']),
        ];

        return view('admin/users/edit', $data);
    }

    // Xóa người dùng và toàn bộ QrCode, ShortUrl của người đó
    public function delete($id)
    {
        if ($res = $this->checkSuperUser()) {
            return $res;
        }

        $targetId = (int) $id;
        if ($targetId === (int) session()->get('user_id')) {
            return redirect()->to('/admin/users')->with('error', 'Bạn không thể tự xóa tài khoản của chính mình!');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $userModel     = new UserModel();
        $qrModel       = new QrCodeModel();
        $shortUrlModel = new ShortUrlModel();

        // Thu thập danh sách short_code của user trước khi xóa để xóa cache chuyển hướng ngay lập tức
        $ownedCodes = array_column(
            $shortUrlModel->select('short_code')->where('user_id', $targetId)->findAll(),
            'short_code'
        );

        $qrModel->where('user_id', $targetId)->delete();
        $shortUrlModel->where('user_id', $targetId)->delete();
        $userModel->delete($targetId);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('/admin/users')->with('error', 'Đã xảy ra lỗi khi xóa tài khoản!');
        }

        AuthFilter::forgetUserCache($targetId);
        ShortUrlCache::forgetMany($ownedCodes);

        return redirect()->to('/admin/users')->with('success', 'Đã xóa tài khoản cùng toàn bộ mã QR và Short URL của người dùng!');
    }

    // API Xử lý chuyển đổi trạng thái active qua AJAX
    public function toggleActive($id)
    {
        if ($this->checkSuperUser()) {
            return $this->response->setStatusCode(403)->setJSON([
                'success'   => false,
                'message'   => 'Không có quyền truy cập!',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $targetId = (int) $id;

        // Sửa lỗi logic cũ: chặn không cho Super User tự khóa tài khoản của chính mình
        if ($targetId === (int) session()->get('user_id')) {
            return $this->response->setStatusCode(400)->setJSON([
                'success'   => false,
                'message'   => 'Bạn không thể tự thay đổi trạng thái tài khoản của chính mình!',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $userModel = new UserModel();
        $user      = $userModel->find($targetId);
        if (!$user) {
            return $this->response->setStatusCode(404)->setJSON([
                'success'   => false,
                'message'   => 'Không tìm thấy người dùng!',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $newStatus = ((int) ($user['active'] ?? 0) === 1) ? 0 : 1;
        $userModel->update($targetId, ['active' => $newStatus]);
        AuthFilter::forgetUserCache($targetId);

        return $this->response->setJSON([
            'success'   => true,
            'active'    => $newStatus,
            'message'   => $newStatus === 1 ? 'Đã cấp quyền tạo qrCode!' : 'Đã khóa quyền tạo qrCode!',
            'csrf_hash' => csrf_hash(),
        ]);
    }
}
