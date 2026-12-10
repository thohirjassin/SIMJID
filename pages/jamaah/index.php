<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$pageTitle = 'Data Jamaah & Takmir';

$db = getDB();

// Handle AJAX
if (isAjax() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $data = [
                'nik'           => sanitize($_POST['nik'] ?? ''),
                'nama_lengkap'  => sanitize($_POST['nama_lengkap']),
                'jenis_kelamin' => $_POST['jenis_kelamin'] ?? 'L',
                'tempat_lahir'  => sanitize($_POST['tempat_lahir'] ?? ''),
                'tanggal_lahir' => $_POST['tanggal_lahir'] ?? null,
                'alamat'        => sanitize($_POST['alamat'] ?? ''),
                'no_hp'         => sanitize($_POST['no_hp'] ?? ''),
                'email'         => sanitize($_POST['email'] ?? ''),
                'pekerjaan'     => sanitize($_POST['pekerjaan'] ?? ''),
                'pendidikan'    => $_POST['pendidikan'] ?? null,
                'status_nikah'  => $_POST['status_nikah'] ?? null,
                'kategori_id'   => (int)($_POST['kategori_id'] ?? 0) ?: null,
                'is_takmir'     => isset($_POST['is_takmir']) ? 1 : 0,
                'is_mubaligh'   => isset($_POST['is_mubaligh']) ? 1 : 0,
                'is_donatur'    => isset($_POST['is_donatur']) ? 1 : 0,
                'is_relawan'    => isset($_POST['is_relawan']) ? 1 : 0,
                'is_dhuafa'     => isset($_POST['is_dhuafa']) ? 1 : 0,
                'keterangan'    => sanitize($_POST['keterangan'] ?? ''),
            ];
            
            if ($id) {
                $set = implode(',', array_map(fn($k) => "$k=?", array_keys($data)));
                $stmt = $db->prepare("UPDATE jamaah SET $set WHERE id=?");
                $stmt->execute([...array_values($data), $id]);
                jsonResponse(['success'=>true,'message'=>'Data jamaah berhasil diperbarui','reload'=>true]);
            } else {
                $cols = implode(',', array_keys($data));
                $vals = implode(',', array_fill(0, count($data), '?'));
                $stmt = $db->prepare("INSERT INTO jamaah ($cols) VALUES ($vals)");
                $stmt->execute(array_values($data));
                jsonResponse(['success'=>true,'message'=>'Jamaah berhasil ditambahkan','reload'=>true]);
            }
        } catch (Exception $e) {
            jsonResponse(['success'=>false,'message'=>'Error: '.$e->getMessage()]);
        }
    }
    
    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $db->prepare("DELETE FROM jamaah WHERE id=?")->execute([$id]);
        jsonResponse(['success'=>true,'message'=>'Data jamaah dihapus','reload'=>true]);
    }
}

// Filters
$filter = $_GET['filter'] ?? '';
$search = $_GET['q'] ?? '';
$where = "WHERE j.is_active=1";
$params = [];
if ($filter === 'takmir') { $where .= " AND j.is_takmir=1"; }
elseif ($filter === 'mubaligh') { $where .= " AND j.is_mubaligh=1"; }
elseif ($filter === 'donatur') { $where .= " AND j.is_donatur=1"; }
elseif ($filter === 'dhuafa')  { $where .= " AND j.is_dhuafa=1"; }
if ($search) { $where .= " AND j.nama_lengkap LIKE ?"; $params[] = "%$search%"; }

