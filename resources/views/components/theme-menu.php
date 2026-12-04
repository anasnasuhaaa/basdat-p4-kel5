<div class="dropdown">
    <button type="button" class="btn icon-button theme-toggle" data-bs-toggle="dropdown"
            aria-expanded="false" aria-label="Tema tampilan">
        <span class="light-icon"><?= icon('sun') ?></span><span class="dark-icon"><?= icon('moon') ?></span>
    </button>
    <ul class="dropdown-menu dropdown-menu-end" aria-label="Pilihan tema">
        <?php foreach (['light' => ['Terang', 'sun'], 'dark' => ['Gelap', 'moon'], 'system' => ['Sistem', 'monitor']] as $mode => [$label, $symbol]): ?>
            <li><button type="button" class="dropdown-item" data-theme-choice="<?= e($mode) ?>" aria-pressed="false">
                <?= icon($symbol) ?> <?= e($label) ?>
            </button></li>
        <?php endforeach ?>
    </ul>
</div>
