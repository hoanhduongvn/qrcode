<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="max-w-md mx-auto my-12 px-6 w-full">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-600 rounded-xl text-sm mb-4"><?= esc(session()->getFlashdata('success')); ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="p-3 bg-red-50 border border-red-200 text-red-600 rounded-xl text-sm mb-4"><?= esc(session()->getFlashdata('error')); ?></div>
    <?php endif; ?>

    <?php
        $isSuperUser = $isSuperUser ?? (session()->get('user_role') === 'super_user');
        $isSelf      = $isSelf ?? ((int) session()->get('user_id') === (int) $user['id']);
        $hasPassword = $hasPassword ?? !empty($user['password']);
    ?>

    <div class="bg-white border border-slate-200 rounded-2xl p-7 shadow-[0_4px_20px_-2px_rgba(0,0,0,0.08)]">
        <div class="text-lg font-bold mb-5 text-slate-900"><?= $isSelf ? 'Hồ Sơ Cá Nhân' : 'Chỉnh Sửa Tài Khoản'; ?></div>
        <form action="<?= base_url('admin/users/edit/' . (int) $user['id']); ?>" method="post">
            <?= csrf_field(); ?>

            <div class="mb-4">
                <label class="block font-semibold text-sm mb-1.5 text-slate-700">Họ và tên</label>
                <input type="text" class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 text-slate-900 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all" name="name" value="<?= esc($user['name']); ?>" minlength="2" maxlength="100" required>
            </div>

            <div class="mb-4">
                <label class="block font-semibold text-sm mb-1.5 text-slate-700">Địa chỉ Email</label>
                <?php if ($isSuperUser): ?>
                    <input type="email" class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 text-slate-900 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all" name="email" value="<?= esc($user['email']); ?>" maxlength="150" required>
                <?php else: ?>
                    <input type="email" class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-slate-100 text-slate-500 cursor-not-allowed" value="<?= esc($user['email']); ?>" readonly disabled>
                    <p class="text-xs text-slate-400 mt-1">Liên hệ Quản trị viên nếu bạn cần thay đổi địa chỉ email.</p>
                <?php endif; ?>
            </div>

            <?php if ($isSelf && $hasPassword): ?>
                <div class="mb-4">
                    <label class="block font-semibold text-sm mb-1.5 text-slate-700">Mật khẩu hiện tại</label>
                    <input type="password" class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 text-slate-900 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all" name="current_password" maxlength="72" autocomplete="current-password" placeholder="Nhập mật khẩu hiện tại nếu muốn đổi mật khẩu...">
                </div>
            <?php endif; ?>

            <div class="mb-4">
                <label class="block font-semibold text-sm mb-1.5 text-slate-700"><?= $isSelf ? 'Mật khẩu mới' : 'Mật khẩu mới (Reset Pass)'; ?></label>
                <input type="password" class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 text-slate-900 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all" name="password" minlength="8" maxlength="72" autocomplete="new-password" placeholder="Bỏ trống nếu không muốn đổi pass...">
                <p class="text-xs text-slate-400 mt-1">Ít nhất 8 ký tự, gồm chữ hoa, chữ thường và chữ số.</p>
            </div>

            <?php if ($isSelf): ?>
                <div class="mb-4">
                    <label class="block font-semibold text-sm mb-1.5 text-slate-700">Xác nhận mật khẩu mới</label>
                    <input type="password" class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 text-slate-900 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all" name="conf_password" minlength="8" maxlength="72" autocomplete="new-password" placeholder="Nhập lại mật khẩu mới...">
                </div>
            <?php endif; ?>

            <!-- Phân quyền: Chỉ Super User mới thấy; không cho tự hạ quyền chính mình -->
            <?php if ($isSuperUser): ?>
                <div class="mb-6">
                    <label class="block font-semibold text-sm mb-1.5 text-slate-700">Phân quyền</label>
                    <?php if ($isSelf): ?>
                        <select class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-slate-100 text-slate-600 cursor-not-allowed" disabled>
                            <option value="super_user" selected>Super User (Quản trị)</option>
                        </select>
                        <p class="text-xs text-slate-400 mt-1">Không thể tự hạ quyền Quản trị viên của chính mình.</p>
                    <?php else: ?>
                        <select class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 text-slate-900 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all" name="role">
                            <option value="user" <?= ($user['role'] === 'user') ? 'selected' : ''; ?>>User thường</option>
                            <option value="super_user" <?= ($user['role'] === 'super_user') ? 'selected' : ''; ?>>Super User (Quản trị)</option>
                        </select>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="flex gap-3 w-full">
                <button type="submit" class="inline-flex items-center justify-center gap-2 px-5 py-3 text-sm font-semibold rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 transition-all w-full cursor-pointer border-none shadow-sm">Lưu Thay Đổi</button>
                <a href="<?= $isSuperUser ? base_url('admin/users') : base_url('qrcode'); ?>" class="inline-flex items-center justify-center gap-2 px-5 py-3 text-sm font-semibold rounded-xl bg-transparent border-[1.5px] border-slate-200 text-slate-900 hover:bg-slate-100 transition-all w-full cursor-pointer no-underline text-center">Quay lại</a>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
