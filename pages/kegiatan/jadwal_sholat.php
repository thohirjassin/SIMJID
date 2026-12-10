<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../../includes/jadwal_api.php';

$pageTitle = 'Jadwal Sholat';

$db = getDB();

if (isAjax() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        try {
            $tanggal = $_POST['tanggal'];
            $waktu   = array_map(fn($v) => $v !== '' ? $v : null, ['subuh'=>$_POST['subuh']??'','dzuhur'=>$_POST['dzuhur']??'','ashar'=>$_POST['ashar']??'','maghrib'=>$_POST['maghrib']??'','isya'=>$_POST['isya']??'']);
            $imams   = ['imam_subuh'=>$_POST['imam_subuh']??null,'imam_dzuhur'=>$_POST['imam_dzuhur']??null,'imam_ashar'=>$_POST['imam_ashar']??null,'imam_maghrib'=>$_POST['imam_maghrib']??null,'imam_isya'=>$_POST['imam_isya']??null,'khatib_jumat'=>$_POST['khatib_jumat']??null];
            
            $existing = $db->prepare("SELECT id FROM jadwal_sholat WHERE tanggal=?");
            $existing->execute([$tanggal]);
            if ($existing->fetch()) {
                $sql = "UPDATE jadwal_sholat SET subuh=?,dzuhur=?,ashar=?,maghrib=?,isya=?,imam_subuh=?,imam_dzuhur=?,imam_ashar=?,imam_maghrib=?,imam_isya=?,khatib_jumat=? WHERE tanggal=?";
                $db->prepare($sql)->execute([...$waktu, ...array_map(fn($v) => $v ?: null, $imams), $tanggal]);
            } else {
                $sql = "INSERT INTO jadwal_sholat (tanggal,subuh,dzuhur,ashar,maghrib,isya,imam_subuh,imam_dzuhur,imam_ashar,imam_maghrib,imam_isya,khatib_jumat) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)";
                $db->prepare($sql)->execute([$tanggal, ...$waktu, ...array_map(fn($v) => $v ?: null, $imams)]);
            }
            jsonResponse(['success'=>true,'message'=>'Jadwal disimpan','reload'=>true]);
        } catch(Exception $e) { jsonResponse(['success'=>false,'message'=>$e->getMessage()]); }
    }

    // Ambil jadwal bulanan dari API (beberapa sumber) lalu simpan ke database
    if ($action === 'sync') {
        try {
            $lat   = (float)str_replace(',', '.', $_POST['latitude']  ?? '');
            $lng   = (float)str_replace(',', '.', $_POST['longitude'] ?? '');
            $bln   = (int)($_POST['bulan'] ?? 0);
            $thn   = (int)($_POST['tahun'] ?? 0);
            $sumber   = $_POST['sumber'] ?? 'auto';
            $kota     = trim($_POST['kota'] ?? '');
            $provinsi = trim($_POST['provinsi'] ?? '');
            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                jsonResponse(['success'=>false,'message'=>'Koordinat tidak valid.']);
            }
            if ($bln < 1 || $bln > 12 || $thn < 2000 || $thn > 2100) {
                jsonResponse(['success'=>false,'message'=>'Bulan atau tahun tidak valid.']);
            }

            [$data, $dipakai] = ambilJadwalSholat($sumber, [
                'lat' => $lat, 'lng' => $lng, 'tahun' => $thn, 'bulan' => $bln,
                'tz'  => getSetting('app_timezone', 'Asia/Makassar'),
                'kota' => $kota, 'provinsi' => $provinsi,
                'skipSsl' => !empty($_POST['skip_ssl']),
            ]);

            $db->beginTransaction();
            // Simpan lokasi masjid agar tidak perlu diisi ulang
            $setStmt = $db->prepare("INSERT INTO settings (setting_key, setting_value, setting_group) VALUES (?,?, 'masjid')
                                     ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
            $setStmt->execute(['masjid_latitude',  (string)$lat]);
            $setStmt->execute(['masjid_longitude', (string)$lng]);

            // Perbarui hanya waktu sholat; imam dan khatib yang sudah ditugaskan tidak diubah
            $cek = $db->prepare("SELECT id FROM jadwal_sholat WHERE tanggal=?");
            $upd = $db->prepare("UPDATE jadwal_sholat SET subuh=?,dzuhur=?,ashar=?,maghrib=?,isya=? WHERE id=?");
            $ins = $db->prepare("INSERT INTO jadwal_sholat (tanggal,subuh,dzuhur,ashar,maghrib,isya) VALUES (?,?,?,?,?,?)");
            $baru = 0; $diperbarui = 0;
            foreach ($data as $tgl => $w) {
                $cek->execute([$tgl]);
                if ($row = $cek->fetch()) {
                    $upd->execute([$w['subuh'],$w['dzuhur'],$w['ashar'],$w['maghrib'],$w['isya'],$row['id']]);
                    $diperbarui++;
                } else {
                    $ins->execute([$tgl,$w['subuh'],$w['dzuhur'],$w['ashar'],$w['maghrib'],$w['isya']]);
                    $baru++;
                }
            }
            $db->commit();
            $namaSumber = jadwalDaftarSumber()[$dipakai] ?? $dipakai;
            jsonResponse(['success'=>true,'message'=>"Berhasil dari $namaSumber: $baru hari baru, $diperbarui hari diperbarui",'reload'=>true]);
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            jsonResponse(['success'=>false,'message'=>$e->getMessage()]);
        }
    }
}

