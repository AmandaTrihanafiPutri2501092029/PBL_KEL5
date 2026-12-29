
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

$id_user = (int) $_SESSION['pengguna']['id'];

$error = '';
$kamar_id = isset($_GET['kamar']) ? (int) $_GET['kamar'] : 0;

// Proses pemesanan
if (isset($_POST['pesan'])) {

    $kamar_id = (int) ($_POST['kamar_id'] ?? 0);
    $checkin = trim($_POST['tanggal_checkin'] ?? '');
    $checkout = trim($_POST['tanggal_checkout'] ?? '');
    $jumlah_tamu = (int) ($_POST['jumlah_tamu'] ?? 0);

    // Periksa ID kamar
    if ($kamar_id <= 0) {
        $error = 'Silakan pilih kamar terlebih dahulu.';
    } else {

        // Periksa kamar yang dipilih
        $stmt = $koneksi->prepare(
            "SELECT kamar.*, homestay.status AS status_homestay
             FROM kamar
             INNER JOIN homestay ON kamar.homestay_id = homestay.id
             WHERE kamar.id = ?
             AND kamar.status = 'tersedia'
             AND homestay.status = 'aktif'"
        );

        if (!$stmt) {
            $error = 'Terjadi kesalahan saat memeriksa kamar.';
        } else {

            $stmt->bind_param("i", $kamar_id);
            $stmt->execute();

            $kamar = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$kamar) {
                $error = 'Kamar tidak tersedia atau homestay sudah tidak aktif.';
            } elseif ($checkin == '' || $checkout == '') {
                $error = 'Tanggal check-in dan check-out wajib diisi.';
            } elseif (
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkin) ||
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkout)
            ) {
                $error = 'Format tanggal tidak valid.';
            } elseif (
                strtotime($checkin) === false ||
                strtotime($checkout) === false ||
                date('Y-m-d', strtotime($checkin)) != $checkin ||
                date('Y-m-d', strtotime($checkout)) != $checkout
            ) {
                $error = 'Tanggal yang dimasukkan tidak valid.';
            } elseif ($checkin < date('Y-m-d')) {
                $error = 'Tanggal check-in tidak boleh sebelum hari ini.';
            } elseif ($checkout <= $checkin) {
                $error = 'Tanggal check-out harus setelah check-in.';
            } elseif (
                $jumlah_tamu < 1 ||
                $jumlah_tamu > (int) $kamar['kapasitas']
            ) {
                $error = 'Jumlah tamu melebihi kapasitas kamar.';
            } else {

                // Hitung jumlah malam
                $tanggal_awal = new DateTime($checkin);
                $tanggal_akhir = new DateTime($checkout);

                $jumlah_malam = $tanggal_awal->diff($tanggal_akhir)->days;

                // Hitung total harga
                $total_harga = $jumlah_malam * (float) $kamar['harga'];

                // Periksa bentrok tanggal pemesanan
                $cek = $koneksi->prepare(
                    "SELECT id FROM pemesanan
                     WHERE kamar_id = ?
                     AND status IN ('menunggu', 'dikonfirmasi')
                     AND tanggal_checkin < ?
                     AND tanggal_checkout > ?"
                );

                if (!$cek) {
                    $error = 'Terjadi kesalahan saat memeriksa jadwal kamar.';
                } else {

                    $cek->bind_param("iss", $kamar_id, $checkout, $checkin);
                    $cek->execute();

                    $hasil_cek = $cek->get_result();

                    if ($hasil_cek->num_rows > 0) {

                        $error = 'Kamar sudah dipesan pada tanggal tersebut. Silakan pilih tanggal lain.';

                    } else {

                        // Simpan pemesanan
                        $status = 'menunggu';

                        $simpan = $koneksi->prepare(
                            "INSERT INTO pemesanan
                            (penyewa_id, kamar_id, tanggal_checkin,
                             tanggal_checkout, jumlah_tamu, total_harga, status)
                            VALUES (?, ?, ?, ?, ?, ?, ?)"
                        );

                        if (!$simpan) {
                            $error = 'Terjadi kesalahan saat menyiapkan data pemesanan.';
                        } else {

                            $simpan->bind_param(
                                "iissids",
                                $id_user,
                                $kamar_id,
                                $checkin,
                                $checkout,
                                $jumlah_tamu,
                                $total_harga,
                                $status
                            );

                            if ($simpan->execute()) {

                                $simpan->close();
                                $cek->close();

                                redirect(
                                    'status_pemesanan.php',
                                    'success',
                                    'Pemesanan berhasil dikirim. Silakan tunggu konfirmasi.'
                                );

                            } else {
                                $error = 'Pemesanan gagal disimpan: ' . $simpan->error;
                            }

                            $simpan->close();
                        }
                    }

                    $cek->close();
                }
            }
        }
    }
}

