<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="tk-hero py-5">
    <div class="container py-3">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge bg-warning text-dark rounded-pill px-3 py-2 mb-3 fw-semibold">
                    <i class="bi bi-lightning-charge-fill me-1"></i>E-Ticket Instan &amp; QR Check-In
                </span>
                <h1 class="display-5 fw-bold mb-3">Temukan &amp; Pesan Tiket Acara Favoritmu di TIKETIN</h1>
                <p class="lead opacity-75 mb-4">Seminar, konser, workshop, festival, dan acara komunitas dalam satu platform pemesanan tiket digital yang cepat dan aman.</p>
                <form action="<?= site_url('events') ?>" method="get" class="bg-white p-2 rounded-3 shadow d-flex flex-wrap gap-2">
                    <input type="text" name="q" class="form-control border-0 flex-grow-1" placeholder="Cari seminar, konser, lokasi..." value="<?= esc($keyword) ?>">
                    <select name="category" class="form-select border-0" style="max-width: 210px;">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= esc((string) $cat['id']) ?>" <?= (int) $categoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                                <?= esc($cat['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-tk-accent px-4">Cari Acara</button>
                </form>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <div class="bg-white bg-opacity-10 border border-white border-opacity-25 rounded-4 p-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="badge bg-warning text-dark p-2 rounded-3"><i class="bi bi-qr-code fs-4"></i></span>
                        <div>
                            <div class="fw-bold">QR Code Unik per Tiket</div>
                            <div class="small opacity-75">Anti duplikasi &amp; check-in kurang dari 3 detik.</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="badge bg-info text-dark p-2 rounded-3"><i class="bi bi-shield-lock fs-4"></i></span>
                        <div>
                            <div class="fw-bold">Reservasi Stok Atomik</div>
                            <div class="small opacity-75">Batas bayar 15 menit, bebas overselling.</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="badge bg-light text-primary p-2 rounded-3"><i class="bi bi-file-earmark-pdf fs-4"></i></span>
                        <div>
                            <div class="fw-bold">Unduh E-Ticket PDF</div>
                            <div class="small opacity-75">Akses tiket digital kapan saja dari akun Anda.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1" style="color: #123B72;">Acara Populer &amp; Terbaru</h2>
            <p class="text-muted small mb-0">Pilih acara dan pesan tiket elektronik Anda sekarang.</p>
        </div>
        <a href="<?= site_url('events') ?>" class="btn btn-sm btn-outline-primary fw-semibold">Lihat Semua &rarr;</a>
    </div>

    <div class="row g-4">
        <?php if ($events === []): ?>
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">Belum ada acara yang dipublikasikan.</div>
            </div>
        <?php else: ?>
            <?php foreach ($events as $ev): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card tk-event-card shadow-sm h-100 bg-white">
                        <img src="<?= esc((string) ($ev['poster'] ?: '/assets/poster-placeholder.svg')) ?>"
                             alt="<?= esc($ev['event_name']) ?>"
                             class="card-img-top object-fit-cover" style="height: 190px;">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-primary-subtle text-primary"><?= esc($ev['category_name']) ?></span>
                                <span class="small text-muted"><i class="bi bi-calendar3 me-1"></i><?= esc($ev['event_date']) ?></span>
                            </div>
                            <h3 class="h6 fw-bold mb-2"><?= esc($ev['event_name']) ?></h3>
                            <p class="small text-muted mb-3"><i class="bi bi-geo-alt me-1"></i><?= esc($ev['venue']) ?></p>
                            <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="small text-muted">Mulai dari</div>
                                    <div class="fw-bold text-primary">Rp<?= number_format((float) $ev['min_price'], 0, ',', '.') ?></div>
                                </div>
                                <a href="<?= site_url('events/' . $ev['slug']) ?>" class="btn btn-sm btn-tk-primary px-3 fw-semibold">
                                    Pesan Tiket
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
