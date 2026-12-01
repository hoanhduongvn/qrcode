<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="max-w-[1100px] mx-auto my-8 px-6 flex-1 w-full" x-data="qrApp">

    <?php if (session()->getFlashdata('success')): ?>
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-600 rounded-xl text-sm mb-4"><?= esc(session()->getFlashdata('success')); ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="p-3 bg-red-50 border border-red-200 text-red-600 rounded-xl text-sm mb-4"><?= esc(session()->getFlashdata('error')); ?></div>
    <?php endif; ?>

    <?php if ((int) session()->get('user_active') !== 1): ?>
        <div class="p-3 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl text-sm mb-4">
            Tài khoản của bạn chưa được Quản trị viên kích hoạt quyền tạo/chỉnh sửa mã QR. Vui lòng liên hệ Quản trị viên để được cấp quyền.
        </div>
    <?php endif; ?>

    <div class="flex flex-col lg:flex-row gap-6 items-start">

        <!-- FORM TẠO / CẬP NHẬT -->
        <div class="w-full lg:w-[65%] bg-white border border-slate-200 rounded-2xl p-7 shadow-[0_4px_20px_-2px_rgba(0,0,0,0.08)]">
            <div class="text-lg font-bold mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-slate-900">
                <span><?= isset($editItem) ? 'Chỉnh Sửa Mã qrCode' : 'Tạo Mã qrCode Mới'; ?></span>
                <?php if (isset($editItem) && !empty($editItem['short_code'])): ?>
                    <?php $editFullShortUrl = base_url($editItem['short_code']); ?>
                    <a data-edit-shortlink
                       href="<?= esc($editFullShortUrl, 'attr'); ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       title="<?= esc($editFullShortUrl, 'attr'); ?>"
                       class="text-xs font-semibold text-indigo-600 bg-indigo-50 px-2.5 py-1 rounded-lg hover:underline no-underline truncate max-w-[280px]">
                        <?= esc($editFullShortUrl); ?>
                    </a>
                <?php endif; ?>
            </div>

            <form action="<?= isset($editItem) ? base_url('qrcode/update/' . (int) $editItem['id']) : base_url('qrcode/create'); ?>" method="post" @submit="handleSubmit($event)">
                <?= csrf_field(); ?>

                <div class="mb-4">
                    <div class="flex justify-between items-center mb-1.5">
                        <div class="flex items-center gap-1.5">
                            <label class="block font-semibold text-sm text-slate-700">Danh sách các URL / Tài liệu</label>

                            <div class="relative inline-flex items-center"
                                x-data="{ tooltip: false }"
                                @mouseenter="tooltip = true"
                                @mouseleave="tooltip = false">

                                <button type="button"
                                        @click="tooltip = !tooltip"
                                        class="text-slate-400 hover:text-indigo-600 transition-colors cursor-pointer bg-none border-none p-0 flex items-center justify-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                                    </svg>
                                </button>

                                <div x-show="tooltip"
                                    x-transition
                                    style="display: none; width: 240px;"
                                    class="absolute left-0 bottom-full mb-1 p-3 bg-slate-900 text-white text-xs rounded-xl shadow-xl z-50 pointer-events-none leading-relaxed whitespace-normal">
                                    Nhập kiểu tài liệu (ví dụ: PDF, Word, Video...) và dán đường dẫn URL (http:// hoặc https://) tương ứng vào ô bên cạnh. Một qrCode có thể gắn tối đa 5 phiên bản tài liệu khác nhau.
                                    <div class="absolute top-full left-2 border-4 border-transparent border-t-slate-900"></div>
                                </div>
                            </div>
                        </div>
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

                <div class="mb-4">
                    <label class="block font-semibold text-sm mb-1.5 text-slate-700" for="qr_style">Kiểu dáng QR Code</label>
                    <select class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 text-slate-900 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all"
                            id="qr_style"
                            name="qr_style"
                            x-model="form.style">
                        <option value="rounded_finder">Chấm tròn + Mắt thần bo tròn</option>
                        <option value="dots_square_finder">Chấm tròn + Mắt thần vuông</option>
                        <option value="classic">Vuông cổ điển</option>
                        <option value="connected">Đường khối liền nét (Fluid)</option>
                        <option value="full_dots">Chấm tròn toàn bộ</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block font-semibold text-sm mb-1.5 text-slate-700" for="qr_title">Tiêu đề qrCode</label>
                    <input type="text"
                           class="w-full px-4 py-3 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 text-slate-900 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all"
                           id="qr_title"
                           name="qr_title"
                           maxlength="255"
                           x-model="form.title"
                           placeholder="Nhập tên gợi nhớ..."
                           required>
                </div>

                <?php if (isset($editItem)): ?>
                    <div class="flex flex-col sm:flex-row gap-3 w-full">
                        <button type="submit"
                                :disabled="submitting"
                                :class="submitting ? 'opacity-60 cursor-not-allowed' : 'hover:bg-indigo-700 cursor-pointer'"
                                class="inline-flex items-center justify-center gap-2 px-5 py-3 text-sm font-semibold rounded-xl bg-indigo-600 text-white transition-all w-full border-none shadow-sm">
                            <span x-text="submitting ? 'Đang lưu...' : 'Lưu Cập Nhật'">Lưu Cập Nhật</span>
                        </button>
                        <a href="<?= base_url('qrcode'); ?>"
                           class="inline-flex items-center justify-center gap-2 px-5 py-3 text-sm font-semibold rounded-xl bg-white border-[1.5px] border-indigo-200 text-indigo-600 hover:bg-indigo-50 transition-all sm:w-auto whitespace-nowrap cursor-pointer no-underline text-center">
                            + Tạo mã mới
                        </a>
                    </div>
                    <p x-show="hasUnsavedChanges" style="display: none;" class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl p-3 mt-2 leading-relaxed">
                        Bạn vừa thay đổi nội dung hoặc kiểu dáng — bấm <strong>Lưu Cập Nhật</strong> để lưu lại cho mã QR này.
                    </p>
                <?php else: ?>
                    <div class="flex flex-col sm:flex-row gap-3 w-full">
                        <button type="submit"
                                :disabled="submitting"
                                :class="submitting ? 'bg-slate-300 text-slate-500 cursor-not-allowed' : 'bg-indigo-600 text-white hover:bg-indigo-700 cursor-pointer shadow-sm'"
                                class="inline-flex items-center justify-center gap-2 px-5 py-3 text-sm font-semibold rounded-xl transition-all w-full border-none">
                            <span x-text="submitting ? 'Đang tạo mã QR...' : 'Tạo Mã QR Code'">Tạo Mã QR Code</span>
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <!-- PREVIEW QR CODE -->
        <div class="w-full lg:w-[35%] bg-white border border-slate-200 rounded-2xl p-7 shadow-[0_4px_20px_-2px_rgba(0,0,0,0.08)]">
            <div class="flex flex-col items-center justify-center p-6 bg-slate-50 rounded-2xl border-2 border-dashed border-slate-200 min-h-[354px] text-center">
                <div x-show="hasQrCode" class="w-full flex flex-col items-center" style="display: none;" :style="hasQrCode ? 'display: flex;' : 'display: none;'">
                    <div class="bg-white p-3 rounded-2xl border border-slate-200 mb-4 w-40 h-40 flex items-center justify-center [&>svg]:w-full [&>svg]:h-full"
                         id="qrCodeContainer"
                         x-html="mainQrImage">
                    </div>
                    <template x-if="!isSamplePreview">
                        <div class="flex flex-col sm:flex-row gap-2 w-full">
                            <button type="button"
                                    class="inline-flex items-center justify-center gap-2 px-3 py-2 text-xs font-semibold rounded-xl bg-emerald-500 text-white hover:bg-emerald-600 transition-all w-full cursor-pointer border-none shadow-sm"
                                    @click="downloadMainPNG"
                                    x-text="btnPngText"></button>
                            <button type="button"
                                    class="inline-flex items-center justify-center gap-2 px-3 py-2 text-xs font-semibold rounded-xl bg-transparent border-[1.5px] border-slate-200 text-slate-900 hover:bg-slate-100 transition-all w-full cursor-pointer"
                                    @click="downloadMainSVG">Tải SVG</button>
                        </div>
                    </template>
                    <template x-if="isSamplePreview">
                        <p class="text-xs text-slate-500 mt-1">Xem trước kiểu dáng mẫu — bấm <strong>Tạo Mã QR Code</strong> để tạo mã thật và tải về.</p>
                    </template>
                </div>
                <div x-show="!hasQrCode" class="text-slate-400 text-sm" :style="hasQrCode ? 'display: none;' : 'display: block;'">
                    <p>Mã QR Code sau khi tạo sẽ hiển thị xem trước tại đây</p>
                </div>
            </div>
        </div>
    </div>

    <!-- BẢNG DANH SÁCH MÃ QR GẦN ĐÂY -->
    <div class="bg-white border border-slate-200 rounded-2xl p-7 shadow-[0_4px_20px_-2px_rgba(0,0,0,0.08)] mt-8">
        <div class="flex justify-between items-center mb-5">
            <div class="text-lg font-bold text-slate-900">qrCode bạn vừa tạo gần đây</div>
            <a href="<?= base_url('qrcode/list'); ?>" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 transition-colors no-underline flex items-center gap-1">
                Xem toàn bộ danh sách &amp; tìm kiếm &rarr;
            </a>
        </div>

        <div class="overflow-x-auto mt-2">
            <table class="w-full border-collapse text-sm text-left qr-table">
                <thead>
                    <tr>
                        <th class="bg-slate-50 p-3.5 font-bold text-slate-400 border-b-2 border-slate-200">Tiêu đề</th>
                        <th class="bg-slate-50 p-3.5 font-bold text-slate-400 border-b-2 border-slate-200">Mã QR</th>
                        <th class="bg-slate-50 p-3.5 font-bold text-slate-400 border-b-2 border-slate-200">Kiểu dáng</th>
                        <th class="bg-slate-50 p-3.5 font-bold text-slate-400 border-b-2 border-slate-200">Ngày tạo</th>
                        <th class="bg-slate-50 p-3.5 font-bold text-slate-400 border-b-2 border-slate-200 text-center">Hành động</th>
                    </tr>
                </thead>
                <tbody id="qrTableBody">
                    <?= view('partials/qrcode_table_rows', ['historyList' => $historyList]); ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL XEM NHANH MÃ QR -->
    <template x-teleport="body">
        <div class="fixed inset-0 w-full h-full bg-slate-900/60 backdrop-blur-sm z-50 flex justify-center items-center p-4"
             x-show="modal.show"
             @click.self="closeModal()"
             @keydown.escape.window="closeModal()"
             style="display: none;">
            <div class="bg-white w-full max-w-xs rounded-2xl p-6 shadow-2xl text-center relative">
                <div class="flex justify-between items-center mb-4">
                    <span class="text-base font-bold text-slate-900 truncate pr-2" x-text="modal.title">Xem Mã QR</span>
                    <button type="button" class="bg-none border-none text-xl text-slate-400 cursor-pointer p-1 hover:text-red-500 leading-none" @click="closeModal()">&times;</button>
                </div>
                <div class="flex flex-col items-center gap-4">
                    <div class="bg-white p-4 border border-slate-200 rounded-xl w-[220px] h-[220px] flex items-center justify-center mx-auto overflow-hidden [&>div]:w-full [&>div]:h-full [&>svg]:w-full [&>svg]:h-full"
                         x-html="modal.imageContent">
                    </div>
                    <div class="flex gap-3 w-full mt-2">
                        <button type="button" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold rounded-xl bg-emerald-500 text-white hover:bg-emerald-600 transition-all w-full cursor-pointer border-none shadow-sm" @click="downloadModalPNG()" x-text="modal.btnPngText"></button>
                        <button type="button" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold rounded-xl bg-transparent border-[1.5px] border-slate-200 text-slate-900 hover:bg-slate-100 transition-all w-full cursor-pointer" @click="downloadModalSVG()">Tải về SVG</button>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <?= view('partials/shortcode_edit_modal'); ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php
    $autoPreviewImage = '';
    $autoPreviewTitle = '';
    $autoPreviewStyle = 'rounded_finder';
    $defaultRows      = [['name' => '', 'url' => '']];
    $autoPreviewLinks = $defaultRows;

    if (isset($editItem) && !empty($editItem)) {
        $autoPreviewImage = $qrCode_img ?? $editItem['qr_image'] ?? '';
        $autoPreviewTitle = $qr_title ?? $editItem['title'] ?? '';
        $autoPreviewStyle = $qr_style ?? $editItem['style'] ?? 'rounded_finder';
        $autoPreviewLinks = !empty($qr_links) ? $qr_links : $defaultRows;
    }

    $initData = [
        'baseUrl'      => rtrim(base_url(), '/'),
        'editId'       => isset($editItem['id']) ? (int) $editItem['id'] : null,
        'initialTitle' => $autoPreviewTitle,
        'initialStyle' => $autoPreviewStyle,
        'initialImage' => $autoPreviewImage,
        'initialLinks' => $autoPreviewLinks,
    ];
?>
<script>
window.serverQrConfig = <?= json_encode($initData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

document.addEventListener('alpine:init', () => {
    Alpine.data('qrApp', () => ({
        baseUrl: window.serverQrConfig.baseUrl,
        editId: window.serverQrConfig.editId,
        savedSnapshot: '',
        submitting: false,
        presetTypes: ['PDF', 'DOC', 'XLS', 'PPT', 'ZIP', 'RAR', 'MP4', 'MP3', 'IMG', 'WEB', 'FOLDER', 'DOCs'],
        form: {
            title: window.serverQrConfig.initialTitle,
            style: window.serverQrConfig.initialStyle,
            links: (window.serverQrConfig.initialLinks && window.serverQrConfig.initialLinks.length > 0)
                ? window.serverQrConfig.initialLinks
                : [{ name: '', url: '' }]
        },
        mainQrImage: window.serverQrConfig.initialImage,
        isSamplePreview: false,
        btnPngText: 'Tải file PNG',

        init() {
            if (this.editId) {
                this.savedSnapshot = this.getFormSnapshot();
            }
            // Chỉ xem trước khi người dùng thay đổi kiểu dáng; không ghi đè mã QR thật vừa tạo/đang sửa
            this.$watch('form.style', () => this.updateLivePreview());
        },

        getFormSnapshot() {
            return JSON.stringify({
                title: (this.form.title || '').trim().toLowerCase(),
                style: this.form.style || '',
                links: (this.form.links || []).map(l => ({
                    name: (l.name || '').trim(),
                    url: (l.url || '').trim()
                }))
            });
        },

        get hasUnsavedChanges() {
            return !!this.editId && this.savedSnapshot !== '' && this.getFormSnapshot() !== this.savedSnapshot;
        },

        handleSubmit(event) {
            if (this.submitting) {
                event.preventDefault();
                return;
            }
            this.submitting = true;
        },

        addLinkRow() {
            if (this.form.links.length < 5) {
                this.form.links.push({ name: '', url: '' });
            } else {
                alert('Bạn chỉ được phép thêm tối đa 5 URL đích!');
            }
        },

        removeLinkRow(index) {
            if (this.form.links.length > 1) {
                this.form.links.splice(index, 1);
            }
        },

        updateLivePreview() {
            const csrfHeader = document.querySelector('meta[name="csrf-header"]')?.content || 'X-CSRF-TOKEN';
            const csrfToken  = document.querySelector('meta[name="csrf-token"]')?.content || '';

            fetch(this.baseUrl + '/qrcode/preview-ajax', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    [csrfHeader]: csrfToken
                },
                body: JSON.stringify({
                    qr_style: this.form.style,
                    edit_id: this.editId
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.csrf_hash) {
                    const meta = document.querySelector('meta[name="csrf-token"]');
                    if (meta) meta.content = data.csrf_hash;
                }
                if (data.status === 'success') {
                    this.mainQrImage = data.qr_image;
                    this.isSamplePreview = !!data.is_sample;
                }
            })
            .catch(err => console.error('Preview error:', err));
        },

        get hasQrCode() {
            return this.mainQrImage && this.mainQrImage.trim().length > 0;
        },

        modal: {
            show: false,
            title: 'Xem Mã QR',
            safeTitle: 'qrcode',
            svgString: '',
            imageContent: '<span class="text-xs text-slate-400">Đang tải...</span>',
            btnPngText: 'Tải về PNG'
        },

        toSlug(str) {
            if (!str) return 'qrcode';
            str = str.toLowerCase();
            str = str.replace(/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/g, 'a');
            str = str.replace(/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/g, 'e');
            str = str.replace(/(ì|í|ị|ỉ|ĩ)/g, 'i');
            str = str.replace(/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/g, 'o');
            str = str.replace(/(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)/g, 'u');
            str = str.replace(/(ỳ|ý|ỵ|ỷ|ỹ)/g, 'y');
            str = str.replace(/(đ)/g, 'd');
            str = str.replace(/[^a-z0-9\s-]/g, '');
            str = str.replace(/\s+/g, '-').trim();
            return str || 'qrcode';
        },

        downloadMainPNG() {
            const container = document.getElementById('qrCodeContainer');
            if (!container) return;
            const svgElement = container.querySelector('svg');
            if (!svgElement) return;

            this.btnPngText = 'Đang xử lý...';
            const svgString = new XMLSerializer().serializeToString(svgElement);
            const svgBlob = new Blob([svgString], { type: 'image/svg+xml;charset=utf-8' });
            const blobURL = URL.createObjectURL(svgBlob);

            const img = new Image();
            img.onload = () => {
                const canvas = document.createElement('canvas');
                canvas.width = 1000;
                canvas.height = 1000;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, 1000, 1000);
                ctx.drawImage(img, 0, 0, 1000, 1000);

                const fileName = this.toSlug(this.form.title) + '.png';
                const a = document.createElement('a');
                a.href = canvas.toDataURL('image/png');
                a.download = fileName;
                document.body.appendChild(a);
                a.click();
                setTimeout(() => {
                    document.body.removeChild(a);
                    URL.revokeObjectURL(blobURL);
                    this.btnPngText = 'Tải file PNG';
                }, 100);
            };
            img.src = blobURL;
        },

        downloadMainSVG() {
            const container = document.getElementById('qrCodeContainer');
            if (!container) return;
            const svgElement = container.querySelector('svg');
            if (!svgElement) return;

            const fileName = this.toSlug(this.form.title) + '.svg';
            const svgString = new XMLSerializer().serializeToString(svgElement);
            const blob = new Blob([svgString], { type: 'image/svg+xml;charset=utf-8' });
            const blobUrl = URL.createObjectURL(blob);

            const a = document.createElement('a');
            a.href = blobUrl;
            a.download = fileName;
            document.body.appendChild(a);
            a.click();
            setTimeout(() => { document.body.removeChild(a); URL.revokeObjectURL(blobUrl); }, 100);
        },

        openModal(id, title) {
            this.modal.title = title || 'qrcode';
            this.modal.imageContent = '<span class="text-xs text-slate-400">Đang tải...</span>';
            this.modal.show = true;

            fetch(this.baseUrl + '/qrcode/get-json/' + encodeURIComponent(id), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    this.modal.svgString = data.qr_image_base64;
                    this.modal.safeTitle = data.safe_title || this.toSlug(data.title);
                    this.modal.imageContent = `<div class="w-full h-full flex items-center justify-center [&>svg]:w-full [&>svg]:h-full">${this.modal.svgString}</div>`;
                } else {
                    this.modal.imageContent = '<span class="text-xs text-red-500">Không thể tải mã QR</span>';
                }
            })
            .catch(() => {
                this.modal.imageContent = '<span class="text-xs text-red-500">Lỗi kết nối</span>';
            });
        },

        closeModal() {
            this.modal.show = false;
        },

        downloadModalPNG() {
            if (!this.modal.svgString) return;
            this.modal.btnPngText = 'Đang xử lý...';
            const svgBlob = new Blob([this.modal.svgString], { type: 'image/svg+xml;charset=utf-8' });
            const blobURL = URL.createObjectURL(svgBlob);

            const img = new Image();
            img.onload = () => {
                const canvas = document.createElement('canvas');
                canvas.width = 1000;
                canvas.height = 1000;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, 1000, 1000);
                ctx.drawImage(img, 0, 0, 1000, 1000);

                const a = document.createElement('a');
                a.href = canvas.toDataURL('image/png');
                a.download = this.modal.safeTitle + '.png';
                document.body.appendChild(a);
                a.click();
                setTimeout(() => {
                    document.body.removeChild(a);
                    URL.revokeObjectURL(blobURL);
                    this.modal.btnPngText = 'Tải về PNG';
                }, 100);
            };
            img.src = blobURL;
        },

        downloadModalSVG() {
            if (!this.modal.svgString) return;
            const blob = new Blob([this.modal.svgString], { type: 'image/svg+xml;charset=utf-8' });
            const blobUrl = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = blobUrl;
            a.download = this.modal.safeTitle + '.svg';
            document.body.appendChild(a);
            a.click();
            setTimeout(() => { document.body.removeChild(a); URL.revokeObjectURL(blobUrl); }, 100);
        },

        shortCodeModal: {
            show: false,
            id: 0,
            title: '',
            code: '',
            originalCode: '',
            clicks: 0,
            saving: false,
            error: ''
        },

        openShortCodeModal(el) {
            this.shortCodeModal.id = Number(el.dataset.id) || 0;
            this.shortCodeModal.title = el.dataset.title || '';
            this.shortCodeModal.code = el.dataset.code || '';
            this.shortCodeModal.originalCode = el.dataset.code || '';
            this.shortCodeModal.clicks = Number(el.dataset.clicks) || 0;
            this.shortCodeModal.error = '';
            this.shortCodeModal.saving = false;
            this.shortCodeModal.show = true;
            this.$nextTick(() => {
                if (this.$refs.shortCodeInput) {
                    this.$refs.shortCodeInput.focus();
                    this.$refs.shortCodeInput.select();
                }
            });
        },

        closeShortCodeModal() {
            if (this.shortCodeModal.saving) return;
            this.shortCodeModal.show = false;
            this.shortCodeModal.error = '';
        },

        saveShortCode() {
            if (this.shortCodeModal.saving) return;
            const code = (this.shortCodeModal.code || '').trim();
            this.shortCodeModal.error = '';

            if (code.length < 4 || code.length > 64) {
                this.shortCodeModal.error = 'Mã rút gọn phải có độ dài từ 4 đến 64 ký tự.';
                return;
            }
            if (!/^[a-zA-Z0-9](?:[a-zA-Z0-9_-]{2,62})[a-zA-Z0-9]$/.test(code)) {
                this.shortCodeModal.error = 'Chỉ được dùng chữ không dấu (a-z, A-Z), số (0-9), dấu (-) hoặc (_); bắt đầu và kết thúc bằng chữ hoặc số.';
                return;
            }

            const csrfHeader = document.querySelector('meta[name="csrf-header"]')?.content || 'X-CSRF-TOKEN';
            const csrfToken  = document.querySelector('meta[name="csrf-token"]')?.content || '';
            this.shortCodeModal.saving = true;

            fetch(this.baseUrl + '/qrcode/update-shortcode/' + encodeURIComponent(this.shortCodeModal.id), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    [csrfHeader]: csrfToken
                },
                body: JSON.stringify({ short_code: code })
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (data.csrf_hash) {
                    const meta = document.querySelector('meta[name="csrf-token"]');
                    if (meta) meta.content = data.csrf_hash;
                }
                if (res.ok && data.status === 'success') {
                    const row = document.querySelector('tr[data-qr-row="' + this.shortCodeModal.id + '"]');
                    if (row) {
                        const linkEl = row.querySelector('[data-qr-link]');
                        if (linkEl) {
                            linkEl.href = data.full_url;
                            linkEl.title = data.full_url;
                            linkEl.textContent = data.full_url;
                        }
                        const copyBtn = row.querySelector('[data-qr-copy]');
                        if (copyBtn) copyBtn.dataset.copyUrl = data.full_url;
                        const editBtn = row.querySelector('[data-qr-edit-code]');
                        if (editBtn) editBtn.dataset.code = data.short_code;
                        const thumbEl = row.querySelector('[data-qr-thumb]');
                        if (thumbEl && data.qr_image) thumbEl.innerHTML = data.qr_image;
                    }
                    if (this.editId === this.shortCodeModal.id) {
                        if (data.qr_image) {
                            this.mainQrImage = data.qr_image;
                            this.isSamplePreview = false;
                        }
                        const headerLink = document.querySelector('[data-edit-shortlink]');
                        if (headerLink && data.full_url) {
                            headerLink.href = data.full_url;
                            headerLink.title = data.full_url;
                            headerLink.textContent = data.full_url;
                        }
                    }
                    this.shortCodeModal.saving = false;
                    this.shortCodeModal.show = false;
                    window.dispatchEvent(new CustomEvent('show-toast', { detail: { message: data.message || 'Đã cập nhật mã rút gọn thành công!' } }));
                } else {
                    this.shortCodeModal.saving = false;
                    if ((res.status === 401 || res.status === 403) && !data.message) {
                        this.shortCodeModal.error = 'Phiên làm việc hoặc mã bảo mật đã hết hạn. Vui lòng tải lại trang và thử lại.';
                    } else {
                        this.shortCodeModal.error = data.message || 'Không thể cập nhật mã rút gọn.';
                    }
                }
            })
            .catch(() => {
                this.shortCodeModal.saving = false;
                this.shortCodeModal.error = 'Lỗi kết nối máy chủ. Vui lòng thử lại.';
            });
        }
    }));
});
</script>
<?= $this->endSection() ?>
