<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'TIKETIN – Online Ticket Booking') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/tiketin.css') ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg tk-navbar sticky-top py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" style="color: #123B72;" href="<?= site_url('/') ?>">
                <span class="tk-brand-badge"><i class="bi bi-ticket-perforated-fill"></i></span>
                <span>TIKETIN</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link fw-medium" href="<?= site_url('/') ?>">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link fw-medium" href="<?= site_url('events') ?>">Jelajahi Acara</a></li>
                    <?php if (session()->get('isLoggedIn')): ?>
                        <?php $role = (string) session()->get('role'); ?>
                        <?php if ($role === 'customer'): ?>
                            <li class="nav-item"><a class="nav-link fw-medium" href="<?= site_url('customer/dashboard') ?>">Dashboard</a></li>
                            <li class="nav-item"><a class="nav-link fw-medium" href="<?= site_url('customer/bookings') ?>">Pesanan</a></li>
                            <li class="nav-item"><a class="nav-link fw-medium" href="<?= site_url('customer/tickets') ?>">Tiket Saya</a></li>
                        <?php elseif (in_array($role, ['admin', 'organizer'], true)): ?>
                            <li class="nav-item"><a class="nav-link fw-semibold text-primary" href="<?= site_url('admin/dashboard') ?>">Panel Pengelola</a></li>
                        <?php elseif ($role === 'officer'): ?>
                            <li class="nav-item"><a class="nav-link fw-semibold text-primary" href="<?= site_url('officer/checkin') ?>">Scanner Check-In</a></li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <?php if (session()->get('isLoggedIn')): ?>
                        <a href="<?= site_url('customer/profile') ?>" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-person-circle me-1"></i><?= esc((string) session()->get('name')) ?>
                        </a>
                        <form action="<?= site_url('logout') ?>" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger">Keluar</button>
                        </form>
                    <?php else: ?>
                        <a href="<?= site_url('login') ?>" class="btn btn-sm btn-outline-primary px-3 fw-semibold">Masuk</a>
                        <a href="<?= site_url('register') ?>" class="btn btn-sm btn-tk-primary px-3 fw-semibold">Daftar</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1">
        <?php if (session()->getFlashdata('success') || session()->getFlashdata('error') || session()->getFlashdata('errors')): ?>
            <div class="container mt-3">
                <?php if (session()->getFlashdata('success')): ?>
                    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm">
                        <i class="bi bi-check-circle-fill me-2"></i><?= esc((string) session()->getFlashdata('success')) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if (session()->getFlashdata('error')): ?>
                    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc((string) session()->getFlashdata('error')) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if (is_array(session()->getFlashdata('errors'))): ?>
                    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm">
                        <ul class="mb-0 small">
                            <?php foreach (session()->getFlashdata('errors') as $err): ?>
                                <li><?= esc((string) $err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
    </main>

    <footer class="bg-white border-top py-4 mt-5">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
            <div><strong style="color: #123B72;">TIKETIN</strong> &mdash; Online Ticket Booking &amp; Management System (CodeIgniter 4)</div>
            <div>&copy; <?= date('Y') ?> TIKETIN</div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
