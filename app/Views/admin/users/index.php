<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-[1100px] mx-auto my-8 px-6 flex-1 w-full">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-600 rounded-xl text-sm mb-4"><?= esc(session()->getFlashdata('success')); ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="p-3 bg-red-50 border border-red-200 text-red-600 rounded-xl text-sm mb-4"><?= esc(session()->getFlashdata('error')); ?></div>
    <?php endif; ?>

    <!-- THANH TIÊU ĐỀ VÀ TÌM KIẾM -->
    <div class="bg-white border border-slate-200 rounded-2xl p-7 shadow-[0_4px_20px_-2px_rgba(0,0,0,0.08)] mb-8">

        <div class="flex items-center justify-between sm:justify-between gap-4 mb-6">
            <h1 class="text-lg font-bold text-slate-900 m-0">Danh Sách Người Dùng Hệ Thống</h1>
            <a href="<?= base_url('admin/users/create'); ?>" class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 text-white rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-all no-underline shadow-sm">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Thêm Người Dùng
            </a>
        </div>

        <!-- Form Tìm kiếm người dùng -->
        <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mb-6">
            <form action="<?= base_url('admin/users'); ?>" method="get" class="flex gap-2 w-full">
                <input type="text"
                       name="keyword"
                       maxlength="150"
                       value="<?= esc($keyword ?? '') ?>"
                       placeholder="Tìm theo tên, email người dùng..."
                       class="px-4 py-2.5 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 text-slate-900 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all w-full sm:w-96">

                <button type="submit" title="Tìm kiếm" class="px-4 py-2.5 bg-indigo-600 text-white rounded-xl text-sm font-semibold hover:bg-slate-700 transition-all cursor-pointer border-none shadow-sm inline-flex items-center justify-center">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>
            </form>
        </div>

        <!-- BẢNG DANH SÁCH USER -->
        <div class="overflow-x-auto mt-2">
            <table class="w-full border-collapse text-sm text-left">
                <thead>
                    <tr>
                        <th class="bg-slate-50 p-3.5 font-bold text-slate-400 border-b-2 border-slate-200">ID</th>
                        <th class="bg-slate-50 p-3.5 font-bold text-slate-400 border-b-2 border-slate-200">Họ tên</th>
                        <th class="bg-slate-50 p-3.5 font-bold text-slate-400 border-b-2 border-slate-200">Email</th>
                        <th class="bg-slate-50 p-3.5 font-bold text-slate-400 border-b-2 border-slate-200">Quyền hạn</th>
                        <th class="bg-slate-50 p-3.5 font-bold text-slate-400 border-b-2 border-slate-200">Ngày tạo</th>
                        <th class="bg-slate-50 p-3.5 font-bold text-slate-400 border-b-2 border-slate-200 text-center">Active</th>
                        <th class="bg-slate-50 p-3.5 font-bold text-slate-400 border-b-2 border-slate-200 text-center">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?= view('partials/admin_users_table_rows', ['users' => $users]); ?>
                </tbody>
            </table>
        </div>

        <!-- THANH PHÂN TRANG CURSOR -->
        <div class="flex justify-between items-center mt-6 px-2">
            <a href="<?= esc(base_url('admin/users' . (!empty($keyword) ? '?keyword=' . urlencode($keyword) : '')), 'attr') ?>"
               class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-sm font-semibold hover:bg-slate-200 transition-all no-underline shadow-sm">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
                Về đầu danh sách
            </a>

            <?php if (isset($hasNext) && $hasNext): ?>
                <a href="<?= esc(base_url('admin/users?keyword=' . urlencode($keyword ?? '') . '&before_id=' . (int) $nextId), 'attr') ?>"
                   class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-all no-underline shadow-sm">
                    Trang sau
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </a>
            <?php else: ?>
                <span class="px-4 py-2 bg-slate-100 text-slate-400 rounded-xl text-sm font-semibold cursor-not-allowed">
                    Hết dữ liệu
                </span>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
