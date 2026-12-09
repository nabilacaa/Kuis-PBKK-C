<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-5">
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <img src="<?= esc((string) ($event['poster'] ?: '/assets/poster-placeholder.svg')) ?>"
                     alt="<?= esc($event['event_name']) ?>" class="w-100 object-fit-cover" style="max-height: 340px;">
                <div class="card-body p-4">
                    <span class="badge bg-primary-subtle text-primary mb-2"><?= esc($event['category_name']) ?></span>
                    <h1 class="h3 fw-bold mb-3" style="color: #123B72;"><?= esc($event['event_name']) ?></h1>

                    <div class="row g-3 mb-4 small">
                        <div class="col-sm-6">
                            <div class="p-3 bg-light rounded-3">
                                <div class="text-muted mb-1"><i class="bi bi-calendar-event me-1"></i>Tanggal &amp; Waktu</div>
                                <div class="fw-semibold"><?= esc($event['event_date']) ?></div>
                                <div><?= esc(substr($event['start_time'], 0, 5)) ?> – <?= esc(substr($event['end_time'], 0, 5)) ?> WIB</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 bg-light rounded-3">
                                <div class="text-muted mb-1"><i class="bi bi-geo-alt me-1"></i>Lokasi</div>
                                <div class="fw-semibold"><?= esc($event['venue']) ?></div>
                                <div class="text-muted"><?= esc($event['address']) ?></div>
                            </div>
                        </div>
                    </div>

                    <h2 class="h6 fw-bold mb-2">Deskripsi Acara</h2>
                    <p class="text-muted mb-0"><?= nl2br(esc((string) ($event['description'] ?? '—'))) ?></p>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 84px;">
                <h2 class="h5 fw-bold mb-3" style="color: #123B72;">Pilih Tiket &amp; Pesan</h2>

                <?php if (! session()->get('isLoggedIn')): ?>
                    <div class="alert alert-info small">
                        Silakan <a href="<?= site_url('login') ?>" class="fw-semibold">masuk</a> atau <a href="<?= site_url('register') ?>" class="fw-semibold">daftar akun</a> untuk memesan tiket acara ini.
                    </div>
                <?php endif; ?>

                <form action="<?= site_url('customer/bookings') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="event_id" value="<?= esc((string) $event['id']) ?>">

                    <?php foreach ($tickets as $tc): ?>
                        <?php $avail = (int) $tc['available_qty']; ?>
                        <div class="border rounded-3 p-3 mb-3 <?= $avail === 0 ? 'bg-light opacity-75' : 'bg-white' ?>">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <div>
                                    <div class="fw-bold"><?= esc($tc['ticket_name']) ?></div>
                                    <div class="text-primary fw-bold">Rp<?= number_format((float) $tc['price'], 0, ',', '.') ?></div>
                                </div>
                                <span class="badge <?= $avail > 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                                    <?= $avail > 0 ? 'Sisa ' . $avail : 'Habis' ?>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <small class="text-muted">Maks <?= esc((string) $tc['max_per_order']) ?>/pesanan</small>
                                <input type="number" name="qty[<?= esc((string) $tc['id']) ?>]"
                                       class="form-control form-control-sm text-center tk-qty"
                                       data-price="<?= esc((string) (float) $tc['price']) ?>"
                                       style="width: 84px;" min="0"
                                       max="<?= esc((string) min($avail, (int) $tc['max_per_order'])) ?>"
                                       value="0" <?= $avail === 0 ? 'disabled' : '' ?>>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php if (session()->get('isLoggedIn')): ?>
                        <hr>
                        <h3 class="h6 fw-bold mb-2">Data Pemesan / Peserta</h3>
                        <div class="mb-2">
                            <label class="form-label small mb-1">Nama Peserta</label>
                            <input type="text" name="attendee_name" class="form-control form-control-sm"
                                   value="<?= esc((string) old('attendee_name', session()->get('name'))) ?>" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small mb-1">Email E-Ticket</label>
                            <input type="email" name="attendee_email" class="form-control form-control-sm"
                                   value="<?= esc((string) old('attendee_email', session()->get('email'))) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small mb-1">No. HP / WhatsApp</label>
                            <input type="text" name="attendee_phone" class="form-control form-control-sm"
                                   value="<?= esc((string) old('attendee_phone', '081234567890')) ?>" required>
                        </div>

                        <div class="bg-light rounded-3 p-3 mb-3 small">
                            <div class="d-flex justify-content-between mb-1">
                                <span>Subtotal Tiket</span>
                                <strong id="tk-subtotal">Rp0</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span>Biaya Admin</span>
                                <strong>Rp5.000</strong>
                            </div>
                            <div class="d-flex justify-content-between border-top pt-2 mt-2 fs-6">
                                <span class="fw-bold">Total Pembayaran</span>
                                <strong class="text-primary" id="tk-total">Rp0</strong>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-tk-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-ticket-perforated me-1"></i>Buat Booking Sekarang
                        </button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.querySelectorAll('.tk-qty').forEach(function (input) {
    input.addEventListener('input', function () {
        let subtotal = 0;
        document.querySelectorAll('.tk-qty').forEach(function (el) {
            subtotal += (parseInt(el.value || '0', 10) * parseFloat(el.dataset.price || '0'));
        });
        const adminFee = subtotal > 0 ? 5000 : 0;
        const fmt = (n) => 'Rp' + n.toLocaleString('id-ID');
        const subEl = document.getElementById('tk-subtotal');
        const totEl = document.getElementById('tk-total');
        if (subEl) subEl.textContent = fmt(subtotal);
        if (totEl) totEl.textContent = fmt(subtotal + adminFee);
    });
});
</script>
<?= $this->endSection() ?>
