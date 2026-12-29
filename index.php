
<?php
require 'koneksi.php';

// Mengambil 3 homestay terbaru yang aktif
$hasil = $koneksi->query("
    SELECT homestay.id,
           homestay.nama_homestay,
           homestay.alamat,
           MIN(kamar.harga) AS harga_mulai
    FROM homestay
    LEFT JOIN kamar ON kamar.homestay_id = homestay.id
    WHERE homestay.status = 'aktif'
    GROUP BY homestay.id,
             homestay.nama_homestay,
             homestay.alamat
    ORDER BY homestay.id DESC
    LIMIT 3
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda | Sistem Informasi Homestay</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            Homestay
        </a>

        <div class="ms-auto">
            <a href="penyewa/lihat_homestay.php" class="btn btn-outline-light me-2">
                Lihat Homestay
            </a>

            <a href="auth/login.php" class="btn btn-light">
                Login
            </a>
        </div>
    </div>
</nav>

<!-- Bagian Selamat Datang -->
<div class="container mt-4">

    <div class="p-5 mb-4 bg-white rounded shadow-sm">
        <h1 class="fw-bold">Selamat Datang di Homestay</h1>

        <p class="text-muted">
            Sistem Informasi Homestay memudahkan pengunjung
            untuk melihat informasi homestay dan kamar yang tersedia.
        </p>

        <a href="penyewa/lihat_homestay.php" class="btn btn-primary">
            Cari Homestay
        </a>
    </div>

    <!-- Homestay Terbaru -->
    <h4 class="mb-3">Homestay Terbaru</h4>

    <div class="row">

        <?php if ($hasil) : ?>

            <?php if ($hasil->num_rows > 0) : ?>

                <?php while ($row = $hasil->fetch_assoc()) : ?>

                    <div class="col-md-4 mb-3">
                        <div class="card h-100 shadow-sm">
                            <div class="card-body">

                                <h5 class="card-title">
                                    <?= htmlspecialchars($row['nama_homestay']) ?>
                                </h5>

                                <p class="text-muted">
                                    <?= htmlspecialchars($row['alamat']) ?>
                                </p>

                                <?php if ($row['harga_mulai'] !== null) : ?>
                                    <p>
                                        Mulai dari
                                        <b>
                                            <?= rupiah($row['harga_mulai']) ?>
                                        </b>
                                        / malam
                                    </p>
                                <?php else : ?>
                                    <p class="text-muted">
                                        Harga kamar belum tersedia.
                                    </p>
                                <?php endif; ?>

                            </div>
                        </div>
                    </div>

                <?php endwhile; ?>

            <?php else : ?>

                <div class="col-12">
                    <div class="alert alert-info">
                        Data homestay belum tersedia.
                    </div>
                </div>

            <?php endif; ?>

        <?php else : ?>

            <div class="col-12">
                <div class="alert alert-danger">
                    Data homestay gagal ditampilkan.
                    Periksa kembali struktur database.
                </div>
            </div>

        <?php endif; ?>

    </div>

</div>

<!-- Footer -->
<footer class="bg-primary text-white text-center p-3 mt-5">
    <p class="mb-0">
        Sistem Informasi Homestay
    </p>
</footer>

</body>
</html>
