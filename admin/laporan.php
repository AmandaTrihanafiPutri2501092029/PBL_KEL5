<?php
require '../koneksi.php';

if (!isset($_SESSION['pengguna'])) {
    header('Location: ../auth/login.php');
    exit;
}

if (!in_array($_SESSION['pengguna']['level'], ['admin', 'pemilik'])) {
    header('Location: ../index.php');
    exit;
}

$level = $_SESSION['pengguna']['level'];
$id_user = (int) $_SESSION['pengguna']['id'];

$sql = "SELECT
            pemesanan.*,
            users.nama AS nama_penyewa,
            kamar.nama_kamar,
            homestay.nama_homestay
        FROM pemesanan
        JOIN users ON pemesanan.penyewa_id = users.id
        JOIN kamar ON pemesanan.kamar_id = kamar.id
        JOIN homestay ON kamar.homestay_id = homestay.id";

if ($level == 'pemilik') {
    $sql .= " WHERE homestay.pemilik_id = ?";
}

$sql .= " ORDER BY pemesanan.id DESC";

$stmt = $koneksi->prepare($sql);

if ($level == 'pemilik') {
    $stmt->bind_param("i", $id_user);
}

$stmt->execute();
$hasil = $stmt->get_result();

$no = 1;
$total_pemesanan = 0;
$total_pendapatan = 0;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pemesanan</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

    <div class="container mt-4 mb-5">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3>Laporan Pemesanan</h3>

            <a href="dashboard.php" class="btn btn-secondary">
                Kembali
            </a>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">

                <h5 class="mb-3">Data Pemesanan Homestay</h5>

                <div class="table-responsive">

                    <table class="table table-bordered table-striped table-hover align-middle">

                        <thead class="table-primary">
                            <tr>
                                <th>No</th>
                                <th>Nama Penyewa</th>
                                <th>Homestay</th>
                                <th>Nama Kamar</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Jumlah Tamu</th>
                                <th>Total Harga</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php while ($row = $hasil->fetch_assoc()): ?>

                                <?php
                                $total_pemesanan++;
                                $total_pendapatan += (float) $row['total_harga'];
                                ?>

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
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['tanggal_checkin']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row['tanggal_checkout']) ?>
                                    </td>

                                    <td>
                                        <?= (int) $row['jumlah_tamu'] ?> Orang
                                    </td>

                                    <td>
                                        <?= rupiah($row['total_harga']) ?>
                                    </td>

                                    <td>
                                        <?= badge_status($row['status']) ?>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                            <?php if ($total_pemesanan == 0): ?>
                                <tr>
                                    <td colspan="9" class="text-center">
                                        Belum ada data pemesanan.
                                    </td>
                                </tr>
                            <?php endif; ?>

                        </tbody>

                        <tfoot class="table-light">
                            <tr>
                                <th colspan="7" class="text-end">
                                    Total Pemesanan
                                </th>
                                <th colspan="2">
                                    <?= $total_pemesanan ?> Pemesanan
                                </th>
                            </tr>

                            <tr>
                                <th colspan="7" class="text-end">
                                    Total Nilai Pemesanan
                                </th>
                                <th colspan="2">
                                    <?= rupiah($total_pendapatan) ?>
                                </th>
                            </tr>
                        </tfoot>

                    </table>

                </div>

            </div>
        </div>

    </div>

</body>

</html>
