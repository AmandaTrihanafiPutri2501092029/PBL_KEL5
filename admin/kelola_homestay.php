<?php
require '../koneksi.php';

if (!isset($_SESSION['pengguna'])) {
    header('Location: ../auth/login.php');
    exit;
}

$level = $_SESSION['pengguna']['level'];
$id_user = $_SESSION['pengguna']['id'];

if (!in_array($level, ['admin', 'pemilik'])) {
    header('Location: ../penyewa/dashboard.php');
    exit;
}

if ($level == 'admin') {

    $hasil = $koneksi->query("
        SELECT homestay.*,
               users.nama AS nama_pemilik,
               (SELECT COUNT(*)
                FROM kamar
                WHERE kamar.homestay_id = homestay.id) AS jumlah_kamar
        FROM homestay
        JOIN users ON homestay.pemilik_id = users.id
        ORDER BY homestay.id DESC
    ");
} else {

    $stmt = $koneksi->prepare("
        SELECT homestay.*,
               (SELECT COUNT(*)
                FROM kamar
                WHERE kamar.homestay_id = homestay.id) AS jumlah_kamar
        FROM homestay
        WHERE homestay.pemilik_id = ?
        ORDER BY homestay.id DESC
    ");

    $stmt->bind_param("i", $id_user);
    $stmt->execute();
    $hasil = $stmt->get_result();
}

$no = 1;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Homestay</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-dark bg-primary">
        <div class="container">
            <a href="dashboard.php" class="navbar-brand fw-bold">
                Dashboard Homestay
            </a>

            <a href="../auth/logout.php" class="btn btn-light btn-sm">
                Logout
            </a>
        </div>
    </nav>

    <div class="container mt-4">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h3>Data Homestay</h3>
                <p class="text-muted mb-0">
                    Kelola informasi homestay
                </p>
            </div>

            <a href="form_homestay.php" class="btn btn-success">
                + Input Homestay
            </a>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">

                <div class="table-responsive">

                    <table class="table table-bordered table-striped table-hover align-middle">

                        <thead class="table-primary">
                            <tr>
                                <th>No</th>
                                <th>Foto</th>
                                <th>Nama Homestay</th>
                                <th>Alamat</th>

                                <?php if ($level == 'admin') : ?>
                                    <th>Pemilik</th>
                                <?php endif; ?>

                                <th>Jumlah Kamar</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if ($hasil && $hasil->num_rows > 0) : ?>

                                <?php while ($row = $hasil->fetch_assoc()) : ?>

                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td style="width: 110px">
                                            <?php if (!empty($row['foto']) && is_file(__DIR__ . '/../foto_homestay/' . $row['foto'])): ?>
                                                <img src="../foto_homestay/<?= htmlspecialchars($row['foto']) ?>"
                                                    alt="Foto homestay" width="60" class="img-thumbnail">
                                            <?php else: ?>
                                                <span class="text-muted">Belum ada foto</span>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['nama_homestay']) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['alamat']) ?>
                                        </td>

                                        <?php if ($level == 'admin') : ?>
                                            <td>
                                                <?= htmlspecialchars($row['nama_pemilik']) ?>
                                            </td>
                                        <?php endif; ?>

                                        <td>
                                            <?= $row['jumlah_kamar'] ?>
                                        </td>

                                        <td>
                                            <?php if ($row['status'] == 'aktif') : ?>
                                                <span class="badge bg-success">Aktif</span>
                                            <?php else : ?>
                                                <span class="badge bg-secondary">Nonaktif</span>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <a href="kelola_kamar.php?homestay=<?= $row['id'] ?>"
                                                class="btn btn-info btn-sm mb-1">
                                                Kamar
                                            </a>

                                            <a href="edit_homestay.php?id=<?= $row['id'] ?>"
                                                class="btn btn-warning btn-sm mb-1">
                                                Edit
                                            </a>

                                            <a href="hapus_homestay.php?id=<?= $row['id'] ?>"
                                                class="btn btn-danger btn-sm mb-1"
                                                onclick="return confirm('Yakin ingin menghapus homestay ini?')">
                                                Hapus
                                            </a>
                                        </td>
                                    </tr>

                                <?php endwhile; ?>

                            <?php else : ?>

                                <tr>
                                    <td colspan="<?= $level == 'admin' ? 8 : 7 ?>"
                                        class="text-center">
                                        Belum ada data homestay.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <a href="dashboard.php" class="btn btn-secondary">
                    Kembali ke Dashboard
                </a>

            </div>
        </div>

    </div>

    <footer class="bg-primary text-white text-center p-3 mt-5">
        Sistem Informasi Homestay
    </footer>

</body>

</html>