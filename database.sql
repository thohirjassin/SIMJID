-- ============================================
-- SISTEM INFORMASI MASJID - DATABASE SCHEMA
-- ============================================

CREATE DATABASE IF NOT EXISTS db_masjid CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_masjid;

-- ============================================
-- TABEL PENGATURAN & PENGGUNA
-- ============================================
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_group VARCHAR(50) DEFAULT 'general',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    role ENUM('super_admin','admin','bendahara','sekretaris','viewer') DEFAULT 'viewer',
    avatar VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- TABEL JAMAAH & TAKMIR
-- ============================================
CREATE TABLE IF NOT EXISTS kategori_jamaah (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(50) NOT NULL,
    warna VARCHAR(20) DEFAULT '#6c757d',
    keterangan TEXT
);

CREATE TABLE IF NOT EXISTS jamaah (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nik VARCHAR(20) UNIQUE,
    nama_lengkap VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('L','P') NOT NULL,
    tempat_lahir VARCHAR(50),
    tanggal_lahir DATE,
    alamat TEXT,
    rt VARCHAR(5),
    rw VARCHAR(5),
    kelurahan VARCHAR(50),
    kecamatan VARCHAR(50),
    kota VARCHAR(50),
    provinsi VARCHAR(50),
    kode_pos VARCHAR(10),
    no_hp VARCHAR(20),
    email VARCHAR(100),
    pekerjaan VARCHAR(50),
    pendidikan ENUM('SD','SMP','SMA','D3','S1','S2','S3','Lainnya'),
    status_nikah ENUM('Belum Menikah','Menikah','Duda','Janda'),
    kategori_id INT,
    is_takmir TINYINT(1) DEFAULT 0,
    is_mubaligh TINYINT(1) DEFAULT 0,
    is_donatur TINYINT(1) DEFAULT 0,
    is_relawan TINYINT(1) DEFAULT 0,
    is_dhuafa TINYINT(1) DEFAULT 0,
    foto VARCHAR(255),
    keterangan TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori_jamaah(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS takmir (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jamaah_id INT NOT NULL,
    jabatan VARCHAR(100) NOT NULL,
    periode_mulai DATE,
    periode_selesai DATE,
    sk_nomor VARCHAR(50),
    is_active TINYINT(1) DEFAULT 1,
    keterangan TEXT,
    FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE CASCADE
);

-- ============================================
-- TABEL KEUANGAN
-- ============================================
CREATE TABLE IF NOT EXISTS akun_keuangan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_akun VARCHAR(20) NOT NULL UNIQUE,
    nama_akun VARCHAR(100) NOT NULL,
    jenis ENUM('Aset','Kewajiban','Ekuitas','Pendapatan','Beban') NOT NULL,
    kategori ENUM('Zakat','Infaq','Sedekah','Wakaf','Qurban','Operasional','Program','Lainnya') DEFAULT 'Lainnya',
    parent_id INT NULL,
    saldo_awal DECIMAL(15,2) DEFAULT 0,
    keterangan TEXT,
    is_active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (parent_id) REFERENCES akun_keuangan(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS transaksi_keuangan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nomor_transaksi VARCHAR(30) NOT NULL UNIQUE,
    tanggal DATE NOT NULL,
    jenis ENUM('Pemasukan','Pengeluaran','Transfer') NOT NULL,
    akun_id INT NOT NULL,
    akun_tujuan_id INT NULL,
    jumlah DECIMAL(15,2) NOT NULL,
    keterangan TEXT,
    nama_donatur VARCHAR(100),
    jamaah_id INT NULL,
    bukti_file VARCHAR(255),
    status ENUM('Draft','Terverifikasi','Dibatalkan') DEFAULT 'Draft',
    dibuat_oleh INT,
    diverifikasi_oleh INT NULL,
    diverifikasi_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (akun_id) REFERENCES akun_keuangan(id),
    FOREIGN KEY (akun_tujuan_id) REFERENCES akun_keuangan(id),
    FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE SET NULL,
    FOREIGN KEY (dibuat_oleh) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS anggaran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tahun YEAR NOT NULL,
    bulan TINYINT(2) NULL,
    akun_id INT NOT NULL,
    jumlah_anggaran DECIMAL(15,2) NOT NULL,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (akun_id) REFERENCES akun_keuangan(id)
);

-- ============================================
-- TABEL KEGIATAN
-- ============================================
CREATE TABLE IF NOT EXISTS kategori_kegiatan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    warna VARCHAR(20) DEFAULT '#198754',
    ikon VARCHAR(50) DEFAULT 'calendar',
    keterangan TEXT
);

CREATE TABLE IF NOT EXISTS kegiatan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kegiatan VARCHAR(200) NOT NULL,
    kategori_id INT,
    deskripsi TEXT,
    tanggal_mulai DATETIME NOT NULL,
    tanggal_selesai DATETIME,
    lokasi VARCHAR(200),
    pic_jamaah_id INT NULL,
    estimasi_peserta INT DEFAULT 0,
    realisasi_peserta INT DEFAULT 0,
    estimasi_biaya DECIMAL(15,2) DEFAULT 0,
    realisasi_biaya DECIMAL(15,2) DEFAULT 0,
    status ENUM('Direncanakan','Berjalan','Selesai','Dibatalkan') DEFAULT 'Direncanakan',
    evaluasi TEXT,
    skor_evaluasi TINYINT(1) NULL COMMENT '1-5',
    foto VARCHAR(255),
    is_rutin TINYINT(1) DEFAULT 0,
    jadwal_rutin VARCHAR(50) COMMENT 'Harian/Mingguan/Bulanan',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori_kegiatan(id) ON DELETE SET NULL,
    FOREIGN KEY (pic_jamaah_id) REFERENCES jamaah(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS jadwal_sholat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE NOT NULL,
    subuh TIME,
    dzuhur TIME,
    ashar TIME,
    maghrib TIME,
    isya TIME,
    imam_subuh INT NULL,
    imam_dzuhur INT NULL,
    imam_ashar INT NULL,
    imam_maghrib INT NULL,
    imam_isya INT NULL,
    khatib_jumat INT NULL,
    FOREIGN KEY (imam_subuh) REFERENCES jamaah(id) ON DELETE SET NULL,
    FOREIGN KEY (imam_dzuhur) REFERENCES jamaah(id) ON DELETE SET NULL,
    FOREIGN KEY (imam_ashar) REFERENCES jamaah(id) ON DELETE SET NULL,
    FOREIGN KEY (imam_maghrib) REFERENCES jamaah(id) ON DELETE SET NULL,
    FOREIGN KEY (imam_isya) REFERENCES jamaah(id) ON DELETE SET NULL,
    FOREIGN KEY (khatib_jumat) REFERENCES jamaah(id) ON DELETE SET NULL
);

-- ============================================
-- TABEL ADMINISTRASI
-- ============================================
CREATE TABLE IF NOT EXISTS surat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jenis ENUM('Masuk','Keluar') NOT NULL,
    nomor_surat VARCHAR(100),
    tanggal_surat DATE NOT NULL,
    tanggal_terima DATE,
    pengirim VARCHAR(200),
    penerima VARCHAR(200),
    perihal VARCHAR(500) NOT NULL,
    isi_ringkas TEXT,
    file_surat VARCHAR(255),
    status ENUM('Baru','Diproses','Selesai','Diarsipkan') DEFAULT 'Baru',
    disposisi_kepada VARCHAR(100),
    catatan TEXT,
    dibuat_oleh INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dibuat_oleh) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS buku_tamu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE NOT NULL,
    waktu TIME NOT NULL,
    nama_tamu VARCHAR(100) NOT NULL,
    instansi VARCHAR(100),
    alamat TEXT,
    no_hp VARCHAR(20),
    keperluan TEXT NOT NULL,
    yang_dituju VARCHAR(100),
    waktu_keluar TIME,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS notulen_rapat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul_rapat VARCHAR(200) NOT NULL,
    tanggal_rapat DATETIME NOT NULL,
    tempat VARCHAR(200),
    pemimpin_rapat VARCHAR(100),
    notulis_id INT NULL,
    peserta TEXT,
    jumlah_hadir INT DEFAULT 0,
    agenda TEXT,
    isi_notulen TEXT,
    kesimpulan TEXT,
    tindak_lanjut TEXT,
    file_notulen VARCHAR(255),
    status ENUM('Draft','Final') DEFAULT 'Draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (notulis_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS arsip_dokumen (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_dokumen VARCHAR(200) NOT NULL,
    kategori VARCHAR(50),
    nomor_dokumen VARCHAR(100),
    tanggal_dokumen DATE,
    deskripsi TEXT,
    file_path VARCHAR(255),
    file_type VARCHAR(50),
    file_size INT,
    tags VARCHAR(255),
    is_rahasia TINYINT(1) DEFAULT 0,
    diunggah_oleh INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (diunggah_oleh) REFERENCES users(id)
);

