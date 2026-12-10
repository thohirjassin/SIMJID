<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$pageTitle = 'Arsip Dokumen';

$db = getDB();

if (isAjax() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $data = [
                'nama_dokumen'   => sanitize($_POST['nama_dokumen']),
                'kategori'       => sanitize($_POST['kategori'] ?? ''),
                'nomor_dokumen'  => sanitize($_POST['nomor_dokumen'] ?? ''),
                'tanggal_dokumen'=> $_POST['tanggal_dokumen'] ?: null,
                'deskripsi'      => sanitize($_POST['deskripsi'] ?? ''),
                'tags'           => sanitize($_POST['tags'] ?? ''),
                'is_rahasia'     => isset($_POST['is_rahasia']) ? 1 : 0,
                'diunggah_oleh'  => $_SESSION['user_id'],
            ];
            if ($id) {
                $set = implode(',', array_map(fn($k) => "$k=?", array_keys($data)));
                $db->prepare("UPDATE arsip_dokumen SET $set WHERE id=?")->execute([...array_values($data), $id]);
                jsonResponse(['success'=>true,'message'=>'Arsip diperbarui','reload'=>true]);
            } else {
                $cols = implode(',', array_keys($data));
                $vals = implode(',', array_fill(0, count($data), '?'));
                $db->prepare("INSERT INTO arsip_dokumen ($cols) VALUES ($vals)")->execute(array_values($data));
                jsonResponse(['success'=>true,'message'=>'Dokumen diarsipkan','reload'=>true]);
            }
        } catch(Exception $e) { jsonResponse(['success'=>false,'message'=>$e->getMessage()]); }
    }

    if ($action === 'delete') {
        $db->prepare("DELETE FROM arsip_dokumen WHERE id=?")->execute([(int)$_POST['id']]);
        jsonResponse(['success'=>true,'message'=>'Dokumen dihapus','reload'=>true]);
    }
}

