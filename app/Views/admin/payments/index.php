<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th class="ps-4">Referensi</th><th>Booking &amp; Acara</th><th>Metode</th><th>Nominal</th><th>Status</th><th class="pe-4 text-end">Aksi</th></tr>
            </thead>
            <tbody>
                <?php if ($payments === []): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada transaksi pembayaran.</td></tr>
                <?php else: ?>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td class="ps-4 fw-semibold"><code><?= esc($p['payment_reference']) ?></code></td>
                            <td class="small">
                                <div class="fw-semibold"><?= esc($p['booking_code']) ?></div>
                                <div class="text-muted"><?= esc($p['event_name']) ?> • <?= esc($p['customer_name']) ?></div>
                            </td>
                            <td class="small"><?= esc($p['payment_method']) ?></td>
                            <td class="fw-semibold">Rp<?= number_format((float) $p['amount'], 0, ',', '.') ?></td>
                            <td>
                                <span class="badge <?= $p['payment_status'] === 'Paid' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?>">
                                    <?= esc($p['payment_status']) ?>
                                </span>
                            </td>
                            <td class="pe-4 text-end">
                                <?php if ($p['payment_status'] === 'Pending' && $p['booking_status'] === 'Pending'): ?>
                                    <form action="<?= site_url('admin/payments/' . $p['id'] . '/verify') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-success fw-semibold">Verifikasi Paid</button>
                                    </form>
                                <?php else: ?>
                                    <span class="small text-muted"><?= esc((string) ($p['paid_at'] ?? '—')) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
