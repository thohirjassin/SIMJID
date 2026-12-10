# SIMJID — Deskripsi dan Panduan Penggunaan

## Deskripsi aplikasi

SIMJID (Sistem Informasi Masjid) adalah aplikasi web untuk mengelola keuangan, jamaah, kegiatan, dan administrasi sebuah masjid dari satu tempat. Data awalnya memakai nama "Masjid Al-Ikhlas", dan nama serta identitas masjid dapat diganti di menu Pengaturan.

Aplikasi dipakai oleh pengurus masjid (takmir) dengan lima peran: super admin, admin, bendahara, sekretaris, dan viewer. Setiap peran melihat dan mengubah data sesuai tugasnya.

| Modul | Fungsi utama |
| --- | --- |
| Dashboard | Ringkasan pemasukan, pengeluaran, saldo, jumlah jamaah, kegiatan bulan ini, dan surat masuk yang belum diproses |
| Keuangan | Pencatatan transaksi, laporan keuangan bulanan, dan bagan akun |
| Data Jamaah | Profil jamaah dan takmir dengan kategori serta peran (takmir, mubaligh, donatur, relawan, dhuafa) |
| Kegiatan | Manajemen kegiatan beserta evaluasinya, dan jadwal sholat berjamaah yang dapat diisi otomatis dari API |
| Administrasi | Surat masuk dan keluar, buku tamu, notulen rapat, dan arsip dokumen |
| KPI dan Kinerja | Indikator kinerja dengan target, realisasi, dan bobot per periode |
| Pengaturan | Identitas masjid, warna tampilan, parameter sistem, dan manajemen pengguna |

## Teknologi dan struktur proyek

Aplikasi ditulis dengan PHP murni tanpa framework, memakai MySQL lewat PDO. Tampilan memakai HTML, CSS, dan JavaScript (jQuery), dengan DataTables untuk tabel, Font Awesome untuk ikon, dan Google Fonts. Pustaka-pustaka ini dimuat dari internet (CDN), jadi komputer perlu terhubung ke internet agar tampilan lengkap.

Jadwal sholat dapat diambil otomatis dari tiga layanan API lewat `includes/jadwal_api.php`: Aladhan (metode Kemenag RI), MyQuran, dan eQuran.id. Ekstensi `curl` PHP perlu aktif untuk fitur ini (aktif secara bawaan di XAMPP).

| Lokasi | Isi |
| --- | --- |
| `index.php` | Dashboard |
| `login.php`, `logout.php` | Masuk dan keluar |
| `includes/config.php` | Koneksi database, URL aplikasi, fungsi bantu |
| `includes/auth.php` | Sesi login, peran, pesan flash |
| `includes/header.php`, `footer.php` | Kerangka halaman: sidebar, menu, skrip |
| `pages/keuangan/` | Transaksi, laporan, bagan akun |
| `pages/jamaah/` | Data jamaah dan takmir |
| `pages/kegiatan/` | Kegiatan dan jadwal sholat |
| `pages/administrasi/` | Surat, buku tamu, notulen, arsip |
| `pages/kpi/` | KPI dan penilaian |
| `pages/settings/` | Pengaturan sistem dan manajemen pengguna |
| `assets/` | CSS dan JavaScript |
| `database.sql` | Skema database dan data awal |

## Instalasi di XAMPP

1. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
2. Salin folder proyek ke `C:\xampp\htdocs\SistemInformasiMasjid`.
3. Buka `http://localhost/phpmyadmin`, pilih tab **Import**, lalu impor `database.sql`. Berkas ini membuat database `db_masjid`, semua tabel, dan data awal (pengaturan masjid, satu akun admin, kategori jamaah dan kegiatan).
4. Periksa `includes/config.php`. Nilai bawaannya adalah host `localhost`, user `root`, password kosong, database `db_masjid`, dan `APP_URL` `http://localhost/SistemInformasiMasjid`. Ubah `APP_URL` jika nama folder berbeda.
5. Buka `http://localhost/SistemInformasiMasjid/login.php`.

**Login pertama:** username `admin`, password `password`. Segera ganti password ini lewat Pengaturan > Manajemen Pengguna, karena nilainya diketahui umum.

## Peran pengguna dan hak akses

Matriks berikut sama dengan tabel di halaman Manajemen Pengguna. Hanya super admin yang dapat membuka halaman itu.

| Fitur | Super Admin | Admin | Bendahara | Sekretaris | Viewer |
| --- | --- | --- | --- | --- | --- |
| Dashboard | Ya | Ya | Ya | Ya | Ya |
| Keuangan: lihat | Ya | Ya | Ya | Ya | Ya |
| Keuangan: ubah | Ya | Ya | Ya | Tidak | Tidak |
| Keuangan: verifikasi | Ya | Ya | Ya | Tidak | Tidak |
| Data Jamaah | Ya | Ya | Tidak | Ya | Ya |
| Manajemen Kegiatan | Ya | Ya | Tidak | Ya | Tidak |
| Administrasi | Ya | Ya | Tidak | Ya | Tidak |
| KPI dan penilaian | Ya | Ya | Tidak | Tidak | Tidak |
| Pengaturan sistem | Ya | Ya | Tidak | Tidak | Tidak |
| Manajemen pengguna | Ya | Tidak | Tidak | Tidak | Tidak |