-- ============================================
-- TABEL KPI
-- ============================================
CREATE TABLE IF NOT EXISTS kpi_indikator (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kpi VARCHAR(200) NOT NULL,
    deskripsi TEXT,
    kategori ENUM('Mutu','Kuantitas','Ketepatan Waktu','Efektivitas','Komitmen') NOT NULL,
    satuan VARCHAR(50),
    target_nilai DECIMAL(10,2),
    bobot DECIMAL(5,2) DEFAULT 1,
    periode ENUM('Bulanan','Triwulan','Semester','Tahunan') DEFAULT 'Bulanan',
    is_active TINYINT(1) DEFAULT 1
);

CREATE TABLE IF NOT EXISTS kpi_penilaian (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kpi_id INT NOT NULL,
    periode_bulan TINYINT(2),
    periode_tahun YEAR NOT NULL,
    nilai_realisasi DECIMAL(10,2),
    catatan TEXT,
    dinilai_oleh INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kpi_id) REFERENCES kpi_indikator(id),
    FOREIGN KEY (dinilai_oleh) REFERENCES users(id)
);

-- ============================================
-- DATA AWAL
-- ============================================

-- Settings default
INSERT INTO settings (setting_key, setting_value, setting_group) VALUES
('masjid_nama', 'Masjid Al-Ikhlas', 'masjid'),
('masjid_alamat', 'Jl. Contoh No. 1, Manado', 'masjid'),
('masjid_kota', 'Manado', 'masjid'),
('masjid_provinsi', 'Sulawesi Utara', 'masjid'),
('masjid_telepon', '0431-000000', 'masjid'),
('masjid_email', 'info@masjidalikhlas.com', 'masjid'),
('masjid_tahun_berdiri', '1985', 'masjid'),
('masjid_luas', '500', 'masjid'),
('masjid_kapasitas', '300', 'masjid'),
('app_version', '1.0.0', 'system'),
('app_timezone', 'Asia/Makassar', 'system'),
('footer_text', '© 2025 Sistem Informasi Masjid. All rights reserved.', 'system'),
('warna_primer', '#1a6b3c', 'tampilan'),
('warna_sekunder', '#d4a017', 'tampilan');

