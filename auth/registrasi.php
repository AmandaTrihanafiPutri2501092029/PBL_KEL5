
<?php
require_once '../koneksi.php';

// Jika pengguna sudah login, arahkan ke dashboard
if (isset($_SESSION['pengguna'])) {
    if ($_SESSION['pengguna']['level'] == 'penyewa') {
        redirect('../penyewa/dashboard.php', 'info', 'Anda sudah login.');
    } else {
        redirect('../admin/dashboard.php', 'info', 'Anda sudah login.');
    }
}

$error = '';

if (isset($_POST['daftar'])) {

    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $nomor_telepon = trim($_POST['nomor_telepon'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    // Validasi kelengkapan data
    if (
        $nama == '' ||
        $username == '' ||
        $nomor_telepon == '' ||
        $password == '' ||
        $konfirmasi_password == ''
    ) {
        $error = 'Semua kolom wajib diisi.';

    } elseif (strlen($nama) < 3) {
        $error = 'Nama minimal 3 karakter.';

    } elseif (strlen($nama) > 100) {
        $error = 'Nama maksimal 100 karakter.';

    // Validasi format email atau username
    } elseif (
        strpos($username, '@') !== false &&
        !filter_var($username, FILTER_VALIDATE_EMAIL)
    ) {
        $error = 'Format email tidak valid.';

    } elseif (
        strpos($username, '@') === false &&
        !preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username)
    ) {
        $error = 'Username harus 3-30 karakter dan hanya boleh menggunakan huruf, angka, titik, garis bawah, atau tanda hubung.';

    // Validasi nomor telepon
    } elseif (!preg_match('/^\+?[0-9]{10,15}$/', $nomor_telepon)) {
        $error = 'Nomor telepon harus terdiri dari 10-15 angka.';

    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';

    } elseif ($password != $konfirmasi_password) {
        $error = 'Konfirmasi password tidak sama.';

    } else {

        // Periksa username sudah digunakan atau belum
        $stmt = $koneksi->prepare(
            "SELECT id FROM users WHERE username = ?"
        );

        $stmt->bind_param("s", $username);
        $stmt->execute();

        $hasil = $stmt->get_result();

        if ($hasil->num_rows > 0) {
            $error = 'Email atau username sudah digunakan. Silakan gunakan yang lain.';

        } else {

            // Enkripsi password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Registrasi akun sebagai penyewa
            $role = 'penyewa';

            $stmt = $koneksi->prepare("
                INSERT INTO users
                (nama, username, nomor_telepon, password, role)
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
                redirect(
                    'login.php',
                    'success',
                    'Registrasi berhasil. Silakan login menggunakan akun Anda.'
                );
            } else {
                $error = 'Registrasi gagal. Silakan coba kembali.';
            }
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registrasi | Homestay</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100">

        <div class="col-md-5">

            <div class="card shadow">

                <div class="card-header bg-primary text-white text-center">
                    <h4 class="mb-0">Registrasi Akun</h4>
                </div>

                <div class="card-body p-4">

                    <p class="text-center text-muted">
                        Silakan isi formulir untuk membuat akun penyewa.
                    </p>

                    <?php if ($error != ''): ?>
                        <div class="alert alert-danger">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">

                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input
                                type="text"
                                name="nama"
                                class="form-control"
                                value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email / Username</label>
                            <input
                                type="text"
                                name="username"
                                class="form-control"
                                value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nomor Telepon</label>
                            <input
                                type="tel"
                                name="nomor_telepon"
                                class="form-control"
                                value="<?= htmlspecialchars($_POST['nomor_telepon'] ?? '') ?>"
                                placeholder="Contoh: 081234567890"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input
                                type="password"
                                name="password"
                                class="form-control"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Konfirmasi Password</label>
                            <input
                                type="password"
                                name="konfirmasi_password"
                                class="form-control"
                                required
                            >
                        </div>

                        <button
                            type="submit"
                            name="daftar"
                            class="btn btn-primary w-100">
                            Daftar Sekarang
                        </button>

                    </form>

                    <div class="text-center mt-3">
                        Sudah punya akun?
                        <a href="login.php">Login di sini</a>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

</body>
</html>
