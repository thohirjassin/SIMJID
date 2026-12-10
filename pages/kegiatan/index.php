<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$pageTitle = 'Manajemen Kegiatan';

$db = getDB();

// AJAX handlers
if (isAjax() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $data = [
                'nama_kegiatan'     => sanitize($_POST['nama_kegiatan']),
                'kategori_id'       => (int)$_POST['kategori_id'] ?: null,
                'deskripsi'         => sanitize($_POST['deskripsi'] ?? ''),
                'tanggal_mulai'     => $_POST['tanggal_mulai'],
                'tanggal_selesai'   => $_POST['tanggal_selesai'] ?: null,
                'lokasi'            => sanitize($_POST['lokasi'] ?? ''),
                'estimasi_peserta'  => (int)$_POST['estimasi_peserta'] ?? 0,
                'estimasi_biaya'    => (float)str_replace(['.',',' ], ['','.'], $_POST['estimasi_biaya'] ?? 0),
                'status'            => $_POST['status'] ?? 'Direncanakan',
                'is_rutin'          => isset($_POST['is_rutin']) ? 1 : 0,
                'jadwal_rutin'      => sanitize($_POST['jadwal_rutin'] ?? ''),
            ];
            if ($id) {
                $set = implode(',', array_map(fn($k) => "$k=?", array_keys($data)));
                $db->prepare("UPDATE kegiatan SET $set WHERE id=?")->execute([...array_values($data), $id]);
                jsonResponse(['success'=>true,'message'=>'Kegiatan diperbarui','reload'=>true]);
            } else {
                $cols = implode(',', array_keys($data));
                $vals = implode(',', array_fill(0, count($data), '?'));
                $db->prepare("INSERT INTO kegiatan ($cols) VALUES ($vals)")->execute(array_values($data));
                jsonResponse(['success'=>true,'message'=>'Kegiatan ditambahkan','reload'=>true]);
            }
        } catch (Exception $e) {
            jsonResponse(['success'=>false,'message'=>$e->getMessage()]);
        }
    }
    
    if ($action === 'evaluasi') {
        $id = (int)$_POST['id'];
        $db->prepare("UPDATE kegiatan SET status='Selesai',evaluasi=?,skor_evaluasi=?,realisasi_peserta=?,realisasi_biaya=? WHERE id=?")
           ->execute([sanitize($_POST['evaluasi']),  (int)$_POST['skor'], (int)$_POST['realisasi_peserta'], (float)$_POST['realisasi_biaya'], $id]);
        jsonResponse(['success'=>true,'message'=>'Evaluasi disimpan','reload'=>true]);
    }
    
    if ($action === 'delete') {
        $db->prepare("DELETE FROM kegiatan WHERE id=?")->execute([(int)$_POST['id']]);
        jsonResponse(['success'=>true,'message'=>'Kegiatan dihapus','reload'=>true]);
    }
}

$filterStatus = $_GET['status'] ?? '';
$filterBulan  = $_GET['bulan'] ?? date('m');
$filterTahun  = $_GET['tahun'] ?? date('Y');

$where = "WHERE MONTH(k.tanggal_mulai)=? AND YEAR(k.tanggal_mulai)=?";
$params = [$filterBulan, $filterTahun];
if ($filterStatus) { $where .= " AND k.status=?"; $params[] = $filterStatus; }

