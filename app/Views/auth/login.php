<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h2 class="h4 fw-bold mb-1" style="color: #123B72;">Masuk ke TIKETIN</h2>
                <p class="text-muted small mb-4">Gunakan akun Customer, Organizer, Officer, atau Admin Anda.</p>

                <form action="<?= site_url('auth/login') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= esc((string) old('email')) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <a href="<?= site_url('forgot-password') ?>" class="small text-decoration-none">Lupa password?</a>
                        <a href="<?= site_url('register') ?>" class="small text-decoration-none fw-semibold">Buat akun baru</a>
                    </div>
                    <button type="submit" class="btn btn-tk-primary w-100 py-2 fw-semibold">Masuk</button>
                </form>

                <div class="mt-4 pt-3 border-top small text-muted">
                    <div class="fw-semibold mb-1">Akun Demo (Seeder):</div>
                    <div>Admin: <code>admin@tiketin.id</code> / <code>Admin123!</code></div>
                    <div>Organizer: <code>organizer@tiketin.id</code> / <code>Organizer123!</code></div>
                    <div>Officer: <code>officer@tiketin.id</code> / <code>Officer123!</code></div>
                    <div>Customer: <code>customer@tiketin.id</code> / <code>Customer123!</code></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
