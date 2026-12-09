<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h1 class="h5 fw-bold mb-3" style="color: #123B72;">Profil Akun</h1>
                <form action="<?= site_url('customer/profile') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" value="<?= esc((string) ($user['name'] ?? '')) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" class="form-control" value="<?= esc((string) ($user['email'] ?? '')) ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Telepon</label>
                        <input type="text" name="phone" class="form-control" value="<?= esc((string) ($user['phone'] ?? '')) ?>">
                    </div>
                    <hr>
                    <h2 class="h6 fw-bold mb-2">Ubah Password (Opsional)</h2>
                    <div class="mb-2">
                        <label class="form-label small">Password Lama</label>
                        <input type="password" name="old_password" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Password Baru (min 8 karakter)</label>
                        <input type="password" name="new_password" class="form-control form-control-sm">
                    </div>
                    <button type="submit" class="btn btn-tk-primary fw-semibold">Simpan Perubahan</button>
                </form>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h2 class="h6 fw-bold mb-3">Riwayat Aktivitas Terbaru</h2>
                <ul class="list-group list-group-flush small">
                    <?php if ($logs === []): ?>
                        <li class="list-group-item text-muted">Belum ada aktivitas tercatat.</li>
                    <?php else: ?>
                        <?php foreach ($logs as $l): ?>
                            <li class="list-group-item px-0">
                                <div class="fw-semibold"><?= esc($l['activity']) ?></div>
                                <div class="text-muted"><?= esc((string) $l['description']) ?> • <?= esc($l['created_at']) ?></div>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
