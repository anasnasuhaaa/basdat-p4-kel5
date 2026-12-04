<?php if ($items === []): ?>
    <?php $this->partial('empty', ['heading' => $emptyHeading ?? 'Belum ada data', 'message' => $emptyMessage ?? 'Data yang dicatat akan muncul di sini.']); ?>
<?php else: ?>
    <div class="table-responsive">
        <table class="table farm-table">
            <thead><tr>
            <?php foreach ($columns as $heading): ?><th scope="col"><?= e($heading) ?></th><?php endforeach ?>
            </tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?><tr>
                <?php foreach ($columns as $key => $heading): ?><td><?= displayCell($key, $item[$key] ?? null) ?></td><?php endforeach ?>
            </tr><?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php endif ?>
