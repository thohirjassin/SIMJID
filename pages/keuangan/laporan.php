<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$pageTitle = 'Laporan Keuangan';

$db = getDB();

$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');

// Neraca per akun
$neraca = $db->prepare("
    SELECT a.kode_akun, a.nama_akun, a.jenis, a.kategori,
           SUM(CASE WHEN t.jenis='Pemasukan' THEN t.jumlah ELSE 0 END) as total_masuk,
           SUM(CASE WHEN t.jenis='Pengeluaran' THEN t.jumlah ELSE 0 END) as total_keluar
    FROM akun_keuangan a
    LEFT JOIN transaksi_keuangan t ON t.akun_id = a.id 
        AND MONTH(t.tanggal)=? AND YEAR(t.tanggal)=? AND t.status='Terverifikasi'
    WHERE a.is_active=1
    GROUP BY a.id ORDER BY a.kode_akun
");
$neraca->execute([$bulan, $tahun]);
$akunData = $neraca->fetchAll();

$pendapatan = array_filter($akunData, fn($a) => $a['jenis'] === 'Pendapatan');
$beban      = array_filter($akunData, fn($a) => $a['jenis'] === 'Beban');

$totalPendapatan = array_sum(array_column(iterator_to_array($pendapatan), 'total_masuk'));
$totalBeban      = array_sum(array_column(iterator_to_array($beban), 'total_keluar'));

// Ringkasan ZISWAF
$ziswaf = $db->prepare("
    SELECT a.kategori,
           SUM(CASE WHEN t.jenis='Pemasukan' THEN t.jumlah ELSE 0 END) as masuk,
           SUM(CASE WHEN t.jenis='Pengeluaran' THEN t.jumlah ELSE 0 END) as keluar
    FROM transaksi_keuangan t
    JOIN akun_keuangan a ON t.akun_id=a.id
    WHERE MONTH(t.tanggal)=? AND YEAR(t.tanggal)=? AND t.status='Terverifikasi'
      AND a.kategori IN ('Zakat','Infaq','Sedekah','Wakaf','Qurban')
    GROUP BY a.kategori
");
$ziswaf->execute([$bulan, $tahun]);
$ziswafData = $ziswaf->fetchAll();

$bulanNama = date('F', mktime(0,0,0,$bulan,1));
$masjidNama3 = getSetting('masjid_nama');
$masjidAlamat = getSetting('masjid_alamat');
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="page-title">Laporan Keuangan</div>
        <div class="page-subtitle">Laporan berbasis PSAK 45 — Organisasi Nirlaba</div>
    </div>
    <div class="page-header-right">
        <button class="btn btn-outline" onclick="window.print()"><i class="fas fa-print"></i> Cetak</button>
    </div>
</div>

<!-- Filter -->
<div class="card mb-24">
    <div class="card-body" style="padding:14px 20px;">
        <form method="GET" style="display:flex;gap:12px;align-items:flex-end;">
            <div>
                <label class="form-label" style="font-size:11px;">Bulan</label>
                <select name="bulan" class="form-select" style="width:140px;">
                    <?php for($m=1;$m<=12;$m++): ?>
                    <option value="<?= sprintf('%02d',$m) ?>" <?= $bulan==(string)sprintf('%02d',$m)?'selected':''; ?>>
                        <?= date('F', mktime(0,0,0,$m,1)) ?>
                    </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <label class="form-label" style="font-size:11px;">Tahun</label>
                <select name="tahun" class="form-select" style="width:100px;">
                    <?php for($y=date('Y');$y>=date('Y')-5;$y--): ?>
                    <option value="<?= $y ?>" <?= $tahun==$y?'selected':''; ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Tampilkan</button>
        </form>
    </div>
</div>

<div id="printArea">
<!-- Header Laporan -->
<div class="card mb-24" style="background:linear-gradient(135deg,var(--primary),var(--primary-dark));color:#fff;">
    <div class="card-body" style="text-align:center;padding:28px;">
        <div style="font-family:'Amiri',serif;font-size:26px;font-weight:700;"><?= htmlspecialchars($masjidNama3) ?></div>
        <div style="font-size:13px;opacity:0.8;margin-top:4px;"><?= htmlspecialchars($masjidAlamat) ?></div>
        <div style="font-size:20px;font-weight:700;margin-top:14px;color:var(--secondary-light);">LAPORAN KEUANGAN</div>
        <div style="font-size:14px;opacity:0.9;">Periode: <?= $bulanNama ?> <?= $tahun ?></div>
    </div>
</div>

<!-- Laporan Aktivitas (PSAK 45) -->
<div class="grid grid-2 mb-24">
    <!-- Pendapatan -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-arrow-down" style="color:#10b981;"></i> Pendapatan</div>
            <span style="font-weight:700;color:#10b981;"><?= formatRupiah($totalPendapatan) ?></span>
        </div>
        <div class="card-body" style="padding:0;">
            <table class="table-main">
                <thead>
                    <tr><th>Akun</th><th>Kategori</th><th style="text-align:right;">Jumlah</th></tr>
                </thead>
                <tbody>
                <?php foreach ($pendapatan as $p): ?>
                <?php if ($p['total_masuk'] > 0): ?>
                <tr>
                    <td><?= htmlspecialchars($p['nama_akun']) ?></td>
                    <td><span class="badge badge-primary"><?= $p['kategori'] ?></span></td>
                    <td style="text-align:right;font-weight:600;color:#10b981;"><?= formatRupiah($p['total_masuk']) ?></td>
                </tr>
                <?php endif; ?>
                <?php endforeach; ?>
                <tr style="background:#d1fae5;">
                    <td colspan="2" style="font-weight:700;">TOTAL PENDAPATAN</td>
                    <td style="text-align:right;font-weight:700;color:#065f46;"><?= formatRupiah($totalPendapatan) ?></td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Beban -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-arrow-up" style="color:#ef4444;"></i> Beban/Pengeluaran</div>
            <span style="font-weight:700;color:#ef4444;"><?= formatRupiah($totalBeban) ?></span>
        </div>
        <div class="card-body" style="padding:0;">
            <table class="table-main">
                <thead>
                    <tr><th>Akun</th><th>Kategori</th><th style="text-align:right;">Jumlah</th></tr>
                </thead>
                <tbody>
                <?php foreach ($beban as $b): ?>
                <?php if ($b['total_keluar'] > 0): ?>
                <tr>
                    <td><?= htmlspecialchars($b['nama_akun']) ?></td>
                    <td><span class="badge badge-warning"><?= $b['kategori'] ?></span></td>
                    <td style="text-align:right;font-weight:600;color:#ef4444;"><?= formatRupiah($b['total_keluar']) ?></td>
                </tr>
                <?php endif; ?>
                <?php endforeach; ?>
                <tr style="background:#fee2e2;">
                    <td colspan="2" style="font-weight:700;">TOTAL BEBAN</td>
                    <td style="text-align:right;font-weight:700;color:#991b1b;"><?= formatRupiah($totalBeban) ?></td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ZISWAF -->
<div class="card mb-24">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-hand-holding-heart"></i> Laporan Dana ZISWAF</div>
        <span style="font-size:12px;color:var(--text-muted);">Zakat, Infaq, Sedekah, Wakaf, Qurban</span>
    </div>
    <div class="card-body" style="padding:0;">
        <table class="table-main">
            <thead>
                <tr><th>Jenis Dana</th><th style="text-align:right;">Penerimaan</th><th style="text-align:right;">Penyaluran</th><th style="text-align:right;">Saldo</th></tr>
            </thead>
            <tbody>
            <?php if (empty($ziswafData)): ?>
                <tr><td colspan="4" class="text-center text-muted" style="padding:30px;">Belum ada data ZISWAF</td></tr>
            <?php else: ?>
            <?php foreach ($ziswafData as $z): ?>
            <tr>
                <td><span class="badge badge-info"><?= $z['kategori'] ?></span></td>
                <td style="text-align:right;color:#10b981;font-weight:600;"><?= formatRupiah($z['masuk']) ?></td>
                <td style="text-align:right;color:#ef4444;font-weight:600;"><?= formatRupiah($z['keluar']) ?></td>
                <td style="text-align:right;font-weight:700;color:<?= ($z['masuk']-$z['keluar'])>=0?'#065f46':'#991b1b'; ?>">
                    <?= formatRupiah($z['masuk'] - $z['keluar']) ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Surplus/Defisit -->
<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-balance-scale"></i> Hasil Keuangan</div>
    </div>
    <div class="card-body">
        <div style="display:flex;justify-content:center;">
            <div style="max-width:400px;width:100%;">
                <div style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--border);">
                    <span>Total Pendapatan</span>
                    <strong style="color:#10b981;"><?= formatRupiah($totalPendapatan) ?></strong>
                </div>
                <div style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:2px solid var(--border);">
                    <span>Total Beban</span>
                    <strong style="color:#ef4444;">(<?= formatRupiah($totalBeban) ?>)</strong>
                </div>
                <?php $surplus = $totalPendapatan - $totalBeban; ?>
                <div style="display:flex;justify-content:space-between;padding:16px 0;background:<?= $surplus>=0?'#d1fae5':'#fee2e2' ?>;margin-top:8px;padding:16px;border-radius:8px;">
                    <strong style="font-size:16px;"><?= $surplus >= 0 ? 'SURPLUS' : 'DEFISIT' ?></strong>
                    <strong style="font-size:18px;color:<?= $surplus>=0?'#065f46':'#991b1b' ?>;"><?= formatRupiah(abs($surplus)) ?></strong>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
