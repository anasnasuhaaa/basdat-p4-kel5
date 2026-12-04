<?php if ($pages > 1): ?>
    <nav aria-label="Halaman data" class="pagination-wrap">
        <p class="text-body-secondary mb-0">Halaman <?= e($page) ?> dari <?= e($pages) ?></p>
        <div class="d-flex gap-2">
            <?php foreach ([[max(1, $page - 1), $page === 1, 'Sebelumnya', 'chevron-left'],
                            [min($pages, $page + 1), $page === $pages, 'Berikutnya', 'chevron-right']] as [$target, $disabled, $label, $symbol]): ?>
                <?php if ($disabled): ?>
                    <span class="btn btn-outline-secondary disabled" aria-disabled="true"><?= icon($symbol) ?> <?= e($label) ?></span>
                <?php else: ?>
                    <a class="btn btn-outline-secondary" href="<?= e(pathWithQuery($path, array_replace($query ?? [], ['page' => $target]))) ?>">
                        <?= icon($symbol) ?> <?= e($label) ?>
                    </a>
                <?php endif ?>
            <?php endforeach ?>
        </div>
    </nav>
<?php endif ?>