-- Super Admin
INSERT INTO users (username, password, full_name, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@masjid.com', 'super_admin');
-- password: password

-- Kategori Jamaah
INSERT INTO kategori_jamaah (nama, warna) VALUES
('Jamaah Umum', '#6c757d'),
('Jamaah Aktif', '#198754'),
('Jamaah VIP', '#0d6efd'),
('Muallaf', '#fd7e14');

-- Kategori Kegiatan
INSERT INTO kategori_kegiatan (nama, warna, ikon) VALUES
('Sholat Berjamaah', '#1a6b3c', 'mosque'),
('Kajian Agama', '#0d6efd', 'book'),
('Pengajian Anak', '#fd7e14', 'child'),
('Kegiatan Sosial', '#dc3545', 'heart'),
('Rapat Takmir', '#6c757d', 'people'),
('Peringatan Hari Besar', '#d4a017', 'star');

-- Akun Keuangan (Chart of Accounts)
INSERT INTO akun_keuangan (kode_akun, nama_akun, jenis, kategori) VALUES
('1-0000', 'ASET', 'Aset', 'Lainnya'),
('1-1000', 'Kas dan Setara Kas', 'Aset', 'Lainnya'),
('1-1001', 'Kas Tunai', 'Aset', 'Lainnya'),
('1-1002', 'Rekening Bank', 'Aset', 'Lainnya'),
('1-1003', 'Kas Zakat', 'Aset', 'Zakat'),
('1-1004', 'Kas Infaq', 'Aset', 'Infaq'),
('1-1005', 'Kas Sedekah', 'Aset', 'Sedekah'),
('1-1006', 'Kas Wakaf', 'Aset', 'Wakaf'),
('1-1007', 'Kas Qurban', 'Aset', 'Qurban'),
('4-0000', 'PENDAPATAN', 'Pendapatan', 'Lainnya'),
('4-1000', 'Penerimaan Zakat', 'Pendapatan', 'Zakat'),
('4-1001', 'Zakat Fitrah', 'Pendapatan', 'Zakat'),
('4-1002', 'Zakat Mal', 'Pendapatan', 'Zakat'),
('4-2000', 'Penerimaan Infaq', 'Pendapatan', 'Infaq'),
('4-2001', 'Infaq Jumat', 'Pendapatan', 'Infaq'),
('4-2002', 'Infaq Umum', 'Pendapatan', 'Infaq'),
('4-3000', 'Penerimaan Sedekah', 'Pendapatan', 'Sedekah'),
('4-4000', 'Penerimaan Wakaf', 'Pendapatan', 'Wakaf'),
('4-5000', 'Penerimaan Qurban', 'Pendapatan', 'Qurban'),
('5-0000', 'BEBAN', 'Beban', 'Lainnya'),
('5-1000', 'Beban Operasional', 'Beban', 'Operasional'),
('5-1001', 'Listrik & Air', 'Beban', 'Operasional'),
('5-1002', 'Kebersihan', 'Beban', 'Operasional'),
('5-1003', 'Perawatan Gedung', 'Beban', 'Operasional'),
('5-2000', 'Beban Program', 'Beban', 'Program'),
('5-2001', 'Beban Kajian & Dakwah', 'Beban', 'Program'),
('5-2002', 'Beban Sosial', 'Beban', 'Program'),
('5-3000', 'Beban Penyaluran Zakat', 'Beban', 'Zakat'),
('5-3001', 'Zakat Disalurkan ke Mustahiq', 'Beban', 'Zakat');

-- KPI default
INSERT INTO kpi_indikator (nama_kpi, kategori, satuan, target_nilai, bobot, periode) VALUES
('Jumlah Jamaah Sholat Subuh', 'Kuantitas', 'orang', 30, 1.5, 'Bulanan'),
('Jumlah Kajian Terlaksana', 'Kuantitas', 'kali', 8, 1.0, 'Bulanan'),
('Ketepatan Pelaporan Keuangan', 'Ketepatan Waktu', '%', 100, 2.0, 'Bulanan'),
('Tingkat Kepuasan Jamaah', 'Mutu', 'skor', 4, 1.5, 'Triwulan'),
('Kehadiran Takmir di Rapat', 'Komitmen', '%', 80, 1.0, 'Bulanan'),
('Realisasi Program vs Target', 'Efektivitas', '%', 90, 2.0, 'Bulanan');
