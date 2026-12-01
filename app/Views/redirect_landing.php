<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" type="image/png" href="<?= asset_url('favicon.png'); ?>">
    <link rel="apple-touch-icon" href="<?= asset_url('favicon.png'); ?>">
    <title>Chọn phiên bản tài liệu</title>
    <link rel="stylesheet" href="<?= asset_url('css/output.css'); ?>">
</head>
<body class="font-sans bg-slate-100 min-h-screen flex items-center justify-center m-0">

    <div class="bg-white mx-4 p-8 sm:p-10 rounded-2xl shadow-xl w-full max-w-md text-center">
        <h2 class="text-slate-800 mb-2 text-2xl font-bold">Chọn phiên bản tài liệu</h2>

        <p class="text-slate-500 text-base mb-6">Hệ thống sẽ tự động đến URL mặc định sau <span id="countdown" class="font-bold text-red-600 text-lg">20</span> giây...</p>

        <div class="flex flex-col space-y-3.5 mb-6">
            <?php foreach ($urls as $index => $item): ?>
                <a href="<?= esc($item['tracked_url'], 'attr') ?>" rel="noopener noreferrer" class="flex items-center justify-center gap-3 w-full py-4 px-5 <?= $index === 0 ? 'bg-indigo-600 hover:bg-indigo-700' : 'bg-slate-600 hover:bg-slate-700' ?> text-white font-bold text-lg rounded-xl transition-all duration-200 shadow-md hover:shadow-lg no-underline">
                    <svg class="w-6 h-6 shrink-0 text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                    </svg>
                    <span class="truncate"><?= esc($item['link_name']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <p class="text-slate-400 text-sm leading-relaxed">Hệ thống không lưu trữ file, việc chia sẻ nội dung thuộc trách nhiệm của người dùng</p>
    </div>

    <script>
        let timeLeft = 20;
        const countdownEl = document.getElementById('countdown');
        const defaultLink = <?= json_encode((string) ($defaultLink ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const timer = setInterval(() => {
            timeLeft--;
            countdownEl.textContent = timeLeft;
            if (timeLeft <= 0) {
                clearInterval(timer);
                if (typeof defaultLink === 'string' && /^https?:\/\//i.test(defaultLink)) {
                    window.location.href = defaultLink;
                }
            }
        }, 1000);
    </script>
</body>
</html>
