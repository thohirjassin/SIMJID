<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'Dashboard';


// ---- Dashboard Stats ----
try {
    $db = getDB();

    // Keuangan bulan ini
    $stmt = $db->query("SELECT 
        SUM(CASE WHEN jenis='Pemasukan' THEN jumlah ELSE 0 END) as total_masuk,
        SUM(CASE WHEN jenis='Pengeluaran' THEN jumlah ELSE 0 END) as total_keluar
        FROM transaksi_keuangan 
        WHERE MONTH(tanggal)=MONTH(NOW()) AND YEAR(tanggal)=YEAR(NOW()) AND status='Terverifikasi'");
    $keuangan = $stmt->fetch();
    $totalMasuk = $keuangan['total_masuk'] ?? 0;
    $totalKeluar = $keuangan['total_keluar'] ?? 0;

    // Jamaah
    $totalJamaah = $db->query("SELECT COUNT(*) FROM jamaah WHERE is_active=1")->fetchColumn();
    $totalTakmir  = $db->query("SELECT COUNT(*) FROM takmir WHERE is_active=1")->fetchColumn();
    $totalDhuafa  = $db->query("SELECT COUNT(*) FROM jamaah WHERE is_dhuafa=1 AND is_active=1")->fetchColumn();

    // Kegiatan
    $kegiatanBulanIni = $db->query("SELECT COUNT(*) FROM kegiatan WHERE MONTH(tanggal_mulai)=MONTH(NOW()) AND YEAR(tanggal_mulai)=YEAR(NOW())")->fetchColumn();
    $kegiatanSelesai  = $db->query("SELECT COUNT(*) FROM kegiatan WHERE status='Selesai' AND MONTH(tanggal_mulai)=MONTH(NOW())")->fetchColumn();

    // Surat
    $suratMasukBaru = $db->query("SELECT COUNT(*) FROM surat WHERE jenis='Masuk' AND status='Baru'")->fetchColumn();

    // Transaksi 6 bulan terakhir (chart)
    $chartData = $db->query("
        SELECT DATE_FORMAT(tanggal,'%b %Y') as bln, 
               SUM(CASE WHEN jenis='Pemasukan' THEN jumlah ELSE 0 END) as masuk,
               SUM(CASE WHEN jenis='Pengeluaran' THEN jumlah ELSE 0 END) as keluar
        FROM transaksi_keuangan 
        WHERE tanggal >= DATE_SUB(NOW(), INTERVAL 6 MONTH) AND status='Terverifikasi'
        GROUP BY DATE_FORMAT(tanggal,'%Y-%m')
        ORDER BY tanggal
    ")->fetchAll();

    // Kegiatan mendatang
    $kegiatanMendatang = $db->query("
        SELECT k.*, kk.nama as kategori_nama, kk.warna as kategori_warna
        FROM kegiatan k
        LEFT JOIN kategori_kegiatan kk ON k.kategori_id = kk.id
        WHERE k.tanggal_mulai >= NOW() AND k.status='Direncanakan'
        ORDER BY k.tanggal_mulai ASC LIMIT 5
    ")->fetchAll();

    // Transaksi terbaru
    $transaksiTerbaru = $db->query("
        SELECT t.*, a.nama_akun
        FROM transaksi_keuangan t
        LEFT JOIN akun_keuangan a ON t.akun_id = a.id
        ORDER BY t.created_at DESC LIMIT 8
    ")->fetchAll();

    // Dana per kategori (chart donut)
    $danaKategori = $db->query("
        SELECT a.kategori, 
               SUM(CASE WHEN t.jenis='Pemasukan' THEN t.jumlah ELSE 0 END) -
               SUM(CASE WHEN t.jenis='Pengeluaran' THEN t.jumlah ELSE 0 END) as saldo
        FROM transaksi_keuangan t
        JOIN akun_keuangan a ON t.akun_id = a.id
        WHERE a.kategori IN ('Zakat','Infaq','Sedekah','Wakaf','Qurban') AND t.status='Terverifikasi'
        GROUP BY a.kategori
    ")->fetchAll();

} catch (Exception $e) {
    $totalMasuk = $totalKeluar = $totalJamaah = $totalTakmir = $totalDhuafa = 0;
    $kegiatanBulanIni = $kegiatanSelesai = $suratMasukBaru = 0;
    $chartData = $kegiatanMendatang = $transaksiTerbaru = $danaKategori = [];
}

$saldo = $totalMasuk - $totalKeluar;
$masjidNama2 = getSetting('masjid_nama', 'Masjid');
$bulanIni = date('F Y');

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="page-title">Dashboard</div>
        <div class="page-subtitle">Selamat datang, <?= htmlspecialchars($user['name']) ?> — <?= $bulanIni ?></div>
    </div>
    <div class="page-header-right">
        <a href="pages/keuangan/transaksi.php?action=add" class="btn btn-primary">
            <i class="fas fa-plus"></i> Catat Transaksi
        </a>
        <button class="btn btn-outline" onclick="window.print()">
            <i class="fas fa-print"></i> Cetak
        </button>
    </div>
</div>

<!-- Stat Cards -->
<div class="stat-grid">
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-arrow-down"></i></div>
        <div class="stat-info">
            <div class="stat-value" style="font-size:18px;"><?= formatRupiah($totalMasuk) ?></div>
            <div class="stat-label">Total Pemasukan Bulan Ini</div>
        </div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-arrow-up"></i></div>
        <div class="stat-info">
            <div class="stat-value" style="font-size:18px;"><?= formatRupiah($totalKeluar) ?></div>
            <div class="stat-label">Total Pengeluaran Bulan Ini</div>
        </div>
    </div>
    <div class="stat-card stat-gold">
        <div class="stat-icon"><i class="fas fa-balance-scale"></i></div>
        <div class="stat-info">
            <div class="stat-value" style="font-size:18px; color:<?= $saldo >= 0 ? '#10b981' : '#ef4444' ?>"><?= formatRupiah(abs($saldo)) ?></div>
            <div class="stat-label">Saldo Bersih</div>
        </div>
    </div>
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($totalJamaah) ?></div>
            <div class="stat-label">Total Jamaah Aktif</div>
        </div>
    </div>
    <div class="stat-card stat-purple">
        <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $kegiatanBulanIni ?></div>
            <div class="stat-label">Kegiatan Bulan Ini</div>
            <div class="stat-change up"><i class="fas fa-check"></i> <?= $kegiatanSelesai ?> selesai</div>
        </div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-envelope"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $suratMasukBaru ?></div>
            <div class="stat-label">Surat Masuk Belum Diproses</div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="grid grid-2 mb-24">
    <!-- Chart Keuangan -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-chart-bar"></i> Arus Kas 6 Bulan</div>
            <a href="pages/keuangan/laporan.php" class="btn btn-sm btn-outline">Laporan</a>
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="chartKeuangan"></canvas>
            </div>
        </div>
    </div>

    <!-- Chart Dana ZISWAF -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-chart-pie"></i> Distribusi Dana ZISWAF</div>
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="chartZiswaf"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Activity + Upcoming -->
<div class="grid grid-2">
    <!-- Transaksi Terbaru -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-history"></i> Transaksi Terbaru</div>
            <a href="pages/keuangan/transaksi.php" class="btn btn-sm btn-outline">Lihat Semua</a>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-wrapper">
                <table class="table-main">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Jenis</th>
                            <th>Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($transaksiTerbaru)): ?>
                        <tr><td colspan="4" class="text-center text-muted" style="padding:24px;">Belum ada transaksi</td></tr>
                    <?php else: ?>
                        <?php foreach ($transaksiTerbaru as $t): ?>
                        <tr>
                            <td style="white-space:nowrap;"><?= formatTanggal($t['tanggal']) ?></td>
                            <td>
                                <div style="font-weight:500;font-size:13px;"><?= htmlspecialchars(substr($t['keterangan'] ?? $t['nama_akun'], 0, 35)) ?></div>
                                <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($t['nama_akun']) ?></div>
                            </td>
                            <td>
                                <span class="badge <?= $t['jenis'] === 'Pemasukan' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $t['jenis'] ?>
                                </span>
                            </td>
                            <td style="font-weight:600;color:<?= $t['jenis']==='Pemasukan'?'#10b981':'#ef4444' ?>;white-space:nowrap;">
                                <?= formatRupiah($t['jumlah']) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Kegiatan Mendatang -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-calendar-alt"></i> Kegiatan Mendatang</div>
            <a href="pages/kegiatan/index.php" class="btn btn-sm btn-outline">Lihat Semua</a>
        </div>
        <div class="card-body">
            <?php if (empty($kegiatanMendatang)): ?>
                <div class="text-center text-muted" style="padding:30px 0;">
                    <i class="fas fa-calendar-times" style="font-size:40px;opacity:0.3;"></i>
                    <p style="margin-top:12px;">Tidak ada kegiatan mendatang</p>
                </div>
            <?php else: ?>
                <?php foreach ($kegiatanMendatang as $k): ?>
                <div style="display:flex;gap:14px;padding:14px 0;border-bottom:1px solid var(--border);align-items:flex-start;">
                    <div style="
                        width:48px;height:48px;border-radius:10px;
                        background:<?= htmlspecialchars($k['kategori_warna'] ?? '#1a6b3c') ?>20;
                        color:<?= htmlspecialchars($k['kategori_warna'] ?? '#1a6b3c') ?>;
                        display:flex;flex-direction:column;align-items:center;justify-content:center;
                        flex-shrink:0;
                    ">
                        <div style="font-size:16px;font-weight:700;line-height:1;"><?= date('d', strtotime($k['tanggal_mulai'])) ?></div>
                        <div style="font-size:9px;text-transform:uppercase;"><?= date('M', strtotime($k['tanggal_mulai'])) ?></div>
                    </div>
                    <div>
                        <div style="font-weight:600;font-size:13.5px;"><?= htmlspecialchars($k['nama_kegiatan']) ?></div>
                        <div style="font-size:12px;color:var(--text-muted);margin-top:3px;">
                            <i class="fas fa-clock" style="font-size:10px;"></i> <?= date('H:i', strtotime($k['tanggal_mulai'])) ?> WIB
                            <?php if ($k['lokasi']): ?> &nbsp;&bull;&nbsp; <i class="fas fa-map-marker-alt" style="font-size:10px;"></i> <?= htmlspecialchars($k['lokasi']) ?><?php endif; ?>
                        </div>
                        <?php if ($k['kategori_nama']): ?>
                        <span class="badge badge-primary" style="margin-top:6px;font-size:10px;">
                            <?= htmlspecialchars($k['kategori_nama']) ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Quick Stats -->
<div class="grid grid-3 mt-24">
    <div class="card-islamic">
        <div class="title">Total Jamaah Terdaftar</div>
        <div class="amount"><?= number_format($totalJamaah) ?></div>
        <div style="margin-top:8px;font-size:12px;color:rgba(255,255,255,0.6);">
            <i class="fas fa-user-tie"></i> <?= $totalTakmir ?> Takmir &nbsp;
            <i class="fas fa-hand-holding-heart"></i> <?= $totalDhuafa ?> Dhuafa
        </div>
    </div>
    <div class="card" style="background:linear-gradient(135deg,#0d6efd,#0056cc);color:#fff;border:none;">
        <div class="card-body">
            <div style="font-size:13px;opacity:0.8;margin-bottom:8px;">Kegiatan Terlaksana Bulan Ini</div>
            <div style="font-size:36px;font-weight:700;"><?= $kegiatanSelesai ?> / <?= $kegiatanBulanIni ?></div>
            <?php 
            $persen = $kegiatanBulanIni > 0 ? round($kegiatanSelesai/$kegiatanBulanIni*100) : 0;
            ?>
            <div style="margin-top:10px;">
                <div style="background:rgba(255,255,255,0.2);border-radius:20px;height:6px;">
                    <div style="background:#fff;width:<?= $persen ?>%;height:100%;border-radius:20px;"></div>
                </div>
                <div style="font-size:11px;opacity:0.7;margin-top:4px;"><?= $persen ?>% tercapai</div>
            </div>
        </div>
    </div>
    <div class="card" style="background:linear-gradient(135deg,#d4a017,#b8860e);color:#fff;border:none;">
        <div class="card-body">
            <div style="font-size:13px;opacity:0.8;margin-bottom:8px;">Saldo Kas Keseluruhan</div>
            <div style="font-size:24px;font-weight:700;"><?= formatRupiah($saldo) ?></div>
            <div style="font-size:12px;opacity:0.7;margin-top:8px;">
                <?= $saldo >= 0 ? '↑ Surplus' : '↓ Defisit' ?> bulan ini
            </div>
        </div>
    </div>
</div>

<script>
// Chart Keuangan
const chartLabels = <?= json_encode(array_column($chartData, 'bln')) ?>;
const chartMasuk  = <?= json_encode(array_map(fn($d) => (float)$d['masuk'], $chartData)) ?>;
const chartKeluar = <?= json_encode(array_map(fn($d) => (float)$d['keluar'], $chartData)) ?>;

new Chart(document.getElementById('chartKeuangan'), {
    type: 'bar',
    data: {
        labels: chartLabels.length ? chartLabels : ['Jan','Feb','Mar','Apr','Mei','Jun'],
        datasets: [
            { label: 'Pemasukan', data: chartMasuk, backgroundColor: '#10b981', borderRadius: 6 },
            { label: 'Pengeluaran', data: chartKeluar, backgroundColor: '#ef4444', borderRadius: 6 }
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } },
        scales: {
            y: { ticks: { callback: v => 'Rp ' + (v/1000000).toFixed(1) + 'jt' } }
        }
    }
});

// Chart ZISWAF
const ziswafLabels = <?= json_encode(array_column($danaKategori, 'kategori')) ?>;
const ziswafData   = <?= json_encode(array_map(fn($d) => max(0, (float)$d['saldo']), $danaKategori)) ?>;

new Chart(document.getElementById('chartZiswaf'), {
    type: 'doughnut',
    data: {
        labels: ziswafLabels.length ? ziswafLabels : ['Zakat','Infaq','Sedekah','Wakaf','Qurban'],
        datasets: [{
            data: ziswafData.length ? ziswafData : [30,25,20,15,10],
            backgroundColor: ['#1a6b3c','#d4a017','#3b82f6','#8b5cf6','#ef4444'],
            borderWidth: 2, borderColor: '#fff'
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: {
            legend: { position: 'right' },
            tooltip: {
                callbacks: {
                    label: ctx => ctx.label + ': Rp ' + ctx.raw.toLocaleString('id-ID')
                }
            }
        }
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
