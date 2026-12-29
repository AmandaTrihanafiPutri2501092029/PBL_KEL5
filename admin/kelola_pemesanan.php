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

$sql = "
    SELECT
        pemesanan.*,
        users.nama AS nama_penyewa,
        kamar.nama_kamar,
        kamar.tipe_kamar,
        homestay.nama_homestay,
        homestay.pemilik_id
    FROM pemesanan
    INNER JOIN users ON pemesanan.penyewa_id = users.id
    INNER JOIN kamar ON pemesanan.kamar_id = kamar.id
    INNER JOIN homestay ON kamar.homestay_id = homestay.id
";

if ($role == 'pemilik') {
    $sql .= " WHERE homestay.pemilik_id = $user_id";
}

$sql .= " ORDER BY pemesanan.created_at DESC";

$query = mysqli_query($koneksi, $sql);

if (!$query) {
    die('Query gagal: ' . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pemesanan | Homestay</title>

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

    <h3 class="mb-2">Kelola Pemesanan</h3>
    <p class="text-muted mb-4">
        Daftar pemesanan homestay dari penyewa.
    </p>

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
                            <th>Nama Penyewa</th>
                            <th>Homestay</th>
                            <th>Kamar</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Jumlah Tamu</th>
                            <th>Total Harga</th>
                            <th>Status</th>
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
                                    <?= htmlspecialchars($row['nama_penyewa']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['nama_homestay']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['nama_kamar']) ?>
                                    <br>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($row['tipe_kamar']) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= date('d-m-Y', strtotime($row['tanggal_checkin'])) ?>
                                </td>

                                <td>
                                    <?= date('d-m-Y', strtotime($row['tanggal_checkout'])) ?>
                                </td>

                                <td>
                                    <?= (int) $row['jumlah_tamu'] ?> orang
                                </td>

                                <td>
                                    <?= rupiah($row['total_harga']) ?>
                                </td>

                                <td>
                                    <?php if ($row['status'] == 'menunggu'): ?>
                                        <span class="badge bg-warning text-dark">Menunggu</span>
                                    <?php elseif ($row['status'] == 'dikonfirmasi'): ?>
                                        <span class="badge bg-success">Dikonfirmasi</span>
                                    <?php elseif ($row['status'] == 'ditolak'): ?>
                                        <span class="badge bg-danger">Ditolak</span>
                                    <?php elseif ($row['status'] == 'selesai'): ?>
                                        <span class="badge bg-primary">Selesai</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">
                                            <?= htmlspecialchars($row['status']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($row['status'] == 'menunggu'): ?>

                                        <form action="proses_status_pemesanan.php"
                                              method="POST"
                                              class="d-flex flex-column gap-1">

                                            <input type="hidden"
                                                   name="id_pemesanan"
                                                   value="<?= (int) $row['id'] ?>">

                                            <button type="submit"
                                                    name="status"
                                                    value="dikonfirmasi"
                                                    class="btn btn-success btn-sm"
                                                    onclick="return confirm('Konfirmasi pemesanan ini?')">
                                                Konfirmasi
                                            </button>

                                            <button type="submit"
                                                    name="status"
                                                    value="ditolak"
                                                    class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Tolak pemesanan ini?')">
                                                Tolak
                                            </button>

                                        </form>

                                    <?php elseif ($row['status'] == 'dikonfirmasi'): ?>

                                        <form action="proses_status_pemesanan.php"
                                              method="POST">

                                            <input type="hidden"
                                                   name="id_pemesanan"
                                                   value="<?= (int) $row['id'] ?>">

                                            <button type="submit"
                                                    name="status"
                                                    value="selesai"
                                                    class="btn btn-primary btn-sm"
                                                    onclick="return confirm('Tandai pemesanan selesai?')">
                                                Selesai
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="text-muted">Tidak ada aksi</span>

                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                Belum ada data pemesanan.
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
