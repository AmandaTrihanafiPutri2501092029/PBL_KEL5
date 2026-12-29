
<?php
require_once '../koneksi.php';

// Pastikan pengguna sudah login
if (!isset($_SESSION['pengguna'])) {
    redirect(
        '../auth/login.php',
        'danger',
        'Silakan login terlebih dahulu!'
    );
}

$role = $_SESSION['pengguna']['level'];
$user_id = (int) $_SESSION['pengguna']['id'];

// Hanya admin dan pemilik yang boleh menghapus kamar
if (!in_array($role, ['admin', 'pemilik'])) {
    redirect(
        '../index.php',
        'danger',
        'Anda tidak memiliki akses!'
    );
}

// Ambil ID kamar
$id_kamar = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_kamar <= 0) {
    redirect(
        'kelola_kamar.php',
        'danger',
        'ID kamar tidak valid!'
    );
}

// Ambil data kamar dan pemilik homestay
$stmt = $koneksi->prepare(
    "SELECT kamar.*, homestay.pemilik_id
     FROM kamar
     JOIN homestay ON kamar.homestay_id = homestay.id
     WHERE kamar.id = ?"
);

$stmt->bind_param("i", $id_kamar);
$stmt->execute();

$hasil = $stmt->get_result();
$kamar = $hasil->fetch_assoc();

$stmt->close();

// Periksa apakah kamar ditemukan
if (!$kamar) {
    redirect(
        'kelola_kamar.php',
        'danger',
        'Data kamar tidak ditemukan!'
    );
}

// Pemilik hanya boleh menghapus kamar miliknya
if (
    $role == 'pemilik' &&
    (int) $kamar['pemilik_id'] != $user_id
) {
    redirect(
        'kelola_kamar.php',
        'danger',
        'Anda tidak memiliki akses!'
    );
}

$homestay_id = (int) $kamar['homestay_id'];

// Hapus data kamar
$stmt = $koneksi->prepare(
    "DELETE FROM kamar WHERE id = ?"
);

$stmt->bind_param("i", $id_kamar);

if ($stmt->execute()) {

    $stmt->close();

    // Hapus foto kamar jika ada
    if (!empty($kamar['foto'])) {
        hapus_foto($kamar['foto'], 'foto_kamar');
    }

    redirect(
        'kelola_kamar.php?homestay=' . $homestay_id,
        'success',
        'Data kamar berhasil dihapus!'
    );

} else {

    $stmt->close();

    redirect(
        'kelola_kamar.php?homestay=' . $homestay_id,
        'danger',
        'Data kamar gagal dihapus!'
    );
}
?>
