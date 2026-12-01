<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" type="image/png" href="<?= base_url('favicon.png') ?>">
    <title>404 - Không tìm thấy trang</title>
    <link rel="stylesheet" href="<?= base_url('css/output.css'); ?>">
</head>
<body class="bg-gray-50 font-sans antialiased">
    <div class="min-h-screen flex flex-col items-center justify-center px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full text-center space-y-6">
            <div>
                <span class="text-8xl sm:text-9xl font-black text-indigo-600 tracking-wider drop-shadow-sm">404</span>
            </div>
            <div class="bg-white p-8 rounded-3xl shadow-xl border border-gray-100 space-y-4">
                <h2 class="text-2xl font-bold text-gray-900">Không tìm thấy trang</h2>
                <p class="text-gray-600 text-sm leading-relaxed">
                    <?php if (ENVIRONMENT !== 'production') : ?>
                        <?= nl2br(esc($message)) ?>
                    <?php else : ?>
                        Đường dẫn bạn truy cập không tồn tại hoặc đã bị xóa.
                    <?php endif; ?>
                </p>
                <div class="pt-4">
                    <a href="<?= base_url('/') ?>" class="inline-flex items-center justify-center w-full px-6 py-3.5 text-sm font-semibold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition-all duration-200 shadow-lg shadow-indigo-200 no-underline">
                        <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                        </svg>
                        Quay về trang chủ
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