$search   = $_GET['q'] ?? '';
$filterKat = $_GET['kategori'] ?? '';
$where = "WHERE 1";
$params = [];
if ($search) { $where .= " AND (nama_dokumen LIKE ? OR tags LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($filterKat) { $where .= " AND kategori=?"; $params[] = $filterKat; }

$stmt = $db->prepare("SELECT a.*, u.full_name as uploader FROM arsip_dokumen a LEFT JOIN users u ON a.diunggah_oleh=u.id $where ORDER BY a.created_at DESC");
$stmt->execute($params);
$arsipList = $stmt->fetchAll();

$kategoriList = ['SK','AD/ART','Laporan','Notulen','Foto','Lainnya'];
$totalArsip = $db->query("SELECT COUNT(*) FROM arsip_dokumen")->fetchColumn();
$arsipRahasia = $db->query("SELECT COUNT(*) FROM arsip_dokumen WHERE is_rahasia=1")->fetchColumn();
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="page-title">Arsip Dokumen</div>
        <div class="page-subtitle">Pengelolaan dokumen dan arsip digital masjid</div>
    </div>
    <div class="page-header-right">
        <button class="btn btn-primary" data-modal="modalArsip"><i class="fas fa-plus"></i> Tambah Arsip</button>
    </div>
</div>

<div class="stat-grid" style="grid-template-columns:repeat(3,1fr);">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-folder-open"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $totalArsip ?></div><div class="stat-label">Total Dokumen</div></div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-lock"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $arsipRahasia ?></div><div class="stat-label">Dokumen Rahasia</div></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $totalArsip - $arsipRahasia ?></div><div class="stat-label">Dokumen Publik</div></div>
    </div>
</div>

<!-- Search -->
<div class="card mb-24">
    <div class="card-body" style="padding:14px 20px;">
        <form method="GET" style="display:flex;gap:12px;">
            <div class="search-box" style="flex:1;">
                <i class="fas fa-search"></i>
                <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama dokumen atau tag...">
            </div>
            <select name="kategori" class="form-select" style="width:150px;">
                <option value="">Semua Kategori</option>
                <?php foreach ($kategoriList as $k): ?>
                <option value="<?= $k ?>" <?= $filterKat===$k?'selected':''; ?>><?= $k ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Cari</button>
        </form>
    </div>
</div>

<div class="grid grid-3">
<?php if (empty($arsipList)): ?>
<div class="card" style="grid-column:span 3;">
    <div class="card-body text-center" style="padding:50px;">
        <i class="fas fa-folder-open" style="font-size:50px;color:var(--border);"></i>
        <p style="margin-top:16px;color:var(--text-muted);">Belum ada dokumen tersimpan</p>
    </div>
</div>
<?php else: ?>
<?php foreach ($arsipList as $a):
    $icons = ['pdf'=>'fas fa-file-pdf text-danger','doc'=>'fas fa-file-word','docx'=>'fas fa-file-word','jpg'=>'fas fa-file-image','png'=>'fas fa-file-image','default'=>'fas fa-file'];
    $ext = strtolower(pathinfo($a['file_path'] ?? '', PATHINFO_EXTENSION));
    $icon = $icons[$ext] ?? $icons['default'];
?>
<div class="card">
    <div class="card-body">
        <div style="display:flex;gap:12px;align-items:flex-start;">
            <div style="width:44px;height:44px;border-radius:10px;background:var(--bg);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;">
                <i class="<?= $icon ?>" style="color:var(--primary);"></i>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="font-weight:600;font-size:13.5px;line-height:1.3;">
                    <?= htmlspecialchars($a['nama_dokumen']) ?>
                    <?php if ($a['is_rahasia']): ?>
                    <i class="fas fa-lock" style="color:#ef4444;font-size:11px;margin-left:4px;" title="Rahasia"></i>
                    <?php endif; ?>
                </div>
                <?php if ($a['nomor_dokumen']): ?>
                <div style="font-size:11px;color:var(--text-muted);">No: <?= htmlspecialchars($a['nomor_dokumen']) ?></div>
                <?php endif; ?>
                <div style="display:flex;gap:6px;margin-top:6px;flex-wrap:wrap;">
                    <?php if ($a['kategori']): ?>
                    <span class="badge badge-info"><?= $a['kategori'] ?></span>
                    <?php endif; ?>
                    <?php if ($a['tanggal_dokumen']): ?>
                    <span class="badge badge-gray"><?= formatTanggal($a['tanggal_dokumen']) ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($a['tags']): ?>
                <div style="font-size:11px;color:var(--text-muted);margin-top:6px;">
                    <?php foreach (explode(',', $a['tags']) as $tag): ?>
                    <span style="background:var(--bg);padding:2px 8px;border-radius:20px;margin-right:4px;">#<?= trim($tag) ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;padding-top:10px;border-top:1px solid var(--border);">
            <div style="font-size:11px;color:var(--text-muted);">
                <i class="fas fa-user"></i> <?= htmlspecialchars($a['uploader'] ?? '-') ?>
            </div>
            <div style="display:flex;gap:4px;">
                <button class="btn btn-sm btn-outline btn-icon" onclick="editArsip(<?= htmlspecialchars(json_encode($a)) ?>)">
                    <i class="fas fa-edit"></i>
                </button>
                <form method="POST" class="ajax-form" style="display:inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger btn-icon btn-delete"><i class="fas fa-trash"></i></button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>
</div>

<!-- Modal Arsip -->
<div class="modal-overlay" id="modalArsip">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title" id="modalArsipTitle">Tambah Arsip Dokumen</div>
            <button class="modal-close" data-close-modal="modalArsip"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="ajax-form">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="arsipId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nama Dokumen <span class="required">*</span></label>
                    <input type="text" name="nama_dokumen" id="arsipNama" class="form-control" required>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Kategori</label>
                        <select name="kategori" id="arsipKat" class="form-select">
                            <option value="">-- Pilih --</option>
                            <?php foreach ($kategoriList as $k): ?>
                            <option value="<?= $k ?>"><?= $k ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nomor Dokumen</label>
                        <input type="text" name="nomor_dokumen" id="arsipNomor" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Dokumen</label>
                    <input type="date" name="tanggal_dokumen" id="arsipTgl" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" id="arsipDesk" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Tags (pisahkan dengan koma)</label>
                    <input type="text" name="tags" id="arsipTags" class="form-control" placeholder="rapat, keuangan, 2024">
                </div>
                <div class="form-group">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:13px;">
                        <input type="checkbox" name="is_rahasia" id="arsipRahasia" style="width:16px;height:16px;">
                        <span>Dokumen Rahasia (hanya admin yang dapat melihat)</span>
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="modalArsip">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function editArsip(d) {
    document.getElementById('modalArsipTitle').textContent = 'Edit Arsip';
    document.getElementById('arsipId').value = d.id;
    document.getElementById('arsipNama').value = d.nama_dokumen;
    document.getElementById('arsipKat').value = d.kategori || '';
    document.getElementById('arsipNomor').value = d.nomor_dokumen || '';
    document.getElementById('arsipTgl').value = d.tanggal_dokumen || '';
    document.getElementById('arsipDesk').value = d.deskripsi || '';
    document.getElementById('arsipTags').value = d.tags || '';
    document.getElementById('arsipRahasia').checked = d.is_rahasia == 1;
    openModal('modalArsip');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
