
<?php
require_once '../koneksi.php';

// Pastikan pengguna sudah login
if (!isset($_SESSION['pengguna'])) {
    redirect('login.php', 'warning', 'Silakan login terlebih dahulu.');
}

$id_user = (int) $_SESSION['pengguna']['id'];
$error = '';

// Ambil data pengguna
$stmt = $koneksi->prepare("
    SELECT * FROM users WHERE id = ?
");

$stmt->bind_param("i", $id_user);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_unset();
    redirect('login.php', 'danger', 'Data pengguna tidak ditemukan.');
}

// Ambil pesan
$pesan = $_SESSION['pesan'] ?? null;
unset($_SESSION['pesan']);

// Proses perubahan profil
if (isset($_POST['simpan_profil'])) {

    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $nomor_telepon = trim($_POST['nomor_telepon'] ?? '');

    if ($nama == '' || $username == '' || $nomor_telepon == '') {
        $error = 'Semua data profil wajib diisi.';

    } elseif (strlen($nama) < 3 || strlen($nama) > 100) {
        $error = 'Nama harus terdiri dari 3 sampai 100 karakter.';

    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username)) {
        $error = 'Username harus 3-30 karakter dan hanya menggunakan huruf, angka, titik, garis bawah, atau tanda hubung.';

    } elseif (!preg_match('/^\+?[0-9]{10,15}$/', $nomor_telepon)) {
        $error = 'Nomor telepon harus terdiri dari 10-15 angka.';

    } else {

        // Periksa username pengguna lain
        $stmt = $koneksi->prepare("
            SELECT id FROM users
            WHERE username = ? AND id != ?
        ");

        $stmt->bind_param("si", $username, $id_user);
        $stmt->execute();

        $cek = $stmt->get_result();
        $stmt->close();

        if ($cek->num_rows > 0) {
            $error = 'Username sudah digunakan pengguna lain.';

        } else {

            // Simpan perubahan profil
            $stmt = $koneksi->prepare("
                UPDATE users
                SET nama = ?, username = ?, nomor_telepon = ?
                WHERE id = ?
            ");

            $stmt->bind_param(
                "sssi",
                $nama,
                $username,
                $nomor_telepon,
                $id_user
            );

            if ($stmt->execute()) {

                $_SESSION['pengguna']['nama'] = $nama;
                $_SESSION['pengguna']['username'] = $username;

                $stmt->close();

                redirect(
                    'profil.php',
                    'success',
                    'Profil berhasil diperbarui.'
                );

            } else {
                $stmt->close();
                $error = 'Profil gagal diperbarui.';
            }
        }
    }
}

// Proses perubahan password
if (isset($_POST['simpan_password'])) {

    $password_lama = $_POST['password_lama'] ?? '';
    $password_baru = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    if (
        $password_lama == '' ||
        $password_baru == '' ||
        $konfirmasi_password == ''
    ) {
        $error = 'Semua kolom password wajib diisi.';

    } elseif (!password_verify($password_lama, $user['password'])) {
        $error = 'Password lama tidak sesuai.';

    } elseif (strlen($password_baru) < 6) {
        $error = 'Password baru minimal 6 karakter.';

    } elseif ($password_baru != $konfirmasi_password) {
        $error = 'Konfirmasi password baru tidak sama.';

    } elseif ($password_lama == $password_baru) {
        $error = 'Password baru harus berbeda dari password lama.';

    } else {

        $password_hash = password_hash(
            $password_baru,
            PASSWORD_DEFAULT
        );

        $stmt = $koneksi->prepare("
            UPDATE users
            SET password = ?
            WHERE id = ?
        ");

        $stmt->bind_param("si", $password_hash, $id_user);

        if ($stmt->execute()) {
            $stmt->close();

            redirect(
                'profil.php',
                'success',
                'Password berhasil diperbarui.'
            );

        } else {
            $stmt->close();
            $error = 'Password gagal diperbarui.';
        }
    }
}

// Ambil kembali data terbaru
$stmt = $koneksi->prepare("
    SELECT * FROM users WHERE id = ?
");

$stmt->bind_param("i", $id_user);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Profil Saya | Homestay</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary">
    <div class="container">

        <a href="<?= $_SESSION['pengguna']['level'] == 'penyewa'
            ? '../penyewa/dashboard.php'
            : '../admin/dashboard.php' ?>"
           class="navbar-brand">
            Homestay
        </a>

        <a href="<?= $_SESSION['pengguna']['level'] == 'penyewa'
            ? '../penyewa/dashboard.php'
            : '../admin/dashboard.php' ?>"
           class="btn btn-light btn-sm">
            Kembali ke Dashboard
        </a>

    </div>
</nav>

<div class="container py-4">

    <h3>Pengaturan Akun</h3>

    <p class="text-muted">
        Ubah informasi profil dan password akun Anda.
    </p>

    <?php if ($pesan): ?>
        <div class="alert alert-<?= htmlspecialchars($pesan['tipe']) ?>">
            <?= htmlspecialchars($pesan['teks']) ?>
        </div>
    <?php endif; ?>

    <?php if ($error != ''): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">

        <div class="col-md-6">

            <div class="card shadow-sm">

                <div class="card-header bg-primary text-white">
                    Data Profil
                </div>

                <div class="card-body">

                    <form method="POST">

                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input
                                type="text"
                                name="nama"
                                class="form-control"
                                value="<?= htmlspecialchars($user['nama']) ?>"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input
                                type="text"
                                name="username"
                                class="form-control"
                                value="<?= htmlspecialchars($user['username']) ?>"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nomor Telepon</label>
                            <input
                                type="tel"
                                name="nomor_telepon"
                                class="form-control"
                                value="<?= htmlspecialchars($user['nomor_telepon'] ?? '') ?>"
                                required
                            >
                        </div>

                        <button
                            type="submit"
                            name="simpan_profil"
                            class="btn btn-primary w-100">
                            Simpan Perubahan Profil
                        </button>

                    </form>

                </div>
            </div>

        </div>

        <div class="col-md-6">

            <div class="card shadow-sm">

                <div class="card-header bg-warning">
                    Ubah Password
                </div>

                <div class="card-body">

                    <form method="POST">

                        <div class="mb-3">
                            <label class="form-label">Password Lama</label>
                            <input
                                type="password"
                                name="password_lama"
                                class="form-control"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password Baru</label>
                            <input
                                type="password"
                                name="password_baru"
                                class="form-control"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Konfirmasi Password Baru</label>
                            <input
                                type="password"
                                name="konfirmasi_password"
                                class="form-control"
                                required
                            >
                        </div>

                        <button
                            type="submit"
                            name="simpan_password"
                            class="btn btn-warning w-100">
                            Ubah Password
                        </button>

                    </form>

                </div>
            </div>

        </div>

    </div>

</div>

</body>
</html>
