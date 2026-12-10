<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$pageTitle = 'KPI & Indikator Kinerja';

$db = getDB();

// AJAX handlers
if (isAjax() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_kpi') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $data = [
                'nama_kpi'    => sanitize($_POST['nama_kpi']),
                'deskripsi'   => sanitize($_POST['deskripsi'] ?? ''),
                'kategori'    => $_POST['kategori'],
                'satuan'      => sanitize($_POST['satuan'] ?? ''),
                'target_nilai'=> (float)$_POST['target_nilai'],
                'bobot'       => (float)$_POST['bobot'],
                'periode'     => $_POST['periode'],
                'is_active'   => 1,
            ];
            if ($id) {
                $set = implode(',', array_map(fn($k) => "$k=?", array_keys($data)));
                $db->prepare("UPDATE kpi_indikator SET $set WHERE id=?")->execute([...array_values($data), $id]);
                jsonResponse(['success'=>true,'message'=>'KPI diperbarui','reload'=>true]);
            } else {
                $cols = implode(',', array_keys($data));
                $vals = implode(',', array_fill(0, count($data), '?'));
                $db->prepare("INSERT INTO kpi_indikator ($cols) VALUES ($vals)")->execute(array_values($data));
                jsonResponse(['success'=>true,'message'=>'KPI ditambahkan','reload'=>true]);
            }
        } catch (Exception $e) { jsonResponse(['success'=>false,'message'=>$e->getMessage()]); }
    }
    
    if ($action === 'save_penilaian') {
        try {
            $data = [
                'kpi_id'          => (int)$_POST['kpi_id'],
                'periode_bulan'   => (int)$_POST['periode_bulan'],
                'periode_tahun'   => (int)$_POST['periode_tahun'],
                'nilai_realisasi' => (float)$_POST['nilai_realisasi'],
                'catatan'         => sanitize($_POST['catatan'] ?? ''),
                'dinilai_oleh'    => $_SESSION['user_id'],
            ];
            // Upsert
            $existing = $db->prepare("SELECT id FROM kpi_penilaian WHERE kpi_id=? AND periode_bulan=? AND periode_tahun=?");
            $existing->execute([$data['kpi_id'], $data['periode_bulan'], $data['periode_tahun']]);
            $exist = $existing->fetch();
            if ($exist) {
                $db->prepare("UPDATE kpi_penilaian SET nilai_realisasi=?,catatan=?,dinilai_oleh=? WHERE id=?")
                   ->execute([$data['nilai_realisasi'], $data['catatan'], $data['dinilai_oleh'], $exist['id']]);
            } else {
                $cols = implode(',', array_keys($data));
                $vals = implode(',', array_fill(0, count($data), '?'));
                $db->prepare("INSERT INTO kpi_penilaian ($cols) VALUES ($vals)")->execute(array_values($data));
            }
            jsonResponse(['success'=>true,'message'=>'Penilaian disimpan','reload'=>true]);
        } catch (Exception $e) { jsonResponse(['success'=>false,'message'=>$e->getMessage()]); }
    }
    
    if ($action === 'delete_kpi') {
        $db->prepare("DELETE FROM kpi_penilaian WHERE kpi_id=?")->execute([(int)$_POST['id']]);
        $db->prepare("DELETE FROM kpi_indikator WHERE id=?")->execute([(int)$_POST['id']]);
        jsonResponse(['success'=>true,'message'=>'KPI dihapus','reload'=>true]);
    }
}

$filterBulan = (int)($_GET['bulan'] ?? date('m'));
$filterTahun = (int)($_GET['tahun'] ?? date('Y'));

