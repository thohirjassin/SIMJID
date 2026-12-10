<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$pageTitle = 'Administrasi Digital';

$db = getDB();

// AJAX handlers
if (isAjax() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $tab = $_POST['tab'] ?? 'surat';
    
    if ($action === 'save_surat') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $data = [
                'jenis'         => $_POST['jenis'],
                'nomor_surat'   => sanitize($_POST['nomor_surat'] ?? ''),
                'tanggal_surat' => $_POST['tanggal_surat'],
                'pengirim'      => sanitize($_POST['pengirim'] ?? ''),
                'penerima'      => sanitize($_POST['penerima'] ?? ''),
                'perihal'       => sanitize($_POST['perihal']),
                'isi_ringkas'   => sanitize($_POST['isi_ringkas'] ?? ''),
                'status'        => $_POST['status'] ?? 'Baru',
                'disposisi_kepada' => sanitize($_POST['disposisi_kepada'] ?? ''),
                'dibuat_oleh'   => $_SESSION['user_id'],
            ];
            if ($id) {
                $set = implode(',', array_map(fn($k) => "$k=?", array_keys($data)));
                $db->prepare("UPDATE surat SET $set WHERE id=?")->execute([...array_values($data), $id]);
                jsonResponse(['success'=>true,'message'=>'Surat diperbarui','reload'=>true]);
            } else {
                $cols = implode(',', array_keys($data));
                $vals = implode(',', array_fill(0, count($data), '?'));
                $db->prepare("INSERT INTO surat ($cols) VALUES ($vals)")->execute(array_values($data));
                jsonResponse(['success'=>true,'message'=>'Surat dicatat','reload'=>true]);
            }
        } catch(Exception $e) { jsonResponse(['success'=>false,'message'=>$e->getMessage()]); }
    }
    
    if ($action === 'delete_surat') {
        $db->prepare("DELETE FROM surat WHERE id=?")->execute([(int)$_POST['id']]);
        jsonResponse(['success'=>true,'message'=>'Surat dihapus','reload'=>true]);
    }
    
    if ($action === 'save_tamu') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $data = [
                'tanggal'     => $_POST['tanggal'],
                'waktu'       => $_POST['waktu'],
                'nama_tamu'   => sanitize($_POST['nama_tamu']),
                'instansi'    => sanitize($_POST['instansi'] ?? ''),
                'alamat'      => sanitize($_POST['alamat'] ?? ''),
                'no_hp'       => sanitize($_POST['no_hp'] ?? ''),
                'keperluan'   => sanitize($_POST['keperluan']),
                'yang_dituju' => sanitize($_POST['yang_dituju'] ?? ''),
            ];
            if ($id) {
                $set = implode(',', array_map(fn($k) => "$k=?", array_keys($data)));
                $db->prepare("UPDATE buku_tamu SET $set WHERE id=?")->execute([...array_values($data), $id]);
                jsonResponse(['success'=>true,'message'=>'Data tamu diperbarui','reload'=>true]);
            } else {
                $cols = implode(',', array_keys($data));
                $vals = implode(',', array_fill(0, count($data), '?'));
                $db->prepare("INSERT INTO buku_tamu ($cols) VALUES ($vals)")->execute(array_values($data));
                jsonResponse(['success'=>true,'message'=>'Tamu dicatat','reload'=>true]);
            }
        } catch(Exception $e) { jsonResponse(['success'=>false,'message'=>$e->getMessage()]); }
    }
    
    if ($action === 'delete_tamu') {
        $db->prepare("DELETE FROM buku_tamu WHERE id=?")->execute([(int)$_POST['id']]);
        jsonResponse(['success'=>true,'message'=>'Data tamu dihapus','reload'=>true]);
    }

    if ($action === 'save_notulen') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $data = [
                'judul_rapat'   => sanitize($_POST['judul_rapat']),
                'tanggal_rapat' => $_POST['tanggal_rapat'],
                'tempat'        => sanitize($_POST['tempat'] ?? ''),
                'pemimpin_rapat'=> sanitize($_POST['pemimpin_rapat'] ?? ''),
                'peserta'       => sanitize($_POST['peserta'] ?? ''),
                'jumlah_hadir'  => (int)$_POST['jumlah_hadir'] ?? 0,
                'agenda'        => sanitize($_POST['agenda'] ?? ''),
                'isi_notulen'   => sanitize($_POST['isi_notulen'] ?? ''),
                'kesimpulan'    => sanitize($_POST['kesimpulan'] ?? ''),
                'tindak_lanjut' => sanitize($_POST['tindak_lanjut'] ?? ''),
                'status'        => $_POST['status'] ?? 'Draft',
                'notulis_id'    => $_SESSION['user_id'],
            ];
            if ($id) {
                $set = implode(',', array_map(fn($k) => "$k=?", array_keys($data)));
                $db->prepare("UPDATE notulen_rapat SET $set WHERE id=?")->execute([...array_values($data), $id]);
                jsonResponse(['success'=>true,'message'=>'Notulen diperbarui','reload'=>true]);
            } else {
                $cols = implode(',', array_keys($data));
                $vals = implode(',', array_fill(0, count($data), '?'));
                $db->prepare("INSERT INTO notulen_rapat ($cols) VALUES ($vals)")->execute(array_values($data));
                jsonResponse(['success'=>true,'message'=>'Notulen dicatat','reload'=>true]);
            }
        } catch(Exception $e) { jsonResponse(['success'=>false,'message'=>$e->getMessage()]); }
    }
    
    if ($action === 'delete_notulen') {
        $db->prepare("DELETE FROM notulen_rapat WHERE id=?")->execute([(int)$_POST['id']]);
        jsonResponse(['success'=>true,'message'=>'Notulen dihapus','reload'=>true]);
    }
}

