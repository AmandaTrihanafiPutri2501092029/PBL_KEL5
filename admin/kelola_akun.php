<?php
require_once '../koneksi.php';

if (!isset($_SESSION['pengguna'])) {
    redirect('../auth/login.php', 'warning', 'Silakan login terlebih dahulu.');
}

if ($_SESSION['pengguna']['level'] != 'admin') {
    redirect('../index.php', 'danger', 'Anda tidak memiliki akses.');
}

$user_login = (int) $_SESSION['pengguna']['id'];

$query = mysqli_query($koneksi, "
    SELECT id, nama, username, nomor_telepon, role, created_at
    FROM users
    ORDER BY id DESC
");

if (!$query) {
    die('Query gagal: ' . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Akun | Homestay</title>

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

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3>Kelola Akun</h3>
                <p class="text-muted mb-0">
                    Mengelola akun admin, pemilik, dan penyewa.
                </p>
            </div>

            <a href="tambah_akun.php" class="btn btn-primary">
                + Tambah Akun
            </a>
        </div>

        <?php if (isset($_SESSION['pesan'])): ?>
            <div class="alert alert-<?= htmlspecialchars($_SESSION['pesan']['tipe']) ?> alert-dismissible fade show">
                <?= htmlspecialchars($_SESSION['pesan']['teks']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>

            <?php unset($_SESSION['pesan']); ?>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body">

                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">

                        <thead class="table-primary">
                            <tr>
                                <th>No</th>
                                <th>Nama Lengkap</th>
                                <th>Username</th>
                                <th>Nomor Telepon</th>
                                <th>Role</th>
                                <th>Tanggal Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (mysqli_num_rows($query) > 0): ?>

                                <?php $no = 1; ?>

                                <?php while ($row = mysqli_fetch_assoc($query)): ?>

                                    <tr>
                                        <td><?= $no++ ?></td>

                                        <td>
                                            <?= htmlspecialchars($row['nama']) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['username']) ?>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($row['nomor_telepon'] ?? '-') ?>
                                        </td>

                                        <td>
                                            <?php if ($row['role'] == 'admin'): ?>
                                                <span class="badge bg-danger">Admin</span>
                                            <?php elseif ($row['role'] == 'pemilik'): ?>
                                                <span class="badge bg-primary">Pemilik</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Penyewa</span>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?= date('d-m-Y', strtotime($row['created_at'])) ?>
                                        </td>

                                        <td>
                                            <a href="edit_akun.php?id=<?= (int) $row['id'] ?>"
                                                class="btn btn-warning btn-sm">
                                                Edit
                                            </a>

                                            <?php if ((int) $row['id'] != $user_login): ?>

                                                <form action="hapus_akun.php"
                                                    method="POST"
                                                    class="d-inline"
                                                    onsubmit="return confirm('Yakin ingin menghapus akun ini?')">

                                                    <input type="hidden"
                                                        name="id"
                                                        value="<?= (int) $row['id'] ?>">

                                                    <button type="submit"
                                                        class="btn btn-danger btn-sm">
                                                        Hapus
                                                    </button>

                                                </form>

                                            <?php else: ?>

                                                <span class="badge bg-secondary">
                                                    Akun Anda
                                                </span>

                                            <?php endif; ?>
                                        </td>
                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        Belum ada data akun.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>
                </div>

            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>