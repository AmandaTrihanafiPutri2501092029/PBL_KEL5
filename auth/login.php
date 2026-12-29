
<?php
require_once '../koneksi.php';

// Jika sudah login, arahkan sesuai peran
if (isset($_SESSION['pengguna'])) {
    if ($_SESSION['pengguna']['level'] == 'penyewa') {
        redirect('../penyewa/dashboard.php', 'info', 'Anda sudah login.');
    } else {
        redirect('../admin/dashboard.php', 'info', 'Anda sudah login.');
    }
}

// Ambil pesan dari proses sebelumnya
$pesan = $_SESSION['pesan'] ?? null;
unset($_SESSION['pesan']);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Homestay</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100">

        <div class="col-md-5">

            <div class="card shadow">

                <div class="card-header bg-primary text-white text-center">
                    <h4 class="mb-0">Login Homestay</h4>
                </div>

                <div class="card-body p-4">

                    <p class="text-center text-muted">
                        Silakan login untuk masuk ke sistem.
                    </p>

                    <?php if ($pesan): ?>
                        <div class="alert alert-<?= htmlspecialchars($pesan['tipe']) ?>">
                            <?= htmlspecialchars($pesan['teks']) ?>
                        </div>
                    <?php endif; ?>

                    <form action="proses_login.php" method="POST">

                        <div class="mb-3">
                            <label class="form-label">Username / Email</label>
                            <input
                                type="text"
                                name="username"
                                class="form-control"
                                placeholder="Masukkan username atau email"
                                value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                                required
                                autofocus
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input
                                type="password"
                                name="password"
                                class="form-control"
                                placeholder="Masukkan password"
                                required
                            >
                        </div>

                        <button
                            type="submit"
                            name="login"
                            class="btn btn-primary w-100">
                            Login
                        </button>

                    </form>

                    <div class="text-center mt-3">
                        Belum punya akun?
                        <a href="registrasi.php">Daftar Sekarang</a>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

</body>
</html>
