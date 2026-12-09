<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php $scanAction = session()->get('role') === 'officer' ? site_url('officer/checkin/scan') : site_url('admin/checkin/scan'); ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h5 fw-bold mb-0" style="color: #123B72;"><i class="bi bi-qr-code-scan me-2"></i>Validasi QR Tiket</h2>
                <button type="button" id="btnToggleCamera" class="btn btn-sm btn-outline-primary fw-semibold">
                    <i class="bi bi-camera-video me-1"></i>Scan Kamera
                </button>
            </div>
            <p class="small text-muted mb-3">Pindai QR Code dengan kamera atau masukkan kode tiket / QR token peserta untuk validasi check-in.</p>

            <div id="qrReaderWrap" class="mb-3 d-none">
                <div id="qr-reader" class="rounded-3 overflow-hidden border"></div>
            </div>

            <form id="checkinForm" action="<?= esc($scanAction) ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Acara</label>
                    <select name="event_id" class="form-select">
                        <option value="">-- Semua Acara Ditugaskan --</option>
                        <?php foreach ($events as $ev): ?>
                            <option value="<?= esc((string) $ev['id']) ?>"><?= esc($ev['event_name']) ?> (<?= esc($ev['event_date']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">QR Token / Kode Tiket</label>
                    <input type="text" id="qrTokenInput" name="qr_token" class="form-control" placeholder="Tempel QR token atau TKT-..." autofocus required>
                </div>
                <button type="submit" class="btn btn-tk-primary w-100 py-2 fw-semibold">
                    <i class="bi bi-check2-square me-1"></i>Validasi &amp; Check-In
                </button>
            </form>

            <?php if (is_array($result)): ?>
                <div class="alert <?= $result['ok'] ? 'alert-success' : 'alert-danger' ?> mt-4 mb-0">
                    <div class="fw-bold mb-1"><?= esc($result['status_code']) ?>: <?= esc($result['message']) ?></div>
                    <?php if (! empty($result['ticket'])): ?>
                        <div class="small">
                            Peserta: <strong><?= esc($result['ticket']['attendee_name']) ?></strong><br>
                            Tiket: <code><?= esc($result['ticket']['ticket_code']) ?></code> (<?= esc($result['ticket']['ticket_name']) ?>)<br>
                            Acara: <?= esc($result['ticket']['event_name']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Riwayat Check-In Terbaru</h2>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr><th class="ps-4">Tiket</th><th>Peserta</th><th>Acara</th><th class="pe-4">Waktu</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($checkins === []): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada riwayat check-in.</td></tr>
                        <?php else: ?>
                            <?php foreach ($checkins as $c): ?>
                                <tr>
                                    <td class="ps-4"><code><?= esc($c['ticket_code']) ?></code></td>
                                    <td class="small fw-semibold"><?= esc($c['attendee_name']) ?></td>
                                    <td class="small text-muted"><?= esc($c['event_name']) ?></td>
                                    <td class="pe-4 small text-muted"><?= esc($c['checkin_time']) ?></td>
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
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
let qrScanner = null;
const btn = document.getElementById('btnToggleCamera');
const wrap = document.getElementById('qrReaderWrap');

if (btn && wrap) {
    btn.addEventListener('click', function () {
        if (qrScanner) {
            qrScanner.stop().then(() => {
                qrScanner.clear();
                qrScanner = null;
                wrap.classList.add('d-none');
                btn.innerHTML = '<i class="bi bi-camera-video me-1"></i>Scan Kamera';
            });
            return;
        }

        wrap.classList.remove('d-none');
        btn.innerHTML = '<i class="bi bi-stop-circle me-1"></i>Tutup Kamera';
        qrScanner = new Html5Qrcode('qr-reader');
        qrScanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 220, height: 220 } },
            (decodedText) => {
                document.getElementById('qrTokenInput').value = decodedText;
                qrScanner.stop().then(() => {
                    document.getElementById('checkinForm').submit();
                });
            }
        ).catch(() => {
            alert('Kamera tidak tersedia atau izin kamera ditolak browser.');
            wrap.classList.add('d-none');
            qrScanner = null;
            btn.innerHTML = '<i class="bi bi-camera-video me-1"></i>Scan Kamera';
        });
    });
}
</script>
<?= $this->endSection() ?>