// Data
$suratList = $db->query("SELECT s.*, u.full_name as pembuat FROM surat s LEFT JOIN users u ON s.dibuat_oleh=u.id ORDER BY s.created_at DESC LIMIT 50")->fetchAll();
$tamuList  = $db->query("SELECT * FROM buku_tamu ORDER BY created_at DESC LIMIT 50")->fetchAll();
$notulenList = $db->query("SELECT n.*, u.full_name as notulis_nama FROM notulen_rapat n LEFT JOIN users u ON n.notulis_id=u.id ORDER BY n.tanggal_rapat DESC LIMIT 30")->fetchAll();

// Stats
$suratMasuk   = $db->query("SELECT COUNT(*) FROM surat WHERE jenis='Masuk'")->fetchColumn();
$suratKeluar  = $db->query("SELECT COUNT(*) FROM surat WHERE jenis='Keluar'")->fetchColumn();
$suratBaru    = $db->query("SELECT COUNT(*) FROM surat WHERE status='Baru'")->fetchColumn();
$totalTamu    = $db->query("SELECT COUNT(*) FROM buku_tamu WHERE tanggal=CURDATE()")->fetchColumn();
$activeTab    = $_GET['tab'] ?? 'surat';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="page-title">Administrasi Digital</div>
        <div class="page-subtitle">Surat, Buku Tamu, Notulen Rapat, dan Arsip Dokumen</div>
    </div>
</div>

<!-- Stats -->
<div class="stat-grid" style="grid-template-columns:repeat(4,1fr);">
    <div class="stat-card stat-blue">
        <div class="stat-icon"><i class="fas fa-envelope-open-text"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $suratMasuk ?></div><div class="stat-label">Surat Masuk</div></div>
    </div>
    <div class="stat-card stat-green">
        <div class="stat-icon"><i class="fas fa-paper-plane"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $suratKeluar ?></div><div class="stat-label">Surat Keluar</div></div>
    </div>
    <div class="stat-card stat-red">
        <div class="stat-icon"><i class="fas fa-bell"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $suratBaru ?></div><div class="stat-label">Surat Belum Diproses</div></div>
    </div>
    <div class="stat-card stat-gold">
        <div class="stat-icon"><i class="fas fa-user-friends"></i></div>
        <div class="stat-info"><div class="stat-value"><?= $totalTamu ?></div><div class="stat-label">Tamu Hari Ini</div></div>
    </div>
</div>

