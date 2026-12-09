<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h2 class="h5 fw-bold mb-2" style="color: #123B72;">Reset Password</h2>
                <p class="text-muted small mb-4">Masukkan email terdaftar Anda untuk membuat token reset password.</p>
                <form action="<?= site_url('forgot-password') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-tk-primary w-100 fw-semibold">Kirim Permintaan Reset</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
