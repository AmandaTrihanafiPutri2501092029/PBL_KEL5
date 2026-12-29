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

$daftar_pemilik = [];

if ($_SESSION['pengguna']['level'] == 'admin') {
    $query_pemilik = mysqli_query(
        $koneksi,
        "SELECT id, nama FROM users WHERE role = 'pemilik' ORDER BY nama ASC"
    );

    while ($pemilik = mysqli_fetch_assoc($query_pemilik)) {
        $daftar_pemilik[] = $pemilik;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Homestay</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4 mb-5">

    <div class="card shadow-sm">

        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">Tambah Data Homestay</h4>
        </div>

        <div class="card-body">

            <?php if (isset($_SESSION['pesan'])): ?>
                <div class="alert alert-<?= htmlspecialchars($_SESSION['pesan']['tipe']) ?>">
                    <?= htmlspecialchars($_SESSION['pesan']['teks']) ?>
                </div>
                <?php unset($_SESSION['pesan']); ?>
            <?php endif; ?>

            <form action="proses_homestay.php" method="POST" enctype="multipart/form-data">

                <?php if ($_SESSION['pengguna']['level'] == 'admin'): ?>
                    <div class="mb-3">
                        <label class="form-label">Pemilik Homestay</label>

                        <select name="pemilik_id" class="form-select" required>
                            <option value="">-- Pilih Pemilik --</option>

                            <?php foreach ($daftar_pemilik as $pemilik): ?>
                                <option value="<?= $pemilik['id'] ?>">
                                    <?= htmlspecialchars($pemilik['nama']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>
                <?php endif; ?>

                <div class="mb-3">
                    <label class="form-label">Nama Homestay</label>
                    <input type="text" name="nama_homestay"
                           class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" class="form-control"
                              rows="3" required></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control"
                              rows="4"></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Fasilitas</label>
                    <textarea name="fasilitas" class="form-control"
                              rows="3"
                              placeholder="Contoh: WiFi, Parkir, AC"></textarea>
                </div>

                <div class="row">

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Latitude</label>
                        <input type="text" name="latitude"
                               class="form-control"
                               placeholder="Contoh: -0.9471">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Longitude</label>
                        <input type="text" name="longitude"
                               class="form-control"
                               placeholder="Contoh: 100.4172">
                    </div>

                </div>

                <div class="mb-3">
                    <label class="form-label">Status Homestay</label>
                    <select name="status" class="form-select" required>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Foto Homestay</label>
                    <input type="file" name="foto"
                           class="form-control"
                           accept=".jpg,.jpeg,.png,.webp">
                    <small class="text-muted">
                        Format JPG, PNG, JPEG, atau WEBP. Maksimal 2 MB.
                    </small>
                </div>

                <hr>

                <button type="submit" name="simpan" class="btn btn-primary">
                    Simpan Homestay
                </button>

                <a href="kelola_homestay.php" class="btn btn-secondary">
                    Kembali
                </a>

            </form>

        </div>
    </div>

</div>

</body>
</html>
