<nav class="module-tabs" aria-label="<?= e($module['title']) ?>">
    <?php foreach ($module['tabs'] as $slug => $item): ?>
        <?php $href = $item['path'] ?? '/' . $moduleKey . '/' . $slug; ?>
        <a href="<?= e(pathWithQuery($href, $query ?? [])) ?>" <?= $tab === $slug ? 'aria-current="page"' : '' ?>><?= e($item['title']) ?></a>
    <?php endforeach ?>
</nav>
