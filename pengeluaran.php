<?php
session_start();
include 'koneksi.php';

$IURAN    = 5000; // samakan dengan index.php
$is_admin = !empty($_SESSION['admin']);

// Tabel dibuat otomatis saat halaman pertama kali dibuka
mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS pengeluaran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE NOT NULL,
    keterangan VARCHAR(150) NOT NULL,
    jumlah INT NOT NULL
)");

if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(16));
}

function rupiah($n) {
    return ($n < 0 ? '-' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');
}
function angka($koneksi, $sql) {
    $q = mysqli_query($koneksi, $sql);
    return $q ? (int) mysqli_fetch_row($q)[0] : 0;
}

$pemasukan   = $IURAN * angka($koneksi, "SELECT COUNT(*) FROM rekap_mingguan WHERE status = 'Sudah Bayar'");
$pengeluaran = angka($koneksi, "SELECT COALESCE(SUM(jumlah), 0) FROM pengeluaran");
$saldo       = $pemasukan - $pengeluaran;

/* ---------- Tambah & hapus (khusus admin) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$is_admin || !hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
        header('Location: index.php?login=1');
        exit();
    }

    if (isset($_POST['tambah'])) {
        $tanggal = $_POST['tanggal'] ?? '';
        $ket     = trim($_POST['keterangan'] ?? '');
        $jumlah  = (int) ($_POST['jumlah'] ?? 0);

        if ($tanggal === '' || $ket === '' || $jumlah <= 0) {
            $pesan = ['warning', 'Isi tanggal, keterangan, dan jumlah lebih dari 0.'];
        } elseif ($jumlah > $saldo) {
            $pesan = ['warning', 'Saldo tidak cukup. Saldo saat ini ' . rupiah($saldo) . '.'];
        } else {
            $st = mysqli_prepare($koneksi, "INSERT INTO pengeluaran (tanggal, keterangan, jumlah) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($st, 'ssi', $tanggal, $ket, $jumlah);
            $pesan = mysqli_stmt_execute($st)
                ? ['success', 'Pengeluaran berhasil dicatat.']
                : ['danger', 'Pengeluaran gagal disimpan.'];
        }
    } else {
        $id = (int) ($_POST['hapus'] ?? 0);
        mysqli_query($koneksi, "DELETE FROM pengeluaran WHERE id = $id");
        $pesan = ['danger', 'Catatan pengeluaran dihapus.'];
    }

    $_SESSION['pesan_keluar'] = $pesan;
    header('Location: pengeluaran.php');
    exit();
}

$pesan = $_SESSION['pesan_keluar'] ?? null;
unset($_SESSION['pesan_keluar']);
$data = mysqli_query($koneksi, "SELECT * FROM pengeluaran ORDER BY tanggal DESC, id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengeluaran Kas Kelas</title>
    <link rel="stylesheet" href="style.css?v=7">
</head>
<body>
<div class="container">

    <div class="hero">
        <img class="hero-img" src="foto_kelas.jpeg" alt="Foto kelas">
        <div class="hero-bottom">
            <div>
                <h1>Pengeluaran Kas Kelas</h1>
                <p>Catat dan pantau penggunaan uang kas.</p>
            </div>
            <div class="hero-actions">
                <?php if ($is_admin) { ?>
                    <span class="pill pill-green">Mode Admin</span>
                    <a href="index.php?logout=1" class="pill pill-white">Keluar</a>
                <?php } else { ?>
                    <span class="pill pill-dark">Lihat saja</span>
                    <a href="index.php?login=1" class="pill pill-white">Login admin</a>
                <?php } ?>
            </div>
        </div>
    </div>

    <div class="tabs">
        <a href="index.php" class="tab">Rekap Mingguan</a>
        <a href="index.php?tampil=bulanan" class="tab">Rekap Bulanan</a>
        <a href="pengeluaran.php" class="tab active">Pengeluaran</a>
    </div>

    <div class="card">
        <h3>Saldo kas</h3>
        <div class="total-box">
            <span>Sisa saldo</span>
            <strong><?= rupiah($saldo); ?></strong>
        </div>
        <p class="meta">
            Total pemasukan <b><?= rupiah($pemasukan); ?></b>,
            total pengeluaran <b><?= rupiah($pengeluaran); ?></b>.
        </p>
    </div>

    <?php if ($is_admin) { ?>
    <div class="card">
        <h3>Catat pengeluaran</h3>
        <form method="POST">
            <input type="hidden" name="token" value="<?= $_SESSION['token']; ?>">
            <label>Tanggal</label>
            <div class="row"><input type="date" name="tanggal" value="<?= date('Y-m-d'); ?>" required></div>
            <label class="mt">Keterangan</label>
            <div class="row"><input type="text" name="keterangan" maxlength="150" placeholder="Contoh: beli spidol" required></div>
            <label class="mt">Jumlah (Rp)</label>
            <div class="row">
                <input type="number" name="jumlah" min="1" placeholder="15000" required>
                <button type="submit" name="tambah" class="btn btn-indigo">Simpan</button>
            </div>
        </form>
    </div>
    <?php } ?>
        <div class="card" style="padding: 14px 0 0;">
        <div class="toolbar" style="justify-content: flex-end;">
            <div class="tools">
                <a href="export_excel_pengeluaran.php" class="btn btn-light btn-sm">Unduh Excel (.xls)</a>
                <a href="export_pdf_pengeluaran.php" target="_blank" class="btn btn-light btn-sm">Cetak / PDF</a>
            </div>
        </div>
        <div class="table-scroll">
        <div class="table-scroll">
        <table id="tabel" class="tabel-mingguan">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>Tanggal</th>
                    <th>Keterangan</th>
                    <th>Jumlah</th>
                    <?php if ($is_admin) { ?><th>Aksi</th><?php } ?>
                </tr>
            </thead>
            <tbody>
            <?php $no = 1; while ($data && ($r = mysqli_fetch_assoc($data))) { ?>
                <tr>
                    <td data-label="No"><?= $no++; ?></td>
                    <td data-label="Tanggal"><?= date('d/m/Y', strtotime($r['tanggal'])); ?></td>
                    <td data-label="Keterangan"><?= htmlspecialchars($r['keterangan']); ?></td>
                    <td data-label="Jumlah"><?= rupiah($r['jumlah']); ?></td>
                    <?php if ($is_admin) { ?>
                    <td data-label="Aksi">
                        <form method="POST" style="margin:0" onsubmit="return confirm('Hapus catatan ini?')">
                            <input type="hidden" name="token" value="<?= $_SESSION['token']; ?>">
                            <button type="submit" name="hapus" value="<?= (int) $r['id']; ?>" class="btn btn-sm btn-red">Hapus</button>
                        </form>
                    </td>
                    <?php } ?>
                </tr>
            <?php } ?>
            <?php if ($no === 1) { ?>
                <tr><td colspan="<?= $is_admin ? 5 : 4; ?>" class="empty">Belum ada pengeluaran.</td></tr>
            <?php } ?>
            </tbody>
        </table>
        </div>
    </div>

</div>

<?php if ($pesan) { ?>
<div class="toast-edge-stack" id="notif">
    <div class="toast-edge show is-<?= $pesan[0]; ?>" role="alert">
        <div class="toast-edge-body"><p class="toast-edge-desc"><?= htmlspecialchars($pesan[1]); ?></p></div>
    </div>
</div>
<script>setTimeout(function () { document.getElementById('notif').remove(); }, 4500);</script>
<?php } ?>
<script src="pagination.js"></script>
</body>
</html>