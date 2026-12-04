<article class="metric-card">
    <div class="metric-label"><span><?= e($label) ?></span><span class="metric-icon tone-<?= e($tone ?? 'info') ?>"><?= icon($symbol) ?></span></div>
    <p class="metric-value"><?= e($value ?? '—') ?></p>
    <?php if (!empty($detail)): ?><p class="metric-detail"><?= e($detail) ?></p><?php endif ?>
</article>
