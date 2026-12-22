<?php
session_start();
include 'koneksi.php';
if (empty($_SESSION['admin'])) { header("Location: index.php?login=1"); exit(); }
function esc($k, $t) { return mysqli_real_escape_string($k, $t); }

$id     = (int) ($_GET['id'] ?? 0);
$minggu = $_GET['minggu'] ?? '';
$query  = mysqli_query($koneksi, "SELECT * FROM anggota WHERE id = $id");
$siswa  = mysqli_fetch_assoc($query);

if (!$siswa) {
    header("Location: index.php?minggu=" . urlencode($minggu));
    exit();
}

$error_edit = '';
if (isset($_POST['update'])) {
    $nama_input = trim($_POST['nama'] ?? '');
    if ($nama_input === '') {
        $error_edit = 'Nama siswa tidak boleh kosong.';
    } else {
        $nama_baru = esc($koneksi, $nama_input);
        $update = mysqli_query($koneksi, "UPDATE anggota SET nama = '$nama_baru' WHERE id = $id");

        if ($update) {
            $_SESSION['flash'] = [
                'tipe'  => 'success',
                'pesan' => "Nama siswa berhasil diperbarui menjadi \"$nama_input\"."
            ];
            header("Location: index.php?minggu=" . urlencode($minggu));
            exit();
        } else {
            $error_edit = 'Gagal memperbarui nama siswa.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Nama Siswa</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="page-small">
    <div class="card">
        <h2>Edit nama anggota kelas</h2>
        <p class="meta">Ubah data nama anggota yang terdaftar pada rekap kas kelas.</p>

        <?php if ($error_edit !== '') { ?>
            <div class="alert"><?= htmlspecialchars($error_edit); ?></div>
        <?php } ?>

        <form action="" method="POST">
            <div class="form-group">
                <label>Nama lengkap siswa</label>
                <input type="text" name="nama" value="<?= htmlspecialchars($siswa['nama']); ?>" required autofocus>
            </div>
            <div class="row">
                <button type="submit" name="update" class="btn btn-indigo">Simpan Perubahan</button>
                <a href="index.php?minggu=<?= urlencode($minggu); ?>" class="btn btn-light">Batal</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>