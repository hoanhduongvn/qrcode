<?php $pager->setSurroundCount(2); ?>

<div id="ajaxPaginationWrapper" class="flex justify-center items-center mt-6 gap-2">
    <nav class="flex justify-center items-center space-x-1.5" aria-label="Pagination">
        <?php if ($pager->hasPrevious()) : ?>
            <a href="<?= esc($pager->getFirst(), 'attr') ?>" class="px-3.5 py-1.5 border border-slate-200 rounded-lg text-sm text-slate-700 bg-white hover:bg-slate-50 font-medium no-underline">Đầu</a>
        <?php endif ?>

        <?php foreach ($pager->links() as $link) : ?>
            <a href="<?= esc($link['uri'], 'attr') ?>"
               class="px-3.5 py-1.5 border rounded-lg text-sm font-semibold transition-colors no-underline
               <?= $link['active'] ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' ?>">
                <?= esc($link['title']) ?>
            </a>
        <?php endforeach ?>

        <?php if ($pager->hasNext()) : ?>
            <a href="<?= esc($pager->getLast(), 'attr') ?>" class="px-3.5 py-1.5 border border-slate-200 rounded-lg text-sm text-slate-700 bg-white hover:bg-slate-50 font-medium no-underline">Cuối</a>
        <?php endif ?>
    </nav>
</div>
