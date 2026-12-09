<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-5">
    <h1 class="h4 fw-bold mb-4" style="color: #123B72;">E-Ticket Saya</h1>

    <?php if ($tickets === []): ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
            Belum ada E-Ticket. E-Ticket otomatis diterbitkan setelah pembayaran terverifikasi.
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($tickets as $t): ?>
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm tk-ticket-card p-4 bg-white h-100">
                        <div class="row align-items-center g-3">
                            <div class="col-sm-8">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="badge <?= $t['status'] === 'Valid' ? 'bg-success' : ($t['status'] === 'Used' ? 'bg-secondary' : 'bg-danger') ?>">
                                        <?= esc($t['status']) ?>
                                    </span>
                                    <span class="small text-muted fw-semibold"><?= esc($t['ticket_name']) ?></span>
                                </div>
                                <h2 class="h5 fw-bold mb-1" style="color: #123B72;"><?= esc($t['event_name']) ?></h2>
                                <div class="small text-muted mb-2">
                                    <i class="bi bi-calendar3 me-1"></i><?= esc($t['event_date']) ?> (<?= esc(substr($t['start_time'], 0, 5)) ?> WIB)<br>
                                    <i class="bi bi-geo-alt me-1"></i><?= esc($t['venue']) ?>
                                </div>
                                <div class="small mb-2">
                                    <div><strong>Peserta:</strong> <?= esc($t['attendee_name']) ?></div>
                                    <div><strong>Kode Tiket:</strong> <code><?= esc($t['ticket_code']) ?></code></div>
                                    <div><strong>Booking:</strong> <?= esc($t['booking_code']) ?></div>
                                </div>
                                <a href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-sm btn-tk-primary fw-semibold">
                                    <i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF
                                </a>
                            </div>
                            <div class="col-sm-4 text-center">
                                <div class="d-inline-block"><?= $t['qr_svg'] ?></div>
                                <div class="text-muted mt-1" style="font-size: 0.68rem; word-break: break-all;">
                                    <?= esc(substr((string) $t['qr_token'], 0, 16)) ?>...
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
