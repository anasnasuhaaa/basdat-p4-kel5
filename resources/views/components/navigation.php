<?php
$operations = [
    'dashboard' => ['Dashboard', 'layout-dashboard', '/dashboard'],
    'populasi' => ['Populasi Ternak', 'bird', '/populasi'],
    'pakan' => ['Pakan', 'boxes', '/pakan'],
    'produksi-telur' => ['Produksi Telur', 'egg', '/produksi-telur'],
];
if ($user['role'] === 'ABK') {
    $operations['pemasukan'] = ['Catat Pemasukan', 'wallet', '/pemasukan'];
} else {
    $operations['keuangan'] = ['Keuangan', 'wallet', '/keuangan'];
}
$workspace = [
    'laporan' => ['Laporan', 'chart-no-axes-combined', '/laporan'],
    'pengaturan' => ['Pengaturan', 'settings', '/pengaturan'],
];
?>
<nav class="sidebar-navigation" aria-label="Modul Farmtech">
    <p class="nav-label">Operasional</p>
    <?php foreach ([$operations, $workspace] as $links): ?>
        <ul class="nav flex-column">
        <?php foreach ($links as $id => [$label, $symbol, $path]): ?>
            <li><a class="navigation-link<?= $active === $id ? ' active' : '' ?>" href="<?= e($path) ?>"
                   <?= $active === $id ? 'aria-current="page"' : '' ?>><?= icon($symbol) ?><span><?= e($label) ?></span></a></li>
        <?php endforeach ?>
        </ul>
    <?php endforeach ?>
</nav>
<div class="sidebar-footer dropup">
    <button type="button" class="btn account-button" data-bs-toggle="dropdown" aria-expanded="false">
        <span class="account-icon"><?= icon('user-round') ?></span>
        <span class="account-name"><strong><?= e($user['nama']) ?></strong><small><?= e($user['role']) ?></small></span>
        <?= icon('chevrons-up-down') ?>
    </button>
    <ul class="dropdown-menu w-100">
        <li><a class="dropdown-item" href="/pengaturan"><?= icon('user-round') ?> Profil</a></li>
        <li><form method="post" action="/logout">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <button class="dropdown-item" type="submit"><?= icon('log-out') ?> Keluar</button>
        </form></li>
    </ul>
</div>
