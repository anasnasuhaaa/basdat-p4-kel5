<?php
$input = $feedback['input'] ?? [];
$errors = $feedback['errors'] ?? [];
$detailErrors = $feedback['detailErrors'] ?? [];
$reopen = in_array($feedback['action'] ?? '', $allowedActions ?? [$action], true);
$defaults = array_map(static fn (array $field) => $field['default'] ?? ($field['type'] === 'date' ? date('Y-m-d') : ''), $fields);
$this->partial('modal-start', [
    'modalId' => $modalId, 'modalTitle' => $modalTitle, 'reopen' => $reopen, 'size' => 'modal-lg',
]);
?>
<form action="<?= e($pathWithFilters ?? $path) ?>" method="post" data-once class="modal-form" id="<?= e($modalId) ?>-form"
      data-create-values="<?= e(json_encode($defaults, JSON_THROW_ON_ERROR)) ?>">
    <div class="modal-body">
        <?php if ($reopen && isset($feedback['message'])): ?>
            <div class="alert alert-danger" role="alert" data-record-error><?= e($feedback['message']) ?></div>
        <?php endif ?>
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="_action" value="<?= e($reopen ? $feedback['action'] : $action) ?>">
        <input type="hidden" name="_id" value="<?= e($reopen ? ($feedback['id'] ?? '') : '') ?>">
        <input type="hidden" name="_form" value="<?= e($formKey) ?>">
        <div class="field-grid">
            <?php foreach ($fields as $name => $field):
                $this->partial('field', [
                    'field' => $field, 'fieldName' => $name, 'fieldId' => $modalId . '-' . $name, 'options' => $options,
                    'value' => $reopen ? ($input[$name] ?? '') : $defaults[$name], 'error' => $reopen ? ($errors[$name] ?? null) : null,
                ]);
            endforeach ?>
        </div>
        <?php if (!empty($detailFields)): ?>
            <section class="detail-editor" data-detail-editor>
                <div class="detail-editor-header"><h3><?= e($detailsTitle) ?></h3>
                    <button type="button" class="btn btn-outline-secondary" data-add-detail><?= icon('plus') ?> Tambah baris</button>
                </div>
                <?php if (isset($detailErrors['general'])): ?><p class="text-danger" role="alert"><?= e($detailErrors['general']) ?></p><?php endif ?>
                <?php
                $submitted = $reopen && is_array($input['_details'] ?? null) ? array_values($input['_details']) : [];
                $submitted = array_slice($submitted, 0, Farmtech\Core\Validator::DETAIL_LIMIT);
                if ($submitted === []) {
                    $submitted = [[]];
                }
                ?>
                <div data-detail-list>
                    <?php foreach ($submitted as $index => $item):
                        $this->partial('detail-fields', [
                            'index' => $index, 'fields' => $detailFields, 'options' => $options, 'item' => is_array($item) ? $item : [],
                            'errors' => $detailErrors[$index] ?? [], 'modalId' => $modalId,
                        ]);
                    endforeach ?>
                </div>
                <template data-detail-template><?php $this->partial('detail-fields', [
                    'index' => '__INDEX__', 'fields' => $detailFields, 'options' => $options,
                    'item' => [], 'errors' => [], 'modalId' => $modalId,
                ]); ?></template>
            </section>
        <?php endif ?>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
        <button class="btn btn-primary" type="submit">Simpan</button>
    </div>
</form>
</div></div></div>