Catatan penting: saat ini kode baru memaksakan pembatasan pada Bagan Akun (super admin, admin, bendahara), Pengaturan (super admin, admin), Manajemen Pengguna (super admin), serta tombol verifikasi transaksi dan tombol ubah KPI. Halaman lain dapat dibuka oleh semua pengguna yang sudah login. Matriks di atas adalah rancangan yang dituju, bukan jaminan akses yang sudah ditegakkan di seluruh halaman.

## Panduan per modul

Semua menu ada di sidebar kiri. Pola kerjanya sama di hampir semua halaman: tombol tambah membuka formulir, tombol pensil pada baris mengubah data, dan tabel dapat dicari serta diurutkan lewat kolom pencarian di atasnya.

### Dashboard

Halaman awal setelah login. Isinya kartu ringkasan bulan berjalan (pemasukan, pengeluaran, saldo bersih, jamaah aktif, kegiatan, surat masuk belum diproses), grafik arus kas 6 bulan, distribusi dana ZISWAF, transaksi terbaru, dan kegiatan mendatang. Angka keuangan hanya menghitung transaksi berstatus **Terverifikasi**. Tombol **Catat Transaksi** membuka formulir transaksi baru, dan **Cetak** mencetak halaman.

### Keuangan

**Bagan Akun** (bendahara ke atas). Buat akun lebih dulu karena setiap transaksi harus memilih akun. Isi kode akun, nama, jenis (Aset, Kewajiban, Ekuitas, Pendapatan, Beban), dan kategori (Zakat, Infaq, Sedekah, Wakaf, Qurban, Operasional, Program, Lainnya).

**Transaksi.**

1. Klik **Tambah Transaksi**, pilih tanggal, jenis (Pemasukan atau Pengeluaran), akun, jumlah, dan keterangan. Nama donatur diisi untuk pemasukan.
2. Simpan. Nomor transaksi berformat `TRX...` dibuat otomatis, dan statusnya **Draft**.
3. Bendahara, admin, atau super admin memeriksa lalu klik tombol verifikasi pada baris itu. Status berubah menjadi **Terverifikasi** dan baru masuk ke dashboard serta laporan.
4. Gunakan filter bulan, tahun, dan jenis untuk mempersempit daftar.

**Laporan Keuangan.** Pilih bulan dan tahun, lalu **Tampilkan**. Laporan memuat rincian pendapatan, beban, dan penerimaan serta penyaluran dana ZISWAF. Klik **Cetak** untuk mencetak atau menyimpannya sebagai PDF dari dialog cetak browser.

### Data Jamaah dan Takmir

Klik **Tambah Jamaah**, isi nama (wajib), NIK, jenis kelamin, tanggal lahir, kontak, pekerjaan, pendidikan, status nikah, dan kategori jamaah (Umum, Aktif, VIP, Muallaf). Centang satu atau lebih peran: Takmir, Mubaligh, Donatur, Relawan, Dhuafa. Kartu hitungan di atas daftar dan tab penyaring (Semua, Takmir, Mubaligh, Donatur, Dhuafa) membantu menemukan kelompok tertentu. Kolom pencarian mencari berdasarkan nama.

### Kegiatan

**Manajemen Kegiatan.** Tambahkan kegiatan dengan nama, kategori (Sholat Berjamaah, Kajian Agama, Pengajian Anak, Kegiatan Sosial, dan lainnya), tanggal mulai dan selesai, lokasi, estimasi peserta dan biaya, serta tandai bila kegiatan rutin. Status berjalan dari Direncanakan, Berjalan, Selesai, sampai Dibatalkan. Setelah kegiatan selesai, klik tombol **Evaluasi** untuk mengisi realisasi peserta, realisasi biaya, skor 1 sampai 5 bintang, dan catatan.

**Jadwal Sholat.** Pilih bulan dan tahun lalu **Tampilkan**. Tiap hari menyimpan waktu Subuh, Dzuhur, Ashar, Maghrib, Isya, penugasan imam, dan khatib untuk hari Jumat. Klik tombol ubah pada baris untuk mengisi atau merevisi satu hari. Untuk mengisi satu bulan sekaligus, pakai pengambilan dari API:

