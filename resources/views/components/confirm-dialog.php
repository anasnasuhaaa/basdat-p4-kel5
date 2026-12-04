<?php $this->partial('modal-start', ['modalId' => 'confirm-record', 'modalTitle' => 'Konfirmasi tindakan']); ?>
<form method="post" action="<?= e($path) ?>" class="modal-form" data-once>
    <div class="modal-body">
        <p data-confirm-message>Konfirmasi perubahan data ini.</p>
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="_form" value="<?= e($formKey) ?>">
        <input type="hidden" name="_action">
        <input type="hidden" name="_id">
    </div>
    <div class="modal-footer">
        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Kembali</button>
        <button class="btn btn-danger" type="submit" data-confirm-label>Konfirmasi</button>
    </div>
</form>
</div></div></div>
