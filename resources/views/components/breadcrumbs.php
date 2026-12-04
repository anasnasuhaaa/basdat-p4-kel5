<nav aria-label="Lokasi halaman">
    <ol class="breadcrumb mb-0">
        <?php if ($active !== 'dashboard'): ?>
            <li class="breadcrumb-item d-none d-sm-block"><a href="/dashboard">Dashboard</a></li>
        <?php endif ?>
        <?php if (is_array($crumb)): ?>
            <li class="breadcrumb-item"><a href="<?= e($crumb['path']) ?>"><?= e($crumb['title']) ?></a></li>
        <?php endif ?>
        <li class="breadcrumb-item active" aria-current="page"><?= e($title) ?></li>
    </ol>
</nav>
