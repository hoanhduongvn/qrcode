<?php if (!empty($users)): ?>
    <?php foreach ($users as $u): ?>
    <?php $isCurrentUser = ((int) $u['id'] === (int) session()->get('user_id')); ?>
    <tr class="hover:bg-slate-50 transition-colors" x-data="{ active: <?= (int) ($u['active'] ?? 0); ?> }">
        <td class="p-3.5 border-b border-slate-200 text-slate-500 font-medium"><?= (int) $u['id']; ?></td>
        <td class="p-3.5 border-b border-slate-200 font-semibold text-slate-900"><?= esc($u['name']); ?></td>
        <td class="p-3.5 border-b border-slate-200 text-slate-600"><?= esc($u['email']); ?></td>
        <td class="p-3.5 border-b border-slate-200">
            <?php if ($u['role'] === 'super_user'): ?>
                <span class="text-xs bg-purple-50 text-purple-600 font-bold px-2.5 py-1 rounded-md border border-purple-100">Super User</span>
            <?php else: ?>
                <span class="text-xs bg-slate-100 text-slate-600 px-2.5 py-1 rounded-md">User</span>
            <?php endif; ?>
        </td>
        <td class="p-3.5 border-b border-slate-200 text-slate-400 text-xs"><?= date('d/m/Y H:i', strtotime($u['created_at'])); ?></td>

        <!-- CỘT ACTIVE (TOGGLE SWITCH CÓ GỬI CSRF TOKEN HEADER) -->
        <td class="p-3.5 border-b border-slate-200 text-center">
            <div class="inline-flex items-center justify-center">
                <label class="relative inline-flex items-center <?= $isCurrentUser ? 'cursor-not-allowed opacity-60' : 'cursor-pointer' ?>">
                    <input
                        type="checkbox"
                        <?= $isCurrentUser ? 'disabled' : '' ?>
                        :checked="active == 1"
                        @change="
                            let oldActive = active;
                            active = active == 1 ? 0 : 1;
                            let csrfHeader = document.querySelector('meta[name=&quot;csrf-header&quot;]')?.content || 'X-CSRF-TOKEN';
                            let csrfToken  = document.querySelector('meta[name=&quot;csrf-token&quot;]')?.content || '';

                            let xhr = new XMLHttpRequest();
                            xhr.open('POST', '<?= base_url('admin/users/toggle-active/' . (int) $u['id']); ?>', true);
                            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                            xhr.setRequestHeader(csrfHeader, csrfToken);

                            xhr.onload = function() {
                                try {
                                    let res = JSON.parse(xhr.responseText);
                                    if (res.csrf_hash) {
                                        let meta = document.querySelector('meta[name=&quot;csrf-token&quot;]');
                                        if (meta) meta.content = res.csrf_hash;
                                    }
                                    if (xhr.status === 200 && res.success) {
                                        active = res.active;
                                        window.dispatchEvent(new CustomEvent('show-toast', { detail: { message: res.message } }));
                                    } else {
                                        if ((xhr.status === 401 || xhr.status === 403) && !res.message) {
                                            alert('Phiên làm việc hoặc mã bảo mật đã hết hạn. Vui lòng tải lại trang.');
                                        } else {
                                            alert(res.message || 'Không thể cập nhật trạng thái!');
                                        }
                                        active = oldActive;
                                    }
                                } catch(e) {
                                    if (xhr.status === 401 || xhr.status === 403) {
                                        alert('Phiên làm việc hoặc mã bảo mật đã hết hạn. Vui lòng tải lại trang.');
                                    } else {
                                        alert('Lỗi phản hồi từ máy chủ!');
                                    }
                                    active = oldActive;
                                }
                            };

                            xhr.onerror = function() {
                                alert('Không thể kết nối đến máy chủ.');
                                active = oldActive;
                            };

                            xhr.send();
                        "
                        class="sr-only peer"
                    >
                    <div class="w-11 h-6 bg-gray-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-500"></div>
                </label>
            </div>
        </td>

        <td class="p-3.5 border-b border-slate-200 text-center">
            <div class="inline-flex items-center justify-center gap-2">
                <a href="<?= base_url('admin/users/edit/' . (int) $u['id']); ?>" class="p-1.5 rounded-lg text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 transition-colors" title="Sửa / Reset Pass">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                </a>
                <?php if (!$isCurrentUser): ?>
                    <form action="<?= base_url('admin/users/delete/' . (int) $u['id']); ?>" method="post" class="inline" onsubmit="return confirm('Bạn có chắc muốn xóa tài khoản này cùng toàn bộ mã QR của họ không?');">
                        <?= csrf_field(); ?>
                        <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors bg-transparent border-none cursor-pointer inline-flex items-center" title="Xóa">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </td>
    </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr><td colspan="7" class="text-center text-slate-400 p-4 border-b border-slate-200">Không tìm thấy tài khoản người dùng nào.</td></tr>
<?php endif; ?>
