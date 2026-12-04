<form class="filter-bar no-print" action="<?= e($path) ?>" method="get" role="search">
    <div class="filter-search">
        <label class="form-label" for="filter-search">Cari</label>
        <div class="search-control">
            <?= icon('search') ?>
            <input class="form-control" id="filter-search" name="q" type="search" placeholder="Cari data…" maxlength="120" value="<?= e($filters['q']) ?>">
        </div>
    </div>
    <?php if (!empty($section['date'])): ?>
        <div><label class="form-label" for="from">Dari tanggal</label><input class="form-control" type="date" id="from" name="from" value="<?= e($filters['from']) ?>"></div>
        <div><label class="form-label" for="to">Sampai tanggal</label><input class="form-control" type="date" id="to" name="to" value="<?= e($filters['to']) ?>"></div>
    <?php endif ?>
    <?php if (isset($section['filter'])):
        $this->partial('field', [
            'field' => array_replace($section['filter'][1], ['required' => false]), 'options' => $options,
            'fieldName' => 'filter', 'fieldId' => 'list-filter', 'value' => $filters['filter'], 'error' => null,
        ]);
    endif ?>
    <div class="filter-actions">
        <button type="submit" class="btn btn-outline-secondary"><?= icon('filter') ?> Terapkan</button>
        <?php if (array_filter(array_intersect_key($filters, array_flip(['q', 'from', 'to', 'filter'])))): ?>
            <a class="btn btn-outline-secondary" href="<?= e($path) ?>">Reset</a>
        <?php endif ?>
    </div>
</form>
<?php if ($filters['warning'] !== null): ?><p class="alert alert-warning"><?= e($filters['warning']) ?></p><?php endif ?>
