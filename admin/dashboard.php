
<?php
require_once '../koneksi.php';

if (!isset($_SESSION['pengguna'])) {
    redirect('../auth/login.php', 'warning', 'Silakan login terlebih dahulu.');
}

$role = $_SESSION['pengguna']['level'];
$user_id = (int) $_SESSION['pengguna']['id'];

if (!in_array($role, ['admin', 'pemilik'])) {
    redirect('../index.php', 'danger', 'Anda tidak memiliki akses.');
}

if ($role == 'admin') {
    $query_homestay = mysqli_query($koneksi, "
        SELECT COUNT(*) AS total FROM homestay
    ");
} else {
    $query_homestay = mysqli_query($koneksi, "
        SELECT COUNT(*) AS total
        FROM homestay
        WHERE pemilik_id = $user_id
    ");
}

$total_homestay = mysqli_fetch_assoc($query_homestay)['total'];

if ($role == 'admin') {
    $query_kamar = mysqli_query($koneksi, "
        SELECT COUNT(*) AS total FROM kamar
    ");
} else {
    $query_kamar = mysqli_query($koneksi, "
        SELECT COUNT(*) AS total
        FROM kamar
        INNER JOIN homestay ON kamar.homestay_id = homestay.id
        WHERE homestay.pemilik_id = $user_id
    ");
}

$total_kamar = mysqli_fetch_assoc($query_kamar)['total'];

if ($role == 'admin') {
    $query_pemesanan = mysqli_query($koneksi, "
        SELECT COUNT(*) AS total FROM pemesanan
    ");
} else {
    $query_pemesanan = mysqli_query($koneksi, "
        SELECT COUNT(*) AS total
        FROM pemesanan
        INNER JOIN kamar ON pemesanan.kamar_id = kamar.id
        INNER JOIN homestay ON kamar.homestay_id = homestay.id
        WHERE homestay.pemilik_id = $user_id
    ");
}

$total_pemesanan = mysqli_fetch_assoc($query_pemesanan)['total'];

$total_akun = 0;

if ($role == 'admin') {
    $query_akun = mysqli_query($koneksi, "
        SELECT COUNT(*) AS total FROM users
    ");

    $total_akun = mysqli_fetch_assoc($query_akun)['total'];
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard <?= ucfirst($role) ?> | Homestay</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">Homestay</a>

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

        <h3>Dashboard <?= ucfirst($role) ?></h3>

        <p class="text-muted">
            Selamat datang di sistem informasi homestay.
        </p>

        <div class="row g-3 mb-4">

            <div class="col-md-3 col-sm-6">
                <div class="card shadow-sm border-primary h-100">
                    <div class="card-body">
                        <h6 class="text-muted">Total Homestay</h6>
                        <h2 class="text-primary"><?= $total_homestay ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="card shadow-sm border-success h-100">
                    <div class="card-body">
                        <h6 class="text-muted">Total Kamar</h6>
                        <h2 class="text-success"><?= $total_kamar ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="card shadow-sm border-warning h-100">
                    <div class="card-body">
                        <h6 class="text-muted">Total Pemesanan</h6>
                        <h2 class="text-warning"><?= $total_pemesanan ?></h2>
                    </div>
                </div>
            </div>

            <?php if ($role == 'admin'): ?>
                <div class="col-md-3 col-sm-6">
                    <div class="card shadow-sm border-danger h-100">
                        <div class="card-body">
                            <h6 class="text-muted">Total Akun</h6>
                            <h2 class="text-danger"><?= $total_akun ?></h2>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                Menu Pengelolaan
            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-md-4">
                        <a href="kelola_homestay.php"
                            class="btn btn-outline-primary w-100 py-3">
                            Kelola Homestay
                        </a>
                    </div>

                    <div class="col-md-4">
                        <a href="kelola_kamar.php"
                            class="btn btn-outline-success w-100 py-3">
                            Kelola Kamar
                        </a>
                    </div>

                    <div class="col-md-4">
                        <a href="input_kamar.php"
                            class="btn btn-outline-info w-100 py-3">
                            Input Kamar
                        </a>
                    </div>

                    <div class="col-md-4">
                        <a href="kelola_pemesanan.php"
                            class="btn btn-outline-warning w-100 py-3">
                            Kelola Pemesanan
                        </a>
                    </div>

                    <div class="col-md-4">
                        <a href="laporan.php"
                            class="btn btn-outline-dark w-100 py-3">
                            Laporan Pemesanan
                        </a>
                    </div>

                    <?php if ($role == 'admin'): ?>
                        <div class="col-md-4">
                            <a href="kelola_akun.php"
                                class="btn btn-outline-danger w-100 py-3">
                                Kelola Akun
                            </a>
                        </div>
                    <?php endif; ?>

                </div>

            </div>
        </div>

    </div>

</body>

</html>
