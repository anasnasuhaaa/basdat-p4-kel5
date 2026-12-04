<?php $brandIcon = '/assets/images/logo/logo.svg#mark'; ?>
<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Farmtech</title>
    <link rel="icon" type="image/svg+xml" sizes="any" href="<?= e($brandIcon) ?>">
    <script src="/assets/js/theme.js"></script>
    <link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/app.css">
    <script src="/assets/vendor/bootstrap/bootstrap.bundle.min.js" defer></script>
    <script src="/assets/js/app.js" defer></script>
    <?php if (!empty($charts)): ?>
        <script src="/assets/vendor/chart/chart.umd.min.js" defer></script>
        <script src="/assets/js/charts.js" defer></script>
    <?php endif ?>
</head>
<body>
<a class="visually-hidden-focusable skip-link" href="#konten">Lewati ke konten</a>
<?php if ($user === null): ?>
    <main id="konten" class="guest-main">
        <?= $content ?>
    </main>
<?php else: ?>
    <div class="app-shell">
        <aside class="offcanvas-lg offcanvas-start app-sidebar" id="navigation" tabindex="-1" aria-label="Navigasi utama">
            <div class="sidebar-brand">
                <a class="sidebar-logo" href="/dashboard">
                    <img class="brand-logo" src="<?= e($brandIcon) ?>" width="38" height="38" alt="">
                    <span>Farmtech</span>
                </a>
                <button type="button" class="btn icon-button d-lg-none ms-auto" data-bs-dismiss="offcanvas"
                        data-bs-target="#navigation" aria-label="Tutup menu"><?= icon('x') ?></button>
            </div>
            <?php $this->partial('navigation', ['active' => $active, 'user' => $user, 'csrf' => $csrf]); ?>
        </aside>
        <div class="workspace">
            <header class="app-header">
                <div class="header-start">
                    <button type="button" class="btn icon-button d-lg-none" data-bs-toggle="offcanvas"
                            data-bs-target="#navigation" aria-controls="navigation" aria-label="Buka menu"><?= icon('menu') ?></button>
                    <button type="button" class="btn icon-button d-none d-lg-inline-flex" data-sidebar
                            aria-controls="navigation" aria-label="Tampilkan atau sembunyikan panel navigasi"><?= icon('panel-left') ?></button>
                    <?php $this->partial('breadcrumbs', ['active' => $active, 'title' => $title, 'crumb' => $crumb]); ?>
                </div>
                <?php $this->partial('theme-menu'); ?>
            </header>
            <main id="konten" class="workspace-content">
                <?= $content ?>
            </main>
        </div>
    </div>
<?php endif ?>
<?php $this->partial('flash', ['flash' => $flash]); ?>
</body>
</html>
