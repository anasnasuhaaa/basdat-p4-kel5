<form class="period-filter no-print" method="get" action="<?= e($path) ?>" data-period-filter>
    <div>
        <label class="form-label" for="period">Periode</label>
        <select class="form-select" name="period" id="period">
            <?php
            $choices = ['7' => '7 hari terakhir', '30' => '30 hari terakhir', 'custom' => 'Rentang kustom'];
            if (!empty($latestRecord)) {
                $choices = ['recent' => 'Pencatatan terakhir (7 hari)'] + $choices;
            }
            foreach ($choices as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $range->period === (string) $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <div><label class="form-label" for="period-from">Dari tanggal</label>
        <input class="form-control" type="date" name="from" id="period-from" value="<?= e($range->from) ?>" max="<?= e(date('Y-m-d')) ?>"></div>
    <div><label class="form-label" for="period-to">Sampai tanggal</label>
        <input class="form-control" type="date" name="to" id="period-to" value="<?= e($range->to) ?>" max="<?= e(date('Y-m-d')) ?>"></div>
    <button class="btn btn-outline-secondary" type="submit"><?= icon('filter') ?> Terapkan</button>
</form>
<?php if ($range->invalid): ?>
    <div class="alert alert-warning" role="alert">Rentang tidak valid. Ditampilkan 30 hari terakhir. Pilih hingga <?= e($maxDays ?? 90) ?> hari tanpa tanggal mendatang.</div>
<?php endif ?>
