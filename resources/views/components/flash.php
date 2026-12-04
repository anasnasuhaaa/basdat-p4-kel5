<?php if ($flash !== null): ?>
    <div class="toast show farm-toast <?= $flash['kind'] === 'success' ? 'toast-success' : 'toast-danger' ?>"
         role="<?= $flash['kind'] === 'success' ? 'status' : 'alert' ?>">
        <div class="toast-body">
            <?= icon($flash['kind'] === 'success' ? 'circle-check' : 'circle-alert') ?>
            <span><?= e($flash['message']) ?></span>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="toast" aria-label="Tutup pesan"></button>
        </div>
    </div>
<?php endif ?>
