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
$id_pengguna = (int)$_SESSION['pengguna']['id'];

$nama_homestay = trim($_POST['nama_homestay'] ?? '');
$alamat = trim($_POST['alamat'] ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');
$fasilitas = trim($_POST['fasilitas'] ?? '');
$latitude_input = trim($_POST['latitude'] ?? '');
$longitude_input = trim($_POST['longitude'] ?? '');
$status = $_POST['status'] ?? 'aktif';

if ($nama_homestay == '' || $alamat == '') {
    redirect('kelola_homestay.php', 'danger', 'Nama homestay dan alamat wajib diisi.');
}

if (!in_array($status, ['aktif', 'nonaktif'])) {
    redirect('kelola_homestay.php', 'danger', 'Status homestay tidak valid.');
}

if ($latitude_input !== '' && !is_numeric($latitude_input)) {
    redirect('kelola_homestay.php', 'danger', 'Latitude harus berupa angka.');
}

if ($longitude_input !== '' && !is_numeric($longitude_input)) {
    redirect('kelola_homestay.php', 'danger', 'Longitude harus berupa angka.');
}

$latitude = ($latitude_input === '') ? null : (float)$latitude_input;
$longitude = ($longitude_input === '') ? null : (float)$longitude_input;

if (isset($_POST['simpan'])) {


    if ($level == 'admin') {
        $pemilik_id = (int)($_POST['pemilik_id'] ?? 0);

        $cek = $koneksi->prepare(
            "SELECT id FROM users WHERE id = ? AND role = 'pemilik'"
        );
        $cek->bind_param("i", $pemilik_id);
        $cek->execute();

        if ($cek->get_result()->num_rows == 0) {
            redirect('form_homestay.php', 'danger', 'Pemilik tidak ditemukan.');
        }
    } else {
        $pemilik_id = $id_pengguna;
    }

    $error_foto = '';
    $foto = upload_foto(
        $_FILES['foto'] ?? [],
        'foto_homestay',
        $error_foto
    );

    if ($error_foto != '') {
        redirect('form_homestay.php', 'danger', $error_foto);
    }

    $query = $koneksi->prepare(
        "INSERT INTO homestay
        (pemilik_id, nama_homestay, alamat, deskripsi, fasilitas,
        latitude, longitude, status, foto)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    $query->bind_param(
        "issssddss",
        $pemilik_id,
        $nama_homestay,
        $alamat,
        $deskripsi,
        $fasilitas,
        $latitude,
        $longitude,
        $status,
        $foto
    );

    if ($query->execute()) {
        redirect('kelola_homestay.php', 'success', 'Homestay berhasil ditambahkan.');
    } else {
        if ($foto != '') {
            hapus_foto($foto, 'foto_homestay');
        }

        redirect('form_homestay.php', 'danger', 'Homestay gagal ditambahkan: ' . $query->error);
    }

} elseif (isset($_POST['update'])) {

    $id = (int)($_POST['id_homestay'] ?? 0);

    if ($level == 'admin') {
        $cek = $koneksi->prepare(
            "SELECT * FROM homestay WHERE id = ?"
        );
        $cek->bind_param("i", $id);
    } else {
        $cek = $koneksi->prepare(
            "SELECT * FROM homestay WHERE id = ? AND pemilik_id = ?"
        );
        $cek->bind_param("ii", $id, $id_pengguna);
    }

    $cek->execute();
    $homestay_lama = $cek->get_result()->fetch_assoc();

    if (!$homestay_lama) {
        redirect('kelola_homestay.php', 'danger', 'Data homestay tidak ditemukan.');
    }

    $foto = $homestay_lama['foto'];
    $foto_baru = '';

    if (isset($_FILES['foto']) &&
        $_FILES['foto']['error'] != UPLOAD_ERR_NO_FILE) {

        $error_foto = '';

        $foto_baru = upload_foto(
            $_FILES['foto'],
            'foto_homestay',
            $error_foto
        );

        if ($error_foto != '') {
            redirect('edit_homestay.php?id=' . $id, 'danger', $error_foto);
        }

        $foto = $foto_baru;
    }

    $query = $koneksi->prepare(
        "UPDATE homestay SET
        nama_homestay = ?,
        alamat = ?,
        deskripsi = ?,
        fasilitas = ?,
        latitude = ?,
        longitude = ?,
        status = ?,
        foto = ?
        WHERE id = ?"
    );

    $query->bind_param(
        "ssssddssi",
        $nama_homestay,
        $alamat,
        $deskripsi,
        $fasilitas,
        $latitude,
        $longitude,
        $status,
        $foto,
        $id
    );

    if ($query->execute()) {
    
        if ($foto_baru != '' && $homestay_lama['foto'] != '') {
            hapus_foto($homestay_lama['foto'], 'foto_homestay');
        }

        redirect('kelola_homestay.php', 'success', 'Data homestay berhasil diperbarui.');

    } else {

        if ($foto_baru != '') {
            hapus_foto($foto_baru, 'foto_homestay');
        }

        redirect('edit_homestay.php?id=' . $id, 'danger', 'Data homestay gagal diperbarui: ' . $query->error);
    }

} else {
    header('Location: kelola_homestay.php');
    exit;
}
?>
