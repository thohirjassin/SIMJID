<?php
require_once __DIR__ . '/auth.php';
requireLogin();
$user = getCurrentUser();
if (!$user) { redirect(APP_URL . '/login.php'); }
$masjidNama = getSetting('masjid_nama', 'Masjid Al-Ikhlas');
$warnaPrimer = getSetting('warna_primer', '#1a6b3c');
$warnaSecondary = getSetting('warna_sekunder', '#d4a017');
$flashSuccess = getFlash('success');
$flashError = getFlash('error');

// Determine active menu
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$currentDir = basename(dirname($_SERVER['PHP_SELF']));

// Stats for sidebar badges
$db = getDB();
try {
    $suratBaru = $db->query("SELECT COUNT(*) FROM surat WHERE status='Baru'")->fetchColumn();
    $kegiatanHariIni = $db->query("SELECT COUNT(*) FROM kegiatan WHERE DATE(tanggal_mulai)=CURDATE() AND status='Berjalan'")->fetchColumn();
} catch(Exception $e) {
    $suratBaru = 0; $kegiatanHariIni = 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Dashboard' ?> — <?= htmlspecialchars($masjidNama) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <style>
        :root {
            --primary: <?= $warnaPrimer ?>;
            --secondary: <?= $warnaSecondary ?>;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="fas fa-mosque"></i></div>
        <div class="brand-text">
            <div class="brand-name">SIMJID</div>
            <div class="brand-sub"><?= htmlspecialchars($masjidNama) ?></div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">UTAMA</div>
        
        <a href="<?= APP_URL ?>/index.php" class="nav-item <?= $currentPage === 'index' ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>

        <div class="nav-section-label">KEUANGAN</div>
        
        <a href="<?= APP_URL ?>/pages/keuangan/transaksi.php" class="nav-item <?= ($currentDir === 'keuangan' && $currentPage === 'transaksi') ? 'active' : '' ?>">
            <i class="fas fa-exchange-alt"></i>
            <span>Transaksi</span>
        </a>
        <a href="<?= APP_URL ?>/pages/keuangan/laporan.php" class="nav-item <?= ($currentDir === 'keuangan' && $currentPage === 'laporan') ? 'active' : '' ?>">
            <i class="fas fa-file-invoice-dollar"></i>
            <span>Laporan Keuangan</span>
        </a>
        <a href="<?= APP_URL ?>/pages/keuangan/akun.php" class="nav-item <?= ($currentDir === 'keuangan' && $currentPage === 'akun') ? 'active' : '' ?>">
            <i class="fas fa-list-ol"></i>
            <span>Bagan Akun</span>
        </a>

        <div class="nav-section-label">SDM</div>
        
        <a href="<?= APP_URL ?>/pages/jamaah/index.php" class="nav-item <?= $currentDir === 'jamaah' ? 'active' : '' ?>">
            <i class="fas fa-users"></i>
            <span>Data Jamaah</span>
        </a>

        <div class="nav-section-label">PROGRAM</div>
        
        <a href="<?= APP_URL ?>/pages/kegiatan/index.php" class="nav-item <?= ($currentDir === 'kegiatan' && $currentPage === 'index') ? 'active' : '' ?>">
            <i class="fas fa-calendar-alt"></i>
            <span>Kegiatan</span>
            <?= $kegiatanHariIni > 0 ? "<span class='badge-nav'>$kegiatanHariIni</span>" : '' ?>
        </a>
        <a href="<?= APP_URL ?>/pages/kegiatan/jadwal_sholat.php" class="nav-item <?= ($currentDir === 'kegiatan' && $currentPage === 'jadwal_sholat') ? 'active' : '' ?>">
            <i class="fas fa-mosque"></i>
            <span>Jadwal Sholat</span>
        </a>

        <div class="nav-section-label">ADMINISTRASI</div>
        
        <a href="<?= APP_URL ?>/pages/administrasi/surat.php" class="nav-item <?= ($currentDir === 'administrasi' && $currentPage === 'surat') ? 'active' : '' ?>">
            <i class="fas fa-envelope"></i>
            <span>Surat & Notulen</span>
            <?= $suratBaru > 0 ? "<span class='badge-nav'>$suratBaru</span>" : '' ?>
        </a>
        <a href="<?= APP_URL ?>/pages/administrasi/arsip.php" class="nav-item <?= ($currentDir === 'administrasi' && $currentPage === 'arsip') ? 'active' : '' ?>">
            <i class="fas fa-archive"></i>
            <span>Arsip Dokumen</span>
        </a>

        <div class="nav-section-label">EVALUASI</div>
        
        <a href="<?= APP_URL ?>/pages/kpi/index.php" class="nav-item <?= $currentDir === 'kpi' ? 'active' : '' ?>">
            <i class="fas fa-chart-line"></i>
            <span>KPI & Kinerja</span>
        </a>

        <?php if (hasRole(['super_admin', 'admin'])): ?>
        <div class="nav-section-label">PENGATURAN</div>
        
        <a href="<?= APP_URL ?>/pages/settings/index.php" class="nav-item <?= $currentDir === 'settings' ? 'active' : '' ?>">
            <i class="fas fa-cog"></i>
            <span>Pengaturan</span>
        </a>
        
        <a href="<?= APP_URL ?>/pages/settings/users.php" class="nav-item <?= ($currentDir === 'settings' && $currentPage === 'users') ? 'active' : '' ?>">
            <i class="fas fa-user-cog"></i>
            <span>Manajemen Pengguna</span>
        </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar">
                <?= strtoupper(substr($user['name'], 0, 1)) ?>
            </div>
            <div class="user-detail">
                <div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
                <div class="user-role"><?= ucfirst(str_replace('_', ' ', $user['role'])) ?></div>
            </div>
        </div>
        <a href="<?= APP_URL ?>/logout.php" class="btn-logout" title="Keluar">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</aside>

<!-- Main Content -->
<div class="main-wrapper">
    <!-- Topbar -->
    <header class="topbar">
        <button class="toggle-sidebar" id="toggleSidebar">
            <i class="fas fa-bars"></i>
        </button>
        <div class="topbar-title"><?= $pageTitle ?? 'Dashboard' ?></div>
        <div class="topbar-right">
            <div class="hijri-date" id="hijriDate">
                <i class="fas fa-moon"></i>
                <span>Loading...</span>
            </div>
            <div class="prayer-time-widget">
                <i class="fas fa-clock"></i>
                <span id="currentTime">--:--</span>
            </div>
        </div>
    </header>

    <!-- Flash Messages -->
    <?php if ($flashSuccess): ?>
    <div class="alert-flash alert-success" id="flashMsg">
        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($flashSuccess) ?>
        <button onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
    </div>
    <?php endif; ?>
    <?php if ($flashError): ?>
    <div class="alert-flash alert-error" id="flashMsg">
        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($flashError) ?>
        <button onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
    </div>
    <?php endif; ?>

    <main class="content">
