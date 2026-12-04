<nav class="module-tabs" aria-label="<?= e($module['title']) ?>">
    <?php foreach ($module['tabs'] as $slug => $item): ?>
        <a href="/<?= e($moduleKey) ?>/<?= e($slug) ?>" <?= $tab === $slug ? 'aria-current="page"' : '' ?>><?= e($item['title']) ?></a>
    <?php endforeach ?>
</nav>
