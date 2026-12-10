<?php
/**
 * Klien API jadwal sholat dengan beberapa sumber.
 *
 *  - aladhan : perhitungan metode Kemenag RI (id 20) dari koordinat. https://aladhan.com
 *  - myquran : data jadwal Kemenag per kota/kabupaten. https://api.myquran.com
 *  - equran  : data Bimas Islam Kemenag per provinsi + kab/kota. https://equran.id
 *
 * Hasil: ['Y-m-d' => ['subuh'=>'HH:MM','dzuhur'=>..,'ashar'=>..,'maghrib'=>..,'isya'=>..], ...]
 * Semua kegagalan dilempar sebagai Exception berpesan jelas.
 */

const JADWAL_API_METHOD_KEMENAG = 20;

function jadwalDaftarSumber() {
    return [
        'aladhan' => 'Aladhan (metode Kemenag, berdasarkan koordinat)',
        'myquran' => 'MyQuran (data Kemenag, berdasarkan kota)',
        'equran'  => 'eQuran.id (data Bimas Islam, berdasarkan provinsi dan kota)',
    ];
}

// ---------------------------------------------------------------------------
// HTTP
// ---------------------------------------------------------------------------

/** Cari berkas sertifikat CA yang umum ada di XAMPP agar verifikasi SSL tetap aktif. */
function jadwalCariCaBundle() {
    $cands = [
        ini_get('curl.cainfo'),
        ini_get('openssl.cafile'),
        dirname(PHP_BINARY) . '/extras/ssl/cacert.pem',
        dirname(PHP_BINARY) . '/../apache/bin/curl-ca-bundle.crt',
        'C:/xampp/php/extras/ssl/cacert.pem',
        'C:/xampp/apache/bin/curl-ca-bundle.crt',
    ];
    foreach ($cands as $c) {
        if ($c && @is_file($c) && @is_readable($c)) return $c;
    }
    return null;
}

/**
 * @param array $opt  method (GET|POST), json (array body untuk POST), skipSsl (bool)
 */
function jadwalHttpGet($url, array $opt = []) {
    $method  = $opt['method'] ?? 'GET';
    $skipSsl = !empty($opt['skipSsl']);
    $headers = ['Accept: application/json'];
    $body    = null;
    if ($method === 'POST') {
        $body = json_encode($opt['json'] ?? []);
        $headers[] = 'Content-Type: application/json';
    }

    if (!function_exists('curl_init')) {
        $ctx = stream_context_create(['http' => [
            'method'  => $method,
            'timeout' => 20,
            'header'  => implode("\r\n", $headers) . "\r\nUser-Agent: SIMJID/1.0\r\n",
            'content' => $body ?? '',
        ]]);
        $res = @file_get_contents($url, false, $ctx);
        if ($res === false) {
            throw new Exception('Tidak dapat terhubung ke server. Aktifkan ekstensi curl di php.ini dan periksa koneksi internet.');
        }
        return $res;
    }

    $ch = curl_init($url);
    $o = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_USERAGENT      => 'SIMJID/1.0 (Sistem Informasi Masjid)',
        CURLOPT_HTTPHEADER     => $headers,
    ];
    if ($method === 'POST') {
        $o[CURLOPT_POST] = true;
        $o[CURLOPT_POSTFIELDS] = $body;
    }
    if ($skipSsl) {
        $o[CURLOPT_SSL_VERIFYPEER] = false;
        $o[CURLOPT_SSL_VERIFYHOST] = 0;
    } elseif ($ca = jadwalCariCaBundle()) {
        $o[CURLOPT_CAINFO] = $ca;
    }
    curl_setopt_array($ch, $o);

    $res   = curl_exec($ch);
    $errNo = curl_errno($ch);
    $err   = curl_error($ch);
    $code  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($res === false) {
        if (in_array($errNo, [35, 51, 58, 60, 77, 83], true)) {
            throw new Exception('Sertifikat SSL tidak dapat diverifikasi (' . $err . '). Solusi: set curl.cainfo dan openssl.cafile di php.ini ke berkas cacert.pem (unduh dari curl.se/ca/cacert.pem) lalu restart Apache, atau centang "Lewati verifikasi SSL" pada form.');
        }
        throw new Exception('Tidak dapat terhubung (' . $err . '). Periksa koneksi internet atau firewall.');
    }
    if ($code < 200 || $code >= 300) {
        throw new Exception('Server mengembalikan status HTTP ' . $code . '.');
    }
    return $res;
}

