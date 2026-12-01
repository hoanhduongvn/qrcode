<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="max-w-2xl mx-auto py-10 px-4" x-data="adminQrEditApp">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-bold text-slate-800">Chỉnh sửa Mã QR (Quản trị)</h2>
            <a href="<?= base_url('admin/qrcode/list') ?>" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800 no-underline">
                &larr; Quay lại danh sách
            </a>
        </div>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-600 rounded-xl text-sm">
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
        <?php endif; ?>

        <form action="<?= base_url('admin/qrcode/edit/' . (int) $item['id']) ?>" method="post" class="space-y-4">
            <?= csrf_field() ?>

            <!-- Danh sách các URL / Tài liệu động -->
            <div>
                <div class="flex justify-between items-center mb-1.5">
                    <label class="block font-semibold text-sm text-slate-700">Danh sách các URL / Tài liệu</label>
                    <button type="button" @click="addLinkRow()" x-show="form.links.length < 5" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 bg-none border-none cursor-pointer">
                        + Thêm tài liệu
                    </button>
                </div>

                <div class="space-y-2.5 max-h-[260px] overflow-y-auto pr-1">
                    <template x-for="(item, index) in form.links" :key="index">
                        <div class="flex flex-col sm:flex-row gap-2 items-center">
                            <input type="url"
                                   x-model="item.url"
                                   maxlength="2048"
                                   placeholder="https://example.com..."
                                   class="w-full sm:flex-1 px-3 py-2.5 border-[1.5px] border-slate-200 rounded-xl text-xs bg-neutral-50 text-slate-900 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all"
                                   required>
                            <select x-model="item.name"
                                    class="w-full sm:w-[25%] px-3 py-2.5 border-[1.5px] border-slate-200 rounded-xl text-xs bg-neutral-50 text-slate-900 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all"
                                    required>
                                <option value="" disabled>-- Kiểu tài liệu --</option>
                                <template x-if="item.name && !presetTypes.includes(item.name)">
                                    <option :value="item.name" x-text="item.name"></option>
                                </template>
                                <option value="PDF">PDF</option>
                                <option value="DOC">DOC</option>
                                <option value="XLS">XLS</option>
                                <option value="PPT">PPT</option>
                                <option value="ZIP">ZIP</option>
                                <option value="RAR">RAR</option>
                                <option value="MP4">MP4</option>
                                <option value="MP3">MP3</option>
                                <option value="IMG">IMG</option>
                                <option value="WEB">WEB</option>
                                <option value="FOLDER">FOLDER</option>
                                <option value="DOCs">Khác</option>
                            </select>

                            <button type="button" @click="removeLinkRow(index)" x-show="form.links.length > 1" class="text-red-500 hover:text-red-700 p-1 text-base bg-none border-none cursor-pointer self-center">&times;</button>
                        </div>
                    </template>
                </div>
                <input type="hidden" name="qr_links_json" :value="JSON.stringify(form.links)">
            </div>

            <!-- Kiểu dáng Style -->
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Kiểu dáng (Style)</label>
                <select name="style" x-model="form.style" class="w-full px-4 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-indigo-500 text-sm bg-white">
                    <option value="rounded_finder">Chấm tròn + Mắt thần bo tròn</option>
                    <option value="dots_square_finder">Chấm tròn + Mắt thần vuông</option>
                    <option value="classic">Vuông cổ điển</option>
                    <option value="connected">Đường khối liền nét (Fluid)</option>
                    <option value="full_dots">Chấm tròn toàn bộ</option>
                </select>
            </div>

            <!-- Tiêu đề QR -->
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Tiêu đề qrCode</label>
                <input type="text" name="title" maxlength="255" x-model="form.title" required
                       class="w-full px-4 py-2 border border-slate-300 rounded-xl focus:outline-none focus:border-indigo-500 text-sm">
            </div>

            <!-- Nút hành động -->
            <div class="pt-4 flex items-center justify-end gap-3">
                <a href="<?= base_url('admin/qrcode/list') ?>" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-sm font-semibold hover:bg-slate-200 no-underline">
                    Hủy bỏ
                </a>
                <button type="submit" class="px-5 py-2 bg-indigo-600 text-white rounded-xl text-sm font-semibold hover:bg-indigo-700 shadow-sm cursor-pointer border-none">
                    Lưu thay đổi
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php
    $adminEditConfig = [
        'title' => (string) ($item['title'] ?? ''),
        'style' => (string) ($item['style'] ?? 'rounded_finder'),
        'links' => !empty($links)
            ? array_values(array_map(static fn ($l) => ['name' => (string) ($l['link_name'] ?? ''), 'url' => (string) ($l['original_url'] ?? '')], $links))
            : [['name' => '', 'url' => '']],
    ];
?>
<script>
window.adminQrEditConfig = <?= json_encode($adminEditConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

document.addEventListener('alpine:init', () => {
    Alpine.data('adminQrEditApp', () => ({
        presetTypes: ['PDF', 'DOC', 'XLS', 'PPT', 'ZIP', 'RAR', 'MP4', 'MP3', 'IMG', 'WEB', 'FOLDER', 'DOCs'],
        form: {
            title: window.adminQrEditConfig.title,
            style: window.adminQrEditConfig.style,
            links: window.adminQrEditConfig.links
        },
        addLinkRow() {
            if (this.form.links.length < 5) {
                this.form.links.push({ name: '', url: '' });
            } else {
                alert('Chỉ được phép gắn tối đa 5 URL đích!');
            }
        },
        removeLinkRow(index) {
            if (this.form.links.length > 1) {
                this.form.links.splice(index, 1);
            }
        }
    }));
});
</script>
<?= $this->endSection() ?>
