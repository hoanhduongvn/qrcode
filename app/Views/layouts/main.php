<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr'); ?>">
    <meta name="csrf-header" content="<?= esc(csrf_header(), 'attr'); ?>">
    <title><?= esc($title ?? 'QR Studio - Hệ Thống Quản Lý'); ?></title>
    <link rel="shortcut icon" type="image/png" href="<?= asset_url('favicon.png'); ?>">
    <link rel="apple-touch-icon" href="<?= asset_url('favicon.png'); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset_url('css/output.css'); ?>">
    <script defer src="<?= asset_url('js/alpine.min.js'); ?>"></script>
</head>
<body class="font-['Plus_Jakarta_Sans'] bg-slate-50 text-slate-900 leading-relaxed min-h-screen flex flex-col selection:bg-indigo-500 selection:text-white">

<?php if (ENVIRONMENT !== 'production'): ?>
    <div class="w-full bg-amber-500 text-white text-center text-xs font-bold py-1.5 px-4">
        LOCAL DEV MODE (<?= esc(ENVIRONMENT) ?>) — Đang chạy trên môi trường phát triển
    </div>
<?php endif; ?>

<!-- HEADER DÙNG CHUNG -->
<header class="bg-white border-b border-slate-200 py-4 px-8 shadow-sm relative z-40">
    <div class="max-w-6xl mx-auto flex justify-between items-center">
        <div class="flex items-center gap-4">
            <a href="<?= base_url('qrcode'); ?>" class="font-extrabold text-xl text-indigo-600 no-underline">QR Studio</a>
            <?php if (session()->get('user_role') === 'super_user'): ?>
                <span class="text-xs font-bold px-2.5 py-1 bg-indigo-50 text-indigo-600 rounded-lg hidden sm:inline-block">Quản trị viên</span>
            <?php endif; ?>
        </div>

        <div class="flex items-center gap-4 text-sm">
            <!-- KHU VỰC USER DROPDOWN -->
            <div class="relative group">
                <button id="userDropdownBtn" type="button" class="flex items-center gap-2.5 py-1.5 px-3 hover:bg-slate-100 transition-colors cursor-pointer border-none bg-transparent font-semibold text-slate-900">
                    <div class="w-8 h-8 rounded-full bg-indigo-100 flex items-center justify-center border-2 border-white shadow-inner">
                        <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                    </div>

                    <span><?= esc(session()->get('user_name')); ?></span>
                    <svg class="w-4 h-4 text-slate-500 transition-transform duration-200 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>

                <!-- Menu Dropdown sổ xuống -->
                <div id="userDropdownMenu" class="absolute right-0 mt-0 w-full min-w-[240px] bg-white border border-slate-200 shadow-xl hidden group-hover:block z-50 rounded-xl overflow-hidden py-1">

                    <!-- 1. VÙNG DÀNH CHO NGƯỜI DÙNG -->
                    <div class="py-1">
                        <a href="<?= base_url('qrcode'); ?>" class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition-colors no-underline">
                            <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="7" height="7"></rect>
                                <rect x="14" y="3" width="7" height="7"></rect>
                                <rect x="14" y="14" width="7" height="7"></rect>
                                <path d="M3 16h7"></path>
                                <path d="M3 21h7"></path>
                                <path d="M21 3v1"></path>
                                <path d="M21 21v-1"></path>
                                <path d="M16 16v5"></path>
                                <path d="M19 16v5"></path>
                            </svg>
                            Tạo mã QR mới
                        </a>
                        <a href="<?= base_url('qrcode/list'); ?>" class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition-colors no-underline">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path>
                            </svg>
                            qrCode của bạn
                        </a>
                        <a href="<?= base_url('admin/users/edit/' . (int) session()->get('user_id')); ?>" class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition-colors no-underline">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                            Hồ sơ cá nhân
                        </a>
                    </div>

                    <!-- 2. VÙNG DÀNH RIÊNG CHO QUẢN TRỊ VIÊN -->
                    <?php if (session()->get('user_role') === 'super_user'): ?>
                        <div class="border-t border-slate-100 py-1 bg-indigo-50/30">
                            <div class="px-4 py-1.5 text-[10px] font-bold text-indigo-600 uppercase tracking-wider">Quản trị hệ thống</div>

                            <a href="<?= base_url('admin/users'); ?>" class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition-colors no-underline">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                Quản lý các Users
                            </a>
                            <a href="<?= base_url('admin/qrcode/list'); ?>" class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition-colors no-underline">
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path>
                                </svg>
                                qrCode toàn hệ thống
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- 3. VÙNG ĐĂNG XUẤT (POST + CSRF) -->
                    <div class="border-t border-slate-100 py-1">
                        <form action="<?= base_url('auth/logout'); ?>" method="post" class="m-0">
                            <?= csrf_field(); ?>
                            <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold text-red-600 hover:bg-red-50 transition-colors bg-transparent border-none cursor-pointer text-left">
                                <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                                Đăng xuất
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- NỘI DUNG ĐỘNG -->
<main class="flex-1 w-full">
    <?= $this->renderSection('content'); ?>
</main>

<!-- Khung Toast thông báo nổi -->
<div x-data="{ show: false, message: '' }"
     @show-toast.window="
        message = $event.detail.message || $event.detail;
        show = true;
        setTimeout(() => show = false, 2000)
     "
     x-show="show"
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0 translate-y-2"
     x-transition:enter-end="opacity-100 translate-y-0"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100 translate-y-0"
     x-transition:leave-end="opacity-0 translate-y-2"
     style="display: none; position: fixed; bottom: 20px; left: 20px; z-index: 9999;"
     class="bg-slate-900 text-white text-xs px-4 py-2.5 rounded-lg shadow-xl flex items-center gap-2">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
    </svg>
    <span x-text="message"></span>
</div>

<!-- FOOTER DÙNG CHUNG -->
<footer class="bg-white border-t border-slate-200 py-6 text-center text-xs text-slate-400 mt-auto">
    <div class="max-w-6xl mx-auto px-6">
        <p>&copy; <?= date('Y') ?> - TTDL Bộ GD&amp;ĐT - All rights reserved.</p>
    </div>
</footer>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const dropdownBtn = document.getElementById('userDropdownBtn');
        const dropdownMenu = document.getElementById('userDropdownMenu');

        if (dropdownBtn && dropdownMenu) {
            dropdownBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                dropdownMenu.classList.toggle('hidden');
            });
            window.addEventListener('click', function () {
                if (!dropdownMenu.classList.contains('hidden')) {
                    dropdownMenu.classList.add('hidden');
                }
            });
        }
    });
</script>

<?= $this->renderSection('scripts'); ?>
</body>
</html>
