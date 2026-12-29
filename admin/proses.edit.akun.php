
<?php
require_once '../koneksi.php';

if (!isset($_SESSION['pengguna'])) {
    redirect('../auth/login.php', 'warning', 'Silakan login terlebih dahulu.');
}

if ($_SESSION['pengguna']['level'] != 'admin') {
    redirect('../index.php', 'danger', 'Anda tidak memiliki akses.');
}

if ($_SERVER['REQUEST_METHOD'] != 'POST' || !isset($_POST['update'])) {
    redirect('kelola_akun.php', 'warning', 'Permintaan tidak valid.');
}

$id = (int) ($_POST['id'] ?? 0);
$nama = trim($_POST['nama'] ?? '');
$username = trim($_POST['username'] ?? '');
$nomor_telepon = trim($_POST['nomor_telepon'] ?? '');
$role = $_POST['role'] ?? '';

if ($id <= 0 || $nama == '' || $username == '' || $nomor_telepon == '' || $role == '') {
    redirect('kelola_akun.php', 'danger', 'Data akun belum lengkap.');
}

if (!in_array($role, ['admin', 'pemilik', 'penyewa'])) {
    redirect('kelola_akun.php', 'danger', 'Role akun tidak valid.');
}

if (!preg_match('/^\+?[0-9]{10,15}$/', $nomor_telepon)) {
    redirect(
        'edit_akun.php?id=' . $id,
        'warning',
        'Nomor telepon harus 10 sampai 15 digit.'
    );
}

$cek_akun = $koneksi->prepare("
    SELECT id FROM users WHERE id = ?
");

$cek_akun->bind_param("i", $id);
$cek_akun->execute();

$akun = $cek_akun->get_result()->fetch_assoc();
$cek_akun->close();

if (!$akun) {
    redirect('kelola_akun.php', 'danger', 'Akun tidak ditemukan.');
}

$cek_username = $koneksi->prepare("
    SELECT id FROM users
    WHERE username = ? AND id != ?
");

$cek_username->bind_param("si", $username, $id);
$cek_username->execute();

$hasil = $cek_username->get_result();

if ($hasil->num_rows > 0) {
    $cek_username->close();

    redirect(
        'edit_akun.php?id=' . $id,
        'warning',
        'Username sudah digunakan oleh akun lain.'
    );
}

$cek_username->close();

$stmt = $koneksi->prepare("
    UPDATE users
    SET nama = ?, username = ?, nomor_telepon = ?, role = ?
    WHERE id = ?
");

$stmt->bind_param(
    "ssssi",
    $nama,
    $username,
    $nomor_telepon,
    $role,
    $id
);

if ($stmt->execute()) {
    $stmt->close();

    redirect(
        'kelola_akun.php',
        'success',
        'Data akun berhasil diperbarui.'
    );
} else {
    $stmt->close();

    redirect(
        'edit_akun.php?id=' . $id,
        'danger',
        'Data akun gagal diperbarui.'
    );
}
?>
