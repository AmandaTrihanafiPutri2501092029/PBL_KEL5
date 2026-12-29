
<?php
require_once '../koneksi.php';

// Periksa login
if (!isset($_SESSION['pengguna'])) {
    redirect('../auth/login.php', 'danger', 'Silakan login terlebih dahulu!');
}

// Pastikan hanya penyewa yang masuk
if ($_SESSION['pengguna']['level'] != 'penyewa') {
    redirect('../index.php', 'danger', 'Anda tidak memiliki akses!');
}

// Ambil ID homestay dari URL jika ada
$homestay_id = isset($_GET['homestay']) ? (int) $_GET['homestay'] : 0;

// Ambil daftar kamar yang tersedia
$query = "SELECT kamar.*, homestay.nama_homestay
          FROM kamar
          INNER JOIN homestay ON kamar.homestay_id = homestay.id
          WHERE kamar.status = 'tersedia'
          AND homestay.status = 'aktif'";

if ($homestay_id > 0) {
    $query .= " AND homestay.id = $homestay_id";
}

$query .= " ORDER BY kamar.id DESC";

$result = $koneksi->query($query);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar Kamar</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">

            <a class="navbar-brand fw-bold" href="dashboard.php">
                Homestay
            </a>

            <div class="ms-auto">
                <a href="lihat_homestay.php" class="btn btn-light btn-sm">
                    Kembali
                </a>
            </div>

        </div>
    </nav>

    <div class="container mt-4 mb-5">

        <div class="mb-4">
            <h3>Daftar Kamar</h3>
            <p class="text-muted">
                Pilih kamar yang tersedia untuk melihat informasi dan melakukan pemesanan.
            </p>
        </div>

        <div class="row g-4">

            <?php if ($result && $result->num_rows > 0) : ?>

                <?php while ($row = $result->fetch_assoc()) : ?>

                    <div class="col-md-6 col-lg-4">

                        <div class="card shadow-sm border-0 h-100">

                            <div class="p-3">
                                <?= tampil_foto($row['foto'], '../foto_kamar', 200) ?>
                            </div>

                            <div class="card-body">

                                <h5 class="card-title">
                                    <?= htmlspecialchars($row['nama_kamar']) ?>
                                </h5>

                                <p class="text-muted mb-2">
                                    <?= htmlspecialchars($row['nama_homestay']) ?>
                                </p>

                                <p class="mb-1">
                                    <strong>Tipe:</strong>
                                    <?= htmlspecialchars($row['tipe_kamar']) ?>
                                </p>

                                <p class="mb-1">
                                    <strong>Harga:</strong>
                                    <span class="text-primary fw-bold">
                                        <?= rupiah($row['harga']) ?>
                                    </span>
                                    / malam
                                </p>

                                <p class="mb-2">
                                    <strong>Kapasitas:</strong>
                                    <?= (int) $row['kapasitas'] ?> orang
                                </p>

                                <div class="mb-3">
                                    <strong>Fasilitas:</strong><br>
                                    <?= daftar_fasilitas($row['fasilitas']) ?>
                                </div>

                                <a href="pemesanan.php?kamar=<?= (int) $row['id'] ?>"
                                    class="btn btn-success w-100">
                                    Pesan Kamar
                                </a>

                            </div>

                        </div>

                    </div>

                <?php endwhile; ?>

            <?php elseif ($result) : ?>

                <div class="col-12">
                    <div class="alert alert-info">
                        Belum ada kamar yang tersedia.
                    </div>
                </div>

            <?php else : ?>

                <div class="col-12">
                    <div class="alert alert-danger">
                        Terjadi kesalahan saat mengambil data kamar:
                        <?= htmlspecialchars($koneksi->error) ?>
                    </div>
                </div>

            <?php endif; ?>

        </div>

    </div>

</body>

</html>
