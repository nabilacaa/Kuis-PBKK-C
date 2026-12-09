<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
    <form action="<?= site_url('admin/reports') ?>" method="get" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Tanggal Mulai</label>
            <input type="date" name="start_date" class="form-control form-control-sm" value="<?= esc($startDate) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Tanggal Akhir</label>
            <input type="date" name="end_date" class="form-control form-control-sm" value="<?= esc($endDate) ?>">
        </div>
        <div class="col-md-6 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-tk-primary fw-semibold">Filter</button>
            <a href="<?= site_url('admin/reports/csv?start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate)) ?>" class="btn btn-sm btn-success fw-semibold">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export Excel/CSV
            </a>
            <a href="<?= site_url('admin/reports/pdf?start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate)) ?>" class="btn btn-sm btn-danger fw-semibold">
                <i class="bi bi-file-earmark-pdf me-1"></i>Export PDF
            </a>
        </div>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th class="ps-4">Acara</th><th>Tanggal</th><th>Kuota</th><th>Terjual</th><th>Check-In</th><th class="pe-4 text-end">Pendapatan (Paid)</th></tr>
            </thead>
            <tbody>
                <?php if ($report === []): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data laporan pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($report as $row): ?>
                        <tr>
                            <td class="ps-4 fw-semibold"><?= esc($row['event_name']) ?></td>
                            <td class="small text-muted"><?= esc($row['event_date']) ?></td>
                            <td><?= esc((string) $row['quota']) ?></td>
                            <td><span class="badge bg-primary-subtle text-primary"><?= esc((string) $row['sold']) ?></span></td>
                            <td><span class="badge bg-success-subtle text-success"><?= esc((string) $row['checkins']) ?></span></td>
                            <td class="pe-4 text-end fw-bold">Rp<?= number_format((float) $row['revenue'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
