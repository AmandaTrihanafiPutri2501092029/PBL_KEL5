
<?php
session_start();

// supaya error query tidak langsung menghentikan halaman
mysqli_report(MYSQLI_REPORT_OFF);

$host = "localhost";
$user = "root";
$password = "";
$database = "homestay";

$koneksi = new mysqli($host, $user, $password, $database);

if ($koneksi->connect_error) {
    die("Koneksi gagal : " . $koneksi->connect_error);
}

$koneksi->set_charset("utf8mb4");

// pindah halaman sambil membawa pesan
function redirect($url, $tipe, $teks)
{
    $_SESSION['pesan'] = [
        'tipe' => $tipe,
        'teks' => $teks
    ];
    header("Location: $url");
    exit;
}

// contoh: 150000 -> Rp 150.000
function rupiah($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

// status kamar
function badge_status($status)
{
    if ($status == 'tersedia') {
        return '<span class="badge bg-success">Tersedia</span>';
    } elseif ($status == 'terisi') {
        return '<span class="badge bg-danger">Penuh</span>';
    }
    return '<span class="badge bg-secondary">Tidak tersedia</span>';
}

// menampilkan daftar fasilitas
function daftar_fasilitas($teks)
{
    $hasil = '';
    foreach (preg_split('/[\r\n,]+/', (string)$teks) as $f) {
        $f = trim($f);
        if ($f !== '') {
            $hasil .= '<span class="badge text-bg-light border me-1 mb-1">'
                . htmlspecialchars($f) . '</span>';
        }
    }

    if ($hasil === '') {
        return '<span class="text-muted">Fasilitas belum diisi.</span>';
    }

    return $hasil;
}

// menampilkan foto
function tampil_foto($file, $folder, $tinggi = 200)
{
    $file = basename((string)$file);

    if ($file !== '' && file_exists(__DIR__ . '/' . $folder . '/' . $file)) {
        return '<img src="' . $folder . '/' . htmlspecialchars($file) . '" class="w-100 rounded" '
            . 'style="height:' . $tinggi . 'px; object-fit:cover" alt="Foto">';
    }

    return '<div class="bg-secondary-subtle text-secondary d-flex align-items-center '
        . 'justify-content-center rounded" style="height:' . $tinggi . 'px">Belum ada foto</div>';
}

// upload foto
function upload_foto($file, $folder, &$error)
{
    $error = '';

    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return '';
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Upload foto gagal.';
        return '';
    }

    $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ekstensi, ['jpg', 'jpeg', 'png', 'webp'])) {
        $error = 'Format foto harus JPG, PNG, atau WEBP.';
        return '';
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        $error = 'Ukuran foto maksimal 2 MB.';
        return '';
    }

    if (getimagesize($file['tmp_name']) === false) {
        $error = 'File yang diunggah bukan gambar.';
        return '';
    }

    if (!is_dir(__DIR__ . '/' . $folder)) {
        mkdir(__DIR__ . '/' . $folder, 0777, true);
    }

    $nama_file = time() . '_' . uniqid() . '.' . $ekstensi;

    if (move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $folder . '/' . $nama_file)) {
        return $nama_file;
    }

    $error = 'Foto gagal disimpan.';
    return '';
}

// hapus foto lama
function hapus_foto($file, $folder)
{
    $file = basename((string)$file);

    if ($file !== '' && file_exists(__DIR__ . '/' . $folder . '/' . $file)) {
        unlink(__DIR__ . '/' . $folder . '/' . $file);
    }
}
?>