// KPI dengan nilai penilaian bulan ini
$kpiList = $db->prepare("
    SELECT k.*,
           p.nilai_realisasi, p.catatan as catatan_penilaian, p.id as penilaian_id
    FROM kpi_indikator k
    LEFT JOIN kpi_penilaian p ON p.kpi_id=k.id 
        AND p.periode_bulan=? AND p.periode_tahun=?
    WHERE k.is_active=1
    ORDER BY k.kategori, k.nama_kpi
");
$kpiList->execute([$filterBulan, $filterTahun]);
$kpiData = $kpiList->fetchAll();

// Chart data - 6 bulan terakhir per kategori
$chartHistory = [];
for ($i = 5; $i >= 0; $i--) {
    $m = date('m', strtotime("-$i months"));
    $y = date('Y', strtotime("-$i months"));
    $avg = $db->prepare("
        SELECT AVG(p.nilai_realisasi / k.target_nilai * 100) as avg_persen
        FROM kpi_penilaian p JOIN kpi_indikator k ON p.kpi_id=k.id
        WHERE p.periode_bulan=? AND p.periode_tahun=?
    ");
    $avg->execute([$m, $y]);
    $row = $avg->fetch();
    $chartHistory[] = ['label' => date('M', strtotime("-$i months")), 'value' => round($row['avg_persen'] ?? 0, 1)];
}

// Hitung score keseluruhan
$totalBobot = array_sum(array_column($kpiData, 'bobot'));
$totalScore = 0;
foreach ($kpiData as $k) {
    if ($k['nilai_realisasi'] !== null && $k['target_nilai'] > 0) {
        $persen = min(100, $k['nilai_realisasi'] / $k['target_nilai'] * 100);
        $totalScore += $persen * $k['bobot'];
    }
}
$skorAkhir = $totalBobot > 0 ? round($totalScore / $totalBobot, 1) : 0;

$kategoriKPI = ['Mutu','Kuantitas','Ketepatan Waktu','Efektivitas','Komitmen'];
$periodeList  = ['Bulanan','Triwulan','Semester','Tahunan'];
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-left">
        <div class="page-title">KPI & Indikator Kinerja</div>
        <div class="page-subtitle">Evaluasi kinerja takmir berdasarkan indikator terukur</div>
    </div>
    <div class="page-header-right">
        <?php if (hasRole(['super_admin','admin'])): ?>
        <button class="btn btn-outline" data-modal="modalKPI"><i class="fas fa-plus"></i> Tambah KPI</button>
        <?php endif; ?>
        <button class="btn btn-primary" data-modal="modalPenilaian"><i class="fas fa-clipboard-check"></i> Input Penilaian</button>
    </div>
</div>

<!-- Filter -->
<div class="card mb-24">
    <div class="card-body" style="padding:14px 20px;">
        <form method="GET" style="display:flex;gap:12px;align-items:flex-end;">
            <div>
                <label class="form-label" style="font-size:11px;">Periode</label>
                <div style="display:flex;gap:8px;">
                    <select name="bulan" class="form-select" style="width:130px;">
                        <?php for($m=1;$m<=12;$m++): ?>
                        <option value="<?= $m ?>" <?= $filterBulan==$m?'selected':''; ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
                        <?php endfor; ?>
                    </select>
                    <select name="tahun" class="form-select" style="width:100px;">
                        <?php for($y=date('Y');$y>=date('Y')-3;$y--): ?>
                        <option value="<?= $y ?>" <?= $filterTahun==$y?'selected':''; ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Tampilkan</button>
        </form>
    </div>
</div>

<!-- Skor Keseluruhan -->
<div class="grid grid-2 mb-24" style="grid-template-columns:300px 1fr;">
    <!-- Gauge Score -->
    <div class="card" style="background:linear-gradient(135deg,var(--primary),var(--primary-dark));color:#fff;">
        <div class="card-body" style="text-align:center;padding:32px 24px;">
            <div style="font-size:13px;opacity:0.8;margin-bottom:12px;">Skor Kinerja Keseluruhan</div>
            <div style="font-size:64px;font-weight:700;color:var(--secondary-light);line-height:1;"><?= $skorAkhir ?></div>
            <div style="font-size:16px;opacity:0.8;">/ 100</div>
            <?php
            $grade = $skorAkhir >= 90 ? 'Sangat Baik' : ($skorAkhir >= 75 ? 'Baik' : ($skorAkhir >= 60 ? 'Cukup' : 'Perlu Perbaikan'));
            $gradeColor = $skorAkhir >= 90 ? '#10b981' : ($skorAkhir >= 75 ? '#f59e0b' : ($skorAkhir >= 60 ? '#3b82f6' : '#ef4444'));
            ?>
            <div style="margin-top:16px;background:rgba(255,255,255,0.1);border-radius:8px;padding:8px 16px;">
                <span style="color:<?= $gradeColor ?>;font-weight:700;font-size:15px;"><?= $grade ?></span>
            </div>
            <div style="margin-top:12px;font-size:11px;opacity:0.6;">
                <?= date('F', mktime(0,0,0,$filterBulan,1)) ?> <?= $filterTahun ?>
            </div>
        </div>
    </div>
    <!-- Chart Trend -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-chart-line"></i> Tren Kinerja 6 Bulan</div>
        </div>
        <div class="card-body">
            <div class="chart-container" style="height:200px;">
                <canvas id="chartKPI"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- KPI per Kategori -->
<?php
$grouped = [];
foreach ($kpiData as $k) {
    $grouped[$k['kategori']][] = $k;
}
$katColors = [
    'Mutu' => '#8b5cf6',
    'Kuantitas' => '#3b82f6',
    'Ketepatan Waktu' => '#10b981',
    'Efektivitas' => '#d4a017',
    'Komitmen' => '#ef4444',
];
?>
<?php foreach ($grouped as $kat => $items): ?>
<div class="card mb-16">
    <div class="card-header">
        <div class="card-title">
            <span style="width:10px;height:10px;border-radius:50%;background:<?= $katColors[$kat] ?? '#6b7280' ?>;display:inline-block;"></span>
            <?= $kat ?>
        </div>
        <div style="font-size:12px;color:var(--text-muted);"><?= count($items) ?> indikator</div>
    </div>
    <div class="card-body" style="padding:0;">
        <table class="table-main">
            <thead>
                <tr>
                    <th style="width:35%;">Indikator</th>
                    <th>Target</th>
                    <th>Realisasi</th>
                    <th style="width:25%;">Progress</th>
                    <th>Bobot</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $k):
                $persen = 0;
                if ($k['nilai_realisasi'] !== null && $k['target_nilai'] > 0) {
                    $persen = min(100, round($k['nilai_realisasi'] / $k['target_nilai'] * 100, 1));
                }
                $barColor = $persen >= 90 ? '#10b981' : ($persen >= 70 ? '#f59e0b' : '#ef4444');
            ?>
            <tr>
                <td>
                    <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($k['nama_kpi']) ?></div>
                    <?php if ($k['deskripsi']): ?>
                    <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars(substr($k['deskripsi'],0,60)) ?></div>
                    <?php endif; ?>
                    <span class="badge badge-gray" style="font-size:10px;margin-top:4px;"><?= $k['periode'] ?></span>
                </td>
                <td style="font-weight:600;"><?= number_format($k['target_nilai'],1) ?> <?= htmlspecialchars($k['satuan']) ?></td>
                <td>
                    <?php if ($k['nilai_realisasi'] !== null): ?>
                    <span style="font-weight:700;color:<?= $barColor ?>;">
                        <?= number_format($k['nilai_realisasi'],1) ?> <?= htmlspecialchars($k['satuan']) ?>
                    </span>
                    <?php else: ?>
                    <span class="text-muted" style="font-size:12px;">Belum dinilai</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div class="kpi-bar-wrap" style="flex:1;">
                            <div class="kpi-bar" style="width:<?= $persen ?>%;background:<?= $barColor ?>;"></div>
                        </div>
                        <span style="font-size:12px;font-weight:700;color:<?= $barColor ?>;min-width:38px;"><?= $persen ?>%</span>
                    </div>
                </td>
                <td style="font-weight:600;"><?= $k['bobot'] ?>x</td>
                <td>
                    <div style="display:flex;gap:4px;">
                        <button class="btn btn-sm btn-primary btn-icon" 
                                onclick="inputPenilaian(<?= $k['id'] ?>, '<?= htmlspecialchars($k['nama_kpi']) ?>', <?= $k['target_nilai'] ?>, '<?= $k['satuan'] ?>')"
                                title="Input Penilaian">
                            <i class="fas fa-edit"></i>
                        </button>
                        <?php if (hasRole(['super_admin','admin'])): ?>
                        <button class="btn btn-sm btn-outline btn-icon" onclick="editKPI(<?= htmlspecialchars(json_encode($k)) ?>)" title="Edit KPI">
                            <i class="fas fa-cog"></i>
                        </button>
                        <form method="POST" class="ajax-form" style="display:inline;">
                            <input type="hidden" name="action" value="delete_kpi">
                            <input type="hidden" name="id" value="<?= $k['id'] ?>">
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
<?php endforeach; ?>

<?php if (empty($kpiData)): ?>
<div class="card">
    <div class="card-body text-center" style="padding:60px;">
        <i class="fas fa-chart-line" style="font-size:50px;color:var(--border);"></i>
        <p style="margin-top:16px;color:var(--text-muted);">Belum ada KPI yang dikonfigurasi</p>
        <button class="btn btn-primary mt-16" data-modal="modalKPI"><i class="fas fa-plus"></i> Tambah KPI Pertama</button>
    </div>
</div>
<?php endif; ?>

<!-- Modal KPI -->
<div class="modal-overlay" id="modalKPI">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title" id="modalKPITitle">Tambah Indikator KPI</div>
            <button class="modal-close" data-close-modal="modalKPI"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="ajax-form">
            <input type="hidden" name="action" value="save_kpi">
            <input type="hidden" name="id" id="kpiId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nama KPI <span class="required">*</span></label>
                    <input type="text" name="nama_kpi" id="kpiNama" class="form-control" required>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Kategori <span class="required">*</span></label>
                        <select name="kategori" id="kpiKat" class="form-select" required>
                            <?php foreach ($kategoriKPI as $k): ?>
                            <option value="<?= $k ?>"><?= $k ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Periode</label>
                        <select name="periode" id="kpiPeriode" class="form-select">
                            <?php foreach ($periodeList as $p): ?>
                            <option value="<?= $p ?>"><?= $p ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row cols-3">
                    <div class="form-group">
                        <label class="form-label">Target Nilai</label>
                        <input type="number" name="target_nilai" id="kpiTarget" class="form-control" step="0.01" min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Satuan</label>
                        <input type="text" name="satuan" id="kpiSatuan" class="form-control" placeholder="orang, %, kali...">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Bobot</label>
                        <input type="number" name="bobot" id="kpiBobot" class="form-control" step="0.1" min="0.1" value="1.0">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" id="kpiDesk" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="modalKPI">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Penilaian -->
<div class="modal-overlay" id="modalPenilaian">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title">Input Nilai Realisasi</div>
            <button class="modal-close" data-close-modal="modalPenilaian"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" class="ajax-form">
            <input type="hidden" name="action" value="save_penilaian">
            <input type="hidden" name="kpi_id" id="penilaianKpiId">
            <div class="modal-body">
                <div id="penilaianInfo" style="background:var(--bg);padding:12px;border-radius:8px;margin-bottom:16px;">
                    <div id="penilaianNama" style="font-weight:600;"></div>
                    <div id="penilaianTarget" style="font-size:12px;color:var(--text-muted);"></div>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Bulan</label>
                        <select name="periode_bulan" class="form-select">
                            <?php for($m=1;$m<=12;$m++): ?>
                            <option value="<?= $m ?>" <?= $filterBulan==$m?'selected':''; ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tahun</label>
                        <select name="periode_tahun" class="form-select">
                            <?php for($y=date('Y');$y>=date('Y')-2;$y--): ?>
                            <option value="<?= $y ?>" <?= $filterTahun==$y?'selected':''; ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Nilai Realisasi <span class="required">*</span></label>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <input type="number" name="nilai_realisasi" id="penilaianNilai" class="form-control" step="0.01" min="0" required>
                        <span id="penilaianSatuan" style="color:var(--text-muted);white-space:nowrap;font-size:13px;"></span>
                    </div>
                </div>
                <div id="penilaianPreview" style="margin-top:8px;display:none;">
                    <div class="kpi-bar-wrap">
                        <div class="kpi-bar" id="penilaianBar" style="width:0%;"></div>
                    </div>
                    <div id="penilaianPersen" style="font-size:12px;color:var(--text-muted);margin-top:4px;"></div>
                </div>
                <div class="form-group mt-16">
                    <label class="form-label">Catatan</label>
                    <textarea name="catatan" class="form-control" rows="2" placeholder="Catatan penilaian..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="modalPenilaian">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Penilaian</button>
            </div>
        </form>
    </div>
</div>

<script>
// Chart Trend
const kpiLabels = <?= json_encode(array_column($chartHistory, 'label')) ?>;
const kpiValues = <?= json_encode(array_column($chartHistory, 'value')) ?>;
new Chart(document.getElementById('chartKPI'), {
    type: 'line',
    data: {
        labels: kpiLabels,
        datasets: [{
            label: 'Rata-rata Pencapaian (%)',
            data: kpiValues,
            borderColor: '#1a6b3c',
            backgroundColor: 'rgba(26,107,60,0.1)',
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#1a6b3c',
            pointRadius: 5,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { min: 0, max: 100, ticks: { callback: v => v + '%' } }
        }
    }
});

let currentTarget = 100;
let currentSatuan = '';

function inputPenilaian(kpiId, nama, target, satuan) {
    document.getElementById('penilaianKpiId').value = kpiId;
    document.getElementById('penilaianNama').textContent = nama;
    document.getElementById('penilaianTarget').textContent = 'Target: ' + target + ' ' + satuan;
    document.getElementById('penilaianSatuan').textContent = satuan;
    currentTarget = target;
    currentSatuan = satuan;
    openModal('modalPenilaian');
}

document.getElementById('penilaianNilai').addEventListener('input', function() {
    const val = parseFloat(this.value) || 0;
    if (currentTarget > 0) {
        const persen = Math.min(100, Math.round(val / currentTarget * 100 * 10) / 10);
        const barColor = persen >= 90 ? '#10b981' : (persen >= 70 ? '#f59e0b' : '#ef4444');
        document.getElementById('penilaianPreview').style.display = 'block';
        document.getElementById('penilaianBar').style.width = persen + '%';
        document.getElementById('penilaianBar').style.background = barColor;
        document.getElementById('penilaianPersen').textContent = persen + '% dari target';
    }
});

function editKPI(d) {
    document.getElementById('modalKPITitle').textContent = 'Edit KPI';
    document.getElementById('kpiId').value = d.id;
    document.getElementById('kpiNama').value = d.nama_kpi;
    document.getElementById('kpiKat').value = d.kategori;
    document.getElementById('kpiPeriode').value = d.periode;
    document.getElementById('kpiTarget').value = d.target_nilai;
    document.getElementById('kpiSatuan').value = d.satuan;
    document.getElementById('kpiBobot').value = d.bobot;
    document.getElementById('kpiDesk').value = d.deskripsi || '';
    openModal('modalKPI');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
