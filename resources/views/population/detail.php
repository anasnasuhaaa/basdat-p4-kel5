<header class="page-heading">
    <a class="back-link" href="/populasi/kelompok"><?= icon('arrow-left') ?> Kelompok ternak</a>
    <h1><?= e($cohort['nama_kandang']) ?> · <?= e($cohort['nama_kategori']) ?></h1>
    <p>Masuk <?= e(dateLabel($cohort['tanggal_masuk'])) ?><?= $cohort['ras'] ? ' · ' . e($cohort['ras']) : '' ?></p>
    <?php if ($cohort['keterangan']): ?><p><?= e($cohort['keterangan']) ?></p><?php endif ?>
</header>
<?php if ($user['role'] !== 'Pemilik'): ?>
    <div class="module-heading detail-actions no-print">
        <div class="d-flex gap-2 flex-wrap">
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#mutation"><?= icon('plus') ?> Catat mutasi</button>
            <?php if ($user['role'] === 'Administrator'): ?>
                <button class="btn btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#movement">Pindah kandang</button>
            <?php endif ?>
        </div>
    </div>
<?php endif ?>
<div class="metric-grid compact-metrics">
    <?php $this->partial('metric', ['label' => 'Populasi awal', 'value' => decimalLabel($cohort['jumlah_awal']) . ' ekor', 'symbol' => 'bird']); ?>
    <?php $this->partial('metric', ['label' => 'Populasi aktif', 'value' => decimalLabel($cohort['jumlah_aktif']) . ' ekor', 'symbol' => 'bird', 'tone' => 'success']); ?>
    <?php if ($cohort['usia_masuk'] !== null): ?>
        <?php $this->partial('metric', ['label' => 'Usia masuk', 'value' => decimalLabel($cohort['usia_masuk']), 'symbol' => 'calendar-days', 'tone' => 'earth']); ?>
    <?php endif ?>
</div>
<section class="surface">
    <div class="panel-title"><h2>Riwayat mutasi</h2><p><?= e($total) ?> mutasi tercatat</p></div>
    <?php $this->partial('simple-table', [
        'items' => $rows, 'columns' => ['tanggal' => 'Tanggal', 'jenis_mutasi' => 'Jenis mutasi',
            'jumlah' => 'Jumlah (ekor)', 'keterangan' => 'Keterangan'],
        'emptyHeading' => 'Belum ada mutasi', 'emptyMessage' => 'Mutasi populasi akan tampil setelah dicatat.',
    ]); ?>
    <?php $this->partial('pagination', compact('page', 'pages', 'path')); ?>
</section>
<?php if ($user['role'] !== 'Pemilik'):
    $this->partial('record-dialog', [
        'modalId' => 'mutation', 'modalTitle' => 'Catat mutasi populasi', 'fields' => $mutationFields, 'action' => 'mutation',
    ] + compact('feedback', 'options', 'path', 'csrf', 'formKey'));
endif;
if ($user['role'] === 'Administrator'):
    $this->partial('record-dialog', [
        'modalId' => 'movement', 'modalTitle' => 'Pindah kandang', 'fields' => $moveFields, 'action' => 'move',
    ] + compact('feedback', 'options', 'path', 'csrf', 'formKey'));
endif ?>