$stmt = $db->prepare("
    SELECT k.*, kk.nama as kategori_nama, kk.warna as kategori_warna
    FROM kegiatan k LEFT JOIN kategori_kegiatan kk ON k.kategori_id=kk.id
    $where ORDER BY k.tanggal_mulai DESC
");
$stmt->execute($params);
$kegiatanList = $stmt->fetchAll();

$kategoriList = $db->query("SELECT * FROM kategori_kegiatan")->fetchAll();

// Stats
$stats = $db->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status='Selesai' THEN 1 ELSE 0 END) as selesai,
    SUM(CASE WHEN status='Berjalan' THEN 1 ELSE 0 END) as berjalan,
    SUM(CASE WHEN status='Direncanakan' THEN 1 ELSE 0 END) as direncanakan,
    AVG(CASE WHEN skor_evaluasi IS NOT NULL THEN skor_evaluasi ELSE NULL END) as avg_skor
    FROM kegiatan WHERE MONTH(tanggal_mulai)=MONTH(NOW()) AND YEAR(tanggal_mulai)=YEAR(NOW())")->fetch();
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="page-title">Manajemen Kegiatan</div>
        <div class="page-subtitle">Jadwal sholat berjamaah, kajian, dan kegiatan sosial</div>
    </div>
    <div class="page-header-right">
        <button class="btn btn-primary" data-modal="modalKegiatan"><i class="fas fa-plus"></i> Tambah Kegiatan</button>
    </div>
</div>

<!-- Stats -->
<div class="stat-grid" style="grid-template-columns:repeat(5,1fr);">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-calendar"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $stats['total'] ?></div><div class="stat-label">Total Bulan Ini</div></div>
    </div>
    <div class="stat-card stat-gold">
        <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $stats['direncanakan'] ?></div><div class="stat-label">Direncanakan</div></div>
    </div>
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-play-circle"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $stats['berjalan'] ?></div><div class="stat-label">Sedang Berjalan</div></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $stats['selesai'] ?></div><div class="stat-label">Selesai</div></div>
    </div>
    <div class="stat-card stat-purple">
        <div class="stat-icon"><i class="fas fa-star"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['avg_skor'] ? number_format($stats['avg_skor'],1) : '-' ?>/5</div>
            <div class="stat-label">Rata-rata Skor</div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-24">
    <div class="card-body" style="padding:14px 20px;display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
        <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
            <div>
                <label class="form-label" style="font-size:11px;">Bulan</label>
                <select name="bulan" class="form-select" style="width:130px;">
                    <?php for($m=1;$m<=12;$m++): ?>
                    <option value="<?= sprintf('%02d',$m) ?>" <?= $filterBulan==(string)sprintf('%02d',$m)?'selected':''; ?>>
                        <?= date('F', mktime(0,0,0,$m,1)) ?>
                    </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <label class="form-label" style="font-size:11px;">Tahun</label>
                <select name="tahun" class="form-select" style="width:100px;">
                    <?php for($y=date('Y');$y>=date('Y')-2;$y--): ?>
                    <option value="<?= $y ?>" <?= $filterTahun==$y?'selected':''; ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <label class="form-label" style="font-size:11px;">Status</label>
                <select name="status" class="form-select" style="width:160px;">
                    <option value="">Semua Status</option>
                    <?php foreach (['Direncanakan','Berjalan','Selesai','Dibatalkan'] as $s): ?>
                    <option value="<?= $s ?>" <?= $filterStatus===$s?'selected':''; ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
        </form>
    </div>
</div>

