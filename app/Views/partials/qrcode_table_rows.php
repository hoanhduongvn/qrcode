<?php if (!empty($historyList)): ?>
    <?php foreach ($historyList as $item): ?>
    <?php $shortUrl = $item['short_url'] ?? $item['short_code'] ?? ''; ?>
    <?php $fullShortUrl = base_url($shortUrl); ?>
    <tr class="hover:bg-slate-50 transition-colors" data-qr-row="<?= (int) $item['id'] ?>">
        <td class="p-3.5 border-b border-slate-200 align-middle">
            <div class="font-semibold text-slate-900"><?= esc($item['title']) ?></div>
            <div class="text-xs text-indigo-600 mt-1 flex items-center gap-1.5" x-data="{ copied: false }">
                <a data-qr-link href="<?= esc($fullShortUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="hover:underline truncate max-w-[280px] inline-block font-medium" title="<?= esc($fullShortUrl, 'attr') ?>"><?= esc($fullShortUrl) ?></a>
                <button type="button"
                        data-qr-copy
                        data-copy-url="<?= esc($fullShortUrl, 'attr') ?>"
                        @click="
                            navigator.clipboard.writeText($el.dataset.copyUrl);
                            copied = true;
                            $dispatch('show-toast', 'Đã sao chép vào bộ nhớ tạm');
                            setTimeout(() => copied = false, 1500);
                        "
                        class="text-slate-400 hover:text-indigo-600 p-1 rounded transition-all cursor-pointer border-none bg-transparent inline-flex items-center"
                        title="Sao chép liên kết">
                    <svg x-show="!copied" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                    </svg>
                    <svg x-show="copied" style="display: none;" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </button>
                <?php if ((int) session()->get('user_active') === 1 && $shortUrl !== ''): ?>
                    <button type="button"
                            data-qr-edit-code
                            data-id="<?= (int) $item['id'] ?>"
                            data-code="<?= esc($shortUrl, 'attr') ?>"
                            data-title="<?= esc($item['title'], 'attr') ?>"
                            data-clicks="<?= (int) ($item['total_clicks'] ?? 0) ?>"
                            @click="openShortCodeModal($el)"
                            class="text-slate-400 hover:text-indigo-600 p-1 rounded transition-all cursor-pointer border-none bg-transparent inline-flex items-center"
                            title="Chỉnh sửa mã rút gọn (Shortcode)">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                        </svg>
                    </button>
                <?php endif; ?>
                <span class="inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-0.5 bg-slate-100 text-slate-600 rounded-full" title="Tổng số lượt quét">
                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                    </svg>
                    <?= isset($item['total_clicks']) ? number_format((int) $item['total_clicks']) : '0'; ?> lượt quét
                </span>
            </div>
        </td>

        <td class="p-3.5 border-b border-slate-200 align-middle">
            <button type="button"
                    data-id="<?= (int) $item['id']; ?>"
                    data-title="<?= esc($item['title'], 'attr'); ?>"
                    @click="openModal($el.dataset.id, $el.dataset.title)"
                    class="block w-12 h-12 bg-white p-1 border border-slate-200 rounded-lg hover:border-indigo-500 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all overflow-hidden flex items-center justify-center cursor-pointer"
                    title="Xem QR Code">
                <div data-qr-thumb class="w-full h-full flex items-center justify-center [&>svg]:w-full [&>svg]:h-full">
                    <?= $item['qr_image'] ?? ''; ?>
                </div>
            </button>
        </td>
        <td class="p-3.5 border-b border-slate-200 align-middle"><span class="text-xs bg-slate-100 text-slate-700 px-2 py-1 rounded-md"><?= esc($item['style']); ?></span></td>
        <td class="p-3.5 border-b border-slate-200 text-slate-400 text-xs align-middle"><?= date('d/m/Y H:i', strtotime($item['created_at'])); ?></td>
        <td class="p-3.5 border-b border-slate-200 text-center align-middle">
            <div class="inline-flex items-center justify-center gap-2">
                <button type="button"
                        data-id="<?= (int) $item['id']; ?>"
                        data-title="<?= esc($item['title'], 'attr'); ?>"
                        @click="openModal($el.dataset.id, $el.dataset.title)"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 transition-colors bg-transparent border-none cursor-pointer"
                        title="Xem QR Code">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                </button>
                <a href="<?= base_url('qrcode/edit/' . (int) $item['id']); ?>" class="p-1.5 rounded-lg text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 transition-colors" title="Chỉnh sửa">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                </a>
                <form action="<?= base_url('qrcode/delete/' . (int) $item['id']); ?>" method="post" class="inline" onsubmit="return confirm('Bạn có chắc muốn xóa mã QR này không?');">
                    <?= csrf_field(); ?>
                    <button type="submit" class="p-1.5 rounded-lg text-red-600 hover:bg-red-50 transition-colors bg-transparent border-none cursor-pointer inline-flex items-center" title="Xóa">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                    </button>
                </form>
            </div>
        </td>
    </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr><td colspan="5" class="text-center text-slate-400 p-4 border-b border-slate-200">Bạn chưa lưu mã QR nào trong hệ thống.</td></tr>
<?php endif; ?>
