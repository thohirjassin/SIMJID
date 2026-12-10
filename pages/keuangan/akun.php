<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$pageTitle = 'Manajemen Akun Keuangan';

requireRole(['super_admin', 'admin', 'bendahara']);
$db = getDB();

if (isAjax() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $data = [
                'kode_akun'  => sanitize($_POST['kode_akun']),
                'nama_akun'  => sanitize($_POST['nama_akun']),
                'jenis'      => $_POST['jenis'],
                'kategori'   => $_POST['kategori'],
                'keterangan' => sanitize($_POST['keterangan'] ?? ''),
                'is_active'  => 1,
            ];
            if ($id) {
                $set = implode(',', array_map(fn($k) => "$k=?", array_keys($data)));
                $db->prepare("UPDATE akun_keuangan SET $set WHERE id=?")->execute([...array_values($data), $id]);
                jsonResponse(['success'=>true,'message'=>'Akun diperbarui','reload'=>true]);
            } else {
                $cols = implode(',', array_keys($data));
                $vals = implode(',', array_fill(0, count($data), '?'));
                $db->prepare("INSERT INTO akun_keuangan ($cols) VALUES ($vals)")->execute(array_values($data));
                jsonResponse(['success'=>true,'message'=>'Akun ditambahkan','reload'=>true]);
            }
        } catch (Exception $e) { jsonResponse(['success'=>false,'message'=>$e->getMessage()]); }
    }
    if ($action === 'delete') {
        $db->prepare("DELETE FROM akun_keuangan WHERE id=?")->execute([(int)$_POST['id']]);
        jsonResponse(['success'=>true,'message'=>'Akun dihapus','reload'=>true]);
    }
}

$akunList = $db->query("
    SELECT a.*, 
           COALESCE(SUM(CASE WHEN t.jenis='Pemasukan' THEN t.jumlah ELSE 0 END),0) -
           COALESCE(SUM(CASE WHEN t.jenis='Pengeluaran' THEN t.jumlah ELSE 0 END),0) as saldo
    FROM akun_keuangan a
    LEFT JOIN transaksi_keuangan t ON t.akun_id=a.id AND t.status='Terverifikasi'
    GROUP BY a.id ORDER BY a.kode_akun
")->fetchAll();

$jenisAkun = ['Aset','Kewajiban','Ekuitas','Pendapatan','Beban'];
$kategoriAkun = ['Zakat','Infaq','Sedekah','Wakaf','Qurban','Operasional','Program','Lainnya'];
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="page-title">Bagan Akun (Chart of Accounts)</div>
        <div class="page-subtitle">Manajemen akun keuangan masjid berbasis PSAK 45</div>
    </div>
    <div class="page-header-right">
        <a href="transaksi.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Transaksi</a>
        <button class="btn btn-primary" data-modal="modalAkun"><i class="fas fa-plus"></i> Tambah Akun</button>
    </div>
</div>

<div class="card">
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table class="table-main datatable">
                <thead>
                    <tr><th>Kode</th><th>Nama Akun</th><th>Jenis</th><th>Kategori</th><th>Saldo</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($akunList as $a): ?>
                <tr>
                    <td style="font-family:monospace;font-weight:700;"><?= htmlspecialchars($a['kode_akun']) ?></td>
                    <td style="font-weight:500;"><?= htmlspecialchars($a['nama_akun']) ?></td>
                    <td><span class="badge badge-info"><?= $a['jenis'] ?></span></td>
                    <td><span class="badge badge-primary"><?= $a['kategori'] ?></span></td>
                    <td style="font-weight:600;color:<?= $a['saldo']>=0?'#10b981':'#ef4444' ?>;"><?= formatRupiah($a['saldo']) ?></td>
                    <td><span class="badge <?= $a['is_active']?'badge-success':'badge-danger' ?>"><?= $a['is_active']?'Aktif':'Nonaktif' ?></span></td>
                    <td>
                        <button class="btn btn-sm btn-outline btn-icon" onclick="editAkun(<?= htmlspecialchars(json_encode($a)) ?>)"><i class="fas fa-edit"></i></button>
                        <form method="POST" class="ajax-form" style="display:inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $a['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger btn-icon btn-delete"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Akun -->
<div class="modal-overlay" id="modalAkun">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title" id="modalAkunTitle">Tambah Akun</div>
            <button class="modal-close" data-close-modal="modalAkun"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="ajax-form">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="aId">
            <div class="modal-body">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Kode Akun <span class="required">*</span></label>
                        <input type="text" name="kode_akun" id="aKode" class="form-control" placeholder="e.g. 4-1003" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Akun <span class="required">*</span></label>
                        <input type="text" name="nama_akun" id="aNama" class="form-control" required>
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Jenis</label>
                        <select name="jenis" id="aJenis" class="form-select">
                            <?php foreach ($jenisAkun as $j): ?><option value="<?= $j ?>"><?= $j ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kategori</label>
                        <select name="kategori" id="aKategori" class="form-select">
                            <?php foreach ($kategoriAkun as $k): ?><option value="<?= $k ?>"><?= $k ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" id="aKet" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="modalAkun">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function editAkun(d) {
    document.getElementById('modalAkunTitle').textContent = 'Edit Akun';
    document.getElementById('aId').value = d.id;
    document.getElementById('aKode').value = d.kode_akun;
    document.getElementById('aNama').value = d.nama_akun;
    document.getElementById('aJenis').value = d.jenis;
    document.getElementById('aKategori').value = d.kategori;
    document.getElementById('aKet').value = d.keterangan || '';
    openModal('modalAkun');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
