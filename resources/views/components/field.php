<?php
$value = is_scalar($value) ? (string) $value : '';
$class = $error ? ' is-invalid' : '';
$describedBy = $error ? ' aria-describedby="' . e($fieldId) . '-error" aria-invalid="true"' : '';
$required = ($field['required'] ?? false) ? ' required' : '';
$optionsList = $options[$field['source'] ?? ''] ?? [];
if (isset($field['options'])) {
    foreach ($field['options'] as $optionId => $label) {
        $optionsList[] = ['id' => $optionId, 'label' => $label];
    }
}
?>
<div class="field-item<?= $field['type'] === 'textarea' ? ' field-full' : '' ?>">
    <label class="form-label" for="<?= e($fieldId) ?>"><?= e($field['label']) ?></label>
    <?php if ($field['type'] === 'select'): ?>
        <select class="form-select<?= $class ?>" name="<?= e($fieldName) ?>" id="<?= e($fieldId) ?>"<?= $required . $describedBy ?>
                <?= ($field['source'] ?? '') === 'kategori_keuangan' ? 'data-finance-category' : '' ?>>
            <option value=""><?= $optionsList === [] ? 'Belum tersedia' : 'Pilih ' . e(mb_strtolower($field['label'])) ?></option>
            <?php foreach ($optionsList as $item): ?>
                <option value="<?= e($item['id']) ?>" <?= $value === (string) $item['id'] ? 'selected' : '' ?>
                        <?= isset($item['option_type']) ? 'data-type="' . e($item['option_type']) . '"' : '' ?>><?= e($item['label']) ?></option>
            <?php endforeach ?>
        </select>
    <?php elseif ($field['type'] === 'textarea'): ?>
        <textarea class="form-control<?= $class ?>" name="<?= e($fieldName) ?>" id="<?= e($fieldId) ?>" rows="3"
                  maxlength="<?= Farmtech\Core\Validator::textLimit('textarea') ?>"<?= $required . $describedBy ?>><?= e($value) ?></textarea>
    <?php else: ?>
        <input class="form-control<?= $class ?>" type="<?= e($field['type']) ?>" name="<?= e($fieldName) ?>"
               id="<?= e($fieldId) ?>" value="<?= e($value) ?>"<?= $required . $describedBy ?>
            <?php if ($field['type'] === 'number'):
                $step = $field['scale'] === 0 ? '1' : '0.' . str_repeat('0', $field['scale'] - 1) . '1'; ?>
                inputmode="<?= $field['scale'] > 0 ? 'decimal' : 'numeric' ?>" step="<?= e($step) ?>"
                min="<?= e($field['positive'] ? $step : '0') ?>"
            <?php elseif ($field['type'] === 'text'): ?>
                maxlength="<?= Farmtech\Core\Validator::textLimit('text') ?>"
            <?php endif ?>>
    <?php endif ?>
    <?php if ($error): ?><p class="invalid-feedback d-block mb-0" id="<?= e($fieldId) ?>-error"><?= e($error) ?></p><?php endif ?>
</div>