function jadwalJson($url, array $opt = []) {
    $json = json_decode(jadwalHttpGet($url, $opt), true);
    if (!is_array($json)) {
        throw new Exception('Respons server bukan JSON yang valid.');
    }
    return $json;
}

// ---------------------------------------------------------------------------
// Pembantu parsing
// ---------------------------------------------------------------------------

/** Ambil "HH:MM" dari nilai seperti "04:44", "4:44" atau "04:44 (WITA)". */
function jadwalJam($v) {
    return (is_string($v) && preg_match('/(\d{1,2}):(\d{2})/', $v, $m))
        ? sprintf('%02d:%02d', $m[1], $m[2]) : null;
}

/** Ambil tanggal Y-m-d dari "2026-12-01", "01/12/2026", "Selasa, 01/12/2026" atau "01-12-2026". */
function jadwalTanggal($v) {
    if (!is_string($v)) return null;
    if (preg_match('/(\d{4})-(\d{2})-(\d{2})/', $v, $m)) return "$m[1]-$m[2]-$m[3]";
    if (preg_match('/(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})/', $v, $m)) return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
    return null;
}

/** Kumpulkan semua node (array asosiatif) yang memuat kelima waktu sholat. */
function jadwalKumpulItem($node, array &$out) {
    if (!is_array($node)) return;
    $wajib = ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'];
    if (count(array_intersect($wajib, array_keys($node))) === 5) {
        $out[] = $node;
        return;
    }
    foreach ($node as $child) jadwalKumpulItem($child, $out);
}

/** Parser umum untuk MyQuran dan eQuran: mencari item jadwal di mana pun letaknya dalam JSON. */
function jadwalParseUmum($json, $tahun, $bulan) {
    $items = [];
    jadwalKumpulItem($json, $items);
    if (!$items) throw new Exception('Data jadwal tidak ditemukan dalam respons.');

    $hasil = [];
    foreach ($items as $i => $it) {
        $tgl = null;
        foreach (['date', 'tanggal_lengkap', 'tanggal'] as $k) {
            if (isset($it[$k]) && ($tgl = jadwalTanggal((string)$it[$k]))) break;
        }
        if (!$tgl) $tgl = sprintf('%04d-%02d-%02d', $tahun, $bulan, $i + 1); // cadangan: urutan hari
        if (substr($tgl, 0, 7) !== sprintf('%04d-%02d', $tahun, $bulan)) continue;

        $row = [];
        foreach (['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'] as $k) $row[$k] = jadwalJam($it[$k] ?? null);
        if (in_array(null, $row, true)) continue;
        $hasil[$tgl] = $row;
    }
    if (!$hasil) throw new Exception('Tidak ada data jadwal untuk bulan tersebut.');
    ksort($hasil);
    return $hasil;
}

// ---------------------------------------------------------------------------
// Sumber 1: Aladhan
// ---------------------------------------------------------------------------

function parseJadwalAladhan($json, $tahun, $bulan) {
    if (!is_array($json) || !isset($json['data']) || !is_array($json['data'])) {
        throw new Exception('Format respons Aladhan tidak dikenali.');
    }
    $hasil = [];
    foreach ($json['data'] as $i => $hari) {
        $t = $hari['timings'] ?? null;
        if (!is_array($t)) continue;

        $raw = $hari['date']['gregorian']['date'] ?? null; // DD-MM-YYYY
        $tgl = jadwalTanggal((string)$raw) ?: sprintf('%04d-%02d-%02d', $tahun, $bulan, $i + 1);

        $row = [
            'subuh'   => jadwalJam($t['Fajr']    ?? null),
            'dzuhur'  => jadwalJam($t['Dhuhr']   ?? null),
            'ashar'   => jadwalJam($t['Asr']     ?? null),
            'maghrib' => jadwalJam($t['Maghrib'] ?? null),
            'isya'    => jadwalJam($t['Isha']    ?? null),
        ];
        if (in_array(null, $row, true)) continue;
        $hasil[$tgl] = $row;
    }
    if (!$hasil) throw new Exception('Aladhan tidak mengembalikan data jadwal.');
    return $hasil;
}

function jadwalDariAladhan($p) {
    $url = sprintf(
        'https://api.aladhan.com/v1/calendar/%d/%d?latitude=%s&longitude=%s&method=%d&timezonestring=%s',
        $p['tahun'], $p['bulan'], rawurlencode((string)$p['lat']), rawurlencode((string)$p['lng']),
        JADWAL_API_METHOD_KEMENAG, rawurlencode($p['tz'])
    );
    return parseJadwalAladhan(jadwalJson($url, $p), $p['tahun'], $p['bulan']);
}

