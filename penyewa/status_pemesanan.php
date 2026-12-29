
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

$user_id = (int) $_SESSION['pengguna']['id'];

// Mengambil data pemesanan milik penyewa
$stmt = $koneksi->prepare("
    SELECT
        pemesanan.*,
        kamar.nama_kamar,
        kamar.tipe_kamar,
        homestay.nama_homestay,
        homestay.alamat
    FROM pemesanan
    INNER JOIN kamar ON pemesanan.kamar_id = kamar.id
    INNER JOIN homestay ON kamar.homestay_id = homestay.id
    WHERE pemesanan.penyewa_id = ?
    ORDER BY pemesanan.created_at DESC
");

$query = false;

if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $query = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Status Pemesanan | Homestay</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">

            <a class="navbar-brand" href="dashboard.php">
                Homestay
            </a>

            <div class="ms-auto">
                <a href="dashboard.php" class="btn btn-light btn-sm">
                    Dashboard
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

        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>
                <h3>Status Pemesanan</h3>
                <p class="text-muted mb-0">
                    Berikut daftar pemesanan homestay Anda.
                </p>
            </div>

            <a href="pemesanan.php" class="btn btn-primary">
                Buat Pemesanan
            </a>

        </div>

        <?php if (isset($_SESSION['pesan'])) : ?>

            <div class="alert alert-<?= htmlspecialchars($_SESSION['pesan']['tipe']) ?> alert-dismissible fade show">

                <?= htmlspecialchars($_SESSION['pesan']['teks']) ?>

                <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
                </button>

            </div>

            <?php unset($_SESSION['pesan']); ?>

        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body">

                <?php if (!$query) : ?>

                    <div class="alert alert-danger">
                        Terjadi kesalahan saat mengambil data pemesanan.
                        <?php if ($stmt) : ?>
                            <?= htmlspecialchars($stmt->error) ?>
                        <?php else : ?>
                            <?= htmlspecialchars($koneksi->error) ?>
                        <?php endif; ?>
                    </div>

                <?php else : ?>

                    <div class="table-responsive">

                        <table class="table table-bordered table-striped align-middle">

                            <thead class="table-primary">
                                <tr>
                                    <th>No</th>
                                    <th>Nama Homestay</th>
                                    <th>Nama Kamar</th>
                                    <th>Check-in</th>
                                    <th>Check-out</th>
                                    <th>Jumlah Tamu</th>
                                    <th>Total Harga</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($query->num_rows > 0) : ?>

                                    <?php $no = 1; ?>

                                    <?php while ($row = $query->fetch_assoc()) : ?>

                                        <tr>

                                            <td><?= $no++ ?></td>

                                            <td>
                                                <strong>
                                                    <?= htmlspecialchars($row['nama_homestay']) ?>
                                                </strong>
                                                <br>
                                                <small class="text-muted">
                                                    <?= htmlspecialchars($row['alamat']) ?>
                                                </small>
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

                                                <?php if ($row['status'] == 'menunggu') : ?>

                                                    <span class="badge bg-warning text-dark">
                                                        Menunggu
                                                    </span>

                                                <?php elseif ($row['status'] == 'dikonfirmasi') : ?>

                                                    <span class="badge bg-success">
                                                        Dikonfirmasi
                                                    </span>

                                                <?php elseif ($row['status'] == 'ditolak') : ?>

                                                    <span class="badge bg-danger">
                                                        Ditolak
                                                    </span>

                                                <?php elseif ($row['status'] == 'selesai') : ?>

                                                    <span class="badge bg-primary">
                                                        Selesai
                                                    </span>

                                                <?php else : ?>

                                                    <span class="badge bg-secondary">
                                                        <?= htmlspecialchars($row['status']) ?>
                                                    </span>

                                                <?php endif; ?>

                                            </td>

                                        </tr>

                                    <?php endwhile; ?>

                                <?php else : ?>

                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">
                                            Anda belum memiliki pemesanan homestay.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>

<?php
if ($stmt) {
    $stmt->close();
}
?>
