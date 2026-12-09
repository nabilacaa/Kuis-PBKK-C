<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Panel Pengelola – TIKETIN') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/tiketin.css') ?>" rel="stylesheet">
</head>
<body>
    <?php $role = (string) session()->get('role'); ?>
    <div class="d-flex min-vh-100">
        <aside class="tk-sidebar text-white d-flex flex-column p-3">
            <a href="<?= site_url($role === 'officer' ? 'officer/checkin' : 'admin/dashboard') ?>" class="d-flex align-items-center gap-2 text-white text-decoration-none mb-4 px-2 pt-1">
                <span class="tk-brand-badge border border-light border-opacity-25"><i class="bi bi-ticket-perforated-fill"></i></span>
                <div>
                    <div class="fw-bold lh-1">TIKETIN</div>
                    <small class="text-warning text-uppercase" style="font-size: 0.7rem;"><?= esc($role) ?></small>
                </div>
            </a>

            <ul class="nav flex-column gap-1 mb-auto">
                <?php if (in_array($role, ['admin', 'organizer'], true)): ?>
                    <li class="nav-item">
                        <a href="<?= site_url('admin/dashboard') ?>" class="nav-link <?= uri_string() === 'admin/dashboard' ? 'active' : '' ?>">
                            <i class="bi bi-speedometer2 me-2"></i>Dashboard
                        </a>
                    </li>
                    <?php if ($role === 'admin'): ?>
                        <li class="nav-item">
                            <a href="<?= site_url('admin/users') ?>" class="nav-link <?= str_starts_with(uri_string(), 'admin/users') ? 'active' : '' ?>">
                                <i class="bi bi-people me-2"></i>Data Users
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a href="<?= site_url('admin/categories') ?>" class="nav-link <?= str_starts_with(uri_string(), 'admin/categories') ? 'active' : '' ?>">
                            <i class="bi bi-tags me-2"></i>Event Categories
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('admin/events') ?>" class="nav-link <?= str_starts_with(uri_string(), 'admin/events') ? 'active' : '' ?>">
                            <i class="bi bi-calendar-event me-2"></i>Events &amp; Tiket
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('admin/bookings') ?>" class="nav-link <?= str_starts_with(uri_string(), 'admin/bookings') ? 'active' : '' ?>">
                            <i class="bi bi-receipt me-2"></i>Bookings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('admin/payments') ?>" class="nav-link <?= str_starts_with(uri_string(), 'admin/payments') ? 'active' : '' ?>">
                            <i class="bi bi-credit-card me-2"></i>Payments
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('admin/tickets') ?>" class="nav-link <?= str_starts_with(uri_string(), 'admin/tickets') ? 'active' : '' ?>">
                            <i class="bi bi-ticket-detailed me-2"></i>E-Tickets
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('admin/checkin') ?>" class="nav-link <?= str_starts_with(uri_string(), 'admin/checkin') ? 'active' : '' ?>">
                            <i class="bi bi-qr-code-scan me-2"></i>Check-In QR
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('admin/reports') ?>" class="nav-link <?= str_starts_with(uri_string(), 'admin/reports') ? 'active' : '' ?>">
                            <i class="bi bi-bar-chart-line me-2"></i>Reports
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a href="<?= site_url('officer/checkin') ?>" class="nav-link active">
                            <i class="bi bi-qr-code-scan me-2"></i>Validasi QR Check-In
                        </a>
                    </li>
                <?php endif; ?>

                <li class="nav-item mt-3 pt-3 border-top border-light border-opacity-25">
                    <a href="<?= site_url('/') ?>" class="nav-link">
                        <i class="bi bi-globe me-2"></i>Portal Publik
                    </a>
                </li>
            </ul>

            <div class="border-top border-light border-opacity-25 pt-3 mt-3 px-2">
                <div class="small fw-semibold"><?= esc((string) session()->get('name')) ?></div>
                <div class="small text-white-50 mb-2"><?= esc((string) session()->get('email')) ?></div>
                <form action="<?= site_url('logout') ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-light btn-sm w-100 fw-semibold">
                        <i class="bi bi-box-arrow-right me-1"></i>Keluar
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex-grow-1 d-flex flex-column">
            <header class="bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                <h1 class="h5 fw-bold mb-0"><?= esc($title ?? 'TIKETIN Management') ?></h1>
                <span class="badge bg-primary-subtle text-primary text-uppercase px-3 py-2">Role: <?= esc($role) ?></span>
            </header>

            <main class="p-4 flex-grow-1">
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

                <?= $this->renderSection('content') ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
