<header class="page-heading">
    <h1>Catat Pemasukan</h1>
    <p>Catat transaksi pada kategori Pemasukan Lainnya.</p>
</header>
<section class="surface form-panel">
    <div class="panel-title"><h2>Pemasukan lainnya</h2></div>
    <form method="post" action="/pemasukan" class="page-form" data-once>
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="_form" value="<?= e($formKey) ?>">
        <?php if ($feedback !== []): ?><div class="alert alert-danger" role="alert"><?= e($feedback['message']) ?></div><?php endif ?>
        <div class="field-grid">
            <?php foreach ($fields as $name => $field):
                $this->partial('field', ['field' => $field, 'fieldName' => $name, 'fieldId' => 'income-' . $name,
                    'value' => $feedback['input'][$name] ?? ($name === 'tanggal' ? date('Y-m-d') : ''),
                    'error' => $feedback['errors'][$name] ?? null, 'options' => []]);
            endforeach ?>
        </div>
        <button type="submit" class="btn btn-primary mt-3">Simpan pemasukan</button>
    </form>
</section>
