<div class="detail-row" data-detail-row>
    <div class="field-grid">
        <?php foreach ($fields as $name => $field):
            $this->partial('field', [
                'field' => $field, 'fieldName' => "_details[{$index}][{$name}]", 'fieldId' => $modalId . '-' . $index . '-' . $name,
                'options' => $options, 'value' => $item[$name] ?? '', 'error' => $errors[$name] ?? null,
            ]);
        endforeach ?>
    </div>
    <button type="button" class="btn icon-button text-danger" data-remove-detail aria-label="Hapus baris"><?= icon('trash-2') ?></button>
</div>
