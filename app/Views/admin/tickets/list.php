<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th class="ps-4">Kode Tiket</th><th>Acara &amp; Kategori</th><th>Peserta</th><th>Status</th><th class="pe-4">Diterbitkan</th></tr>
            </thead>
            <tbody>
                <?php if ($tickets === []): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada e-ticket yang diterbitkan.</td></tr>
                <?php else: ?>
                    <?php foreach ($tickets as $t): ?>
                        <tr>
                            <td class="ps-4"><code><?= esc($t['ticket_code']) ?></code></td>
                            <td class="small">
                                <div class="fw-semibold"><?= esc($t['event_name']) ?></div>
                                <div class="text-muted"><?= esc($t['ticket_name']) ?> • <?= esc($t['booking_code']) ?></div>
                            </td>
                            <td class="small">
                                <div><?= esc($t['attendee_name']) ?></div>
                                <div class="text-muted"><?= esc($t['attendee_email']) ?></div>
                            </td>
                            <td>
                                <span class="badge <?= $t['status'] === 'Valid' ? 'bg-success-subtle text-success' : ($t['status'] === 'Used' ? 'bg-secondary-subtle text-secondary' : 'bg-danger-subtle text-danger') ?>">
                                    <?= esc($t['status']) ?>
                                </span>
                            </td>
                            <td class="pe-4 small text-muted"><?= esc($t['issued_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