$bulan = (int)($_GET['bulan'] ?? date('m'));
$tahun = (int)($_GET['tahun'] ?? date('Y'));

$jadwalList = $db->prepare("
    SELECT js.*,
           j1.nama_lengkap as nama_imam_subuh, j2.nama_lengkap as nama_imam_dzuhur,
           j3.nama_lengkap as nama_imam_ashar,  j4.nama_lengkap as nama_imam_maghrib,
           j5.nama_lengkap as nama_imam_isya,   j6.nama_lengkap as nama_khatib
    FROM jadwal_sholat js
    LEFT JOIN jamaah j1 ON js.imam_subuh=j1.id LEFT JOIN jamaah j2 ON js.imam_dzuhur=j2.id
    LEFT JOIN jamaah j3 ON js.imam_ashar=j3.id LEFT JOIN jamaah j4 ON js.imam_maghrib=j4.id
    LEFT JOIN jamaah j5 ON js.imam_isya=j5.id  LEFT JOIN jamaah j6 ON js.khatib_jumat=j6.id
    WHERE MONTH(js.tanggal)=? AND YEAR(js.tanggal)=?
    ORDER BY js.tanggal
");
$jadwalList->execute([$bulan, $tahun]);
$jadwal = $jadwalList->fetchAll();

// Imam list (takmir/mubaligh)
$imamList = $db->query("SELECT id, nama_lengkap FROM jamaah WHERE (is_takmir=1 OR is_mubaligh=1) AND is_active=1 ORDER BY nama_lengkap")->fetchAll();

// Today's jadwal
$today = $db->prepare("SELECT * FROM jadwal_sholat WHERE tanggal=CURDATE()");
$today->execute();
$todayJadwal = $today->fetch();
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="page-title">Jadwal Sholat Berjamaah</div>
        <div class="page-subtitle">Waktu sholat dan penugasan imam / khatib</div>
    </div>
    <div class="page-header-right">
        <button class="btn btn-outline" data-modal="modalSync"><i class="fas fa-cloud-download-alt"></i> Ambil dari Kemenag (API)</button>
        <button class="btn btn-primary" data-modal="modalJadwal"><i class="fas fa-plus"></i> Input Jadwal</button>
    </div>
</div>

<!-- Today's Schedule -->
<?php if ($todayJadwal): ?>
<div class="card mb-24" style="background:linear-gradient(135deg,var(--primary),var(--primary-dark));color:#fff;border:none;">
    <div class="card-body">
        <div style="font-size:13px;opacity:0.8;margin-bottom:12px;font-family:'Amiri',serif;font-size:18px;">
            <i class="fas fa-moon"></i> Jadwal Hari Ini — <?= date('d F Y') ?>
        </div>
        <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:16px;text-align:center;">
            <?php
            $sholatNames = ['subuh'=>'Subuh','dzuhur'=>'Dzuhur','ashar'=>'Ashar','maghrib'=>'Maghrib','isya'=>'Isya'];
            foreach ($sholatNames as $key => $name):
                $time = $todayJadwal[$key];
            ?>
            <div style="background:rgba(255,255,255,0.1);border-radius:10px;padding:12px;">
                <div style="font-size:11px;opacity:0.7;text-transform:uppercase;letter-spacing:1px;"><?= $name ?></div>
                <div style="font-size:22px;font-weight:700;color:var(--secondary-light);margin-top:4px;">
                    <?= $time ? date('H:i', strtotime($time)) : '--:--' ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Filter -->
<div class="card mb-24">
    <div class="card-body" style="padding:14px 20px;">
        <form method="GET" style="display:flex;gap:12px;align-items:flex-end;">
            <div>
                <label class="form-label" style="font-size:11px;">Bulan</label>
                <select name="bulan" class="form-select" style="width:140px;">
                    <?php for($m=1;$m<=12;$m++): ?>
                    <option value="<?= $m ?>" <?= $bulan==$m?'selected':''; ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <label class="form-label" style="font-size:11px;">Tahun</label>
                <select name="tahun" class="form-select" style="width:100px;">
                    <?php for($y=date('Y');$y>=date('Y')-1;$y--): ?>
                    <option value="<?= $y ?>" <?= $tahun==$y?'selected':''; ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Tampilkan</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-calendar"></i> Jadwal <?= date('F', mktime(0,0,0,$bulan,1)) ?> <?= $tahun ?></div>
        <div style="font-size:12px;color:var(--text-muted);"><?= count($jadwal) ?> hari terjadwal</div>
    </div>
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table class="table-main">
                <thead>
                    <tr>
                        <th>Tanggal</th><th>Hari</th>
                        <th class="text-center">Subuh</th><th class="text-center">Dzuhur</th>
                        <th class="text-center">Ashar</th><th class="text-center">Maghrib</th><th class="text-center">Isya</th>
                        <th>Imam Jumat / Khatib</th><th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($jadwal)): ?>
                <tr><td colspan="9" class="text-center text-muted" style="padding:40px;">Belum ada jadwal bulan ini</td></tr>
                <?php else: ?>
                <?php foreach ($jadwal as $j):
                    $isToday = $j['tanggal'] === date('Y-m-d');
                    $isJumat = date('N', strtotime($j['tanggal'])) == 5;
                ?>
                <tr style="<?= $isToday ? 'background:#f0fdf4;font-weight:600;' : '' ?>">
                    <td>
                        <?= date('d', strtotime($j['tanggal'])) ?>
                        <?php if ($isToday): ?><span class="badge badge-success" style="font-size:9px;margin-left:4px;">Hari Ini</span><?php endif; ?>
                    </td>
                    <td style="<?= $isJumat?'color:var(--secondary);font-weight:700;':'' ?>">
                        <?= date('l', strtotime($j['tanggal'])) === 'Friday' ? 'Jumat' : date('D', strtotime($j['tanggal'])) ?>
                    </td>
                    <?php foreach (['subuh','dzuhur','ashar','maghrib','isya'] as $w): ?>
                    <td class="text-center" style="font-family:monospace;font-size:13px;">
                        <?= $j[$w] ? date('H:i', strtotime($j[$w])) : '<span class="text-muted">-</span>' ?>
                    </td>
                    <?php endforeach; ?>
                    <td style="font-size:12px;">
                        <?= $j['nama_khatib'] ? htmlspecialchars($j['nama_khatib']) : '<span class="text-muted">-</span>' ?>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-outline btn-icon" onclick="editJadwal(<?= htmlspecialchars(json_encode($j)) ?>)">
                            <i class="fas fa-edit"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Sinkronisasi API -->
