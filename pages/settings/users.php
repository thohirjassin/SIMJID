<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$pageTitle = 'Manajemen Pengguna';

requireRole(['super_admin']);
$db = getDB();

// AJAX handlers
if (isAjax() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        try {
            $id       = (int)($_POST['id'] ?? 0);
            $username = sanitize($_POST['username']);
            $fullName = sanitize($_POST['full_name']);
            $email    = sanitize($_POST['email'] ?? '');
            $phone    = sanitize($_POST['phone'] ?? '');
            $role     = $_POST['role'];
            $isActive = (int)($_POST['is_active'] ?? 1);

            if ($id) {
                $data = [$username, $fullName, $email, $phone, $role, $isActive];
                $sql  = "UPDATE users SET username=?,full_name=?,email=?,phone=?,role=?,is_active=?";
                if (!empty($_POST['password'])) {
                    $sql .= ",password=?";
                    $data[] = password_hash($_POST['password'], PASSWORD_BCRYPT);
                }
                $sql .= " WHERE id=?";
                $data[] = $id;
                $db->prepare($sql)->execute($data);
                jsonResponse(['success'=>true,'message'=>'Pengguna diperbarui','reload'=>true]);
            } else {
                if (empty($_POST['password'])) jsonResponse(['success'=>false,'message'=>'Password wajib diisi']);
                $stmt = $db->prepare("INSERT INTO users (username,full_name,email,phone,role,password,is_active) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$username,$fullName,$email,$phone,$role,password_hash($_POST['password'],PASSWORD_BCRYPT),$isActive]);
                jsonResponse(['success'=>true,'message'=>'Pengguna ditambahkan','reload'=>true]);
            }
        } catch (Exception $e) {
            jsonResponse(['success'=>false,'message'=>$e->getMessage()]);
        }
    }

    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        if ($id === (int)$_SESSION['user_id']) jsonResponse(['success'=>false,'message'=>'Tidak bisa menghapus akun sendiri']);
        $db->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
        jsonResponse(['success'=>true,'message'=>'Pengguna dihapus','reload'=>true]);
    }

    if ($action === 'toggle') {
        $id     = (int)$_POST['id'];
        $status = (int)$_POST['status'];
        $db->prepare("UPDATE users SET is_active=? WHERE id=?")->execute([$status, $id]);
        jsonResponse(['success'=>true,'message'=>'Status diperbarui','reload'=>true]);
    }
}

$users = $db->query("SELECT * FROM users ORDER BY role, full_name")->fetchAll();

$roles = [
    'super_admin' => ['label'=>'Super Admin','color'=>'#dc2626','bg'=>'#fee2e2'],
    'admin'       => ['label'=>'Admin','color'=>'#1a6b3c','bg'=>'#d1fae5'],
    'bendahara'   => ['label'=>'Bendahara','color'=>'#d97706','bg'=>'#fef3c7'],
    'sekretaris'  => ['label'=>'Sekretaris','color'=>'#2563eb','bg'=>'#dbeafe'],
    'viewer'      => ['label'=>'Viewer','color'=>'#6b7280','bg'=>'#f3f4f6'],
];
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="page-title">Manajemen Pengguna</div>
        <div class="page-subtitle">Kelola akun dan hak akses pengguna sistem</div>
    </div>
    <div class="page-header-right">
        <button class="btn btn-primary" data-modal="modalUser"><i class="fas fa-user-plus"></i> Tambah Pengguna</button>
    </div>
</div>

<!-- Role Stats -->
<div class="stat-grid" style="grid-template-columns:repeat(5,1fr);margin-bottom:24px;">
    <?php foreach ($roles as $key => $info):
        $count = count(array_filter($users, fn($u) => $u['role'] === $key));
    ?>
    <div class="stat-card" style="--accent-color:<?= $info['color'] ?>;">
        <div class="stat-icon" style="background:<?= $info['bg'] ?>;color:<?= $info['color'] ?>;"><i class="fas fa-user-shield"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $count ?></div>
            <div class="stat-label"><?= $info['label'] ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Table -->
