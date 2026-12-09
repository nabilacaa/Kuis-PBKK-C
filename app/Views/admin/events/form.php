<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm rounded-4 p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 fw-bold mb-0"><?= $event === null ? 'Tambah Acara Baru' : 'Edit Acara' ?></h2>
        <a href="<?= site_url('admin/events') ?>" class="btn btn-sm btn-outline-secondary">Kembali</a>
    </div>

    <form action="<?= esc($event === null ? site_url('admin/events') : site_url('admin/events/' . $event['id'] . '/update')) ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Nama Acara</label>
                <input type="text" name="event_name" class="form-control" value="<?= esc((string) old('event_name', $event['event_name'] ?? '')) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Kategori Acara</label>
                <select name="category_id" class="form-select" required>
                    <?php $selCat = (int) old('category_id', $event['category_id'] ?? 0); ?>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= esc((string) $c['id']) ?>" <?= $selCat === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Tanggal Acara</label>
                <input type="date" name="event_date" class="form-control" value="<?= esc((string) old('event_date', $event['event_date'] ?? date('Y-m-d', strtotime('+14 days')))) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Waktu Mulai</label>
                <input type="time" name="start_time" class="form-control" value="<?= esc((string) old('start_time', isset($event['start_time']) ? substr($event['start_time'], 0, 5) : '09:00')) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Waktu Selesai</label>
                <input type="time" name="end_time" class="form-control" value="<?= esc((string) old('end_time', isset($event['end_time']) ? substr($event['end_time'], 0, 5) : '17:00')) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Lokasi / Venue</label>
                <input type="text" name="venue" class="form-control" value="<?= esc((string) old('venue', $event['venue'] ?? '')) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Status Publikasi</label>
                <?php $selStatus = old('status', $event['status'] ?? 'published'); ?>
                <select name="status" class="form-select" required>
                    <option value="published" <?= $selStatus === 'published' ? 'selected' : '' ?>>Published</option>
                    <option value="draft" <?= $selStatus === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="archived" <?= $selStatus === 'archived' ? 'selected' : '' ?>>Archived</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Alamat Lengkap</label>
                <input type="text" name="address" class="form-control" value="<?= esc((string) old('address', $event['address'] ?? '')) ?>" required>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Deskripsi</label>
                <textarea name="description" class="form-control" rows="4"><?= esc((string) old('description', $event['description'] ?? '')) ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Poster Acara (JPG/PNG/WEBP, maks 2MB)</label>
                <input type="file" name="poster" class="form-control" accept=".jpg,.jpeg,.png,.webp">
            </div>
            <div class="col-12 pt-2">
                <button type="submit" class="btn btn-tk-primary px-4 fw-semibold">Simpan Acara</button>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
