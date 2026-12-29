
<?php
require_once '../koneksi.php';

// Pastikan pengguna sudah login
if (!isset($_SESSION['pengguna'])) {
    redirect('../auth/login.php', 'warning', 'Silakan login terlebih dahulu.');
}

$role = $_SESSION['pengguna']['level'];
$user_id = (int) $_SESSION['pengguna']['id'];

// Hanya admin dan pemilik yang boleh membuka halaman ini
if (!in_array($role, ['admin', 'pemilik'])) {
    redirect('../index.php', 'danger', 'Anda tidak memiliki akses.');
}

// Mengambil ID pemesanan
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    redirect('kelola_pemesanan.php', 'danger', 'ID pemesanan tidak valid.');
}

// Mengambil detail pemesanan
$stmt = $koneksi->prepare("
    SELECT
        pemesanan.*,
        users.nama AS nama_penyewa,
        users.username,
        kamar.nama_kamar,
        kamar.tipe_kamar,
        kamar.harga,
        kamar.kapasitas,
        homestay.nama_homestay,
        homestay.alamat,
        homestay.pemilik_id
    FROM pemesanan
    INNER JOIN users ON pemesanan.penyewa_id = users.id
    INNER JOIN kamar ON pemesanan.kamar_id = kamar.id
    INNER JOIN homestay ON kamar.homestay_id = homestay.id
    WHERE pemesanan.id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$data) {
    redirect('kelola_pemesanan.php', 'danger', 'Data pemesanan tidak ditemukan.');
}

// Pemilik hanya dapat melihat pemesanan homestay miliknya
if ($role == 'pemilik' && (int) $data['pemilik_id'] != $user_id) {
    redirect('kelola_pemesanan.php', 'danger', 'Anda tidak memiliki akses.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pemesanan | Homestay</title>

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
            <h3>Detail Pemesanan</h3>
            <p class="text-muted mb-0">Informasi lengkap pemesanan homestay.</p>
        </div>

        <a href="kelola_pemesanan.php" class="btn btn-secondary">
            Kembali
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
            Informasi Pemesanan
        </div>

        <div class="card-body">

            <table class="table table-bordered align-middle">

                <tr>
                    <th width="35%">ID Pemesanan</th>
                    <td><?= (int) $data['id'] ?></td>
                </tr>

                <tr>
                    <th>Nama Penyewa</th>
                    <td><?= htmlspecialchars($data['nama_penyewa']) ?></td>
                </tr>

                <tr>
                    <th>Username</th>
                    <td><?= htmlspecialchars($data['username']) ?></td>
                </tr>

                <tr>
                    <th>Nama Homestay</th>
                    <td><?= htmlspecialchars($data['nama_homestay']) ?></td>
                </tr>

                <tr>
                    <th>Alamat Homestay</th>
                    <td><?= htmlspecialchars($data['alamat']) ?></td>
                </tr>

                <tr>
                    <th>Nama Kamar</th>
                    <td><?= htmlspecialchars($data['nama_kamar']) ?></td>
                </tr>

                <tr>
                    <th>Tipe Kamar</th>
                    <td><?= htmlspecialchars($data['tipe_kamar']) ?></td>
                </tr>

                <tr>
                    <th>Harga Kamar per Malam</th>
                    <td><?= rupiah($data['harga']) ?></td>
                </tr>

                <tr>
                    <th>Kapasitas Kamar</th>
                    <td><?= (int) $data['kapasitas'] ?> orang</td>
                </tr>

                <tr>
                    <th>Tanggal Check-in</th>
                    <td><?= date('d-m-Y', strtotime($data['tanggal_checkin'])) ?></td>
                </tr>

                <tr>
                    <th>Tanggal Check-out</th>
                    <td><?= date('d-m-Y', strtotime($data['tanggal_checkout'])) ?></td>
                </tr>

                <tr>
                    <th>Jumlah Tamu</th>
                    <td><?= (int) $data['jumlah_tamu'] ?> orang</td>
                </tr>

                <tr>
                    <th>Total Harga</th>
                    <td>
                        <strong class="text-success">
                            <?= rupiah($data['total_harga']) ?>
                        </strong>
                    </td>
                </tr>

                <tr>
                    <th>Status Pemesanan</th>
                    <td>
                        <?php if ($data['status'] == 'menunggu'): ?>
                            <span class="badge bg-warning text-dark">Menunggu</span>
                        <?php elseif ($data['status'] == 'dikonfirmasi'): ?>
                            <span class="badge bg-success">Dikonfirmasi</span>
                        <?php elseif ($data['status'] == 'ditolak'): ?>
                            <span class="badge bg-danger">Ditolak</span>
                        <?php elseif ($data['status'] == 'selesai'): ?>
                            <span class="badge bg-primary">Selesai</span>
                        <?php endif; ?>
                    </td>
                </tr>

                <tr>
                    <th>Tanggal Pemesanan</th>
                    <td>
                        <?= date('d-m-Y H:i', strtotime($data['created_at'])) ?>
                    </td>
                </tr>

            </table>

            <a href="kelola_pemesanan.php" class="btn btn-secondary">
                Kembali ke Daftar Pemesanan
            </a>

        </div>
    </div>

</div>

</body>
</html>
