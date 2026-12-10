<?php
// ============================================================
// AJAX handler HARUS diproses SEBELUM include header.php
// ============================================================
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$db = getDB();

if (isAjax() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        try {
            $id           = (int)($_POST['id'] ?? 0);
            $tanggal      = $_POST['tanggal'] ?? date('Y-m-d');
            $jenis        = $_POST['jenis'] ?? '';
            $akun_id      = (int)($_POST['akun_id'] ?? 0);
            $jumlahRaw    = str_replace(['.', ','], ['', '.'], $_POST['jumlah'] ?? '0');
            $jumlah       = (float)$jumlahRaw;
            $keterangan   = sanitize($_POST['keterangan'] ?? '');
            $nama_donatur = sanitize($_POST['nama_donatur'] ?? '');
            $status       = $_POST['status'] ?? 'Draft';

            if ($id) {
                $stmt = $db->prepare("UPDATE transaksi_keuangan SET tanggal=?,jenis=?,akun_id=?,jumlah=?,keterangan=?,nama_donatur=?,status=? WHERE id=?");
                $stmt->execute([$tanggal, $jenis, $akun_id, $jumlah, $keterangan, $nama_donatur, $status, $id]);
                jsonResponse(['success' => true, 'message' => 'Transaksi berhasil diperbarui', 'reload' => true]);
            } else {
                $noTrx = generateNomor('TRX', 'transaksi_keuangan', 'nomor_transaksi');
                $stmt  = $db->prepare("INSERT INTO transaksi_keuangan (nomor_transaksi,tanggal,jenis,akun_id,jumlah,keterangan,nama_donatur,status,dibuat_oleh) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$noTrx, $tanggal, $jenis, $akun_id, $jumlah, $keterangan, $nama_donatur, $status, $_SESSION['user_id']]);
                jsonResponse(['success' => true, 'message' => 'Transaksi berhasil dicatat', 'reload' => true]);
            }
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $db->prepare("DELETE FROM transaksi_keuangan WHERE id=?")->execute([$id]);
        jsonResponse(['success' => true, 'message' => 'Transaksi dihapus', 'reload' => true]);
    }

    if ($action === 'verify') {
        $id = (int)$_POST['id'];
        $db->prepare("UPDATE transaksi_keuangan SET status='Terverifikasi',diverifikasi_oleh=?,diverifikasi_at=NOW() WHERE id=?")
           ->execute([$_SESSION['user_id'], $id]);
        jsonResponse(['success' => true, 'message' => 'Transaksi diverifikasi', 'reload' => true]);
    }

    jsonResponse(['success' => false, 'message' => 'Action tidak dikenal']);
}

// ============================================================
// Mulai render halaman — include header SETELAH semua AJAX
// ============================================================
$pageTitle = 'Manajemen Keuangan';
require_once __DIR__ . '/../../includes/header.php';

// Load akun
$akunList = $db->query("SELECT id, kode_akun, nama_akun, jenis, kategori FROM akun_keuangan WHERE is_active=1 ORDER BY kode_akun")->fetchAll();

// Filters
$filterJenis  = $_GET['jenis']  ?? '';
$filterBulan  = $_GET['bulan']  ?? date('m');
$filterTahun  = $_GET['tahun']  ?? date('Y');
$filterStatus = $_GET['status'] ?? '';

$where  = "WHERE MONTH(t.tanggal)=? AND YEAR(t.tanggal)=?";
$params = [$filterBulan, $filterTahun];
if ($filterJenis)  { $where .= " AND t.jenis=?";   $params[] = $filterJenis; }
if ($filterStatus) { $where .= " AND t.status=?"; $params[] = $filterStatus; }

$stmt = $db->prepare("
    SELECT t.*, a.nama_akun, a.kategori, u.full_name as nama_pembuat
    FROM transaksi_keuangan t
    LEFT JOIN akun_keuangan a ON t.akun_id = a.id
    LEFT JOIN users u ON t.dibuat_oleh = u.id
    $where ORDER BY t.tanggal DESC, t.id DESC
");
$stmt->execute($params);
$transaksi = $stmt->fetchAll();

// Summary
$summaryStmt = $db->prepare("
    SELECT jenis, SUM(jumlah) as total
    FROM transaksi_keuangan
    WHERE MONTH(tanggal)=? AND YEAR(tanggal)=? AND status='Terverifikasi'
    GROUP BY jenis
");
$summaryStmt->execute([$filterBulan, $filterTahun]);
$summary = [];
foreach ($summaryStmt->fetchAll() as $s) $summary[$s['jenis']] = $s['total'];
$totalMasuk  = $summary['Pemasukan']   ?? 0;
$totalKeluar = $summary['Pengeluaran'] ?? 0;
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="page-title">Manajemen Keuangan</div>
        <div class="page-subtitle">Pencatatan &amp; Pelaporan Keuangan Masjid (PSAK 45)</div>
    </div>
    <div class="page-header-right">
        <a href="laporan.php" class="btn btn-outline"><i class="fas fa-file-alt"></i> Laporan</a>
        <a href="akun.php" class="btn btn-outline"><i class="fas fa-list-ol"></i> Bagan Akun</a>
        <button class="btn btn-primary" data-modal="modalTrx"><i class="fas fa-plus"></i> Catat Transaksi</button>
    </div>
</div>

<!-- Summary Cards -->
<div class="stat-grid" style="grid-template-columns:repeat(3,1fr);">
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-arrow-circle-down"></i></div>
        <div class="stat-info">
            <div class="stat-value" style="font-size:19px;"><?= formatRupiah($totalMasuk) ?></div>
            <div class="stat-label">Total Pemasukan</div>
        </div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-arrow-circle-up"></i></div>
        <div class="stat-info">
            <div class="stat-value" style="font-size:19px;"><?= formatRupiah($totalKeluar) ?></div>
            <div class="stat-label">Total Pengeluaran</div>
        </div>
    </div>
    <div class="stat-card stat-gold">
        <div class="stat-icon"><i class="fas fa-coins"></i></div>
        <div class="stat-info">
            <div class="stat-value" style="font-size:19px;color:<?= ($totalMasuk-$totalKeluar)>=0?'#10b981':'#ef4444' ?>">
                <?= formatRupiah(abs($totalMasuk - $totalKeluar)) ?>
            </div>
            <div class="stat-label">Saldo Bersih <?= ($totalMasuk-$totalKeluar)>=0?'(Surplus)':'(Defisit)' ?></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-24">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
            <div>
                <label class="form-label" style="font-size:11px;">Bulan</label>
                <select name="bulan" class="form-select" style="width:130px;">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= sprintf('%02d', $m) ?>" <?= $filterBulan == sprintf('%02d', $m) ? 'selected' : '' ?>>
                        <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                    </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <label class="form-label" style="font-size:11px;">Tahun</label>
                <select name="tahun" class="form-select" style="width:100px;">
                    <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                    <option value="<?= $y ?>" <?= $filterTahun == $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <label class="form-label" style="font-size:11px;">Jenis</label>
                <select name="jenis" class="form-select" style="width:140px;">
                    <option value="">Semua</option>
                    <option value="Pemasukan"   <?= $filterJenis === 'Pemasukan'   ? 'selected' : '' ?>>Pemasukan</option>
                    <option value="Pengeluaran" <?= $filterJenis === 'Pengeluaran' ? 'selected' : '' ?>>Pengeluaran</option>
                </select>
            </div>
            <div>
                <label class="form-label" style="font-size:11px;">Status</label>
                <select name="status" class="form-select" style="width:140px;">
                    <option value="">Semua</option>
                    <option value="Draft"         <?= $filterStatus === 'Draft'         ? 'selected' : '' ?>>Draft</option>
                    <option value="Terverifikasi" <?= $filterStatus === 'Terverifikasi' ? 'selected' : '' ?>>Terverifikasi</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
            <a href="transaksi.php" class="btn btn-outline">Reset</a>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-list"></i> Daftar Transaksi</div>
        <div style="font-size:12px;color:var(--text-muted);"><?= count($transaksi) ?> transaksi</div>
    </div>
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table class="table-main datatable">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Akun</th>
                        <th>Keterangan</th>
                        <th>Jenis</th>
                        <th>Jumlah</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php /* Jika kosong, DataTables menampilkan pesan "tidak ada data" sendiri (baris colspan menyebabkan error jumlah kolom) */ ?>
                <?php if (!empty($transaksi)): ?>
                    <?php foreach ($transaksi as $t): ?>
                    <tr>
                        <td style="font-family:monospace;font-size:12px;"><?= htmlspecialchars($t['nomor_transaksi']) ?></td>
                        <td style="white-space:nowrap;"><?= formatTanggal($t['tanggal']) ?></td>
                        <td>
                            <div style="font-weight:500;"><?= htmlspecialchars($t['nama_akun']) ?></div>
                            <div style="font-size:11px;color:var(--text-muted);"><?= $t['kategori'] ?></div>
                        </td>
                        <td>
                            <?= htmlspecialchars(substr($t['keterangan'] ?? '-', 0, 40)) ?>
                            <?php if ($t['nama_donatur']): ?>
                            <div style="font-size:11px;color:var(--text-muted);">dari: <?= htmlspecialchars($t['nama_donatur']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= $t['jenis'] === 'Pemasukan' ? 'badge-success' : 'badge-danger' ?>">
                                <?= $t['jenis'] ?>
                            </span>
                        </td>
                        <td style="font-weight:600;color:<?= $t['jenis']==='Pemasukan'?'#10b981':'#ef4444' ?>;white-space:nowrap;">
                            <?= formatRupiah($t['jumlah']) ?>
                        </td>
                        <td>
                            <?php $statusClass = ['Draft'=>'badge-warning','Terverifikasi'=>'badge-success','Dibatalkan'=>'badge-danger']; ?>
                            <span class="badge <?= $statusClass[$t['status']] ?? 'badge-gray' ?>"><?= $t['status'] ?></span>
                        </td>
                        <td>
                            <div style="display:flex;gap:4px;">
                                <?php if ($t['status']==='Draft' && hasRole(['super_admin','admin','bendahara'])): ?>
                                <form method="POST" class="ajax-form" style="display:inline;">
                                    <input type="hidden" name="action" value="verify">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-primary btn-icon" title="Verifikasi">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-outline btn-icon"
                                        onclick="editTrx(<?= htmlspecialchars(json_encode($t), ENT_QUOTES) ?>)" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" class="ajax-form" style="display:inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger btn-icon btn-delete" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Form Transaksi -->
<div class="modal-overlay" id="modalTrx">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title" id="modalTrxTitle">Catat Transaksi Baru</div>
            <button class="modal-close" data-close-modal="modalTrx"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="ajax-form">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="trxId" value="">
            <div class="modal-body">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Tanggal <span class="required">*</span></label>
                        <input type="date" name="tanggal" id="trxTanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jenis Transaksi <span class="required">*</span></label>
                        <select name="jenis" id="trxJenis" class="form-select" required>
                            <option value="">-- Pilih --</option>
                            <option value="Pemasukan">Pemasukan</option>
                            <option value="Pengeluaran">Pengeluaran</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Akun <span class="required">*</span></label>
                    <select name="akun_id" id="trxAkun" class="form-select" required>
                        <option value="">-- Pilih Akun --</option>
                        <?php foreach ($akunList as $a): ?>
                        <option value="<?= $a['id'] ?>" data-jenis="<?= $a['jenis'] ?>">
                            [<?= $a['kode_akun'] ?>] <?= htmlspecialchars($a['nama_akun']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Jumlah (Rp) <span class="required">*</span></label>
                        <input type="text" name="jumlah" id="trxJumlah" class="form-control" placeholder="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="trxStatus" class="form-select">
                            <option value="Draft">Draft</option>
                            <?php if (hasRole(['super_admin','admin','bendahara'])): ?>
                            <option value="Terverifikasi">Terverifikasi</option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Donatur / Penerima</label>
                    <input type="text" name="nama_donatur" id="trxDonatur" class="form-control" placeholder="Opsional">
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" id="trxKet" class="form-control" rows="3" placeholder="Keterangan transaksi..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="modalTrx">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
// Format angka rupiah saat mengetik
document.getElementById('trxJumlah').addEventListener('input', function () {
    let v = this.value.replace(/\D/g, '');
    this.value = v ? parseInt(v).toLocaleString('id-ID') : '';
});

function editTrx(data) {
    document.getElementById('modalTrxTitle').textContent = 'Edit Transaksi';
    document.getElementById('trxId').value       = data.id;
    document.getElementById('trxTanggal').value  = data.tanggal;
    document.getElementById('trxJenis').value    = data.jenis;
    document.getElementById('trxAkun').value     = data.akun_id;
    document.getElementById('trxJumlah').value   = parseFloat(data.jumlah).toLocaleString('id-ID');
    document.getElementById('trxDonatur').value  = data.nama_donatur || '';
    document.getElementById('trxKet').value      = data.keterangan  || '';
    document.getElementById('trxStatus').value   = data.status;
    openModal('modalTrx');
}

document.querySelector('[data-modal="modalTrx"]').addEventListener('click', function () {
    document.getElementById('modalTrxTitle').textContent = 'Catat Transaksi Baru';
    document.getElementById('trxId').value     = '';
    document.getElementById('trxJumlah').value = '';
    document.querySelector('#modalTrx form').reset();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