1. Klik **Ambil dari Kemenag (API)**.
2. Pilih **Sumber data**: Otomatis (mencoba semua sumber berurutan), Aladhan (metode Kemenag, memakai koordinat), MyQuran (data Kemenag, memakai nama kota), atau eQuran.id (data Bimas Islam, memakai provinsi dan kota, misalnya `Sulawesi Utara` dan `Kota Manado`).
3. Pilih bulan dan tahun, lalu periksa isian kota, provinsi, latitude, dan longitude. Koordinat bawaan adalah pusat Kota Manado; ganti dengan koordinat masjid (salin dari Google Maps).
4. Klik **Ambil Jadwal**. Hari yang belum ada ditambahkan, hari yang sudah ada hanya diperbarui waktu sholatnya, dan imam serta khatib yang sudah ditugaskan tidak berubah.

Waktu dari API dapat berbeda 1 sampai 2 menit dari jadwal resmi Kemenag. Sesuaikan lewat tombol ubah bila perlu.

### Administrasi

**Surat dan Notulen** punya tiga tab:

- **Surat**: catat surat masuk atau keluar dengan nomor, tanggal, perihal, pengirim atau penerima, disposisi, dan status (Baru, Diproses, Selesai, Diarsipkan). Jumlah surat berstatus Baru tampil sebagai lencana di menu.
- **Buku Tamu**: catat tanggal, jam, nama, instansi, keperluan, dan yang dituju.
- **Notulen**: catat rapat beserta statusnya (Draft atau Final).

**Arsip Dokumen.** Catat nama dokumen, kategori, nomor, tanggal, deskripsi, dan tag (dipisah koma). Centang kotak rahasia untuk dokumen yang bersifat tertutup. Gunakan kolom pencarian untuk menemukan arsip.

### KPI dan Kinerja

Buat indikator (nama, kategori Mutu, Kuantitas, Ketepatan Waktu, Efektivitas, atau Komitmen, periode, target, satuan, dan bobot). Pilih periode di bagian atas, lalu klik tombol penilaian pada indikator untuk mengisi realisasi bulanan beserta catatan. Kolom progress membandingkan realisasi dengan target.

### Pengaturan

Hanya admin dan super admin yang melihat menu ini.

- **Pengaturan Sistem**: tab Masjid (nama, alamat, kontak, tahun berdiri, luas, kapasitas), tab Tampilan (warna primer dan aksen), dan tab Sistem (zona waktu, versi, teks footer).
- **Manajemen Pengguna** (super admin saja): tambah pengguna dengan username, role, dan password; ubah data; aktifkan atau nonaktifkan; hapus. Akun sendiri tidak bisa dihapus.

## Tips dan pemecahan masalah

| Gejala | Penyebab dan solusi |
| --- | --- |
| "Gagal Koneksi Database" | MySQL belum jalan, `database.sql` belum diimpor, atau nilai di `includes/config.php` tidak sesuai. Nyalakan MySQL, impor database, lalu periksa host, user, password, dan nama database. |
| Tampilan polos tanpa menu atau warna | CSS atau pustaka CDN gagal dimuat. Periksa koneksi internet dan pastikan `APP_URL` di `config.php` sesuai dengan alamat yang dibuka di browser. |
| Dashboard menunjukkan Rp 0 padahal sudah ada transaksi | Hanya transaksi berstatus Terverifikasi yang dihitung. Verifikasi transaksi di menu Transaksi. |
| Login selalu gagal | Pastikan data pengguna ada di tabel `users` dan akunnya aktif. Akun bawaan adalah `admin` dengan password `password`. |
| Halaman berubah tidak mengikuti perbaikan terbaru | Cache browser. Tekan Ctrl+F5 untuk memuat ulang. |
| Muncul pesan "Anda tidak memiliki akses" | Role pengguna tidak cukup untuk halaman itu. Minta super admin mengubah role. |
| Ambil jadwal dari API gagal dengan pesan sertifikat SSL | PHP di XAMPP tidak menemukan sertifikat CA. Set `curl.cainfo` dan `openssl.cafile` di `php.ini` ke berkas `cacert.pem` (unduh dari curl.se/ca/cacert.pem), lalu restart Apache. Cara cepat: centang "Lewati verifikasi SSL" pada form pengambilan jadwal. |
| Ambil jadwal dari API gagal dengan pesan "Semua sumber gagal" | Komputer tidak terhubung ke internet, atau firewall memblokir layanan. Baca alasan tiap sumber di pesan, lalu coba lagi atau isi jadwal manual lewat **Input Jadwal**. |

Beberapa hal yang perlu diketahui:

- Formulir Arsip Dokumen saat ini hanya mencatat data dokumen (nama, nomor, tanggal, kategori, tag). Belum ada kolom untuk mengunggah berkas.
- Lakukan cadangan database secara berkala lewat phpMyAdmin (Export), terutama sebelum memperbarui aplikasi.
- Aplikasi ini dirancang untuk dipakai di jaringan lokal. Jika dipasang di server publik, ganti password bawaan, atur password MySQL, dan gunakan HTTPS.
