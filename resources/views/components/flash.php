<?php if ($flash !== null): $success = $flash['kind'] === 'success'; ?>
    <div class="toast-container farm-toasts">
        <div class="toast fade show farm-toast <?= $success ? 'toast-success' : 'toast-danger' ?>"
             role="<?= $success ? 'status' : 'alert' ?>" aria-atomic="true" data-flash-toast
             data-bs-autohide="<?= $success ? 'true' : 'false' ?>" data-bs-delay="5000">
            <div class="toast-body">
                <?= icon($success ? 'circle-check' : 'circle-alert') ?>
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Tutup pesan"></button>
            </div>
        </div>
    </div>
<?php endif ?>
