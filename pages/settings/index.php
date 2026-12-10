<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$pageTitle = 'Pengaturan Sistem';

requireRole(['super_admin', 'admin']);
$db = getDB();

// Save settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isAjax()) {
    $group = $_POST['group'] ?? '';
    foreach ($_POST as $key => $value) {
        if (in_array($key, ['group', 'submit'])) continue;
        $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value, setting_group) VALUES (?,?,?) ON DUPLICATE KEY UPDATE setting_value=?");
        $stmt->execute([$key, $value, $group, $value]);
    }
    setFlash('success', 'Pengaturan berhasil disimpan');
    redirect(APP_URL . '/pages/settings/index.php?tab=' . $group);
}

// Load all settings
$settingsRaw = $db->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
$settings = [];
foreach ($settingsRaw as $s) $settings[$s['setting_key']] = $s['setting_value'];

$s = fn($k, $d='') => htmlspecialchars($settings[$k] ?? $d);
$activeTab = $_GET['tab'] ?? 'masjid';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="page-title">Pengaturan Sistem</div>
        <div class="page-subtitle">Konfigurasi masjid, tampilan, dan sistem</div>
    </div>
</div>

<div class="tabs-wrapper">
    <div class="tabs">
        <button class="tab-btn <?= $activeTab==='masjid'?'active':'' ?>" data-tab="tab-masjid" onclick="switchTab('masjid')">
            <i class="fas fa-mosque"></i> Info Masjid
        </button>
        <button class="tab-btn <?= $activeTab==='tampilan'?'active':'' ?>" data-tab="tab-tampilan" onclick="switchTab('tampilan')">
            <i class="fas fa-palette"></i> Tampilan
        </button>
        <button class="tab-btn <?= $activeTab==='system'?'active':'' ?>" data-tab="tab-system" onclick="switchTab('system')">
            <i class="fas fa-cog"></i> Sistem
        </button>
    </div>

    <!-- Tab Info Masjid -->
    <div class="tab-content <?= $activeTab==='masjid'?'active':'' ?>" id="tab-masjid">
        <form method="POST">
            <input type="hidden" name="group" value="masjid">
            <div class="card">
                <div class="card-header">
                    <div class="card-title"><i class="fas fa-mosque"></i> Informasi Masjid</div>
                </div>
                <div class="card-body">
                    <div class="form-row cols-2">
                        <div class="form-group">
                            <label class="form-label">Nama Masjid</label>
                            <input type="text" name="masjid_nama" class="form-control" value="<?= $s('masjid_nama') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Telepon</label>
                            <input type="text" name="masjid_telepon" class="form-control" value="<?= $s('masjid_telepon') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Alamat Lengkap</label>
                        <textarea name="masjid_alamat" class="form-control" rows="2"><?= $s('masjid_alamat') ?></textarea>
                    </div>
                    <div class="form-row cols-3">
                        <div class="form-group">
                            <label class="form-label">Kota/Kabupaten</label>
                            <input type="text" name="masjid_kota" class="form-control" value="<?= $s('masjid_kota') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Provinsi</label>
                            <input type="text" name="masjid_provinsi" class="form-control" value="<?= $s('masjid_provinsi') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="masjid_email" class="form-control" value="<?= $s('masjid_email') ?>">
                        </div>
                    </div>
                    <div class="form-row cols-3">
                        <div class="form-group">
                            <label class="form-label">Tahun Berdiri</label>
                            <input type="text" name="masjid_tahun_berdiri" class="form-control" value="<?= $s('masjid_tahun_berdiri') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Luas (m²)</label>
                            <input type="number" name="masjid_luas" class="form-control" value="<?= $s('masjid_luas') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Kapasitas (orang)</label>
                            <input type="number" name="masjid_kapasitas" class="form-control" value="<?= $s('masjid_kapasitas') ?>">
                        </div>
                    </div>
                </div>
                <div class="card-body" style="border-top:1px solid var(--border);padding-top:16px;text-align:right;">
                    <button type="submit" name="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Pengaturan</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Tab Tampilan -->
    <div class="tab-content <?= $activeTab==='tampilan'?'active':'' ?>" id="tab-tampilan">
        <form method="POST">
            <input type="hidden" name="group" value="tampilan">
            <div class="card">
                <div class="card-header">
                    <div class="card-title"><i class="fas fa-palette"></i> Kustomisasi Tampilan</div>
                </div>
                <div class="card-body">
                    <div class="form-row cols-3">
                        <div class="form-group">
                            <label class="form-label">Warna Primer</label>
                            <div style="display:flex;gap:8px;align-items:center;">
                                <input type="color" name="warna_primer" value="<?= $s('warna_primer','#1a6b3c') ?>"
                                       style="height:42px;width:60px;cursor:pointer;border-radius:8px;border:1.5px solid var(--border);">
                                <input type="text" value="<?= $s('warna_primer','#1a6b3c') ?>" class="form-control" style="font-family:monospace;" readonly>
                            </div>
                            <div style="font-size:11px;color:var(--text-muted);margin-top:4px;">Warna sidebar & tombol utama</div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Warna Aksen / Gold</label>
                            <div style="display:flex;gap:8px;align-items:center;">
                                <input type="color" name="warna_sekunder" value="<?= $s('warna_sekunder','#d4a017') ?>"
                                       style="height:42px;width:60px;cursor:pointer;border-radius:8px;border:1.5px solid var(--border);">
                                <input type="text" value="<?= $s('warna_sekunder','#d4a017') ?>" class="form-control" style="font-family:monospace;" readonly>
                            </div>
                            <div style="font-size:11px;color:var(--text-muted);margin-top:4px;">Warna aksen & highlight</div>
                        </div>
                    </div>
                    <div style="margin-top:8px;padding:16px;background:var(--bg);border-radius:10px;">
                        <div style="font-size:12px;font-weight:600;margin-bottom:10px;color:var(--text-muted);">PREVIEW WARNA</div>
                        <div style="display:flex;gap:12px;">
                            <div id="previewPrimer" style="width:80px;height:40px;border-radius:8px;background:<?= $s('warna_primer','#1a6b3c') ?>;"></div>
                            <div id="previewSecondary" style="width:80px;height:40px;border-radius:8px;background:<?= $s('warna_sekunder','#d4a017') ?>;"></div>
                        </div>
                    </div>
                </div>
                <div class="card-body" style="border-top:1px solid var(--border);padding-top:16px;text-align:right;">
                    <button type="submit" name="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Tampilan</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Tab Sistem -->
    <div class="tab-content <?= $activeTab==='system'?'active':'' ?>" id="tab-system">
        <form method="POST">
            <input type="hidden" name="group" value="system">
            <div class="card">
                <div class="card-header">
                    <div class="card-title"><i class="fas fa-cog"></i> Pengaturan Sistem</div>
                </div>
                <div class="card-body">
                    <div class="form-row cols-2">
                        <div class="form-group">
                            <label class="form-label">Timezone</label>
                            <select name="app_timezone" class="form-select">
                                <?php
                                $timezones = ['Asia/Jakarta'=>'WIB (Asia/Jakarta)','Asia/Makassar'=>'WITA (Asia/Makassar)','Asia/Jayapura'=>'WIT (Asia/Jayapura)'];
                                foreach ($timezones as $tz => $label):
                                ?>
                                <option value="<?= $tz ?>" <?= ($settings['app_timezone']??'Asia/Makassar')===$tz?'selected':''; ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Versi Aplikasi</label>
                            <input type="text" name="app_version" class="form-control" value="<?= $s('app_version','1.0.0') ?>" readonly style="background:var(--bg);">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Teks Footer</label>
                        <input type="text" name="footer_text" class="form-control" value="<?= $s('footer_text') ?>">
                    </div>
                    <div style="background:#fef3c7;border:1px solid #f59e0b;border-radius:8px;padding:14px;margin-top:16px;">
                        <div style="font-weight:600;color:#92400e;"><i class="fas fa-exclamation-triangle"></i> Info Database</div>
                        <div style="font-size:12px;color:#92400e;margin-top:6px;">
                            Database: <strong><?= DB_NAME ?></strong> &nbsp;|&nbsp;
                            Host: <strong><?= DB_HOST ?></strong> &nbsp;|&nbsp;
                            PHP: <strong><?= phpversion() ?></strong>
                        </div>
                    </div>
                </div>
                <div class="card-body" style="border-top:1px solid var(--border);padding-top:16px;text-align:right;">
                    <button type="submit" name="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Pengaturan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function switchTab(tab) {
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(t => t.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    document.querySelector(`[onclick="switchTab('${tab}')"]`).classList.add('active');
}

// Color preview sync
document.querySelectorAll('input[type=color]').forEach(input => {
    input.addEventListener('input', function() {
        this.nextElementSibling.value = this.value;
        if (this.name === 'warna_primer') document.getElementById('previewPrimer').style.background = this.value;
        if (this.name === 'warna_sekunder') document.getElementById('previewSecondary').style.background = this.value;
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