<!-- Kegiatan Grid -->
<div class="grid grid-2">
    <?php if (empty($kegiatanList)): ?>
    <div class="card" style="grid-column:span 2;">
        <div class="card-body text-center" style="padding:50px;">
            <i class="fas fa-calendar-times" style="font-size:50px;color:var(--border);"></i>
            <p style="margin-top:16px;color:var(--text-muted);">Tidak ada kegiatan ditemukan</p>
        </div>
    </div>
    <?php else: ?>
    <?php foreach ($kegiatanList as $k): ?>
    <div class="card">
        <div class="card-body">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;">
                <div style="flex:1;">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                        <?php if ($k['kategori_nama']): ?>
                        <span class="badge" style="background:<?= $k['kategori_warna'] ?>20;color:<?= $k['kategori_warna'] ?>;">
                            <?= htmlspecialchars($k['kategori_nama']) ?>
                        </span>
                        <?php endif; ?>
                        <?php
                        $statusColors = ['Direncanakan'=>'badge-warning','Berjalan'=>'badge-info','Selesai'=>'badge-success','Dibatalkan'=>'badge-danger'];
                        ?>
                        <span class="badge <?= $statusColors[$k['status']] ?? 'badge-gray' ?>"><?= $k['status'] ?></span>
                        <?php if ($k['is_rutin']): ?><span class="badge badge-primary">Rutin</span><?php endif; ?>
                    </div>
                    <div style="font-weight:700;font-size:15px;margin-bottom:6px;"><?= htmlspecialchars($k['nama_kegiatan']) ?></div>
                    <div style="font-size:12px;color:var(--text-muted);display:flex;gap:12px;flex-wrap:wrap;">
                        <span><i class="fas fa-calendar"></i> <?= formatTanggal($k['tanggal_mulai'], 'd M Y') ?></span>
                        <span><i class="fas fa-clock"></i> <?= date('H:i', strtotime($k['tanggal_mulai'])) ?></span>
                        <?php if ($k['lokasi']): ?><span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($k['lokasi']) ?></span><?php endif; ?>
                    </div>
                    <?php if ($k['estimasi_peserta']): ?>
                    <div style="font-size:12px;color:var(--text-muted);margin-top:4px;">
                        <i class="fas fa-users"></i> Estimasi <?= $k['estimasi_peserta'] ?> peserta
                        <?php if ($k['realisasi_peserta']): ?> / Realisasi <?= $k['realisasi_peserta'] ?><?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <?php if ($k['skor_evaluasi']): ?>
                    <div style="margin-top:8px;">
                        <?php for ($s=1;$s<=5;$s++): ?>
                        <i class="fas fa-star" style="color:<?= $s<=$k['skor_evaluasi']?'var(--secondary)':'#ddd' ?>;font-size:12px;"></i>
                        <?php endfor; ?>
                        <span style="font-size:11px;color:var(--text-muted);margin-left:4px;"><?= $k['skor_evaluasi'] ?>/5</span>
                    </div>
                    <?php endif; ?>
                </div>
                <div style="display:flex;gap:4px;flex-shrink:0;">
                    <button class="btn btn-sm btn-outline btn-icon" onclick="editKegiatan(<?= htmlspecialchars(json_encode($k)) ?>)" title="Edit">
                        <i class="fas fa-edit"></i>
                    </button>
                    <?php if (in_array($k['status'], ['Berjalan','Direncanakan'])): ?>
                    <button class="btn btn-sm btn-primary btn-icon" onclick="openEvaluasi(<?= $k['id'] ?>)" title="Evaluasi">
                        <i class="fas fa-clipboard-check"></i>
                    </button>
                    <?php endif; ?>
                    <form method="POST" class="ajax-form" style="display:inline;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $k['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger btn-icon btn-delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Modal Kegiatan -->
