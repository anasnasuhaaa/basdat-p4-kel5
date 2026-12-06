<?php
$query = array_intersect_key($filters, array_flip(['q', 'from', 'to', 'filter']));
$pathWithFilters = pathWithQuery($path, $query + ['page' => $page > 1 ? $page : '']);
$master = isset($section['master']);
$canEdit = $canWrite && ($master || isset($section['edit']));
$cancellable = $user['role'] === 'Administrator' && isset($section['cancel']);
$canConfirm = $cancellable || ($master && $canWrite);
$showActions = isset($section['link']) || $canEdit || $canConfirm || $details !== [];
$createLabel = $section['createLabel'] ?? 'Tambah ' . mb_strtolower($section['title']);
$editLabel = 'Ubah ' . mb_strtolower($section['title']);
?>
<header class="page-heading">
    <h1><?= e($module['title']) ?></h1>
    <p><?= e($module['description']) ?></p>
</header>
<?php $this->partial('tabs', compact('module', 'moduleKey', 'tab')); ?>

<div class="module-heading">
    <div><h2><?= e($section['title']) ?></h2><p><?= e(decimalLabel($total)) ?> data</p></div>
    <?php if ($canWrite): ?>
        <button class="btn btn-primary d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="modal"
                data-bs-target="#record-editor" data-new-record data-title="<?= e($createLabel) ?>"><?= icon('plus') ?> <?= e($createLabel) ?></button>
    <?php endif ?>
</div>
<?php if (isset($financeTotals)): ?>
    <?php $this->partial('finance-totals', ['totals' => $financeTotals]); ?>
    <p class="finance-report-link"><a href="<?= e(pathWithQuery('/laporan/keuangan', $filters['from'] !== '' && $filters['to'] !== ''
        ? ['period' => 'custom', 'from' => $filters['from'], 'to' => $filters['to']] : [])) ?>">Lihat laporan keuangan <?= icon('arrow-up-right') ?></a></p>
<?php endif ?>
<?php if (!empty($overview)): ?>
    <div class="metric-grid compact-metrics">
        <?php foreach ($overview as $metric): $this->partial('metric', $metric); endforeach ?>
    </div>
<?php endif ?>
<?php if (isset($feedback['message']) && !in_array($feedback['action'], ['create', 'edit'], true)): ?>
    <div class="alert alert-danger" role="alert"><?= e($feedback['message']) ?></div>
<?php endif ?>
<section class="surface data-panel" aria-label="<?= e($section['title']) ?>">
    <?php $this->partial('filters', compact('path', 'section', 'filters', 'options')); ?>
    <?php if ($rows === []): ?>
        <?php $this->partial('empty', [
            'heading' => 'Tidak ada data',
            'message' => array_filter($query) ? 'Coba ubah pencarian atau reset filter.' : 'Data yang dicatat akan muncul di sini.',
        ]); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table farm-table">
                <thead><tr>
                    <?php foreach ($section['columns'] as $heading): ?><th scope="col"><?= e($heading) ?></th><?php endforeach ?>
                    <?php if ($showActions): ?><th scope="col" class="actions-cell">Aksi</th><?php endif ?>
                </tr></thead>
                <tbody>
                <?php foreach ($rows as $index => $row):
                    $id = $row[$section['id']];
                    ?>
                    <tr>
                        <?php foreach ($section['columns'] as $key => $heading): ?>
                            <td><?= displayCell($key, $row[$key] ?? null) ?></td>
                        <?php endforeach ?>
                        <?php if ($showActions): ?>
                            <td class="actions-cell"><div class="row-actions">
                                <?php if (isset($section['link'])): ?>
                                    <a class="btn btn-outline-secondary" href="<?= e($section['link'] . $id) ?>">Detail</a>
                                <?php endif ?>
                                <?php if (isset($details[$id])): ?>
                                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal"
                                            data-bs-target="#details-<?= e($index) ?>">Rincian</button>
                                <?php endif ?>
                                <?php if ($canEdit):
                                    $editable = array_intersect_key($row, $section['fields']);
                                    foreach ($editable as $name => $value) {
                                        if ($section['fields'][$name]['type'] === 'number' && is_string($value) && str_contains($value, '.')) {
                                            $editable[$name] = rtrim(rtrim($value, '0'), '.');
                                        }
                                    }
                                    ?>
                                    <button type="button" class="btn icon-button" data-bs-toggle="modal" data-bs-target="#record-editor"
                                            aria-label="<?= e($editLabel) ?>" data-edit-record="<?= e(json_encode($editable, JSON_INVALID_UTF8_SUBSTITUTE)) ?>"
                                            data-id="<?= e($id) ?>" data-title="<?= e($editLabel) ?>"><?= icon('pencil') ?></button>
                                <?php endif ?>
                                <?php if ($canConfirm && empty($row['source_linked'])): ?>
                                    <button type="button" class="btn icon-button text-danger" data-bs-toggle="modal"
                                            data-bs-target="#confirm-record" data-id="<?= e($id) ?>" data-operation="<?= $master ? 'delete' : 'cancel' ?>"
                                            aria-label="<?= $master ? 'Hapus data' : 'Batalkan transaksi' ?>"><?= icon('trash-2') ?></button>
                                <?php endif ?>
                            </div></td>
                        <?php endif ?>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?php $this->partial('pagination', compact('page', 'pages', 'path', 'query')); ?>
    <?php endif ?>
</section>

<?php if ($canWrite):
    $this->partial('record-dialog', [
        'modalId' => 'record-editor', 'modalTitle' => ($feedback['action'] ?? '') === 'edit' ? $editLabel : $createLabel,
        'fields' => $section['fields'], 'detailFields' => $section['detailFields'] ?? [],
        'detailsTitle' => $section['detailsTitle'] ?? '', 'pathWithFilters' => $pathWithFilters,
        'action' => 'create', 'allowedActions' => ['create', 'edit'],
    ] + compact('feedback', 'options', 'path', 'csrf', 'formKey'));
endif;
if ($canConfirm) {
    $this->partial('confirm-dialog', ['path' => $pathWithFilters, 'csrf' => $csrf, 'formKey' => $formKey]);
}
foreach ($rows as $index => $row):
    if (!isset($details[$row[$section['id']]])) {
        continue;
    }
    $this->partial('modal-start', ['modalId' => 'details-' . $index, 'modalTitle' => $section['detailsTitle'], 'size' => 'modal-lg']);
    $columns = [];
    foreach ($section['details'][2] as $key => $label) {
        $columns[substr($key, strpos($key, '.') + 1)] = $label;
    }
    ?>
    <div class="modal-body p-0"><?php $this->partial('simple-table', ['items' => $details[$row[$section['id']]], 'columns' => $columns]); ?></div>
    </div></div></div>
<?php endforeach ?>