// ---------------------------------------------------------------------------
// Sumber 2: MyQuran
// ---------------------------------------------------------------------------

function jadwalBersihkanNamaKota($nama) {
    $n = trim(preg_replace('/^(kota|kab\.?|kabupaten)\s+/i', '', trim($nama)));
    return $n;
}

function jadwalMyquranCariId($nama, $p) {
    $kw = jadwalBersihkanNamaKota($nama);
    if ($kw === '') throw new Exception('Nama kota/kabupaten wajib diisi untuk sumber MyQuran.');

    $urls = [
        'https://api.myquran.com/v2/sholat/kota/cari/' . rawurlencode(strtolower($kw)),
        'https://api.myquran.com/v3/sholat/kabkota/cari/' . rawurlencode(strtolower($kw)),
    ];
    $lastErr = null;
    foreach ($urls as $u) {
        try {
            $json = jadwalJson($u, $p);
            $cands = [];
            $walk = function ($n) use (&$walk, &$cands) {
                if (!is_array($n)) return;
                if (isset($n['id'], $n['lokasi'])) { $cands[] = $n; return; }
                foreach ($n as $c) $walk($c);
            };
            $walk($json);
            foreach ($cands as $c) {
                if (stripos($c['lokasi'], $kw) !== false) return $c['id'];
            }
            if ($cands) return $cands[0]['id'];
            $lastErr = new Exception("Kota \"$kw\" tidak ditemukan di MyQuran.");
        } catch (Exception $e) { $lastErr = $e; }
    }
    throw $lastErr ?: new Exception('Pencarian kota gagal.');
}

function jadwalDariMyquran($p) {
    $id = jadwalMyquranCariId($p['kota'], $p);
    $urls = [
        sprintf('https://api.myquran.com/v2/sholat/jadwal/%s/%04d/%02d', $id, $p['tahun'], $p['bulan']),
        sprintf('https://api.myquran.com/v3/sholat/jadwal/%s/%04d-%02d?tz=%s', $id, $p['tahun'], $p['bulan'], rawurlencode($p['tz'])),
    ];
    $lastErr = null;
    foreach ($urls as $u) {
        try { return jadwalParseUmum(jadwalJson($u, $p), $p['tahun'], $p['bulan']); }
        catch (Exception $e) { $lastErr = $e; }
    }
    throw $lastErr;
}

// ---------------------------------------------------------------------------
// Sumber 3: eQuran.id
// ---------------------------------------------------------------------------

function jadwalDariEquran($p) {
    if (trim($p['provinsi']) === '' || trim($p['kota']) === '') {
        throw new Exception('Provinsi dan kota/kabupaten wajib diisi untuk sumber eQuran.id (contoh: Sulawesi Utara, Kota Manado).');
    }
    $json = jadwalJson('https://equran.id/api/v2/shalat', $p + [
        'method' => 'POST',
        'json'   => ['provinsi' => trim($p['provinsi']), 'kabkota' => trim($p['kota']), 'bulan' => (int)$p['bulan'], 'tahun' => (int)$p['tahun']],
    ]);
    return jadwalParseUmum($json, $p['tahun'], $p['bulan']);
}

// ---------------------------------------------------------------------------
// Pintu masuk
// ---------------------------------------------------------------------------

/**
 * @param string $sumber 'auto' atau salah satu kunci jadwalDaftarSumber()
 * @param array  $p      lat, lng, tahun, bulan, tz, kota, provinsi, skipSsl
 * @return array [data, namaSumberYangDipakai]
 */
function ambilJadwalSholat($sumber, array $p) {
    $semua = jadwalDaftarSumber();
    $urut  = ($sumber === 'auto' || !isset($semua[$sumber])) ? array_keys($semua) : [$sumber];
    $galat = [];

    foreach ($urut as $s) {
        try {
            $data = $s === 'aladhan' ? jadwalDariAladhan($p)
                  : ($s === 'myquran' ? jadwalDariMyquran($p) : jadwalDariEquran($p));
            return [$data, $s];
        } catch (Throwable $e) {
            $galat[] = $s . ': ' . $e->getMessage();
        }
    }
    throw new Exception("Semua sumber gagal.\n" . implode("\n", $galat));
}
