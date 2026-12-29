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


if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    redirect('kelola_pemesanan.php', 'warning', 'Permintaan tidak valid.');
}

$id_pemesanan = (int) ($_POST['id_pemesanan'] ?? 0);
$status_baru = $_POST['status'] ?? '';

$status_valid = ['dikonfirmasi', 'ditolak', 'selesai'];

if ($id_pemesanan <= 0 || !in_array($status_baru, $status_valid)) {
    redirect('kelola_pemesanan.php', 'danger', 'Data pemesanan tidak valid.');
}

$stmt = $koneksi->prepare("
    SELECT pemesanan.status, homestay.pemilik_id
    FROM pemesanan
    INNER JOIN kamar ON pemesanan.kamar_id = kamar.id
    INNER JOIN homestay ON kamar.homestay_id = homestay.id
    WHERE pemesanan.id = ?
");

$stmt->bind_param("i", $id_pemesanan);
$stmt->execute();

$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$data) {
    redirect('kelola_pemesanan.php', 'danger', 'Data pemesanan tidak ditemukan.');
}

// Pemilik hanya boleh mengubah pemesanan homestay miliknya
if ($role == 'pemilik' && (int) $data['pemilik_id'] != $user_id) {
    redirect('kelola_pemesanan.php', 'danger', 'Anda tidak memiliki akses ke pemesanan ini.');
}

$status_lama = $data['status'];

$boleh_diubah = false;

if ($status_lama == 'menunggu' &&
    in_array($status_baru, ['dikonfirmasi', 'ditolak'])) {
    $boleh_diubah = true;
}

if ($status_lama == 'dikonfirmasi' && $status_baru == 'selesai') {
    $boleh_diubah = true;
}

if (!$boleh_diubah) {
    redirect('kelola_pemesanan.php', 'warning', 'Perubahan status tidak diperbolehkan.');
}

$update = $koneksi->prepare("
    UPDATE pemesanan
    SET status = ?
    WHERE id = ?
");

$update->bind_param("si", $status_baru, $id_pemesanan);

if ($update->execute()) {
    $update->close();

    redirect(
        'kelola_pemesanan.php',
        'success',
        'Status pemesanan berhasil diperbarui.'
    );
} else {
    $update->close();

    redirect(
        'kelola_pemesanan.php',
        'danger',
        'Status pemesanan gagal diperbarui.'
    );
}
?>
