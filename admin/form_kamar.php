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

$homestay_id = (int)($_GET['homestay'] ?? 0);

if ($level == 'admin') {
    $query = $koneksi->query(
        "SELECT id, nama_homestay FROM homestay ORDER BY nama_homestay"
    );
} else {
    $query = $koneksi->prepare(
        "SELECT id, nama_homestay FROM homestay
         WHERE pemilik_id = ? ORDER BY nama_homestay"
    );

    $query->bind_param("i", $id_user);
    $query->execute();

    $query = $query->get_result();
}

$homestay_valid = false;

if ($homestay_id > 0) {
    if ($level == 'admin') {
        $cek = $koneksi->prepare(
            "SELECT id FROM homestay WHERE id = ?"
        );
        $cek->bind_param("i", $homestay_id);
    } else {
        $cek = $koneksi->prepare(
            "SELECT id FROM homestay
             WHERE id = ? AND pemilik_id = ?"
        );
        $cek->bind_param("ii", $homestay_id, $id_user);
    }

    $cek->execute();
    $homestay_valid = $cek->get_result()->num_rows > 0;
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Kamar</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4 mb-5">

    <div class="card shadow-sm">

        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">Input Data Kamar</h4>
        </div>

        <div class="card-body">

            <?php if (isset($_SESSION['pesan'])): ?>
                <div class="alert alert-<?= htmlspecialchars($_SESSION['pesan']['tipe']) ?>">
                    <?= htmlspecialchars($_SESSION['pesan']['teks']) ?>
                </div>
                <?php unset($_SESSION['pesan']); ?>
            <?php endif; ?>

            <?php if ($query->num_rows == 0): ?>

                <div class="alert alert-warning">
                    Belum ada homestay. Tambahkan data homestay terlebih dahulu.
                </div>

                <a href="kelola_kamar.php" class="btn btn-secondary">
                    Kembali
                </a>

            <?php else: ?>

                <?php if ($homestay_id > 0 && !$homestay_valid): ?>
                    <div class="alert alert-danger">
                        Homestay tidak ditemukan atau bukan milik akun kamu.
                    </div>
                <?php else: ?>

                    <form action="proses_kamar.php" method="POST"
                          enctype="multipart/form-data">

                        <div class="mb-3">
                            <label class="form-label">Pilih Homestay</label>

                            <select name="homestay_id" class="form-select" required>
                                <option value="">-- Pilih Homestay --</option>

                                <?php while ($h = $query->fetch_assoc()): ?>
                                    <option value="<?= $h['id'] ?>"
                                        <?= $homestay_id == $h['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($h['nama_homestay']) ?>
                                    </option>
                                <?php endwhile; ?>

                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nama Kamar</label>
                            <input type="text" name="nama_kamar"
                                   class="form-control"
                                   placeholder="Contoh: Kamar 101"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tipe Kamar</label>
                            <select name="tipe_kamar" class="form-select" required>
                                <option value="">-- Pilih Tipe Kamar --</option>
                                <option value="Single">Single</option>
                                <option value="Double">Double</option>
                                <option value="Twin">Twin</option>
                                <option value="Family">Family</option>
                                <option value="Deluxe">Deluxe</option>
                            </select>
                        </div>

                        <div class="row">

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Harga per Malam</label>
                                <input type="number" name="harga"
                                       class="form-control"
                                       min="0" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Kapasitas Tamu</label>
                                <input type="number" name="kapasitas"
                                       class="form-control"
                                       min="1" required>
                            </div>

                        </div>

                        <div class="mb-3">
                            <label class="form-label">Fasilitas Kamar</label>
                            <textarea name="fasilitas"
                                      class="form-control"
                                      rows="3"
                                      placeholder="Contoh: AC, TV, WiFi, Kamar Mandi"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Status Kamar</label>
                            <select name="status" class="form-select" required>
                                <option value="tersedia">Tersedia</option>
                                <option value="terisi">Terisi</option>
                                <option value="perbaikan">Perbaikan</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Foto Kamar</label>
                            <input type="file" name="foto"
                                   class="form-control"
                                   accept=".jpg,.jpeg,.png,.webp">

                            <small class="text-muted">
                                Format JPG, PNG, JPEG, atau WEBP. Maksimal 2 MB.
                            </small>
                        </div>

                        <hr>

                        <button type="submit" name="simpan"
                                class="btn btn-primary">
                            Simpan Kamar
                        </button>

                        <a href="kelola_kamar.php?homestay=<?= $homestay_id ?>"
                           class="btn btn-secondary">
                            Kembali
                        </a>

                    </form>

                <?php endif; ?>

            <?php endif; ?>

        </div>
    </div>

</div>

</body>
</html>
