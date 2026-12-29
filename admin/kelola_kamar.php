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
$id_user = (int)$_SESSION['pengguna']['id'];

$filter = (int)($_GET['homestay'] ?? 0);

if ($level == 'admin') {
    $daftar_homestay = $koneksi->query(
        "SELECT id, nama_homestay FROM homestay ORDER BY nama_homestay"
    );
} else {
    $stmt_homestay = $koneksi->prepare(
        "SELECT id, nama_homestay FROM homestay
         WHERE pemilik_id = ? ORDER BY nama_homestay"
    );

    $stmt_homestay->bind_param("i", $id_user);
    $stmt_homestay->execute();

    $daftar_homestay = $stmt_homestay->get_result();
}

$sql = "SELECT kamar.*, homestay.nama_homestay
        FROM kamar
        JOIN homestay ON kamar.homestay_id = homestay.id
        WHERE 1 = 1";

$tipe = '';
$parameter = [];

if ($level == 'pemilik') {
    $sql .= " AND homestay.pemilik_id = ?";
    $tipe .= 'i';
    $parameter[] = $id_user;
}

if ($filter > 0) {
    $sql .= " AND kamar.homestay_id = ?";
    $tipe .= 'i';
    $parameter[] = $filter;
}

$sql .= " ORDER BY homestay.nama_homestay, kamar.id DESC";

$stmt = $koneksi->prepare($sql);

if (!empty($parameter)) {
    $stmt->bind_param($tipe, ...$parameter);
}

$stmt->execute();
$hasil = $stmt->get_result();

$no = 1;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kamar</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

    <div class="container mt-4 mb-5">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3>Kelola Data Kamar</h3>

            <a href="dashboard.php" class="btn btn-secondary">
                Kembali
            </a>
        </div>

        <?php if (isset($_SESSION['pesan'])): ?>
            <div class="alert alert-<?= htmlspecialchars($_SESSION['pesan']['tipe']) ?>">
                <?= htmlspecialchars($_SESSION['pesan']['teks']) ?>
            </div>
            <?php unset($_SESSION['pesan']); ?>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body">

                <form method="GET" class="row g-2 mb-3">

                    <div class="col-md-5">
                        <select name="homestay" class="form-select"
                            onchange="this.form.submit()">

                            <option value="0">Semua Homestay</option>

                            <?php while ($h = $daftar_homestay->fetch_assoc()): ?>
                                <option value="<?= $h['id'] ?>"
                                    <?= $filter == $h['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($h['nama_homestay']) ?>
                                </option>
                            <?php endwhile; ?>

                        </select>
                    </div>

                    <a href="input_kamar.php?homestay=<?= $filter ?>"
                        class="btn btn-success">
                        + Input Kamar
                    </a>
            </div>

            </form>

            <div class="table-responsive">

                <table class="table table-bordered table-striped table-hover align-middle">

                    <thead class="table-primary">
                        <tr>
                            <th>No</th>
                            <th>Foto</th>
                            <th>Homestay</th>
                            <th>Nama Kamar</th>
                            <th>Tipe Kamar</th>
                            <th>Harga</th>
                            <th>Kapasitas</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php while ($row = $hasil->fetch_assoc()): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td style="width: 110px">
                                    <?php if (!empty($row['foto']) && is_file(__DIR__ . '/../foto_kamar/' . $row['foto'])): ?>
                                        <img src="../foto_kamar/<?= htmlspecialchars($row['foto']) ?>"
                                            alt="Foto kamar" width="60" class="img-thumbnail">
                                    <?php else: ?>
                                        <span class="text-muted">Belum ada foto</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['nama_homestay']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['nama_kamar']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['tipe_kamar']) ?>
                                </td>

                                <td>
                                    <?= rupiah($row['harga']) ?>
                                </td>

                                <td>
                                    <?= (int)$row['kapasitas'] ?> Orang
                                </td>

                                <td>
                                    <?= badge_status($row['status']) ?>
                                </td>

                                <td>
                                    <a href="edit_kamar.php?id=<?= $row['id'] ?>"
                                        class="btn btn-warning btn-sm">
                                        Edit
                                    </a>

                                    <a href="hapus_kamar.php?id=<?= $row['id'] ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Yakin ingin menghapus kamar ini?')">
                                        Hapus
                                    </a>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                        <?php if ($hasil->num_rows == 0): ?>
                            <tr>
                                <td colspan="9" class="text-center">
                                    Belum ada data kamar.
                                </td>
                            </tr>
                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

    </div>

</body>

</html>