
<?php
require_once '../koneksi.php';

// Pastikan pengguna sudah login
if (!isset($_SESSION['pengguna'])) {
    redirect('../auth/login.php', 'warning', 'Silakan login terlebih dahulu.');
}

// Hanya penyewa yang boleh masuk
if ($_SESSION['pengguna']['level'] != 'penyewa') {
    redirect('../index.php', 'danger', 'Anda tidak memiliki akses.');
}

$user_id = (int) $_SESSION['pengguna']['id'];

// Menghitung homestay aktif
$query_homestay = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total
    FROM homestay
    WHERE status = 'aktif'
");

$total_homestay = mysqli_fetch_assoc($query_homestay)['total'];

// Menghitung kamar tersedia
$query_kamar = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total
    FROM kamar
    INNER JOIN homestay ON kamar.homestay_id = homestay.id
    WHERE kamar.status = 'tersedia'
    AND homestay.status = 'aktif'
");

$total_kamar = mysqli_fetch_assoc($query_kamar)['total'];

// Menghitung total pemesanan milik penyewa
$query_pemesanan = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total
    FROM pemesanan
    WHERE penyewa_id = $user_id
");

$total_pemesanan = mysqli_fetch_assoc($query_pemesanan)['total'];

// Menghitung pemesanan yang masih menunggu
$query_menunggu = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total
    FROM pemesanan
    WHERE penyewa_id = $user_id
    AND status = 'menunggu'
");

$total_menunggu = mysqli_fetch_assoc($query_menunggu)['total'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Penyewa | Homestay</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">

            <a class="navbar-brand" href="dashboard.php">
                Homestay
            </a>

            <div class="ms-auto">
                <span class="text-white me-3">
                    Halo, <?= htmlspecialchars($_SESSION['pengguna']['nama']) ?>
                </span>

                <a href="../auth/profil.php" class="btn btn-light btn-sm">
                    Profil Saya
                </a>

                <a href="../auth/logout.php"
                    class="btn btn-danger btn-sm"
                    onclick="return confirm('Yakin ingin keluar?')">
                    Logout
                </a>
            </div>

        </div>
    </nav>

    <div class="container py-4">

        <h3>Dashboard Penyewa</h3>

        <p class="text-muted">
            Selamat datang di sistem informasi homestay.
            Silakan cari dan pesan kamar homestay yang kamu inginkan.
        </p>

        <div class="row g-3 mb-4">

            <div class="col-md-3 col-sm-6">
                <div class="card shadow-sm border-primary h-100">
                    <div class="card-body">
                        <h6 class="text-muted">Homestay Aktif</h6>
                        <h2 class="text-primary">
                            <?= $total_homestay ?>
                        </h2>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="card shadow-sm border-success h-100">
                    <div class="card-body">
                        <h6 class="text-muted">Kamar Tersedia</h6>
                        <h2 class="text-success">
                            <?= $total_kamar ?>
                        </h2>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="card shadow-sm border-warning h-100">
                    <div class="card-body">
                        <h6 class="text-muted">Total Pemesanan</h6>
                        <h2 class="text-warning">
                            <?= $total_pemesanan ?>
                        </h2>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="card shadow-sm border-danger h-100">
                    <div class="card-body">
                        <h6 class="text-muted">Menunggu Konfirmasi</h6>
                        <h2 class="text-danger">
                            <?= $total_menunggu ?>
                        </h2>
                    </div>
                </div>
            </div>

        </div>

        <div class="card shadow-sm">

            <div class="card-header bg-primary text-white">
                Menu Penyewa
            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-md-4">
                        <a href="lihat_homestay.php"
                            class="btn btn-outline-primary w-100 py-3">
                            Lihat Homestay
                        </a>
                    </div>

                    <div class="col-md-4">
                        <a href="lihat_kamar.php"
                            class="btn btn-outline-success w-100 py-3">
                            Lihat Kamar
                        </a>
                    </div>

                    <div class="col-md-4">
                        <a href="pemesanan.php"
                            class="btn btn-outline-info w-100 py-3">
                            Pesan Kamar
                        </a>
                    </div>

                    <div class="col-md-4">
                        <a href="status_pemesanan.php"
                            class="btn btn-outline-warning w-100 py-3">
                            Status Pemesanan
                        </a>
                    </div>

                    <div class="col-md-4">
                        <a href="lokasi.php"
                            class="btn btn-outline-danger w-100 py-3">
                            Lokasi Homestay
                        </a>
                    </div>

                </div>

            </div>
        </div>

    </div>

</body>

</html>
