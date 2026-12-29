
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

$id = (int)($_GET['id'] ?? 0);

if ($level == 'admin') {
    $query = $koneksi->prepare(
        "SELECT kamar.*, homestay.nama_homestay
         FROM kamar
         JOIN homestay ON kamar.homestay_id = homestay.id
         WHERE kamar.id = ?"
    );

    $query->bind_param("i", $id);

} else {
    $query = $koneksi->prepare(
        "SELECT kamar.*, homestay.nama_homestay
         FROM kamar
         JOIN homestay ON kamar.homestay_id = homestay.id
         WHERE kamar.id = ? AND homestay.pemilik_id = ?"
    );

    $query->bind_param("ii", $id, $id_user);
}

$query->execute();
$row = $query->get_result()->fetch_assoc();

if (!$row) {
    redirect('kelola_kamar.php', 'danger', 'Data kamar tidak ditemukan.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kamar</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4 mb-5">

    <div class="card shadow-sm">

        <div class="card-header bg-warning">
            <h4 class="mb-0">Edit Data Kamar</h4>
        </div>

        <div class="card-body">

            <?php if (isset($_SESSION['pesan'])): ?>
                <div class="alert alert-<?= htmlspecialchars($_SESSION['pesan']['tipe']) ?>">
                    <?= htmlspecialchars($_SESSION['pesan']['teks']) ?>
                </div>
                <?php unset($_SESSION['pesan']); ?>
            <?php endif; ?>

            <form action="proses_kamar.php" method="POST"
                  enctype="multipart/form-data">

                <input type="hidden" name="id_kamar"
                       value="<?= $row['id'] ?>">

                <div class="mb-3">
                    <label class="form-label">Homestay</label>
                    <input type="text" class="form-control"
                           value="<?= htmlspecialchars($row['nama_homestay']) ?>"
                           readonly>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nama Kamar</label>
                    <input type="text" name="nama_kamar"
                           class="form-control"
                           value="<?= htmlspecialchars($row['nama_kamar']) ?>"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Tipe Kamar</label>
                    <select name="tipe_kamar" class="form-select" required>

                        <?php
                        $tipe_kamar = ['Single', 'Double', 'Twin', 'Family', 'Deluxe'];

                        foreach ($tipe_kamar as $tipe):
                        ?>
                            <option value="<?= $tipe ?>"
                                <?= $row['tipe_kamar'] == $tipe ? 'selected' : '' ?>>
                                <?= $tipe ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Harga per Malam</label>
                        <input type="number" name="harga"
                               class="form-control"
                               value="<?= htmlspecialchars($row['harga']) ?>"
                               min="0" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Kapasitas Tamu</label>
                        <input type="number" name="kapasitas"
                               class="form-control"
                               value="<?= htmlspecialchars($row['kapasitas']) ?>"
                               min="1" required>
                    </div>

                </div>

                <div class="mb-3">
                    <label class="form-label">Fasilitas Kamar</label>
                    <textarea name="fasilitas" class="form-control"
                              rows="3"><?= htmlspecialchars($row['fasilitas'] ?? '') ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Status Kamar</label>

                    <select name="status" class="form-select" required>
                        <option value="tersedia"
                            <?= $row['status'] == 'tersedia' ? 'selected' : '' ?>>
                            Tersedia
                        </option>

                        <option value="terisi"
                            <?= $row['status'] == 'terisi' ? 'selected' : '' ?>>
                            Terisi
                        </option>

                        <option value="perbaikan"
                            <?= $row['status'] == 'perbaikan' ? 'selected' : '' ?>>
                            Perbaikan
                        </option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Foto Kamar Saat Ini</label>

                    <?php if (!empty($row['foto'])): ?>
                        <?= tampil_foto($row['foto'], '../foto_kamar', 180) ?>
                    <?php else: ?>
                        <p class="text-muted">Belum ada foto kamar.</p>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label class="form-label">Ganti Foto Kamar</label>
                    <input type="file" name="foto" class="form-control"
                           accept=".jpg,.jpeg,.png,.webp">

                    <small class="text-muted">
                        Kosongkan jika tidak ingin mengganti foto.
                    </small>
                </div>

                <hr>

                <button type="submit" name="update"
                        class="btn btn-warning">
                    Simpan Perubahan
                </button>

                <a href="kelola_kamar.php?homestay=<?= $row['homestay_id'] ?>"
                   class="btn btn-secondary">
                    Kembali
                </a>

            </form>

        </div>
    </div>

</div>

</body>
</html>
