<!-- MODAL AJAX CHỈNH SỬA MÃ RÚT GỌN (SHORTCODE) -->
<template x-teleport="body">
    <div class="fixed inset-0 w-full h-full bg-slate-900/60 backdrop-blur-sm z-50 flex justify-center items-center p-4"
         x-show="shortCodeModal.show"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         @click.self="closeShortCodeModal()"
         @keydown.escape.window="closeShortCodeModal()"
         style="display: none;">

        <div class="bg-white w-full max-w-md rounded-2xl p-6 shadow-2xl text-left relative">
            <div class="flex justify-between items-start gap-3 mb-4">
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-slate-900 m-0">Chỉnh sửa mã rút gọn (Shortcode)</h3>
                    <p class="text-xs text-slate-500 mt-0.5 truncate" x-text="shortCodeModal.title"></p>
                </div>
                <button type="button"
                        class="bg-none border-none text-xl text-slate-400 cursor-pointer p-1 hover:text-red-500 leading-none shrink-0"
                        @click="closeShortCodeModal()">&times;</button>
            </div>

            <form @submit.prevent="saveShortCode()">
                <div class="mb-3">
                    <div class="flex justify-between items-center mb-1.5">
                        <label class="block font-semibold text-xs text-slate-700">Đường dẫn rút gọn mới</label>
                        <span class="text-[11px] font-medium text-slate-400" x-text="(shortCodeModal.code || '').trim().length + '/64 ký tự'"></span>
                    </div>

                    <div class="flex items-center border-[1.5px] border-slate-200 rounded-xl bg-neutral-50 focus-within:border-indigo-600 focus-within:bg-white transition-all overflow-hidden">
                        <span class="pl-3 pr-1 py-2.5 text-xs text-slate-400 font-medium select-none shrink-0" x-text="baseUrl + '/'"></span>
                        <input type="text"
                               x-ref="shortCodeInput"
                               x-model="shortCodeModal.code"
                               minlength="4"
                               maxlength="64"
                               autocomplete="off"
                               spellcheck="false"
                               placeholder="vi-du-hoinghi-2026"
                               class="w-full py-2.5 pr-3 pl-0.5 text-xs font-semibold text-slate-900 bg-transparent border-none focus:outline-none"
                               required>
                    </div>

                    <!-- Nhãn chỉ dẫn các ký tự được phép dùng -->
                    <p class="text-[11px] text-slate-500 mt-2 leading-relaxed">
                        <strong>Chỉ dẫn:</strong> Độ dài từ <strong>4 đến 64 ký tự</strong>; chỉ dùng chữ cái không dấu (<code>a-z</code>, <code>A-Z</code>), chữ số (<code>0-9</code>), dấu gạch ngang (<code>-</code>) hoặc gạch dưới (<code>_</code>); bắt đầu và kết thúc bằng chữ hoặc số (không dùng khoảng trắng hay dấu tiếng Việt).
                    </p>
                </div>

                <!-- Hộp cảnh báo quan trọng khi đổi mã rút gọn -->
                <div class="p-3 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl text-xs leading-relaxed mb-4">
                    <div class="font-bold mb-1">Lưu ý quan trọng khi đổi mã rút gọn:</div>
                    <p class="m-0">Thay đổi mã rút gọn sẽ làm <strong>thay đổi hình ảnh mã QR</strong>. Các đường dẫn và ảnh QR cũ đã in hoặc chia sẻ trước đó sẽ không còn truy cập được — hãy tải lại ảnh QR mới sau khi lưu.</p>
                    <p x-show="shortCodeModal.clicks > 0" style="display: none;" class="mt-1.5 mb-0 font-semibold text-red-600">
                        Mã QR này hiện đã có <span x-text="shortCodeModal.clicks"></span> lượt quét — hãy cân nhắc kỹ trước khi thay đổi!
                    </p>
                </div>

                <!-- Thông báo lỗi trả về từ kiểm tra / Server -->
                <div x-show="shortCodeModal.error"
                     x-text="shortCodeModal.error"
                     style="display: none;"
                     class="p-3 bg-red-50 border border-red-200 text-red-600 rounded-xl text-xs mb-4"></div>

                <div class="flex gap-2.5 justify-end">
                    <button type="button"
                            @click="closeShortCodeModal()"
                            class="px-4 py-2.5 text-xs font-semibold rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 transition-all cursor-pointer border-none">
                        Hủy
                    </button>
                    <button type="submit"
                            :disabled="shortCodeModal.saving"
                            :class="shortCodeModal.saving ? 'opacity-60 cursor-not-allowed' : 'hover:bg-indigo-700 cursor-pointer'"
                            class="px-5 py-2.5 text-xs font-semibold rounded-xl bg-indigo-600 text-white transition-all border-none shadow-sm">
                        <span x-text="shortCodeModal.saving ? 'Đang lưu...' : 'Lưu mã rút gọn'">Lưu mã rút gọn</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
