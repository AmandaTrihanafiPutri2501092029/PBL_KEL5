
<?php
require_once '../koneksi.php';

// Pastikan form login dikirim
if (!isset($_POST['login'])) {
    redirect('login.php', 'warning', 'Silakan isi formulir login.');
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Validasi kolom kosong
if ($username == '' || $password == '') {
    redirect('login.php', 'danger', 'Username dan password wajib diisi.');
}

// Periksa akun berdasarkan username
$stmt = $koneksi->prepare("
    SELECT * FROM users
    WHERE username = ?
    LIMIT 1
");

$stmt->bind_param("s", $username);
$stmt->execute();

$hasil = $stmt->get_result();

if ($hasil->num_rows == 1) {

    $user = $hasil->fetch_assoc();

    // Periksa password
    if (password_verify($password, $user['password'])) {

        // Simpan data pengguna ke session
        $_SESSION['pengguna'] = [
            'id' => $user['id'],
            'nama' => $user['nama'],
            'username' => $user['username'],
            'level' => $user['role']
        ];

        // Regenerasi session setelah login
        session_regenerate_id(true);

        // Arahkan sesuai peran
        if ($user['role'] == 'admin') {
            redirect('../admin/dashboard.php', 'success', 'Login berhasil. Selamat datang Admin.');

        } elseif ($user['role'] == 'pemilik') {
            redirect('../admin/dashboard.php', 'success', 'Login berhasil. Selamat datang Pemilik.');

        } elseif ($user['role'] == 'penyewa') {
            redirect('../penyewa/dashboard.php', 'success', 'Login berhasil. Selamat datang Penyewa.');

        } else {
            session_unset();
            redirect('login.php', 'danger', 'Peran akun tidak dikenali.');
        }

    } else {
        redirect('login.php', 'danger', 'Username atau password salah.');
    }

} else {
    redirect('login.php', 'danger', 'Username atau password salah.');
}

$stmt->close();
?>
