
<?php
require_once '../koneksi.php';

// Pastikan pengguna sudah login
if (!isset($_SESSION['pengguna'])) {
    redirect('../auth/login.php', 'danger', 'Silakan login terlebih dahulu!');
}

// Hanya penyewa yang boleh masuk
if ($_SESSION['pengguna']['level'] != 'penyewa') {
    redirect('../index.php', 'danger', 'Anda tidak memiliki akses!');
}

// Ambil data homestay yang aktif
$query = "SELECT * FROM homestay
          WHERE status = 'aktif'
          ORDER BY id DESC";

$result = $koneksi->query($query);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar Homestay</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">

            <a class="navbar-brand fw-bold" href="dashboard.php">
                Homestay
            </a>

            <div class="ms-auto">
                <a href="dashboard.php" class="btn btn-light btn-sm">
                    Kembali
                </a>
            </div>

        </div>
    </nav>

    <div class="container mt-4 mb-5">

        <div class="mb-4">
            <h3>Daftar Homestay</h3>
            <p class="text-muted">
                Berikut daftar homestay yang tersedia.
            </p>
        </div>

        <div class="row g-4">

            <?php if ($result && $result->num_rows > 0) : ?>

                <?php while ($row = $result->fetch_assoc()) : ?>

                    <div class="col-md-6 col-lg-4">

                        <div class="card shadow-sm border-0 h-100">

                            <div class="p-3">
                                <?= tampil_foto($row['foto'], '../foto_homestay', 200) ?>
                            </div>

                            <div class="card-body">

                                <h5 class="card-title">
                                    <?= htmlspecialchars($row['nama_homestay']) ?>
                                </h5>

                                <p class="text-muted mb-2">
                                    <strong>Alamat:</strong><br>
                                    <?= htmlspecialchars($row['alamat']) ?>
                                </p>

                                <p>
                                    <?= htmlspecialchars($row['deskripsi']) ?>
                                </p>

                                <div class="mb-3">
                                    <strong>Fasilitas:</strong><br>
                                    <?= daftar_fasilitas($row['fasilitas']) ?>
                                </div>

                                <a href="lihat_kamar.php?homestay=<?= (int) $row['id'] ?>"
                                    class="btn btn-primary w-100">
                                    Lihat Kamar
                                </a>

                            </div>

                        </div>

                    </div>

                <?php endwhile; ?>

            <?php elseif ($result) : ?>

                <div class="col-12">
                    <div class="alert alert-info">
                        Belum ada homestay yang tersedia.
                    </div>
                </div>

            <?php else : ?>

                <div class="col-12">
                    <div class="alert alert-danger">
                        Terjadi kesalahan saat mengambil data homestay:
                        <?= htmlspecialchars($koneksi->error) ?>
                    </div>
                </div>

            <?php endif; ?>

        </div>

    </div>

</body>

</html>
