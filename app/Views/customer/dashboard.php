<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1" style="color: #123B72;">Halo, <?= esc((string) session()->get('name')) ?></h1>
            <p class="text-muted small mb-0">Kelola pemesanan dan tiket elektronik Anda di sini.</p>
        </div>
        <a href="<?= site_url('events') ?>" class="btn btn-tk-primary fw-semibold">Cari Acara Baru</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="small text-muted">Total Pemesanan</div>
                <div class="h3 fw-bold mb-0"><?= esc((string) $totalBookings) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="small text-muted">Transaksi Lunas (Paid)</div>
                <div class="h3 fw-bold text-success mb-0"><?= esc((string) $paidBookings) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="small text-muted">E-Ticket Aktif (Valid)</div>
                <div class="h3 fw-bold text-primary mb-0"><?= esc((string) $activeTickets) ?></div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">Pemesanan Terbaru</h2>
            <a href="<?= site_url('customer/bookings') ?>" class="small text-decoration-none fw-semibold">Lihat Semua &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Kode Booking</th>
                        <th>Acara</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th class="pe-4 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($bookings === []): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pemesanan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?= esc($b['booking_code']) ?></td>
                                <td><?= esc($b['event_name']) ?></td>
                                <td>Rp<?= number_format((float) $b['total_amount'], 0, ',', '.') ?></td>
                                <td><span class="badge bg-primary-subtle text-primary"><?= esc($b['status']) ?></span></td>
                                <td class="pe-4 text-end">
                                    <a href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