<div class="modal-overlay" id="modalSync">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title">Ambil Jadwal dari API</div>
            <button class="modal-close" data-close-modal="modalSync"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="ajax-form">
            <input type="hidden" name="action" value="sync">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Sumber data</label>
                    <select name="sumber" class="form-select">
                        <option value="auto">Otomatis (coba semua sumber secara berurutan)</option>
                        <?php foreach (jadwalDaftarSumber() as $k => $v): ?>
                        <option value="<?= $k ?>"><?= htmlspecialchars($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Bulan</label>
                        <select name="bulan" class="form-select">
                            <?php for($m=1;$m<=12;$m++): ?>
                            <option value="<?= $m ?>" <?= $bulan==$m?'selected':''; ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tahun</label>
                        <select name="tahun" class="form-select">
                            <?php for($y=date('Y')+1;$y>=date('Y')-1;$y--): ?>
                            <option value="<?= $y ?>" <?= $tahun==$y?'selected':''; ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kota / Kabupaten</label>
                        <input type="text" name="kota" class="form-control" value="<?= htmlspecialchars(getSetting('masjid_kota', 'Manado')) ?>" placeholder="Contoh: Kota Manado">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Provinsi</label>
                        <input type="text" name="provinsi" class="form-control" value="<?= htmlspecialchars(getSetting('masjid_provinsi', 'Sulawesi Utara')) ?>" placeholder="Contoh: Sulawesi Utara">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Latitude</label>
                        <input type="text" name="latitude" class="form-control" value="<?= htmlspecialchars(getSetting('masjid_latitude', '1.4748')) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Longitude</label>
                        <input type="text" name="longitude" class="form-control" value="<?= htmlspecialchars(getSetting('masjid_longitude', '124.8421')) ?>">
                    </div>
                </div>
                <div style="font-size:12px;color:var(--text-muted);margin-bottom:12px;">
                    Aladhan memakai koordinat (bawaan: pusat Kota Manado; salin koordinat masjid dari Google Maps).
                    MyQuran dan eQuran.id memakai nama kota dan provinsi. Zona waktu mengikuti Pengaturan Sistem
                    (<?= htmlspecialchars(getSetting('app_timezone', 'Asia/Makassar')) ?>). Imam dan khatib yang sudah ditugaskan tidak berubah.
                </div>
                <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                    <input type="checkbox" name="skip_ssl" value="1">
                    Lewati verifikasi SSL (hanya jika muncul error sertifikat di XAMPP; data jadwal bersifat publik)
                </label>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="modalSync">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-cloud-download-alt"></i> Ambil Jadwal</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Jadwal -->
<div class="modal-overlay" id="modalJadwal">
    <div class="modal-box modal-lg">
        <div class="modal-header">
            <div class="modal-title">Input Jadwal Sholat</div>
            <button class="modal-close" data-close-modal="modalJadwal"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="ajax-form">
            <input type="hidden" name="action" value="save">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Tanggal <span class="required">*</span></label>
                    <input type="date" name="tanggal" id="jsTanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div style="margin-bottom:16px;">
                    <label class="form-label">Waktu Sholat</label>
                    <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin-top:8px;">
                        <?php foreach (['subuh'=>'Subuh','dzuhur'=>'Dzuhur','ashar'=>'Ashar','maghrib'=>'Maghrib','isya'=>'Isya'] as $k=>$v): ?>
                        <div>
                            <div style="font-size:11px;font-weight:600;margin-bottom:4px;color:var(--primary);"><?= $v ?></div>
                            <input type="time" name="<?= $k ?>" id="js<?= ucfirst($k) ?>" class="form-control">
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div style="margin-bottom:16px;">
                    <label class="form-label">Penugasan Imam</label>
                    <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:12px;margin-top:8px;">
                        <?php
                        $imamFields = ['imam_subuh'=>'Imam Subuh','imam_dzuhur'=>'Imam Dzuhur','imam_maghrib'=>'Imam Maghrib','imam_isya'=>'Imam Isya'];
                        foreach ($imamFields as $k=>$v):
                        ?>
                        <div>
                            <div style="font-size:11px;font-weight:600;margin-bottom:4px;"><?= $v ?></div>
                            <select name="<?= $k ?>" id="js<?= ucfirst(str_replace('imam_','',$k)) ?>Imam" class="form-select">
                                <option value="">-- Pilih --</option>
                                <?php foreach ($imamList as $im): ?>
                                <option value="<?= $im['id'] ?>"><?= htmlspecialchars($im['nama_lengkap']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Khatib Jumat (jika hari Jumat)</label>
                    <select name="khatib_jumat" class="form-select">
                        <option value="">-- Pilih Khatib --</option>
                        <?php foreach ($imamList as $im): ?>
                        <option value="<?= $im['id'] ?>"><?= htmlspecialchars($im['nama_lengkap']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="modalJadwal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function editJadwal(d) {
    document.getElementById('jsTanggal').value = d.tanggal;
    document.getElementById('jsSubuh').value    = d.subuh || '';
    document.getElementById('jsDzuhur').value   = d.dzuhur || '';
    document.getElementById('jsAshar').value    = d.ashar || '';
    document.getElementById('jsMaghrib').value  = d.maghrib || '';
    document.getElementById('jsIsya').value     = d.isya || '';
    openModal('modalJadwal');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
