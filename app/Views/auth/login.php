<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" type="image/png" href="<?= asset_url('favicon.png'); ?>">
    <link rel="apple-touch-icon" href="<?= asset_url('favicon.png'); ?>">
    <title>Xác thực - QR Code App</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset_url('css/output.css'); ?>">
    <!-- Nhúng Alpine.js -->
    <script defer src="<?= asset_url('js/alpine.min.js'); ?>"></script>
    <!-- Nhúng Google reCAPTCHA v3 -->
    <script src="https://www.google.com/recaptcha/api.js?render=<?= esc($siteKey ?? '', 'url'); ?>"></script>
</head>
<body class="font-['Plus_Jakarta_Sans'] bg-slate-50 text-slate-900 leading-relaxed min-h-screen flex flex-col justify-between selection:bg-indigo-500 selection:text-white">

<?php if (ENVIRONMENT !== 'production'): ?>
    <div class="w-full bg-amber-500 text-white text-center text-xs font-bold py-1.5 px-4">
        LOCAL DEV MODE (<?= esc(ENVIRONMENT) ?>) — Không phải máy chủ vận hành chính thức
    </div>
<?php else: ?>
    <!-- Khoảng trống giả lập để đẩy form ra giữa chiều dọc -->
    <div></div>
<?php endif; ?>

<!-- Khối chứa form đăng nhập / đăng ký -->
<div class="bg-white border border-slate-200 rounded-[20px] p-10 shadow-[0_4px_20px_-2px_rgba(0,0,0,0.08)] w-full max-w-[440px] mx-auto my-auto p-6"
     x-data="authFormApp">

    <div class="text-center mb-6">
        <h2 class="text-2xl font-extrabold text-indigo-600">QR Code System</h2>
        <p class="text-slate-500 text-sm mt-1">Đăng nhập để quản lý và tạo các mã QR của bạn</p>
    </div>

    <!-- Thông báo Flashdata từ Server (Đã escape chống XSS) -->
    <template x-if="showFlash">
        <div>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="p-3 bg-red-50 border border-red-200 text-red-600 rounded-xl text-sm mb-4"><?= esc(session()->getFlashdata('error')); ?></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('success')): ?>
                <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-600 rounded-xl text-sm mb-4"><?= esc(session()->getFlashdata('success')); ?></div>
            <?php endif; ?>
        </div>
    </template>

    <!-- Thông báo lỗi bắt trực tiếp bằng Alpine.js -->
    <div x-show="clientError" x-text="clientError" style="display: none;" class="p-3 bg-red-50 border border-red-200 text-red-600 rounded-xl text-sm mb-4"></div>

    <!-- Switch Tabs dạng Pill -->
    <div class="flex p-1 bg-slate-100 rounded-xl mb-6">
        <button type="button" @click="tab = 'login'; clientError = ''; showFlash = false;" :class="tab === 'login' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-950 bg-transparent'" class="flex-1 py-2.5 text-center font-bold text-xs rounded-lg transition-all cursor-pointer border-none">Đăng nhập</button>
        <button type="button" @click="tab = 'register'; clientError = ''; showFlash = false;" :class="tab === 'register' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-950 bg-transparent'" class="flex-1 py-2.5 text-center font-bold text-xs rounded-lg transition-all cursor-pointer border-none">Đăng ký</button>
    </div>

    <!-- Form Đăng nhập -->
    <form id="formLogin" action="<?= base_url('auth/login'); ?>" method="post" x-show="tab === 'login'">
        <?= csrf_field(); ?>
        <div class="mb-[1.15rem]">
            <label class="block font-semibold text-xs mb-1.5 text-slate-700">Email</label>
            <input type="email" name="email" maxlength="150" autocomplete="email" class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all" placeholder="name@example.com" required>
        </div>
        <div class="mb-[1.15rem]">
            <label class="block font-semibold text-xs mb-1.5 text-slate-700">Mật khẩu</label>
            <input type="password" name="password" maxlength="72" autocomplete="current-password" class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all" placeholder="••••••••" required>
        </div>
        <button type="submit" class="inline-flex items-center justify-center gap-2 w-full px-6 py-3.5 text-sm font-semibold rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 transition-all cursor-pointer border-none shadow-sm mt-2">Đăng nhập</button>
    </form>

    <!-- Form Đăng ký -->
    <form id="formRegister" action="<?= base_url('auth/register'); ?>" method="post" x-show="tab === 'register'" style="display: none;" @submit.prevent="validateAndRegister($event)">
        <?= csrf_field(); ?>
        <div class="mb-[1.15rem]">
            <label class="block font-semibold text-xs mb-1.5 text-slate-700">Họ và tên</label>
            <input type="text" name="name" x-model="name" minlength="2" maxlength="100" autocomplete="name" class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all" placeholder="Nguyễn Văn A" required>
        </div>
        <div class="mb-[1.15rem]">
            <label class="block font-semibold text-xs mb-1.5 text-slate-700">Email</label>
            <input type="email" name="email" x-model="email" maxlength="150" autocomplete="email" class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all" placeholder="name@example.com" required>
        </div>
        <div class="mb-[1.15rem]">
            <label class="block font-semibold text-xs mb-1.5 text-slate-700">Mật khẩu</label>
            <input type="password" name="password" x-model="password" minlength="8" maxlength="72" autocomplete="new-password" class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all" placeholder="Ít nhất 8 ký tự (có hoa, thường, số)" required>
        </div>
        <div class="mb-[1.15rem]">
            <label class="block font-semibold text-xs mb-1.5 text-slate-700">Xác nhận mật khẩu</label>
            <input type="password" name="conf_password" x-model="confPassword" minlength="8" maxlength="72" autocomplete="new-password" class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all" placeholder="Nhập lại mật khẩu" required>
        </div>

        <button type="submit" :disabled="submitting"
                class="inline-flex items-center justify-center gap-2 w-full px-6 py-3.5 text-sm font-semibold rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 transition-all cursor-pointer border-none shadow-sm mt-2">
            <span x-text="submitting ? 'Đang xử lý...' : 'Tạo tài khoản'">Tạo tài khoản</span>
        </button>
    </form>

    <div class="flex items-center text-center my-5 text-slate-400 text-xs before:content-[''] before:flex-1 before:border-b before:border-slate-200 before:mr-2 after:content-[''] after:flex-1 after:border-b after:border-slate-200 after:ml-2">HOẶC</div>

    <!-- Đăng nhập Google -->
    <a href="<?= base_url('auth/google'); ?>" class="inline-flex items-center justify-center gap-2.5 w-full px-6 py-3.5 text-sm font-semibold rounded-xl bg-white border-[1.5px] border-slate-200 text-slate-900 hover:bg-slate-50 transition-all cursor-pointer no-underline shadow-sm">
        <svg width="18" height="18" viewBox="0 0 18 18"><path fill="#4285F4" d="M17.64 9.2c0-.74-.06-1.28-.19-1.84H9v3.34h4.96c-.1.83-.64 2.08-1.84 2.92l2.84 2.2c1.7-1.57 2.68-3.88 2.68-6.62z"/><path fill="#34A853" d="M9 18c2.43 0 4.47-.8 5.96-2.18l-2.84-2.2c-.76.53-1.78.9-3.12.9-2.38 0-4.41-1.57-5.13-3.72L.97 13.01C2.45 15.96 5.48 18 9 18z"/><path fill="#FBBC05" d="M3.87 10.8c-.2-.58-.31-1.2-.31-1.8s.11-1.22.31-1.8L.97 4.99C.35 6.22 0 7.57 0 9s.35 2.78.97 4.01l2.9-2.21z"/><path fill="#EA4335" d="M9 3.58c1.32 0 2.5.45 3.44 1.35l2.58-2.58C13.46.89 11.43 0 9 0 5.48 0 2.45 2.04.97 4.99l2.9 2.21C4.59 5.05 6.62 3.58 9 3.58z"/></svg>
        Đăng nhập với Google
    </a>
