<header class="page-heading">
    <a class="back-link" href="/pengaturan"><?= icon('arrow-left') ?> Pengaturan</a>
    <h1>Pengguna</h1>
    <p>Kelola peran dan status akun Farmtech.</p>
</header>
<section class="surface">
    <form class="filter-bar" action="/pengguna" method="get" role="search">
        <div class="filter-search">
            <label class="form-label" for="search-users">Cari pengguna</label>
            <div class="search-control"><?= icon('search') ?>
                <input class="form-control" type="search" name="q" id="search-users" placeholder="Nama atau email" value="<?= e($search) ?>" maxlength="120">
            </div>
        </div>
        <button class="btn btn-outline-secondary" type="submit">Cari</button>
        <?php if ($search !== ''): ?><a class="btn btn-outline-secondary" href="/pengguna">Reset</a><?php endif ?>
    </form>
    <?php if ($rows === []): ?>
        <?php $this->partial('empty', ['heading' => 'Pengguna tidak ditemukan', 'message' => 'Coba gunakan nama atau email lain.']); ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table farm-table">
                <thead><tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Peran</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr><th scope="row"><?= e($row['nama']) ?></th><td><?= e($row['email']) ?></td><td><?= e($row['role'] ?? '—') ?></td>
                        <td><?= displayCell('status_akun', $row['status_akun']) ?></td>
                        <td><button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#record-editor"
                                    data-id="<?= e($row['id_pengguna']) ?>" data-title="Ubah akun"
                                    data-edit-record="<?= e(json_encode(array_intersect_key($row, $fields), JSON_THROW_ON_ERROR)) ?>">
                                <?= icon('pencil') ?> Ubah akun</button></td></tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?php $this->partial('pagination', compact('page', 'pages', 'path') + ['query' => ['q' => $search]]); ?>
    <?php endif ?>
</section>
<?php $this->partial('record-dialog', [
    'modalId' => 'record-editor', 'modalTitle' => 'Ubah akun', 'action' => 'edit', 'options' => [],
] + compact('fields', 'path', 'feedback', 'csrf', 'formKey')); ?>
