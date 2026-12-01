<?php

namespace App\Controllers;

use App\Filters\AuthFilter;
use App\Models\UserModel;
use Config\Services;
use GuzzleHttp\Client;
use League\OAuth2\Client\Provider\Google;

class AuthController extends BaseController
{
    private const ALLOWED_AUTO_ACTIVE_DOMAINS = ['moet.edu.vn', 'moet.gov.vn'];

    private Google $googleProvider;

    public function __construct()
    {
        $this->googleProvider = new Google([
            'clientId'     => env('GOOGLE_CLIENT_ID'),
            'clientSecret' => env('GOOGLE_CLIENT_SECRET'),
            'redirectUri'  => base_url('auth/google-callback'),
        ], [
            'httpClient' => new Client([
                'verify'  => true,
                'timeout' => 10,
            ]),
        ]);
    }

    public function login()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to('/qrcode');
        }

        $data = [
            'siteKey'   => (string) env('RECAPTCHA_SITE_KEY', ''),
            'activeTab' => session()->getFlashdata('auth_tab') === 'register' ? 'register' : 'login',
        ];

        return view('auth/login', $data);
    }

    private function isEmailDomainAllowed(string $email, array $allowDomains): bool
    {
        $domainPart = strrchr($email, '@');
        if ($domainPart === false) {
            return false;
        }
        $emailDomain  = strtolower(substr($domainPart, 1));
        $allowDomains = array_map('strtolower', $allowDomains);

        return in_array($emailDomain, $allowDomains, true);
    }

    private function verifyRecaptchaV3(string $token, string $expectedAction): bool
    {
        $secretKey = (string) env('RECAPTCHA_SECRET_KEY', '');
        if ($secretKey === '' || $token === '' || strlen($token) > 4096) {
            return false;
        }

        try {
            $client   = Services::curlrequest(['timeout' => 8, 'verify' => true]);
            $response = $client->post('https://www.google.com/recaptcha/api/siteverify', [
                'form_params' => [
                    'secret'   => $secretKey,
                    'response' => $token,
                    'remoteip' => $this->request->getIPAddress(),
                ],
                'http_errors' => false,
            ]);

            if ($response->getStatusCode() !== 200) {
                return false;
            }

            $data = json_decode((string) $response->getBody(), true);
            if (!is_array($data) || empty($data['success'])) {
                return false;
            }

            if (!isset($data['score']) || (float) $data['score'] < 0.5) {
                return false;
            }

            if (($data['action'] ?? '') !== $expectedAction) {
                return false;
            }

            $expectedHost = strtolower((string) parse_url(base_url(), PHP_URL_HOST));
            $actualHost   = strtolower((string) ($data['hostname'] ?? ''));
            if ($expectedHost !== '' && $actualHost !== '' && $actualHost !== $expectedHost) {
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            log_message('error', 'reCAPTCHA verification failed: ' . $e->getMessage());
            return false;
        }
    }

    public function registerSubmit()
    {
        // 1. Chống spam / tấn công dò tài khoản bằng Rate Limiter (tối đa 5 lần / 5 phút mỗi IP)
        $throttler = Services::throttler();
        $ipKey     = 'register_' . md5((string) $this->request->getIPAddress());
        if ($throttler->check($ipKey, 5, 300) === false) {
            return redirect()->to('/auth/login')
                ->with('auth_tab', 'register')
                ->with('error', 'Bạn thao tác quá nhanh. Vui lòng thử lại sau ít phút.');
        }

        // 2. Chống truyền sai kiểu dữ liệu (mảng / object) gây lỗi PHP TypeError
        $rawRecaptcha = $this->request->getPost('recaptcha_response');
        $rawName      = $this->request->getPost('name');
        $rawEmail     = $this->request->getPost('email');
        $rawPassword  = $this->request->getPost('password');
        $rawConfPass  = $this->request->getPost('conf_password');

        if (
            !is_string($rawName)
            || !is_string($rawEmail)
            || !is_string($rawPassword)
            || !is_string($rawConfPass)
            || !is_string($rawRecaptcha)
        ) {
            return redirect()->to('/auth/login')
                ->with('auth_tab', 'register')
                ->with('error', 'Dữ liệu đăng ký không hợp lệ.');
        }

        $name  = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $rawName) ?? '');
        $email = strtolower(trim($rawEmail));

        // 3. Xác thực reCAPTCHA v3 qua POST (kiểm tra score, action và hostname)
        if ($rawRecaptcha === '') {
            return redirect()->to('/auth/login')
                ->with('auth_tab', 'register')
                ->with('old_name', $name)
                ->with('old_email', $email)
                ->with('error', 'Vui lòng xác thực mã CAPTCHA.');
        }

        if (!$this->verifyRecaptchaV3($rawRecaptcha, 'register')) {
            return redirect()->to('/auth/login')
                ->with('auth_tab', 'register')
                ->with('old_name', $name)
                ->with('old_email', $email)
                ->with('error', 'Phát hiện hành vi bất thường hoặc xác thực CAPTCHA không thành công!');
        }

        // 4. Validate đầy đủ ở Backend (không phụ thuộc vào JavaScript phía client)
        $validation = Services::validation();
        $validation->setRules(
            [
                'name'          => 'required|string|min_length[2]|max_length[100]',
                'email'         => 'required|string|valid_email|max_length[150]|is_unique[users.email]',
                'password'      => 'required|string|min_length[8]|max_length[72]|regex_match[/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/]',
                'conf_password' => 'required|string|matches[password]',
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
                    'is_unique'   => 'Email này đã được đăng ký trong hệ thống, vui lòng chọn email khác.',
                ],
                'password' => [
                    'required'    => 'Vui lòng nhập mật khẩu.',
                    'min_length'  => 'Mật khẩu phải có ít nhất 8 ký tự.',
                    'max_length'  => 'Mật khẩu không được vượt quá 72 ký tự.',
                    'regex_match' => 'Mật khẩu phải chứa ít nhất 1 chữ hoa, 1 chữ thường và 1 chữ số.',
                ],
                'conf_password' => [
                    'required' => 'Vui lòng nhập xác nhận mật khẩu.',
                    'matches'  => 'Xác nhận mật khẩu không khớp.',
                ],
            ]
        );

        $dataToValidate = [
            'name'          => $name,
            'email'         => $email,
            'password'      => $rawPassword,
            'conf_password' => $rawConfPass,
        ];

        if (!$validation->run($dataToValidate)) {
            $errors     = $validation->getErrors();
            $firstError = reset($errors);
            return redirect()->to('/auth/login')
                ->with('auth_tab', 'register')
                ->with('old_name', $name)
                ->with('old_email', $email)
                ->with('error', $firstError);
        }

        // 5. Quy tắc ATTT: Đăng ký tay luôn đặt active = 0 (chờ Admin duyệt) để tránh mạo danh email nội bộ
        $userModel = new UserModel();
        $userModel->save([
            'name'     => $name,
            'email'    => $email,
            'password' => password_hash($rawPassword, PASSWORD_BCRYPT),
            'active'   => 0,
            'role'     => 'user',
        ]);

        return redirect()->to('/auth/login')
            ->with('success', 'Đăng ký thành công! Vui lòng đăng nhập (tài khoản cần Quản trị viên kích hoạt quyền tạo QR).');
    }

    public function loginSubmit()
    {
        $rawEmail    = $this->request->getPost('email');
        $rawPassword = $this->request->getPost('password');

        if (!is_string($rawEmail) || !is_string($rawPassword)) {
            return redirect()->to('/auth/login')->with('error', 'Dữ liệu đăng nhập không hợp lệ!');
        }

        $email = strtolower(trim($rawEmail));

        // Chống tấn công dò mật khẩu (Brute-force): tối đa 5 lần / phút theo IP + Email và 15 lần / phút theo IP
        $throttler = Services::throttler();
        $ip        = (string) $this->request->getIPAddress();
        if (
            $throttler->check('login_ip_' . md5($ip), 15, 60) === false
            || $throttler->check('login_acct_' . md5($ip . '|' . $email), 5, 60) === false
        ) {
            return redirect()->to('/auth/login')
                ->with('error', 'Bạn đăng nhập sai quá nhiều lần. Vui lòng chờ 1 phút rồi thử lại.');
        }

        // Giới hạn độ dài mật khẩu <= 72 byte (chống CPU DoS khi chạy bcrypt)
        if ($email === '' || strlen($email) > 150 || $rawPassword === '' || strlen($rawPassword) > 72) {
            return redirect()->to('/auth/login')->with('error', 'Email hoặc mật khẩu không chính xác!');
        }

        $userModel = new UserModel();
        $user      = $userModel->where('email', $email)->first();

        if ($user && !empty($user['password']) && password_verify($rawPassword, $user['password'])) {
            $this->setUserSession($user);
            return redirect()->to('/qrcode');
        }

        return redirect()->to('/auth/login')->with('error', 'Email hoặc mật khẩu không chính xác!');
    }

    public function googleLogin()
    {
        $authUrl = $this->googleProvider->getAuthorizationUrl();
        session()->set('oauth2state', $this->googleProvider->getState());

        return redirect()->to($authUrl);
    }

    public function googleCallback()
    {
        $state      = $this->request->getGet('state');
        $code       = $this->request->getGet('code');
        $savedState = session()->get('oauth2state');

        // Luôn xóa oauth2state ngay sau khi đọc để đảm bảo mỗi state chỉ dùng 1 lần
        session()->remove('oauth2state');

        if (
            !is_string($state)
            || !is_string($savedState)
            || $state === ''
            || $savedState === ''
            || !hash_equals($savedState, $state)
        ) {
            return redirect()->to('/auth/login')->with('error', 'Lỗi xác thực phiên Google OAuth. Vui lòng thử lại.');
        }

        if (!is_string($code) || trim($code) === '') {
            return redirect()->to('/auth/login')->with('error', 'Không nhận được mã xác thực từ Google.');
        }

        try {
            $token      = $this->googleProvider->getAccessToken('authorization_code', ['code' => $code]);
            $googleUser = $this->googleProvider->getResourceOwner($token);
            $userInfo   = $googleUser->toArray();

            // Đảm bảo email đã được Google xác minh chủ sở hữu
            if (array_key_exists('email_verified', $userInfo) && !$userInfo['email_verified']) {
                return redirect()->to('/auth/login')->with('error', 'Tài khoản Google chưa xác minh địa chỉ email.');
            }

            $email    = strtolower(trim((string) $googleUser->getEmail()));
            $googleId = (string) $googleUser->getId();
            $rawName  = trim(preg_replace('/[\x00-\x1F\x7F]/', '', (string) $googleUser->getName()) ?? '');
            $name     = mb_substr($rawName !== '' ? $rawName : $email, 0, 100);

            if ($email === '' || $googleId === '') {
                return redirect()->to('/auth/login')->with('error', 'Không lấy được thông tin tài khoản từ Google.');
            }

            $isAllowedDomain = $this->isEmailDomainAllowed($email, self::ALLOWED_AUTO_ACTIVE_DOMAINS);
            $userModel       = new UserModel();
            $user            = $userModel->where('email', $email)->first();

            if (!$user) {
                // Tài khoản mới đăng nhập Google: tự động active = 1 nếu thuộc tên miền cơ quan
                $userId = $userModel->insert([
                    'google_id' => $googleId,
                    'name'      => $name,
                    'email'     => $email,
                    'role'      => 'user',
                    'active'    => $isAllowedDomain ? 1 : 0,
                ]);
                $user = $userModel->find($userId);
            } elseif (empty($user['google_id'])) {
                $updateData = ['google_id' => $googleId];

                // Chống Pre-Account Takeover: nếu tài khoản trước đó đăng ký tay nhưng chưa được kích hoạt (active = 0),
                // xóa mật khẩu chưa xác minh để người đăng ký trước không thể truy cập chung tài khoản với chủ email thật.
                if ((int) ($user['active'] ?? 0) === 0 && !empty($user['password'])) {
                    $updateData['password'] = null;
                    $updateData['name']     = $name;
                    if ($isAllowedDomain) {
                        $updateData['active'] = 1;
                    }
                }

                $userModel->update($user['id'], $updateData);
                AuthFilter::forgetUserCache((int) $user['id']);
                $user = $userModel->find($user['id']);
            } elseif ((string) $user['google_id'] !== $googleId) {
                log_message('warning', 'Google ID mismatch for email: ' . $email);
                return redirect()->to('/auth/login')->with('error', 'Tài khoản Google không khớp với dữ liệu đã liên kết.');
            }

            $this->setUserSession($user);
            return redirect()->to('/qrcode');
        } catch (\Throwable $e) {
            log_message('error', 'Google OAuth callback error: ' . $e->getMessage());
            return redirect()->to('/auth/login')->with('error', 'Đăng nhập bằng Google không thành công. Vui lòng thử lại sau.');
        }
    }

    private function setUserSession(array $user): void
    {
        // Tái tạo Session ID để chống tấn công Session Fixation
        session()->regenerate(true);

        session()->set([
            'user_id'     => (int) $user['id'],
            'user_name'   => $user['name'],
            'user_email'  => $user['email'],
            'user_role'   => $user['role'] ?? 'user',
            'user_active' => (int) ($user['active'] ?? 0),
            'isLoggedIn'  => true,
        ]);
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/auth/login');
    }
}
