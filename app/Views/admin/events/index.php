<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h5 fw-bold mb-1">Kelola Acara</h2>
        <p class="small text-muted mb-0">Atur acara, status publikasi, dan kategori tiket tiap acara.</p>
    </div>
    <a href="<?= site_url('admin/events/create') ?>" class="btn btn-tk-primary fw-semibold">
        <i class="bi bi-plus-lg me-1"></i>Tambah Acara
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th class="ps-4">Acara</th><th>Kategori</th><th>Jadwal &amp; Lokasi</th><th>Status</th><th class="pe-4 text-end">Aksi</th></tr>
            </thead>
            <tbody>
                <?php if ($events === []): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada acara.</td></tr>
                <?php else: ?>
                    <?php foreach ($events as $ev): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold"><?= esc($ev['event_name']) ?></div>
                                <div class="small text-muted">Organizer: <?= esc((string) $ev['organizer_name']) ?></div>
                            </td>
                            <td class="small"><?= esc((string) $ev['category_name']) ?></td>
                            <td class="small">
                                <div><?= esc($ev['event_date']) ?> (<?= esc(substr($ev['start_time'], 0, 5)) ?>)</div>
                                <div class="text-muted"><?= esc($ev['venue']) ?></div>
                            </td>
                            <td>
                                <span class="badge <?= $ev['status'] === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                    <?= esc($ev['status']) ?>
                                </span>
                            </td>
                            <td class="pe-4 text-end text-nowrap">
                                <a href="<?= site_url('admin/events/' . $ev['id'] . '/tickets') ?>" class="btn btn-sm btn-outline-success me-1">Tiket</a>
                                <a href="<?= site_url('admin/events/' . $ev['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary me-1">Edit</a>
                                <form action="<?= site_url('admin/events/' . $ev['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Arsipkan acara ini?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Arsipkan</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
