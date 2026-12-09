<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4">
            <h2 class="h6 fw-bold mb-3">Tambah Pengguna Baru</h2>
            <form action="<?= site_url('admin/users') ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama</label>
                    <input type="text" name="name" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Telepon</label>
                    <input type="text" name="phone" class="form-control form-control-sm">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Role</label>
                    <select name="role_id" class="form-select form-select-sm" required>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= esc((string) $r['id']) ?>"><?= esc(ucfirst($r['role_name'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Password (min 8)</label>
                    <input type="password" name="password" class="form-control form-control-sm" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-tk-primary btn-sm w-100 fw-semibold">Simpan Pengguna</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr><th class="ps-4">Nama &amp; Email</th><th>Role</th><th>Status</th><th class="pe-4 text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold"><?= esc($u['name']) ?></div>
                                    <div class="small text-muted"><?= esc($u['email']) ?></div>
                                </td>
                                <td><span class="badge bg-primary-subtle text-primary text-uppercase"><?= esc($u['role_name']) ?></span></td>
                                <td>
                                    <span class="badge <?= $u['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                        <?= esc($u['status']) ?>
                                    </span>
                                </td>
                                <td class="pe-4 text-end text-nowrap">
                                    <form action="<?= site_url('admin/users/' . $u['id'] . '/toggle') ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                                            <?= $u['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                    <form action="<?= site_url('admin/users/' . $u['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus pengguna ini?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