<!-- Tabs -->
<div class="tabs-wrapper">
    <div class="tabs">
        <button class="tab-btn <?= $activeTab==='surat'?'active':'' ?>" data-tab="tab-surat" onclick="setActiveTab('surat')">
            <i class="fas fa-envelope"></i> Surat Menyurat
        </button>
        <button class="tab-btn <?= $activeTab==='tamu'?'active':'' ?>" data-tab="tab-tamu" onclick="setActiveTab('tamu')">
            <i class="fas fa-book"></i> Buku Tamu
        </button>
        <button class="tab-btn <?= $activeTab==='notulen'?'active':'' ?>" data-tab="tab-notulen" onclick="setActiveTab('notulen')">
            <i class="fas fa-clipboard-list"></i> Notulen Rapat
        </button>
    </div>

    <!-- TAB SURAT -->
    <div class="tab-content <?= $activeTab==='surat'?'active':'' ?>" id="tab-surat">
        <div style="display:flex;justify-content:flex-end;margin-bottom:16px;">
            <button class="btn btn-primary" data-modal="modalSurat"><i class="fas fa-plus"></i> Catat Surat</button>
        </div>
        <div class="card">
            <div class="card-body" style="padding:0;">
                <div class="table-wrapper">
                    <table class="table-main datatable">
                        <thead>
                            <tr><th>Nomor</th><th>Tanggal</th><th>Jenis</th><th>Perihal</th><th>Dari/Kepada</th><th>Status</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($suratList as $s): ?>
                        <tr>
                            <td style="font-family:monospace;font-size:12px;"><?= htmlspecialchars($s['nomor_surat'] ?? '-') ?></td>
                            <td style="white-space:nowrap;"><?= formatTanggal($s['tanggal_surat']) ?></td>
                            <td><span class="badge <?= $s['jenis']==='Masuk'?'badge-info':'badge-success' ?>"><?= $s['jenis'] ?></span></td>
                            <td><?= htmlspecialchars(substr($s['perihal'],0,50)) ?></td>
                            <td style="font-size:12px;"><?= htmlspecialchars($s['jenis']==='Masuk'?($s['pengirim']??'-'):($s['penerima']??'-')) ?></td>
                            <td>
                                <?php $sc=['Baru'=>'badge-warning','Diproses'=>'badge-info','Selesai'=>'badge-success','Diarsipkan'=>'badge-gray']; ?>
                                <span class="badge <?= $sc[$s['status']]??'badge-gray' ?>"><?= $s['status'] ?></span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline btn-icon" onclick="editSurat(<?= htmlspecialchars(json_encode($s)) ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" class="ajax-form" style="display:inline;">
                                    <input type="hidden" name="action" value="delete_surat">
                                    <input type="hidden" name="id" value="<?= $s['id'] ?>">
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
    </div>

    <!-- TAB BUKU TAMU -->
    <div class="tab-content <?= $activeTab==='tamu'?'active':'' ?>" id="tab-tamu">
        <div style="display:flex;justify-content:flex-end;margin-bottom:16px;">
            <button class="btn btn-primary" data-modal="modalTamu"><i class="fas fa-plus"></i> Catat Tamu</button>
        </div>
        <div class="card">
            <div class="card-body" style="padding:0;">
                <div class="table-wrapper">
                    <table class="table-main datatable">
                        <thead>
                            <tr><th>Tanggal</th><th>Jam</th><th>Nama Tamu</th><th>Instansi</th><th>Keperluan</th><th>Yang Dituju</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($tamuList as $t): ?>
                        <tr>
                            <td style="white-space:nowrap;"><?= formatTanggal($t['tanggal']) ?></td>
                            <td><?= $t['waktu'] ?></td>
                            <td><strong><?= htmlspecialchars($t['nama_tamu']) ?></strong>
                                <?php if ($t['no_hp']): ?><div style="font-size:11px;color:var(--text-muted);"><?= $t['no_hp'] ?></div><?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($t['instansi'] ?? '-') ?></td>
                            <td><?= htmlspecialchars(substr($t['keperluan'],0,40)) ?></td>
                            <td><?= htmlspecialchars($t['yang_dituju'] ?? '-') ?></td>
                            <td>
                                <form method="POST" class="ajax-form" style="display:inline;">
                                    <input type="hidden" name="action" value="delete_tamu">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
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
    </div>

    <!-- TAB NOTULEN -->
    <div class="tab-content <?= $activeTab==='notulen'?'active':'' ?>" id="tab-notulen">
        <div style="display:flex;justify-content:flex-end;margin-bottom:16px;">
            <button class="btn btn-primary" data-modal="modalNotulen"><i class="fas fa-plus"></i> Buat Notulen</button>
        </div>
        <div class="grid grid-2">
        <?php foreach ($notulenList as $n): ?>
        <div class="card">
            <div class="card-body">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                    <div>
                        <div style="font-weight:700;font-size:14px;"><?= htmlspecialchars($n['judul_rapat']) ?></div>
                        <div style="font-size:12px;color:var(--text-muted);margin-top:4px;">
                            <i class="fas fa-calendar"></i> <?= formatTanggal($n['tanggal_rapat']) ?> <?= date('H:i', strtotime($n['tanggal_rapat'])) ?>
                            <?php if ($n['tempat']): ?> &bull; <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($n['tempat']) ?><?php endif; ?>
                        </div>
                        <div style="font-size:12px;color:var(--text-muted);margin-top:4px;">
                            Pimpinan: <?= htmlspecialchars($n['pemimpin_rapat'] ?? '-') ?> &bull; Hadir: <?= $n['jumlah_hadir'] ?> orang
                        </div>
                        <span class="badge <?= $n['status']==='Final'?'badge-success':'badge-warning' ?>" style="margin-top:8px;">
                            <?= $n['status'] ?>
                        </span>
                    </div>
                    <div style="display:flex;gap:4px;">
                        <button class="btn btn-sm btn-outline btn-icon" onclick="editNotulen(<?= htmlspecialchars(json_encode($n)) ?>)">
                            <i class="fas fa-edit"></i>
                        </button>
                        <form method="POST" class="ajax-form" style="display:inline;">
                            <input type="hidden" name="action" value="delete_notulen">
                            <input type="hidden" name="id" value="<?= $n['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger btn-icon btn-delete"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                </div>
                <?php if ($n['agenda']): ?>
                <div style="margin-top:12px;font-size:12px;background:var(--bg);padding:10px;border-radius:8px;">
                    <strong>Agenda:</strong> <?= htmlspecialchars(substr($n['agenda'],0,120)) ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Modal Surat -->
<div class="modal-overlay" id="modalSurat">
    <div class="modal-box modal-lg">
        <div class="modal-header">
            <div class="modal-title" id="modalSuratTitle">Catat Surat</div>
            <button class="modal-close" data-close-modal="modalSurat"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="ajax-form">
            <input type="hidden" name="action" value="save_surat">
            <input type="hidden" name="id" id="sId">
            <div class="modal-body">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Jenis Surat</label>
                        <select name="jenis" id="sJenis" class="form-select">
                            <option value="Masuk">Surat Masuk</option>
                            <option value="Keluar">Surat Keluar</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nomor Surat</label>
                        <input type="text" name="nomor_surat" id="sNomor" class="form-control">
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Tanggal Surat <span class="required">*</span></label>
                        <input type="date" name="tanggal_surat" id="sTgl" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="sStatus" class="form-select">
                            <?php foreach (['Baru','Diproses','Selesai','Diarsipkan'] as $s): ?>
                            <option value="<?= $s ?>"><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Pengirim</label>
                        <input type="text" name="pengirim" id="sPengirim" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Penerima/Tujuan</label>
                        <input type="text" name="penerima" id="sPenerima" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Perihal <span class="required">*</span></label>
                    <input type="text" name="perihal" id="sPerihal" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Disposisi Kepada</label>
                    <input type="text" name="disposisi_kepada" id="sDisposisi" class="form-control" placeholder="Nama/jabatan yang mendapat disposisi">
                </div>
                <div class="form-group">
                    <label class="form-label">Isi Ringkas</label>
                    <textarea name="isi_ringkas" id="sIsi" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="modalSurat">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Buku Tamu -->
<div class="modal-overlay" id="modalTamu">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title">Catat Tamu</div>
            <button class="modal-close" data-close-modal="modalTamu"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="ajax-form">
            <input type="hidden" name="action" value="save_tamu">
            <input type="hidden" name="id" id="tId">
            <div class="modal-body">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Tanggal <span class="required">*</span></label>
                        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Waktu <span class="required">*</span></label>
                        <input type="time" name="waktu" class="form-control" value="<?= date('H:i') ?>" required>
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Nama Tamu <span class="required">*</span></label>
                        <input type="text" name="nama_tamu" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Instansi</label>
                        <input type="text" name="instansi" class="form-control">
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">No. HP</label>
                        <input type="text" name="no_hp" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Yang Dituju</label>
                        <input type="text" name="yang_dituju" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Keperluan <span class="required">*</span></label>
                    <textarea name="keperluan" class="form-control" rows="2" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="modalTamu">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Notulen -->
<div class="modal-overlay" id="modalNotulen">
    <div class="modal-box modal-xl">
        <div class="modal-header">
            <div class="modal-title" id="modalNotulenTitle">Buat Notulen Rapat</div>
            <button class="modal-close" data-close-modal="modalNotulen"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="ajax-form">
            <input type="hidden" name="action" value="save_notulen">
            <input type="hidden" name="id" id="nId">
            <div class="modal-body">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Judul/Nama Rapat <span class="required">*</span></label>
                        <input type="text" name="judul_rapat" id="nJudul" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="nStatus" class="form-select">
                            <option value="Draft">Draft</option>
                            <option value="Final">Final</option>
                        </select>
                    </div>
                </div>
                <div class="form-row cols-3">
                    <div class="form-group">
                        <label class="form-label">Tanggal & Waktu <span class="required">*</span></label>
                        <input type="datetime-local" name="tanggal_rapat" id="nTgl" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tempat</label>
                        <input type="text" name="tempat" id="nTempat" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jumlah Hadir</label>
                        <input type="number" name="jumlah_hadir" id="nHadir" class="form-control" min="0">
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Pimpinan Rapat</label>
                        <input type="text" name="pemimpin_rapat" id="nPimpinan" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Peserta (list nama)</label>
                        <input type="text" name="peserta" id="nPeserta" class="form-control" placeholder="Pisahkan dengan koma">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Agenda</label>
                    <textarea name="agenda" id="nAgenda" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Isi Notulen</label>
                    <textarea name="isi_notulen" id="nIsi" class="form-control" rows="5"></textarea>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Kesimpulan</label>
                        <textarea name="kesimpulan" id="nKesimpulan" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tindak Lanjut</label>
                        <textarea name="tindak_lanjut" id="nTindak" class="form-control" rows="3"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="modalNotulen">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function setActiveTab(tab) {
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(t => t.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    document.querySelector(`[onclick="setActiveTab('${tab}')"]`).classList.add('active');
}

function editSurat(d) {
    document.getElementById('modalSuratTitle').textContent = 'Edit Surat';
    document.getElementById('sId').value = d.id;
    document.getElementById('sJenis').value = d.jenis;
    document.getElementById('sNomor').value = d.nomor_surat || '';
    document.getElementById('sTgl').value = d.tanggal_surat;
    document.getElementById('sPengirim').value = d.pengirim || '';
    document.getElementById('sPenerima').value = d.penerima || '';
    document.getElementById('sPerihal').value = d.perihal;
    document.getElementById('sStatus').value = d.status;
    document.getElementById('sDisposisi').value = d.disposisi_kepada || '';
    document.getElementById('sIsi').value = d.isi_ringkas || '';
    openModal('modalSurat');
}

function editNotulen(d) {
    document.getElementById('modalNotulenTitle').textContent = 'Edit Notulen';
    document.getElementById('nId').value = d.id;
    document.getElementById('nJudul').value = d.judul_rapat;
    document.getElementById('nTgl').value = d.tanggal_rapat ? d.tanggal_rapat.replace(' ','T') : '';
    document.getElementById('nTempat').value = d.tempat || '';
    document.getElementById('nPimpinan').value = d.pemimpin_rapat || '';
    document.getElementById('nHadir').value = d.jumlah_hadir || 0;
    document.getElementById('nPeserta').value = d.peserta || '';
    document.getElementById('nAgenda').value = d.agenda || '';
    document.getElementById('nIsi').value = d.isi_notulen || '';
    document.getElementById('nKesimpulan').value = d.kesimpulan || '';
    document.getElementById('nTindak').value = d.tindak_lanjut || '';
    document.getElementById('nStatus').value = d.status;
    openModal('modalNotulen');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
