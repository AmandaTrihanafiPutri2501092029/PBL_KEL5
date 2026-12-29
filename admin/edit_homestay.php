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

$id = (int)($_GET['id'] ?? 0);

if ($_SESSION['pengguna']['level'] == 'admin') {
    $query = $koneksi->prepare(
        "SELECT * FROM homestay WHERE id = ?"
    );
    $query->bind_param("i", $id);
} else {
    $pemilik_id = (int)$_SESSION['pengguna']['id'];

    $query = $koneksi->prepare(
        "SELECT * FROM homestay WHERE id = ? AND pemilik_id = ?"
    );
    $query->bind_param("ii", $id, $pemilik_id);
}

$query->execute();
$row = $query->get_result()->fetch_assoc();

if (!$row) {
    redirect('kelola_homestay.php', 'danger', 'Data homestay tidak ditemukan.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Homestay</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4 mb-5">

    <div class="card shadow-sm">

        <div class="card-header bg-warning">
            <h4 class="mb-0">Edit Data Homestay</h4>
        </div>

        <div class="card-body">

            <form action="proses_homestay.php" method="POST" enctype="multipart/form-data">

                <input type="hidden" name="id_homestay"
                       value="<?= $row['id'] ?>">

                <div class="mb-3">
                    <label class="form-label">Nama Homestay</label>
                    <input type="text" name="nama_homestay"
                           class="form-control"
                           value="<?= htmlspecialchars($row['nama_homestay']) ?>"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" class="form-control"
                              rows="3" required><?= htmlspecialchars($row['alamat']) ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control"
                              rows="4"><?= htmlspecialchars($row['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Fasilitas</label>
                    <textarea name="fasilitas" class="form-control"
                              rows="3"><?= htmlspecialchars($row['fasilitas'] ?? '') ?></textarea>
                </div>

                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Latitude</label>
                        <input type="text" name="latitude"
                               class="form-control"
                               value="<?= htmlspecialchars($row['latitude'] ?? '') ?>">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Longitude</label>
                        <input type="text" name="longitude"
                               class="form-control"
                               value="<?= htmlspecialchars($row['longitude'] ?? '') ?>">
                    </div>

                </div>

                <div class="mb-3">
                    <label class="form-label">Status Homestay</label>

                    <select name="status" class="form-select" required>
                        <option value="aktif"
                            <?= $row['status'] == 'aktif' ? 'selected' : '' ?>>
                            Aktif
                        </option>

                        <option value="nonaktif"
                            <?= $row['status'] == 'nonaktif' ? 'selected' : '' ?>>
                            Nonaktif
                        </option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Foto Homestay Saat Ini</label>

                    <?php if (!empty($row['foto'])): ?>
                        <?= tampil_foto($row['foto'], '../foto_homestay', 180) ?>
                    <?php else: ?>
                        <p class="text-muted">Belum ada foto.</p>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label class="form-label">Ganti Foto Homestay</label>
                    <input type="file" name="foto"
                           class="form-control"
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

                <a href="kelola_homestay.php"
                   class="btn btn-secondary">
                    Kembali
                </a>

            </form>

        </div>
    </div>

</div>

</body>
</html>