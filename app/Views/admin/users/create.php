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
        $oldName  = (string) (session()->getFlashdata('old_name') ?? '');
        $oldEmail = (string) (session()->getFlashdata('old_email') ?? '');
        $oldRole  = (string) (session()->getFlashdata('old_role') ?? 'user');
    ?>

    <div class="bg-white border border-slate-200 rounded-2xl p-7 shadow-[0_4px_20px_-2px_rgba(0,0,0,0.08)]">
        <div class="text-lg font-bold mb-5 text-slate-900">Thêm Tài Khoản Mới</div>

        <form action="<?= base_url('admin/users/create'); ?>" method="post">
            <?= csrf_field(); ?>

            <div class="mb-4">
                <label class="block font-semibold text-sm mb-1.5 text-slate-700">Họ và tên</label>
                <input type="text" class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 text-slate-900 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all" name="name" value="<?= esc($oldName); ?>" minlength="2" maxlength="100" placeholder="Nhập họ tên..." required>
            </div>

            <div class="mb-4">
                <label class="block font-semibold text-sm mb-1.5 text-slate-700">Địa chỉ Email</label>
                <input type="email" class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 text-slate-900 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all" name="email" value="<?= esc($oldEmail); ?>" maxlength="150" placeholder="name@example.com" required>
            </div>

            <div class="mb-4">
                <label class="block font-semibold text-sm mb-1.5 text-slate-700">Mật khẩu</label>
                <input type="password" class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 text-slate-900 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all" name="password" minlength="8" maxlength="72" autocomplete="new-password" placeholder="Ít nhất 8 ký tự (hoa, thường, số)" required>
                <p class="text-xs text-slate-400 mt-1">Tối thiểu 8 ký tự, gồm ít nhất 1 chữ hoa, 1 chữ thường và 1 chữ số.</p>
            </div>

            <div class="mb-6">
                <label class="block font-semibold text-sm mb-1.5 text-slate-700">Phân quyền</label>
                <select class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 text-slate-900 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all" name="role">
                    <option value="user" <?= $oldRole === 'user' ? 'selected' : ''; ?>>User thường</option>
                    <option value="super_user" <?= $oldRole === 'super_user' ? 'selected' : ''; ?>>Super User (Quản trị)</option>
                </select>
            </div>

            <div class="flex gap-3 w-full">
                <button type="submit" class="inline-flex items-center justify-center gap-2 px-5 py-3 text-sm font-semibold rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 transition-all w-full cursor-pointer border-none shadow-sm">Tạo Tài Khoản</button>
                <a href="<?= base_url('admin/users'); ?>" class="inline-flex items-center justify-center gap-2 px-5 py-3 text-sm font-semibold rounded-xl bg-transparent border-[1.5px] border-slate-200 text-slate-900 hover:bg-slate-100 transition-all w-full cursor-pointer no-underline text-center">Quay lại</a>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
