<header class="page-heading">
    <h1>Pengaturan</h1>
    <p>Lihat informasi akun dan sesuaikan tampilan Farmtech.</p>
</header>
<div class="settings-grid">
    <section class="surface">
        <div class="panel-title"><h2><?= icon('user-round') ?> Profil</h2></div>
        <dl class="profile-details">
            <div><dt>Nama</dt><dd><?= e($user['nama']) ?></dd></div>
            <div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
            <div><dt>Peran</dt><dd><?= e($user['role']) ?></dd></div>
            <div><dt>Status</dt><dd><?= displayCell('status_akun', 'AKTIF') ?></dd></div>
        </dl>
    </section>
    <section class="surface">
        <div class="panel-title"><h2><?= icon('sun') ?> Tampilan</h2>
            <p>Preferensi tema tersimpan di browser ini.</p></div>
        <div class="theme-preferences" role="group" aria-label="Tema tampilan">
            <?php foreach (['light' => ['Terang', 'sun'], 'dark' => ['Gelap', 'moon'], 'system' => ['Sistem', 'monitor']] as $mode => [$label, $symbol]): ?>
                <button class="btn btn-outline-secondary" type="button" data-theme-choice="<?= e($mode) ?>" aria-pressed="false">
                    <?= icon($symbol) ?> <?= e($label) ?>
                </button>
            <?php endforeach ?>
        </div>
    </section>
    <?php if ($user['role'] === 'Administrator'): ?>
        <section class="surface">
            <div class="panel-title"><h2><?= icon('users') ?> Pengguna</h2>
                <p>Perbarui nama, peran, dan status akun pengguna.</p>
                <a class="btn btn-outline-secondary mt-3" href="/pengguna">Kelola pengguna <?= icon('arrow-up-right') ?></a>
            </div>
        </section>
    <?php endif ?>
</div>
