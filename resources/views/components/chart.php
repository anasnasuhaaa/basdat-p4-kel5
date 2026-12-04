<article class="surface chart-panel">
    <div class="panel-title"><h3><?= e($title) ?></h3><p><?= e($description) ?></p></div>
    <?php if (!empty($series)): ?>
        <div class="chart-plot" data-chart="<?= e(json_encode(compact('labels', 'series', 'unit'), JSON_THROW_ON_ERROR)) ?>">
            <canvas role="img" aria-label="<?= e($title) ?>"></canvas>
        </div>
    <?php else: ?>
        <?php $this->partial('empty', ['symbol' => 'chart-no-axes-combined', 'heading' => 'Grafik belum tersedia',
            'message' => $emptyMessage ?? 'Belum ada data pada periode ini.']); ?>
    <?php endif ?>
</article>
