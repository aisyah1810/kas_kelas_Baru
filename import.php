<?php
session_start();
include 'koneksi.php';
if (empty($_SESSION['admin'])) { header("Location: index.php?login=1"); exit(); }
function esc($k, $t) { return mysqli_real_escape_string($k, $t); }

if (isset($_POST['import'])) {
    $jumlah_masuk = 0;

    foreach (preg_split('/\r\n|\r|\n/', $_POST['daftar_nama']) as $baris) {
        $nama_bersih = trim($baris);
        if ($nama_bersih === '') continue;

        $nama_aman = esc($koneksi, $nama_bersih);
        // Lewati nama yang sudah ada
        $cek = mysqli_query($koneksi, "SELECT id FROM anggota WHERE nama = '$nama_aman'");
        if (mysqli_num_rows($cek) == 0) {
            mysqli_query($koneksi, "INSERT INTO anggota (nama) VALUES ('$nama_aman')");
            $jumlah_masuk++;
        }
    }

    echo "<script>alert('Berhasil mengimpor $jumlah_masuk nama siswa sekaligus!'); window.location='index.php';</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Import Banyak Siswa Sekaligus</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="page-small">
    <div class="card">
        <h2>Import daftar siswa sekaligus</h2>
        <ol class="steps">
            <li>Buka daftar absen atau daftar nama siswa kelasmu (di Excel atau Notepad).</li>
            <li>Salin semua nama tersebut.</li>
            <li>Tempel di kotak di bawah ini, satu nama per baris.</li>
            <li>Klik tombol <b>Proses Import</b>.</li>
        </ol>
        <form action="" method="POST">
            <div class="form-group">
                <label>Daftar nama siswa (1 baris = 1 nama)</label>
                <textarea name="daftar_nama" rows="10" placeholder="Contoh:&#10;Aisyah Suci&#10;Budi Santoso&#10;Siti Aminah" required></textarea>
            </div>
            <div class="row">
                <button type="submit" name="import" class="btn btn-indigo">Proses Import</button>
                <a href="index.php" class="btn btn-light">Kembali</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>