<div class="modal-overlay" id="modalKegiatan">
    <div class="modal-box modal-lg">
        <div class="modal-header">
            <div class="modal-title" id="modalKegTitle">Tambah Kegiatan</div>
            <button class="modal-close" data-close-modal="modalKegiatan"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="ajax-form">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="kId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nama Kegiatan <span class="required">*</span></label>
                    <input type="text" name="nama_kegiatan" id="kNama" class="form-control" required>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Kategori</label>
                        <select name="kategori_id" id="kKat" class="form-select">
                            <option value="">-- Pilih --</option>
                            <?php foreach ($kategoriList as $kk): ?>
                            <option value="<?= $kk['id'] ?>"><?= htmlspecialchars($kk['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="kStatus" class="form-select">
                            <?php foreach (['Direncanakan','Berjalan','Selesai','Dibatalkan'] as $s): ?>
                            <option value="<?= $s ?>"><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Tanggal Mulai <span class="required">*</span></label>
                        <input type="datetime-local" name="tanggal_mulai" id="kMulai" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tanggal Selesai</label>
                        <input type="datetime-local" name="tanggal_selesai" id="kSelesai" class="form-control">
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Lokasi</label>
                        <input type="text" name="lokasi" id="kLokasi" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Estimasi Peserta</label>
                        <input type="number" name="estimasi_peserta" id="kPeserta" class="form-control" min="0">
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Estimasi Biaya</label>
                        <input type="text" name="estimasi_biaya" id="kBiaya" class="form-control" placeholder="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kegiatan Rutin?</label>
                        <div style="display:flex;gap:12px;align-items:center;margin-top:10px;">
                            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                                <input type="checkbox" name="is_rutin" id="kRutin" style="width:16px;height:16px;"> Ya, rutin
                            </label>
                            <select name="jadwal_rutin" id="kJadwalRutin" class="form-select" style="width:150px;">
                                <option value="">--</option>
                                <option value="Harian">Harian</option>
                                <option value="Mingguan">Mingguan</option>
                                <option value="Bulanan">Bulanan</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" id="kDesk" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="modalKegiatan">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Evaluasi -->
<div class="modal-overlay" id="modalEvaluasi">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title">Evaluasi Kegiatan</div>
            <button class="modal-close" data-close-modal="modalEvaluasi"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="ajax-form">
            <input type="hidden" name="action" value="evaluasi">
            <input type="hidden" name="id" id="evalId">
            <div class="modal-body">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Realisasi Peserta</label>
                        <input type="number" name="realisasi_peserta" class="form-control" min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Realisasi Biaya</label>
                        <input type="text" name="realisasi_biaya" class="form-control" placeholder="0">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Skor Evaluasi (1-5)</label>
                    <div style="display:flex;gap:8px;margin-top:8px;">
                        <?php for ($s=1;$s<=5;$s++): ?>
                        <label style="cursor:pointer;font-size:24px;color:#ddd;" class="star-label" data-val="<?= $s ?>">★
                            <input type="radio" name="skor" value="<?= $s ?>" style="display:none;">
                        </label>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan Evaluasi</label>
                    <textarea name="evaluasi" class="form-control" rows="4" placeholder="Tuliskan hasil evaluasi kegiatan..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="modalEvaluasi">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Evaluasi</button>
            </div>
        </form>
    </div>
</div>

<script>
function editKegiatan(d) {
    document.getElementById('modalKegTitle').textContent = 'Edit Kegiatan';
    document.getElementById('kId').value = d.id;
    document.getElementById('kNama').value = d.nama_kegiatan || '';
    document.getElementById('kKat').value = d.kategori_id || '';
    document.getElementById('kStatus').value = d.status || 'Direncanakan';
    document.getElementById('kMulai').value = d.tanggal_mulai ? d.tanggal_mulai.replace(' ', 'T') : '';
    document.getElementById('kSelesai').value = d.tanggal_selesai ? d.tanggal_selesai.replace(' ', 'T') : '';
    document.getElementById('kLokasi').value = d.lokasi || '';
    document.getElementById('kPeserta').value = d.estimasi_peserta || '';
    document.getElementById('kBiaya').value = d.estimasi_biaya || '';
    document.getElementById('kDesk').value = d.deskripsi || '';
    document.getElementById('kRutin').checked = d.is_rutin == 1;
    document.getElementById('kJadwalRutin').value = d.jadwal_rutin || '';
    openModal('modalKegiatan');
}

function openEvaluasi(id) {
    document.getElementById('evalId').value = id;
    openModal('modalEvaluasi');
}

// Star rating
document.querySelectorAll('.star-label').forEach((star, idx) => {
    star.addEventListener('click', function() {
        document.querySelectorAll('.star-label').forEach((s, i) => {
            s.style.color = i <= idx ? 'var(--secondary)' : '#ddd';
        });
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
