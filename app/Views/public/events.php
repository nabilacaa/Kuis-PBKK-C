<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container py-5">
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <form action="<?= site_url('events') ?>" method="get" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold mb-1">Cari Acara</label>
                <input type="text" name="q" class="form-control" placeholder="Nama acara, venue, deskripsi..." value="<?= esc($keyword) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Kategori</label>
                <select name="category" class="form-select">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= esc((string) $cat['id']) ?>" <?= (int) $categoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                            <?= esc($cat['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-tk-primary w-100 fw-semibold"><i class="bi bi-search me-1"></i>Terapkan Filter</button>
            </div>
        </form>
    </div>

    <div class="row g-4">
        <?php if ($events === []): ?>
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">Acara tidak ditemukan.</div>
            </div>
        <?php else: ?>
            <?php foreach ($events as $ev): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card tk-event-card shadow-sm h-100 bg-white">
                        <img src="<?= esc((string) ($ev['poster'] ?: '/assets/poster-placeholder.svg')) ?>"
                             alt="<?= esc($ev['event_name']) ?>"
                             class="card-img-top object-fit-cover" style="height: 190px;">
                        <div class="card-body d-flex flex-column">
                            <span class="badge bg-primary-subtle text-primary align-self-start mb-2"><?= esc($ev['category_name']) ?></span>
                            <h3 class="h6 fw-bold mb-1"><?= esc($ev['event_name']) ?></h3>
                            <div class="small text-muted mb-1"><i class="bi bi-calendar3 me-1"></i><?= esc($ev['event_date']) ?> • <?= esc(substr($ev['start_time'], 0, 5)) ?> WIB</div>
                            <div class="small text-muted mb-3"><i class="bi bi-geo-alt me-1"></i><?= esc($ev['venue']) ?></div>
                            <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                                <div class="fw-bold text-primary">Rp<?= number_format((float) $ev['min_price'], 0, ',', '.') ?></div>
                                <a href="<?= site_url('events/' . $ev['slug']) ?>" class="btn btn-sm btn-tk-primary px-3 fw-semibold">Detail &amp; Pesan</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