$stmt = $db->prepare("
    SELECT j.*, k.nama as kategori_nama, k.warna as kategori_warna
    FROM jamaah j LEFT JOIN kategori_jamaah k ON j.kategori_id=k.id
    $where ORDER BY j.nama_lengkap
");
$stmt->execute($params);
$jamaahList = $stmt->fetchAll();

// Stats
$stats = $db->query("SELECT 
    COUNT(*) as total,
    SUM(is_takmir) as takmir,
    SUM(is_mubaligh) as mubaligh,
    SUM(is_donatur) as donatur,
    SUM(is_dhuafa) as dhuafa,
    SUM(is_relawan) as relawan
    FROM jamaah WHERE is_active=1")->fetch();

$kategoriList = $db->query("SELECT * FROM kategori_jamaah")->fetchAll();
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="page-title">Data Jamaah & Takmir</div>
        <div class="page-subtitle">Profiling dan database jamaah masjid</div>
    </div>
    <div class="page-header-right">
        <button class="btn btn-primary" data-modal="modalJamaah"><i class="fas fa-user-plus"></i> Tambah Jamaah</button>
    </div>
</div>

<!-- Stats -->
<div class="stat-grid" style="grid-template-columns:repeat(6,1fr);">
    <?php
    $statItems = [
        ['total','Semua Jamaah','users','stat-blue'],
        ['takmir','Takmir','user-tie','stat-green'],
        ['mubaligh','Mubaligh','microphone','stat-purple'],
        ['donatur','Donatur','hand-holding-usd','stat-gold'],
        ['relawan','Relawan','hands-helping','stat-blue'],
        ['dhuafa','Dhuafa','heart','stat-red'],
    ];
    foreach ($statItems as [$key, $label, $icon, $cls]):
    ?>
    <div class="stat-card <?= $cls ?>">
        <div class="stat-icon"><i class="fas fa-<?= $icon ?>"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($stats[$key] ?? 0) ?></div>
            <div class="stat-label"><?= $label ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Filter Tabs -->
<div class="card mb-24">
    <div class="card-body" style="padding:14px 20px;display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
        <?php
        $tabs = ['' => 'Semua', 'takmir' => 'Takmir', 'mubaligh' => 'Mubaligh', 'donatur' => 'Donatur', 'dhuafa' => 'Dhuafa'];
        foreach ($tabs as $val => $label):
        ?>
        <a href="?filter=<?= $val ?>" class="btn btn-sm <?= $filter===$val ? 'btn-primary' : 'btn-outline' ?>">
            <?= $label ?>
        </a>
        <?php endforeach; ?>
        <form method="GET" style="margin-left:auto;display:flex;gap:8px;">
            <input type="hidden" name="filter" value="<?= $filter ?>">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari jamaah...">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Cari</button>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-list"></i> Daftar Jamaah (<?= count($jamaahList) ?>)</div>
        <button class="btn btn-sm btn-outline" onclick="window.print()"><i class="fas fa-print"></i></button>
    </div>
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table class="table-main datatable">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>L/P</th>
                        <th>Kontak</th>
                        <th>Pekerjaan</th>
                        <th>Kategori</th>
                        <th>Peran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($jamaahList as $j): ?>
                <tr>
                    <td>
                        <div style="font-weight:600;"><?= htmlspecialchars($j['nama_lengkap']) ?></div>
                        <?php if ($j['nik']): ?>
                        <div style="font-size:11px;color:var(--text-muted);">NIK: <?= $j['nik'] ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?= $j['jenis_kelamin']==='L'?'badge-info':'badge-warning' ?>">
                            <?= $j['jenis_kelamin']==='L'?'Laki-laki':'Perempuan' ?>
                        </span>
                    </td>
                    <td>
                        <?= htmlspecialchars($j['no_hp'] ?? '-') ?>
                        <?php if ($j['email']): ?>
                        <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($j['email']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($j['pekerjaan'] ?? '-') ?></td>
                    <td>
                        <?php if ($j['kategori_nama']): ?>
                        <span class="badge" style="background:<?= $j['kategori_warna'] ?>20;color:<?= $j['kategori_warna'] ?>;">
                            <?= htmlspecialchars($j['kategori_nama']) ?>
                        </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php
                        $roles = [];
                        if ($j['is_takmir'])   $roles[] = '<span class="badge badge-success">Takmir</span>';
                        if ($j['is_mubaligh']) $roles[] = '<span class="badge badge-info">Mubaligh</span>';
                        if ($j['is_donatur'])  $roles[] = '<span class="badge badge-primary">Donatur</span>';
                        if ($j['is_relawan'])  $roles[] = '<span class="badge badge-warning">Relawan</span>';
                        if ($j['is_dhuafa'])   $roles[] = '<span class="badge badge-danger">Dhuafa</span>';
                        echo implode(' ', $roles) ?: '<span class="text-muted">—</span>';
                        ?>
                    </td>
                    <td>
                        <div style="display:flex;gap:4px;">
                            <button class="btn btn-sm btn-outline btn-icon"
                                    onclick="editJamaah(<?= htmlspecialchars(json_encode($j)) ?>)" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form method="POST" class="ajax-form" style="display:inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $j['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger btn-icon btn-delete" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Form Jamaah -->
<div class="modal-overlay" id="modalJamaah">
    <div class="modal-box modal-lg">
        <div class="modal-header">
            <div class="modal-title" id="modalJamaahTitle">Tambah Jamaah Baru</div>
            <button class="modal-close" data-close-modal="modalJamaah"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="ajax-form">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="jId" value="">
            <div class="modal-body">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap <span class="required">*</span></label>
                        <input type="text" name="nama_lengkap" id="jNama" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">NIK</label>
                        <input type="text" name="nik" id="jNik" class="form-control" maxlength="20">
                    </div>
                </div>
                <div class="form-row cols-3">
                    <div class="form-group">
                        <label class="form-label">Jenis Kelamin</label>
                        <select name="jenis_kelamin" id="jJk" class="form-select">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" id="jTtl" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" id="jTgl" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" id="jAlamat" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">No. HP</label>
                        <input type="text" name="no_hp" id="jHp" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="jEmail" class="form-control">
                    </div>
                </div>
                <div class="form-row cols-3">
                    <div class="form-group">
                        <label class="form-label">Pekerjaan</label>
                        <input type="text" name="pekerjaan" id="jPekerjaan" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Pendidikan</label>
                        <select name="pendidikan" id="jPendidikan" class="form-select">
                            <option value="">--</option>
                            <?php foreach (['SD','SMP','SMA','D3','S1','S2','S3','Lainnya'] as $p): ?>
                            <option value="<?= $p ?>"><?= $p ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status Nikah</label>
                        <select name="status_nikah" id="jNikah" class="form-select">
                            <option value="">--</option>
                            <?php foreach (['Belum Menikah','Menikah','Duda','Janda'] as $s): ?>
                            <option value="<?= $s ?>"><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Kategori Jamaah</label>
                    <select name="kategori_id" id="jKategori" class="form-select">
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($kategoriList as $k): ?>
                        <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Peran / Status</label>
                    <div style="display:flex;gap:16px;flex-wrap:wrap;margin-top:8px;">
                        <?php foreach (['takmir'=>'Takmir','mubaligh'=>'Mubaligh','donatur'=>'Donatur','relawan'=>'Relawan','dhuafa'=>'Dhuafa'] as $key=>$label): ?>
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:13px;">
                            <input type="checkbox" name="is_<?= $key ?>" id="j<?= ucfirst($key) ?>" style="width:16px;height:16px;">
                            <?= $label ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" id="jKet" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="modalJamaah">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function editJamaah(d) {
    document.getElementById('modalJamaahTitle').textContent = 'Edit Data Jamaah';
    document.getElementById('jId').value = d.id;
    document.getElementById('jNama').value = d.nama_lengkap || '';
    document.getElementById('jNik').value = d.nik || '';
    document.getElementById('jJk').value = d.jenis_kelamin || 'L';
    document.getElementById('jTtl').value = d.tempat_lahir || '';
    document.getElementById('jTgl').value = d.tanggal_lahir || '';
    document.getElementById('jAlamat').value = d.alamat || '';
    document.getElementById('jHp').value = d.no_hp || '';
    document.getElementById('jEmail').value = d.email || '';
    document.getElementById('jPekerjaan').value = d.pekerjaan || '';
    document.getElementById('jPendidikan').value = d.pendidikan || '';
    document.getElementById('jNikah').value = d.status_nikah || '';
    document.getElementById('jKategori').value = d.kategori_id || '';
    document.getElementById('jKet').value = d.keterangan || '';
    ['Takmir','Mubaligh','Donatur','Relawan','Dhuafa'].forEach(role => {
        const el = document.getElementById('j' + role);
        if (el) el.checked = d['is_' + role.toLowerCase()] == 1;
    });
    openModal('modalJamaah');
}

document.querySelector('[data-modal="modalJamaah"]').addEventListener('click', function() {
    document.getElementById('modalJamaahTitle').textContent = 'Tambah Jamaah Baru';
    document.getElementById('jId').value = '';
    document.querySelector('#modalJamaah form').reset();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