<div class="card">
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table class="table-main">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Username</th>
                        <th>Kontak</th>
                        <th>Role</th>
                        <th>Login Terakhir</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u):
                    $r = $roles[$u['role']] ?? ['label'=>$u['role'],'color'=>'#6b7280','bg'=>'#f3f4f6'];
                ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--primary-light));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;flex-shrink:0;">
                                <?= strtoupper(substr($u['full_name'],0,1)) ?>
                            </div>
                            <div>
                                <div style="font-weight:600;"><?= htmlspecialchars($u['full_name']) ?></div>
                                <?php if ($u['id'] === (int)$_SESSION['user_id']): ?>
                                <span style="font-size:10px;background:#dbeafe;color:#1e40af;padding:1px 6px;border-radius:10px;">Anda</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td style="font-family:monospace;font-size:13px;"><?= htmlspecialchars($u['username']) ?></td>
                    <td>
                        <div style="font-size:12px;"><?= htmlspecialchars($u['email'] ?? '-') ?></div>
                        <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($u['phone'] ?? '') ?></div>
                    </td>
                    <td>
                        <span class="badge" style="background:<?= $r['bg'] ?>;color:<?= $r['color'] ?>;">
                            <?= $r['label'] ?>
                        </span>
                    </td>
                    <td style="font-size:12px;color:var(--text-muted);">
                        <?= $u['last_login'] ? formatTanggal($u['last_login'], 'd M Y') . ' ' . date('H:i', strtotime($u['last_login'])) : 'Belum pernah' ?>
                    </td>
                    <td>
                        <form method="POST" class="ajax-form" style="display:inline;">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <input type="hidden" name="status" value="<?= $u['is_active'] ? 0 : 1 ?>">
                            <button type="submit" class="badge <?= $u['is_active'] ? 'badge-success' : 'badge-danger' ?>" style="cursor:pointer;border:none;" title="Klik untuk ubah status">
                                <?= $u['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                            </button>
                        </form>
                    </td>
                    <td>
                        <div style="display:flex;gap:4px;">
                            <button class="btn btn-sm btn-outline btn-icon" onclick="editUser(<?= htmlspecialchars(json_encode($u)) ?>)" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                            <form method="POST" class="ajax-form" style="display:inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger btn-icon btn-delete"><i class="fas fa-trash"></i></button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Role Permissions Card -->
<div class="card mt-24">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-lock"></i> Matriks Hak Akses</div>
    </div>
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table class="table-main">
                <thead>
                    <tr>
                        <th>Fitur</th>
                        <th class="text-center">Super Admin</th>
                        <th class="text-center">Admin</th>
                        <th class="text-center">Bendahara</th>
                        <th class="text-center">Sekretaris</th>
                        <th class="text-center">Viewer</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $matrix = [
                    ['Dashboard', true, true, true, true, true],
                    ['Keuangan - Lihat', true, true, true, true, true],
                    ['Keuangan - Edit', true, true, true, false, false],
                    ['Keuangan - Verifikasi', true, true, true, false, false],
                    ['Data Jamaah', true, true, false, true, true],
                    ['Manajemen Kegiatan', true, true, false, true, false],
                    ['Administrasi', true, true, false, true, false],
                    ['KPI & Penilaian', true, true, false, false, false],
                    ['Pengaturan Sistem', true, true, false, false, false],
                    ['Manajemen Pengguna', true, false, false, false, false],
                ];
                foreach ($matrix as $row):
                ?>
                <tr>
                    <td style="font-weight:500;"><?= $row[0] ?></td>
                    <?php for ($i=1;$i<=5;$i++): ?>
                    <td class="text-center">
                        <?php if ($row[$i]): ?>
                        <i class="fas fa-check-circle" style="color:#10b981;font-size:16px;"></i>
                        <?php else: ?>
                        <i class="fas fa-times-circle" style="color:#e5e7eb;font-size:16px;"></i>
                        <?php endif; ?>
                    </td>
                    <?php endfor; ?>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal User -->
<div class="modal-overlay" id="modalUser">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title" id="modalUserTitle">Tambah Pengguna</div>
            <button class="modal-close" data-close-modal="modalUser"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="ajax-form">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="userId">
            <div class="modal-body">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap <span class="required">*</span></label>
                        <input type="text" name="full_name" id="uNama" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Username <span class="required">*</span></label>
                        <input type="text" name="username" id="uUsername" class="form-control" required>
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="uEmail" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">No. HP</label>
                        <input type="text" name="phone" id="uPhone" class="form-control">
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Role <span class="required">*</span></label>
                        <select name="role" id="uRole" class="form-select" required>
                            <?php foreach ($roles as $key => $info): ?>
                            <option value="<?= $key ?>"><?= $info['label'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="is_active" id="uActive" class="form-select">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Password <span class="required" id="passRequired">*</span></label>
                        <div style="position:relative;">
                            <input type="password" name="password" id="uPass" class="form-control" style="padding-right:42px;">
                            <button type="button" onclick="togglePassField('uPass','uPassIcon')"
                                    style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;">
                                <i class="fas fa-eye" id="uPassIcon"></i>
                            </button>
                        </div>
                        <div id="passHint" style="font-size:11px;color:var(--text-muted);margin-top:4px;display:none;">Kosongkan jika tidak ingin mengubah password</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Konfirmasi Password</label>
                        <input type="password" name="password_confirm" id="uPassConfirm" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="modalUser">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function editUser(d) {
    document.getElementById('modalUserTitle').textContent = 'Edit Pengguna';
    document.getElementById('userId').value = d.id;
    document.getElementById('uNama').value = d.full_name;
    document.getElementById('uUsername').value = d.username;
    document.getElementById('uEmail').value = d.email || '';
    document.getElementById('uPhone').value = d.phone || '';
    document.getElementById('uRole').value = d.role;
    document.getElementById('uActive').value = d.is_active;
    document.getElementById('passRequired').style.display = 'none';
    document.getElementById('passHint').style.display = 'block';
    document.getElementById('uPass').removeAttribute('required');
    openModal('modalUser');
}

document.querySelector('[data-modal="modalUser"]').addEventListener('click', function() {
    document.getElementById('modalUserTitle').textContent = 'Tambah Pengguna';
    document.getElementById('userId').value = '';
    document.querySelector('#modalUser form').reset();
    document.getElementById('passRequired').style.display = '';
    document.getElementById('passHint').style.display = 'none';
    document.getElementById('uPass').setAttribute('required', '');
});

function togglePassField(inputId, iconId) {
    const inp = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    inp.type = inp.type === 'password' ? 'text' : 'password';
    icon.className = inp.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
