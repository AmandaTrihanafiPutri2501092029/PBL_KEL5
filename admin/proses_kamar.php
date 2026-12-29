<?php
require_once '../koneksi.php';

if (!isset($_SESSION['pengguna'])) {
    redirect('../auth/login.php', 'danger', 'Silakan login terlebih dahulu!');
}

$role = $_SESSION['pengguna']['level'];
$user_id = (int) $_SESSION['pengguna']['id'];

if (!in_array($role, ['admin', 'pemilik'])) {
    redirect('../index.php', 'danger', 'Anda tidak memiliki akses!');
}

function cek_homestay($koneksi, $homestay_id, $role, $user_id)
{
    if ($role == 'admin') {
        $stmt = $koneksi->prepare(
            "SELECT id FROM homestay WHERE id = ?"
        );
        $stmt->bind_param("i", $homestay_id);
    } else {
        $stmt = $koneksi->prepare(
            "SELECT id FROM homestay
             WHERE id = ? AND pemilik_id = ?"
        );
        $stmt->bind_param("ii", $homestay_id, $user_id);
    }

    $stmt->execute();
    $hasil = $stmt->get_result();

    $ada = $hasil->num_rows > 0;

    $stmt->close();

    return $ada;
}

if (isset($_POST['simpan'])) {

    $homestay_id = (int) ($_POST['homestay_id'] ?? 0);
    $nama_kamar = trim($_POST['nama_kamar'] ?? '');
    $tipe_kamar = trim($_POST['tipe_kamar'] ?? '');
    $harga = (float) ($_POST['harga'] ?? 0);
    $kapasitas = (int) ($_POST['kapasitas'] ?? 0);
    $fasilitas = trim($_POST['fasilitas'] ?? '');
    $status = $_POST['status'] ?? '';

    if (
        $homestay_id <= 0 ||
        $nama_kamar == '' ||
        $tipe_kamar == '' ||
        $harga <= 0 ||
        $kapasitas <= 0 ||
        !in_array($status, ['tersedia', 'terisi', 'perbaikan'])
    ) {
        redirect(
            'input_kamar.php',
            'danger',
            'Data kamar belum lengkap atau tidak valid!'
        );
    }

    if (!cek_homestay($koneksi, $homestay_id, $role, $user_id)) {
        redirect(
            'input_kamar.php',
            'danger',
            'Homestay tidak ditemukan atau bukan milik Anda!'
        );
    }

    $error_foto = '';
    $foto = upload_foto(
        $_FILES['foto'] ?? [],
        'foto_kamar',
        $error_foto
    );

    if ($error_foto != '') {
        redirect('input_kamar.php', 'danger', $error_foto);
    }

    $stmt = $koneksi->prepare(
        "INSERT INTO kamar
        (homestay_id, nama_kamar, tipe_kamar, harga, kapasitas, fasilitas, status, foto)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "issdisss",
        $homestay_id,
        $nama_kamar,
        $tipe_kamar,
        $harga,
        $kapasitas,
        $fasilitas,
        $status,
        $foto
    );

    if ($stmt->execute()) {

        $stmt->close();

        redirect(
            'kelola_kamar.php?homestay=' . $homestay_id,
            'success',
            'Data kamar berhasil ditambahkan!'
        );

    } else {

        $stmt->close();

        if ($foto != '') {
            hapus_foto($foto, 'foto_kamar');
        }

        redirect(
            'input_kamar.php',
            'danger',
            'Data kamar gagal ditambahkan!'
        );
    }
}


elseif (isset($_POST['update'])) {

    $id_kamar = (int) ($_POST['id_kamar'] ?? 0);

    if ($id_kamar <= 0) {
        redirect('kelola_kamar.php', 'danger', 'ID kamar tidak valid!');
    }

    $stmt = $koneksi->prepare(
        "SELECT kamar.*, homestay.pemilik_id
         FROM kamar
         JOIN homestay ON kamar.homestay_id = homestay.id
         WHERE kamar.id = ?"
    );

    $stmt->bind_param("i", $id_kamar);
    $stmt->execute();

    $hasil = $stmt->get_result();
    $kamar_lama = $hasil->fetch_assoc();

    $stmt->close();

    if (!$kamar_lama) {
        redirect('kelola_kamar.php', 'danger', 'Data kamar tidak ditemukan!');
    }

    if (
        $role == 'pemilik' &&
        (int) $kamar_lama['pemilik_id'] != $user_id
    ) {
        redirect('kelola_kamar.php', 'danger', 'Anda tidak memiliki akses!');
    }

    $nama_kamar = trim($_POST['nama_kamar'] ?? '');
    $tipe_kamar = trim($_POST['tipe_kamar'] ?? '');
    $harga = (float) ($_POST['harga'] ?? 0);
    $kapasitas = (int) ($_POST['kapasitas'] ?? 0);
    $fasilitas = trim($_POST['fasilitas'] ?? '');
    $status = $_POST['status'] ?? '';

    $homestay_id = (int) $kamar_lama['homestay_id'];

    if (
        $nama_kamar == '' ||
        $tipe_kamar == '' ||
        $harga <= 0 ||
        $kapasitas <= 0 ||
        !in_array($status, ['tersedia', 'terisi', 'perbaikan'])
    ) {
        redirect(
            'edit_kamar.php?id=' . $id_kamar,
            'danger',
            'Data kamar belum lengkap atau tidak valid!'
        );
    }
    $foto = $kamar_lama['foto'];
    $foto_baru = false;

    if (
        isset($_FILES['foto']) &&
        $_FILES['foto']['error'] != UPLOAD_ERR_NO_FILE
    ) {

        $error_foto = '';

        $hasil_upload = upload_foto(
            $_FILES['foto'],
            'foto_kamar',
            $error_foto
        );

        if ($error_foto != '') {
            redirect(
                'edit_kamar.php?id=' . $id_kamar,
                'danger',
                $error_foto
            );
        }

        $foto = $hasil_upload;
        $foto_baru = true;
    }

    $stmt = $koneksi->prepare(
        "UPDATE kamar SET
            nama_kamar = ?,
            tipe_kamar = ?,
            harga = ?,
            kapasitas = ?,
            fasilitas = ?,
            status = ?,
            foto = ?
         WHERE id = ?"
    );

    $stmt->bind_param(
        "ssdisssi",
        $nama_kamar,
        $tipe_kamar,
        $harga,
        $kapasitas,
        $fasilitas,
        $status,
        $foto,
        $id_kamar
    );

    if ($stmt->execute()) {

        $stmt->close();

        if ($foto_baru && $kamar_lama['foto'] != '') {
            hapus_foto($kamar_lama['foto'], 'foto_kamar');
        }

        redirect(
            'kelola_kamar.php?homestay=' . $homestay_id,
            'success',
            'Data kamar berhasil diperbarui!'
        );

    } else {

        $stmt->close();

        if ($foto_baru) {
            hapus_foto($foto, 'foto_kamar');
        }

        redirect(
            'edit_kamar.php?id=' . $id_kamar,
            'danger',
            'Data kamar gagal diperbarui!'
        );
    }
}

else {
    redirect('kelola_kamar.php', 'warning', 'Permintaan tidak dikenali!');
}
?>
