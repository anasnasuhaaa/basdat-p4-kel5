<div class="guest-card">
    <div class="brand login-brand"><span class="brand-icon"><?= icon('bird') ?></span> Farmtech</div>
    <h1>Masuk ke Farmtech</h1>
    <p class="text-body-secondary mb-4">Gunakan akun peternakan Anda.</p>
    <?php if (isset($error)): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif ?>
    <form method="post" action="/login" class="vstack gap-3" data-once>
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <div>
            <label for="login-email" class="form-label">Email</label>
            <input type="email" id="login-email" name="email" class="form-control"
                   autocomplete="username" required maxlength="254" value="<?= e($email ?? '') ?>">
        </div>
        <div>
            <label for="login-password" class="form-label">Kata sandi</label>
            <div class="password-control">
                <input type="password" id="login-password" name="password" class="form-control"
                       autocomplete="current-password" required maxlength="1024">
                <button type="button" class="btn icon-button" data-toggle-password="login-password"
                        aria-label="Tampilkan kata sandi" aria-pressed="false"><?= icon('eye') ?></button>
            </div>
        </div>
        <button class="btn btn-primary mt-1" type="submit">Masuk</button>
    </form>
</div>
