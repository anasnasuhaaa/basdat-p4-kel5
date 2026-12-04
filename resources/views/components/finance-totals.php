<div class="metric-grid compact-metrics finance-metrics">
    <?php $this->partial('metric', ['label' => 'Pemasukan', 'value' => rupiah($totals['income']), 'symbol' => 'arrow-down-left', 'tone' => 'success']); ?>
    <?php $this->partial('metric', ['label' => 'Pengeluaran', 'value' => rupiah($totals['expense']), 'symbol' => 'arrow-up-right', 'tone' => 'earth']); ?>
    <?php $this->partial('metric', ['label' => 'Arus kas bersih', 'value' => rupiah($totals['net']), 'symbol' => 'banknote']); ?>
    <?php if (isset($running)): ?>
        <?php $this->partial('metric', ['label' => 'Saldo tercatat', 'value' => rupiah($running), 'symbol' => 'wallet', 'tone' => 'adjustment']); ?>
    <?php endif ?>
</div>
