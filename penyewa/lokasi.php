
<?php
require_once '../koneksi.php';

// Pastikan pengguna sudah login
if (!isset($_SESSION['pengguna'])) {
    redirect('../auth/login.php', 'warning', 'Silakan login terlebih dahulu.');
}

// Hanya penyewa yang boleh membuka halaman ini
if ($_SESSION['pengguna']['level'] != 'penyewa') {
    redirect('../index.php', 'danger', 'Anda tidak memiliki akses.');
}

// Mengambil data homestay yang aktif
$query = mysqli_query($koneksi, "
    SELECT id, nama_homestay, alamat, latitude, longitude
    FROM homestay
    WHERE status = 'aktif'
    ORDER BY nama_homestay ASC
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lokasi Homestay | Homestay</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">

            <a class="navbar-brand" href="dashboard.php">
                Homestay
            </a>

            <div class="ms-auto">
                <a href="lihat_homestay.php" class="btn btn-light btn-sm">
                    Kembali
                </a>
            </div>

        </div>
    </nav>

    <div class="container py-4">

        <h3 class="mb-2">Lokasi Homestay</h3>

        <p class="text-muted mb-4">
            Lihat alamat dan lokasi homestay yang tersedia.
        </p>

        <div class="row g-4">

            <?php if (!$query) : ?>

                <div class="col-12">
                    <div class="alert alert-danger">
                        Terjadi kesalahan saat mengambil data:
                        <?= htmlspecialchars(mysqli_error($koneksi)) ?>
                    </div>
                </div>

            <?php elseif (mysqli_num_rows($query) > 0) : ?>

                <?php while ($row = mysqli_fetch_assoc($query)) : ?>

                    <div class="col-md-6">

                        <div class="card shadow-sm h-100">

                            <div class="card-body">

                                <h5 class="card-title">
                                    <?= htmlspecialchars($row['nama_homestay']) ?>
                                </h5>

                                <p class="text-muted">
                                    <?= htmlspecialchars($row['alamat']) ?>
                                </p>

                                <?php
                                $latitude = trim((string) $row['latitude']);
                                $longitude = trim((string) $row['longitude']);

                                $lokasi_valid =
                                    $latitude !== '' &&
                                    $longitude !== '' &&
                                    is_numeric($latitude) &&
                                    is_numeric($longitude) &&
                                    (float) $latitude >= -90 &&
                                    (float) $latitude <= 90 &&
                                    (float) $longitude >= -180 &&
                                    (float) $longitude <= 180;
                                ?>

                                <?php if ($lokasi_valid) : ?>

                                    <div class="ratio ratio-16x9 mb-3">

                                        <iframe
                                            src="https://www.google.com/maps?q=<?= urlencode($latitude . ',' . $longitude) ?>&output=embed"
                                            style="border:0;"
                                            allowfullscreen
                                            loading="lazy">
                                        </iframe>

                                    </div>

                                    <a
                                        href="https://www.google.com/maps?q=<?= urlencode($latitude . ',' . $longitude) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="btn btn-primary btn-sm">

                                        Buka Google Maps

                                    </a>

                                <?php else : ?>

                                    <div class="alert alert-warning mb-0">
                                        Lokasi homestay belum ditambahkan oleh pemilik.
                                    </div>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else : ?>

                <div class="col-12">
                    <div class="alert alert-info text-center">
                        Belum ada homestay yang tersedia.
                    </div>
                </div>

            <?php endif; ?>

        </div>

    </div>

</body>

</html>
