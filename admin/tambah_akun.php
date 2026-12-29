
<?php
require_once '../koneksi.php';

if (!isset($_SESSION['pengguna'])) {
    redirect('../auth/login.php', 'warning', 'Silakan login terlebih dahulu.');
}

if ($_SESSION['pengguna']['level'] != 'admin') {
    redirect('../index.php', 'danger', 'Anda tidak memiliki akses.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Akun | Homestay</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Homestay</a>

        <div class="ms-auto">
            <a href="dashboard.php" class="btn btn-light btn-sm">Dashboard</a>
            <a href="../auth/logout.php" class="btn btn-danger btn-sm"
               onclick="return confirm('Yakin ingin keluar?')">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4">

    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">

            <div class="card shadow-sm">

                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Tambah Akun Baru</h5>
                </div>

                <div class="card-body">

                    <form action="proses_akun.php" method="POST">

                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text"
                                   name="nama"
                                   class="form-control"
                                   placeholder="Masukkan nama lengkap"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text"
                                   name="username"
                                   class="form-control"
                                   placeholder="Masukkan username"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nomor Telepon</label>
                            <input type="text"
                                   name="nomor_telepon"
                                   class="form-control"
                                   placeholder="Masukkan nomor telepon"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password"
                                   name="password"
                                   class="form-control"
                                   placeholder="Masukkan password"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Role Akun</label>
                            <select name="role" class="form-select" required>
                                <option value="">-- Pilih Role --</option>
                                <option value="admin">Admin</option>
                                <option value="pemilik">Pemilik</option>
                                <option value="penyewa">Penyewa</option>
                            </select>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit"
                                    name="tambah"
                                    class="btn btn-primary">
                                Simpan Akun
                            </button>

                            <a href="kelola_akun.php"
                               class="btn btn-secondary">
                                Kembali
                            </a>
                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>

</div>

</body>
</html>
