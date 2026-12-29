
<?php
require_once '../koneksi.php';

if (!isset($_SESSION['pengguna'])) {
    redirect('../auth/login.php', 'warning', 'Silakan login terlebih dahulu.');
}

if ($_SESSION['pengguna']['level'] != 'admin') {
    redirect('../index.php', 'danger', 'Anda tidak memiliki akses.');
}

if ($_SERVER['REQUEST_METHOD'] != 'POST' || !isset($_POST['tambah'])) {
    redirect('tambah_akun.php', 'warning', 'Permintaan tidak valid.');
}

$nama = trim($_POST['nama'] ?? '');
$username = trim($_POST['username'] ?? '');
$nomor_telepon = trim($_POST['nomor_telepon'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';

if ($nama == '' || $username == '' || $nomor_telepon == '' || $password == '' || $role == '') {
    redirect('tambah_akun.php', 'danger', 'Semua kolom wajib diisi.');
}

if (!in_array($role, ['admin', 'pemilik', 'penyewa'])) {
    redirect('tambah_akun.php', 'danger', 'Role akun tidak valid.');
}

if (strlen($password) < 6) {
    redirect('tambah_akun.php', 'warning', 'Password minimal 6 karakter.');
}

if (!preg_match('/^\+?[0-9]{10,15}$/', $nomor_telepon)) {
    redirect('tambah_akun.php', 'warning', 'Nomor telepon harus 10 sampai 15 digit.');
}

$cek = $koneksi->prepare("
    SELECT id FROM users WHERE username = ?
");

$cek->bind_param("s", $username);
$cek->execute();

$hasil = $cek->get_result();

if ($hasil->num_rows > 0) {
    $cek->close();
    redirect('tambah_akun.php', 'warning', 'Username sudah digunakan.');
}

$cek->close();

$password_hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $koneksi->prepare("
    INSERT INTO users (nama, username, nomor_telepon, password, role)
    VALUES (?, ?, ?, ?, ?)
");

$stmt->bind_param(
    "sssss",
    $nama,
    $username,
    $nomor_telepon,
    $password_hash,
    $role
);

if ($stmt->execute()) {
    $stmt->close();

    redirect(
        'kelola_akun.php',
        'success',
        'Akun baru berhasil ditambahkan.'
    );
} else {
    $stmt->close();

    redirect(
        'tambah_akun.php',
        'danger',
        'Akun gagal ditambahkan.'
    );
}
?>
