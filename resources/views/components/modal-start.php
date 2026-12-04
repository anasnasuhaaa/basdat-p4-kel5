<div class="modal fade" id="<?= e($modalId) ?>" tabindex="-1" aria-labelledby="<?= e($modalId) ?>-title"
     aria-hidden="true" <?= !empty($reopen) ? 'data-reopen' : '' ?>>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable <?= e($size ?? '') ?>">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="<?= e($modalId) ?>-title"><?= e($modalTitle) ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
            </div>
