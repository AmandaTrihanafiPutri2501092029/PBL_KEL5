
<?php
require_once '../koneksi.php';

if (!isset($_SESSION['pengguna'])) {
    redirect('../auth/login.php', 'warning', 'Silakan login terlebih dahulu.');
}

if ($_SESSION['pengguna']['level'] != 'admin') {
    redirect('../index.php', 'danger', 'Anda tidak memiliki akses.');
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    redirect('kelola_akun.php', 'warning', 'Permintaan tidak valid.');
}

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    redirect('kelola_akun.php', 'danger', 'ID akun tidak valid.');
}

$user_login = (int) $_SESSION['pengguna']['id'];

if ($id == $user_login) {
    redirect('kelola_akun.php', 'warning', 'Anda tidak dapat menghapus akun sendiri.');
}

$stmt = $koneksi->prepare("
    SELECT id FROM users WHERE id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$akun = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$akun) {
    redirect('kelola_akun.php', 'danger', 'Akun tidak ditemukan.');
}

// Memeriksa data homestay milik akun
$stmt = $koneksi->prepare("
    SELECT id FROM homestay WHERE pemilik_id = ? LIMIT 1
");

$stmt->bind_param("i", $id);
$stmt->execute();

$homestay = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($homestay) {
    redirect(
        'kelola_akun.php',
        'warning',
        'Akun tidak dapat dihapus karena masih memiliki data homestay.'
    );
}

// Memeriksa data pemesanan milik akun
$stmt = $koneksi->prepare("
    SELECT id FROM pemesanan WHERE penyewa_id = ? LIMIT 1
");

$stmt->bind_param("i", $id);
$stmt->execute();

$pemesanan = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($pemesanan) {
    redirect(
        'kelola_akun.php',
        'warning',
        'Akun tidak dapat dihapus karena masih memiliki data pemesanan.'
    );
}

// Menghapus akun
$stmt = $koneksi->prepare("
    DELETE FROM users WHERE id = ?
");

$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    $stmt->close();

    redirect(
        'kelola_akun.php',
        'success',
        'Akun berhasil dihapus.'
    );
} else {
    $stmt->close();

    redirect(
        'kelola_akun.php',
        'danger',
        'Akun gagal dihapus. Periksa apakah akun masih terhubung dengan data lainnya.'
    );
}
?>