// Ambil daftar kamar tersedia
$query = "SELECT kamar.*, homestay.nama_homestay
          FROM kamar
          INNER JOIN homestay ON kamar.homestay_id = homestay.id
          WHERE kamar.status = 'tersedia'
          AND homestay.status = 'aktif'
          ORDER BY homestay.nama_homestay ASC";

$result = $koneksi->query($query);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pemesanan Kamar</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">

            <a class="navbar-brand fw-bold" href="dashboard.php">
                Homestay
            </a>

            <div class="ms-auto">
                <a href="lihat_kamar.php" class="btn btn-light btn-sm">
                    Kembali
                </a>
            </div>

        </div>
    </nav>

    <div class="container mt-4 mb-5">

        <div class="card shadow-sm border-0">

            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">Form Pemesanan Kamar</h4>
            </div>

            <div class="card-body p-4">

                <?php if ($error != '') : ?>
                    <div class="alert alert-danger">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if (!$result) : ?>

                    <div class="alert alert-danger">
                        Gagal mengambil daftar kamar:
                        <?= htmlspecialchars($koneksi->error) ?>
                    </div>

                <?php else : ?>

                    <form method="POST">

                        <div class="mb-3">
                            <label class="form-label">Pilih Kamar</label>

                            <select name="kamar_id" class="form-select" required>

                                <option value="">-- Pilih Kamar --</option>

                                <?php while ($row = $result->fetch_assoc()) : ?>

                                    <option value="<?= (int) $row['id'] ?>"
                                        <?= $kamar_id == $row['id'] ? 'selected' : '' ?>>

                                        <?= htmlspecialchars($row['nama_homestay']) ?>
                                        -
                                        <?= htmlspecialchars($row['nama_kamar']) ?>
                                        (<?= rupiah($row['harga']) ?>/malam)

                                    </option>

                                <?php endwhile; ?>

                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tanggal Check-in</label>

                            <input type="date"
                                name="tanggal_checkin"
                                class="form-control"
                                min="<?= date('Y-m-d') ?>"
                                value="<?= htmlspecialchars($_POST['tanggal_checkin'] ?? '') ?>"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tanggal Check-out</label>

                            <input type="date"
                                name="tanggal_checkout"
                                class="form-control"
                                min="<?= date('Y-m-d') ?>"
                                value="<?= htmlspecialchars($_POST['tanggal_checkout'] ?? '') ?>"
                                required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Jumlah Tamu</label>

                            <input type="number"
                                name="jumlah_tamu"
                                class="form-control"
                                min="1"
                                value="<?= htmlspecialchars($_POST['jumlah_tamu'] ?? '1') ?>"
                                required>
                        </div>

                        <button type="submit" name="pesan" class="btn btn-success">
                            Kirim Pemesanan
                        </button>

                        <a href="dashboard.php" class="btn btn-secondary">
                            Batal
                        </a>

                    </form>

                <?php endif; ?>

            </div>
        </div>

    </div>

</body>

</html>