</div>

<!-- Footer tràn hết trang -->
<footer class="w-full bg-white border-t border-slate-200 py-3 text-center text-xs text-slate-400 mt-auto">
    <div class="max-w-6xl mx-auto px-6">
        <p>&copy; <?= date('Y') ?> - TTDL Bộ GD&amp;ĐT - All rights reserved.</p>
    </div>
</footer>

<?php
    $authInitConfig = [
        'tab'     => $activeTab ?? 'login',
        'name'    => (string) (session()->getFlashdata('old_name') ?? ''),
        'email'   => (string) (session()->getFlashdata('old_email') ?? ''),
        'siteKey' => (string) ($siteKey ?? ''),
    ];
?>
<script>
window.authInitConfig = <?= json_encode($authInitConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

document.addEventListener('alpine:init', () => {
    Alpine.data('authFormApp', () => ({
        tab: window.authInitConfig.tab,
        name: window.authInitConfig.name,
        email: window.authInitConfig.email,
        password: '',
        confPassword: '',
        clientError: '',
        showFlash: true,
        submitting: false,

        validateAndRegister() {
            if (this.submitting) return;
            this.clientError = '';

            if (!this.name.trim() || !this.email.trim() || !this.password || !this.confPassword) {
                this.clientError = 'Vui lòng điền đầy đủ tất cả các trường.';
                return;
            }
            if (this.name.trim().length < 2) {
                this.clientError = 'Họ và tên phải có ít nhất 2 ký tự.';
                return;
            }
            if (this.password.length < 8) {
                this.clientError = 'Mật khẩu phải có ít nhất 8 ký tự.';
                return;
            }
            if (!/[A-Z]/.test(this.password) || !/[a-z]/.test(this.password) || !/\d/.test(this.password)) {
                this.clientError = 'Mật khẩu phải chứa ít nhất 1 chữ hoa, 1 chữ thường và 1 chữ số.';
                return;
            }
            if (this.password !== this.confPassword) {
                this.clientError = 'Xác nhận mật khẩu không khớp.';
                return;
            }

            const form = document.getElementById('formRegister');
            if (typeof grecaptcha === 'undefined' || !window.authInitConfig.siteKey) {
                this.clientError = 'Không thể tải Google reCAPTCHA. Vui lòng tải lại trang.';
                return;
            }

            this.submitting = true;
            grecaptcha.ready(() => {
                grecaptcha.execute(window.authInitConfig.siteKey, { action: 'register' }).then((token) => {
                    let existing = form.querySelector('input[name="recaptcha_response"]');
                    if (!existing) {
                        existing = document.createElement('input');
                        existing.type = 'hidden';
                        existing.name = 'recaptcha_response';
                        form.appendChild(existing);
                    }
                    existing.value = token;
                    form.submit();
                }).catch(() => {
                    this.submitting = false;
                    this.clientError = 'Lỗi xác thực reCAPTCHA. Vui lòng thử lại.';
                });
            });
        }
    }));
});
</script>
</body>
</html>
