<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
            <div class="small text-muted">Total Acara</div>
            <div class="h3 fw-bold mb-0" style="color: #123B72;"><?= esc((string) $stats['total_events']) ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
            <div class="small text-muted">Tiket Terjual</div>
            <div class="h3 fw-bold text-primary mb-0"><?= esc((string) $stats['tickets_sold']) ?> <small class="fs-6 text-muted">/ <?= esc((string) $stats['total_quota']) ?></small></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
            <div class="small text-muted">Total Pendapatan (Paid)</div>
            <div class="h4 fw-bold text-success mb-0">Rp<?= number_format((float) $stats['total_revenue'], 0, ',', '.') ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
            <div class="small text-muted">Rekap Check-In</div>
            <div class="h3 fw-bold text-warning-emphasis mb-0"><?= esc((string) $stats['total_checkins']) ?></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Grafik Penjualan Tiket per Acara</h2>
            <canvas id="salesChart" height="190"></canvas>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Transaksi Terbaru</h2>
                <a href="<?= site_url('admin/bookings') ?>" class="small text-decoration-none fw-semibold">Semua &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th class="ps-3">Kode</th><th>Customer</th><th>Total</th><th class="pe-3">Status</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($stats['recent_bookings'] === []): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
                        <?php else: ?>
                            <?php foreach ($stats['recent_bookings'] as $b): ?>
                                <tr>
                                    <td class="ps-3 fw-semibold small"><?= esc($b['booking_code']) ?></td>
                                    <td class="small"><?= esc($b['customer_name']) ?></td>
                                    <td class="small">Rp<?= number_format((float) $b['total_amount'], 0, ',', '.') ?></td>
                                    <td class="pe-3"><span class="badge bg-primary-subtle text-primary"><?= esc($b['status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const labels = <?= json_encode(array_column($stats['event_sales'], 'event_name')) ?>;
const soldData = <?= json_encode(array_map('intval', array_column($stats['event_sales'], 'sold_tickets'))) ?>;
const ctx = document.getElementById('salesChart');
if (ctx) {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{ label: 'Tiket Terjual', data: soldData, backgroundColor: '#2563EB', borderRadius: 6 }]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true } } }
    });
}
</script>
<?= $this->endSection() ?>
