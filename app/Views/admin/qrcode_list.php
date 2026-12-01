<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>

<div class="max-w-[1100px] mx-auto my-8 px-6 flex-1 w-full" x-data="qrListApp">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-600 rounded-xl text-sm mb-4"><?= esc(session()->getFlashdata('success')); ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="p-3 bg-red-50 border border-red-200 text-red-600 rounded-xl text-sm mb-4"><?= esc(session()->getFlashdata('error')); ?></div>
    <?php endif; ?>

    <!-- THANH TIÊU ĐỀ VÀ TÌM KIẾM -->
    <div class="bg-white border border-slate-200 rounded-2xl p-7 shadow-[0_4px_20px_-2px_rgba(0,0,0,0.08)] mb-8">

        <div class="flex items-center justify-between sm:justify-center gap-4 mb-6">
            <h1 class="text-lg font-bold text-slate-900 m-0">qrCode Toàn Hệ Thống</h1>
            <a href="<?= base_url('qrcode'); ?>" class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 text-white rounded-xl text-sm font-semibold hover:bg-indigo-700 transition-all no-underline shadow-sm">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Tạo qrCode
            </a>
        </div>

        <!-- Form Tìm kiếm toàn hệ thống -->
        <div class="flex flex-col sm:flex-row justify-between items-center gap-4 mb-6">
            <form action="<?= base_url('admin/qrcode/list'); ?>" method="get" class="flex gap-2 w-full">
                <input type="text"
                       name="keyword"
                       maxlength="150"
                       value="<?= esc($keyword ?? '') ?>"
                       placeholder="Tìm theo tiêu đề, đường dẫn, tên thành viên..."
                       class="px-4 py-2.5 border-[1.5px] border-slate-200 rounded-xl text-sm bg-neutral-50 text-slate-900 focus:outline-none focus:border-indigo-600 focus:bg-white transition-all w-full sm:w-96">

                <button type="submit" title="Tìm kiếm" class="px-4 py-2.5 bg-indigo-600 text-white rounded-xl text-sm font-semibold hover:bg-slate-700 transition-all cursor-pointer border-none shadow-sm inline-flex items-center justify-center">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>
            </form>
        </div>

        <!-- BẢNG DANH SÁCH TOÀN HỆ THỐNG -->
        <div class="overflow-x-auto mt-2">
            <table class="w-full border-collapse text-sm text-left qr-table">
                <thead>
                    <tr>
                        <th class="bg-slate-50 p-3.5 font-bold text-slate-400 border-b-2 border-slate-200">Tiêu đề</th>
                        <th class="bg-slate-50 p-3.5 font-bold text-slate-400 border-b-2 border-slate-200">User</th>
                        <th class="bg-slate-50 p-3.5 font-bold text-slate-400 border-b-2 border-slate-200">Ngày tạo</th>
                        <th class="bg-slate-50 p-3.5 font-bold text-slate-400 border-b-2 border-slate-200 text-center">Hành động</th>
                    </tr>
                </thead>
                <tbody id="qrTableBody">
                    <?= view('partials/admin_qrcode_table_rows', ['historyList' => $historyList]); ?>
                </tbody>
            </table>
        </div>

        <!-- THANH PHÂN TRANG CURSOR -->
        <div class="flex justify-between items-center mt-6 px-2">
            <a href="<?= esc(base_url('admin/qrcode/list' . (!empty($keyword) ? '?keyword=' . urlencode($keyword) : '')), 'attr') ?>"
               class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-sm font-semibold hover:bg-slate-200 transition-all no-underline shadow-sm">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
                Về đầu danh sách
            </a>

            <?php if (isset($hasNext) && $hasNext): ?>
                <a href="<?= esc(base_url('admin/qrcode/list?keyword=' . urlencode($keyword ?? '') . '&before_id=' . (int) $nextId), 'attr') ?>"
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

    <!-- MODAL XEM NHANH MÃ QR -->
    <template x-teleport="body">
        <div class="fixed inset-0 w-full h-full bg-slate-900/60 backdrop-blur-sm z-50 flex justify-center items-center p-4"
             x-show="modal.show"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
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
                        <button type="button"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold rounded-xl bg-emerald-500 text-white hover:bg-emerald-600 transition-all w-full cursor-pointer border-none shadow-sm"
                                @click="downloadModalPNG()"
                                x-text="modal.btnPngText"></button>
                        <button type="button"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold rounded-xl bg-transparent border-[1.5px] border-slate-200 text-slate-900 hover:bg-slate-100 transition-all w-full cursor-pointer"
                                @click="downloadModalSVG()">Tải về SVG</button>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <?= view('partials/shortcode_edit_modal'); ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('qrListApp', () => ({
        baseUrl: <?= json_encode(rtrim(base_url(), '/'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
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
        openModal(id, title) {
            this.modal.title = title || 'qrcode';
            this.modal.imageContent = '<span class="text-xs text-slate-400">Đang tải...</span>';
            this.modal.show = true;

            fetch(this.baseUrl + '/admin/qrcode/get-json/' + encodeURIComponent(id), {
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

            fetch(this.baseUrl + '/admin/qrcode/update-shortcode/' + encodeURIComponent(this.shortCodeModal.id), {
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
