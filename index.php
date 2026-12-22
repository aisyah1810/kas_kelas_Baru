<?php
session_start();
include 'koneksi.php';

/* ---------- Fungsi bantu ---------- */
function esc($koneksi, $teks) {
    return mysqli_real_escape_string($koneksi, $teks);
}
function bulan_id($teks) {
    return strtr($teks, ['May' => 'Mei', 'Aug' => 'Agu', 'Oct' => 'Okt', 'Dec' => 'Des']);
}
function tgl_id($tgl) {
    return bulan_id(date('d M Y', strtotime($tgl)));
}
function label_periode($nama) {
    return bulan_id(str_replace('Periode: ', '', $nama));
}
function tgl_mulai_periode($nama) {
    $label = str_replace('Periode: ', '', $nama);
    $awal  = trim(explode(' s.d', $label)[0]);
    $awal  = strtr($awal, ['Mei' => 'May', 'Agu' => 'Aug', 'Okt' => 'Oct', 'Des' => 'Dec']);
    return strtotime($awal);
}
function set_flash($tipe, $pesan, $judul = '') {
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan, 'judul' => $judul];
}
function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
function redirect_minggu($minggu = '') {
    $url = ($minggu !== '') ? 'index.php?minggu=' . urlencode($minggu) : 'index.php';
    header("Location: $url");
    exit();
}
function nama_sudah_ada($koneksi, $nama, $kecuali_id = 0) {
    $n = esc($koneksi, mb_strtolower(trim($nama), 'UTF-8'));
    $sql = "SELECT id FROM anggota WHERE LOWER(TRIM(nama)) = '$n'";
    if ((int) $kecuali_id > 0) {
        $sql .= " AND id != " . (int) $kecuali_id;
    }
    $sql .= " LIMIT 1";
    $q = mysqli_query($koneksi, $sql);
    return $q && mysqli_num_rows($q) > 0;
}

$NAMA_BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
               'Agustus', 'September', 'Oktober', 'November', 'Desember'];

$is_admin = !empty($_SESSION['admin']);

/* ---------- Logout ---------- */
if (isset($_GET['logout'])) {
    unset($_SESSION['admin']);
    set_flash('info', 'Anda telah keluar dari mode admin.');
    redirect_minggu();
}

/* ---------- Login ---------- */
$ADMIN_PASSWORD = 'admin123'; // GANTI password ini sebelum dipakai!
$error_login = '';
if (isset($_POST['login'])) {
    if (hash_equals($ADMIN_PASSWORD, $_POST['password'] ?? '')) {
        $_SESSION['admin'] = true;
        set_flash('success', 'Berhasil login sebagai admin. Sekarang Anda dapat mengelola data kas.');
        redirect_minggu();
    }
    $error_login = 'Password salah.';
}
$tampil_login = !$is_admin && (isset($_GET['login']) || $error_login !== '');

/* ---------- Proteksi aksi khusus admin ---------- */
$aksi_admin = isset($_POST['tambah_minggu']) || isset($_GET['hapus_periode']) || isset($_POST['tambah_siswa'])
           || isset($_GET['hapus_siswa']) || isset($_GET['ubah_id']) || isset($_POST['tandai_semua_lunas'])
           || isset($_POST['batalkan_semua_lunas']) || isset($_POST['simpan_edit_siswa']);

if ($aksi_admin && !$is_admin) {
    header("Location: index.php?login=1");
    exit();
}

// 1. Tambah periode (otomatis 7 hari dari tanggal mulai)
if (isset($_POST['tambah_minggu']) && !empty($_POST['tanggal_mulai'])) {
    $ts = strtotime($_POST['tanggal_mulai']);
    if ($ts !== false) {
        $nama = "Periode: " . tgl_id(date('Y-m-d', $ts)) . " s.d " . tgl_id(date('Y-m-d', strtotime('+6 days', $ts)));
        $n    = esc($koneksi, $nama);
        $cek  = mysqli_query($koneksi, "SELECT id FROM periode_minggu WHERE nama_minggu = '$n' LIMIT 1");
        if ($cek && mysqli_num_rows($cek) === 0) {
            mysqli_query($koneksi, "INSERT INTO periode_minggu (nama_minggu) VALUES ('$n')");
            set_flash('success', "Periode baru ($nama) berhasil dibuat.");
        } else {
            set_flash('warning', "Periode $nama sudah ada sebelumnya.");
        }
        redirect_minggu($nama);
    }
}

// 2. Hapus periode
if (isset($_GET['hapus_periode'])) {
    $p = esc($koneksi, $_GET['hapus_periode']);
    mysqli_query($koneksi, "DELETE FROM rekap_mingguan WHERE minggu_ke = '$p'");
    mysqli_query($koneksi, "DELETE FROM periode_minggu WHERE nama_minggu = '$p'");
    set_flash('danger', 'Periode beserta data rekap pembayaran pada periode tersebut telah dihapus.');
    redirect_minggu();
}

// 3. Tambah siswa
if (isset($_POST['tambah_siswa'])) {
    $nama_bersih = trim($_POST['nama_siswa'] ?? '');
    if ($nama_bersih !== '') {
        if (nama_sudah_ada($koneksi, $nama_bersih)) {
            set_flash('warning', "Nama \"$nama_bersih\" sudah ada di daftar anggota kelas.", 'Nama Sudah Ada');
        } else {
            $nama = esc($koneksi, $nama_bersih);
            mysqli_query($koneksi, "INSERT INTO anggota (nama) VALUES ('$nama')");
            set_flash('success', "Anggota \"$nama_bersih\" berhasil ditambahkan.");
        }
    }
    redirect_minggu($_POST['minggu'] ?? '');
}

// 4. Hapus siswa
if (isset($_GET['hapus_siswa'])) {
    $id = (int) $_GET['hapus_siswa'];
    $q_nama = mysqli_query($koneksi, "SELECT nama FROM anggota WHERE id = $id LIMIT 1");
    $r_nama = $q_nama ? mysqli_fetch_assoc($q_nama) : null;
    $nama_dihapus = $r_nama ? $r_nama['nama'] : 'Anggota';

    mysqli_query($koneksi, "DELETE FROM rekap_mingguan WHERE anggota_id = $id");
    mysqli_query($koneksi, "DELETE FROM anggota WHERE id = $id");
    set_flash('danger', "Data siswa \"$nama_dihapus\" berhasil dihapus.");
    redirect_minggu($_GET['minggu'] ?? '');
}

// 5. Edit nama siswa inline
if (isset($_POST['simpan_edit_siswa'])) {
    $id_siswa      = (int) ($_POST['anggota_id'] ?? 0);
    $nama_baru_raw = trim($_POST['nama_edit'] ?? '');
    if ($id_siswa > 0 && $nama_baru_raw !== '') {
        if (nama_sudah_ada($koneksi, $nama_baru_raw, $id_siswa)) {
            set_flash('warning', "Nama \"$nama_baru_raw\" sudah ada di daftar anggota kelas.", 'Nama Sudah Ada');
        } else {
            $nama_baru_esc = esc($koneksi, $nama_baru_raw);
            $ok = mysqli_query($koneksi, "UPDATE anggota SET nama = '$nama_baru_esc' WHERE id = $id_siswa");
            if ($ok) {
                set_flash('success', "Nama siswa berhasil diperbarui menjadi \"$nama_baru_raw\".");
            } else {
                set_flash('danger', 'Gagal memperbarui nama siswa.');
            }
        }
    } else {
        set_flash('danger', 'Nama siswa tidak boleh kosong.');
    }
    redirect_minggu($_POST['minggu'] ?? '');
}

// 6. Ubah status bayar satuan
if (isset($_GET['ubah_id'])) {
    $id          = (int) $_GET['ubah_id'];
    $status_baru = (($_GET['status'] ?? '') === 'Belum Bayar') ? 'Sudah Bayar' : 'Belum Bayar';
    $tgl         = ($status_baru === 'Sudah Bayar') ? "'" . date('Y-m-d') . "'" : "NULL";
    mysqli_query($koneksi, "UPDATE rekap_mingguan SET status='$status_baru', tanggal_bayar=$tgl WHERE id=$id");
    set_flash('success', "Status pembayaran berhasil diubah menjadi \"$status_baru\".");
    redirect_minggu($_GET['minggu'] ?? '');
}

// 7. Tandai semua lunas untuk periode minggu aktif
if (isset($_POST['tandai_semua_lunas'])) {
    $minggu_post = esc($koneksi, $_POST['minggu'] ?? '');
    if ($minggu_post !== '') {
        $tgl_hari_ini = date('Y-m-d');
        mysqli_query($koneksi, "UPDATE rekap_mingguan SET status='Sudah Bayar', tanggal_bayar='$tgl_hari_ini' WHERE minggu_ke='$minggu_post' AND status='Belum Bayar'");
        $terdampak = mysqli_affected_rows($koneksi);
        if ($terdampak > 0) {
            set_flash('success', "$terdampak siswa pada minggu ini berhasil ditandai Sudah Bayar.");
        } else {
            set_flash('info', "Semua siswa pada minggu ini memang sudah berstatus Sudah Bayar.");
        }
    }
    redirect_minggu($_POST['minggu'] ?? '');
}

// 8. Batalkan semua lunas (reset minggu ini)
if (isset($_POST['batalkan_semua_lunas'])) {
    $minggu_post = esc($koneksi, $_POST['minggu'] ?? '');
    if ($minggu_post !== '') {
        mysqli_query($koneksi, "UPDATE rekap_mingguan SET status='Belum Bayar', tanggal_bayar=NULL WHERE minggu_ke='$minggu_post'");
        set_flash('danger', "Status pembayaran pada minggu ini direset menjadi Belum Bayar.");
    }
    redirect_minggu($_POST['minggu'] ?? '');
}

$flash  = get_flash();
$IURAN  = 5000;
$tampil = (($_GET['tampil'] ?? '') === 'bulanan') ? 'bulanan' : 'mingguan';

/* ---------- Ambil semua periode sekali saja (dipakai untuk dropdown & rekap bulanan) ---------- */
$semua_periode_arr = [];
$q_periode = mysqli_query($koneksi, "SELECT id, nama_minggu FROM periode_minggu ORDER BY id DESC");
if ($q_periode) {
    while ($row_p = mysqli_fetch_assoc($q_periode)) {
        $semua_periode_arr[] = $row_p;
    }
}

$minggu_aktif = $_GET['minggu'] ?? '';
if ($minggu_aktif === '' && !empty($semua_periode_arr)) {
    $minggu_aktif = $semua_periode_arr[0]['nama_minggu'];
}
$m_esc    = esc($koneksi, $minggu_aktif);
$q_minggu = urlencode($minggu_aktif);

/* ---------- Data Rekap Mingguan ---------- */
$rows_mingguan = [];
$total_siswa   = 0;
$sudah_bayar   = 0;
$belum_bayar   = 0;
$total_kas     = 0;
$persen        = 0;
$semua_lunas   = false;

if ($tampil === 'mingguan' && $minggu_aktif !== '') {
    // 1 QUERY SEKALIGUS untuk sinkronisasi semua siswa (menggantikan puluhan query loop!)
    mysqli_query($koneksi, "
        INSERT INTO rekap_mingguan (anggota_id, minggu_ke, status)
        SELECT a.id, '$m_esc', 'Belum Bayar'
        FROM anggota a
        LEFT JOIN rekap_mingguan r ON r.anggota_id = a.id AND r.minggu_ke = '$m_esc'
        WHERE r.id IS NULL
    ");

    // Ambil seluruh data tabel + hitung ringkasan langsung di PHP (hemat 2 query COUNT)
    $q_data = mysqli_query($koneksi, "
        SELECT anggota.id AS anggota_id, rekap_mingguan.id AS rekap_id, anggota.nama,
               rekap_mingguan.status, rekap_mingguan.tanggal_bayar
        FROM anggota
        JOIN rekap_mingguan ON anggota.id = rekap_mingguan.anggota_id
        WHERE rekap_mingguan.minggu_ke = '$m_esc'
        ORDER BY anggota.nama ASC
    ");

    if ($q_data) {
        while ($r = mysqli_fetch_assoc($q_data)) {
            $rows_mingguan[] = $r;
            if ($r['status'] === 'Sudah Bayar') {
                $sudah_bayar++;
            }
        }
    }

    $total_siswa = count($rows_mingguan);
    $belum_bayar = $total_siswa - $sudah_bayar;
    $total_kas   = $sudah_bayar * $IURAN;
    $persen      = $total_siswa > 0 ? round($sudah_bayar / $total_siswa * 100) : 0;
    $semua_lunas = ($total_siswa > 0 && $belum_bayar === 0);
}

/* ---------- Data Rekap Bulanan ---------- */
$bulan_list        = [];
$bulan_aktif       = '';
$baris_bulan       = [];
$periode_bulan     = [];
$jml_minggu        = 0;
$total_bayar_bulan = 0;
$total_kas_bulan   = 0;
$persen_bulan      = 0;
$target_bulan      = 0;

if ($tampil === 'bulanan') {
    foreach ($semua_periode_arr as $p) {
        $ts = tgl_mulai_periode($p['nama_minggu']);
        if (!$ts) continue;
        $key = date('Y-m', $ts);
        if (!isset($bulan_list[$key])) {
            $bulan_list[$key] = [
                'label'   => $NAMA_BULAN[(int) date('n', $ts)] . ' ' . date('Y', $ts),
                'periode' => []
            ];
        }
        $bulan_list[$key]['periode'][] = ['ts' => $ts, 'nama' => $p['nama_minggu']];
    }
    krsort($bulan_list);

    $bulan_aktif = $_GET['bulan'] ?? '';
    if (!empty($bulan_list) && !isset($bulan_list[$bulan_aktif])) {
        $keys = array_keys($bulan_list);
        $bulan_aktif = (string) $keys[0];
    }

    if ($bulan_aktif !== '' && isset($bulan_list[$bulan_aktif])) {
        $periode_bulan = $bulan_list[$bulan_aktif]['periode'];
        usort($periode_bulan, function ($a, $b) { return $a['ts'] <=> $b['ts']; });
        $jml_minggu = count($periode_bulan);

        $in = implode(',', array_map(function ($p) use ($koneksi) {
            return "'" . esc($koneksi, $p['nama']) . "'";
        }, $periode_bulan));

        $status_map = [];
        $qr = mysqli_query($koneksi, "SELECT anggota_id, minggu_ke, status FROM rekap_mingguan WHERE minggu_ke IN ($in)");
        if ($qr) {
            while ($r = mysqli_fetch_assoc($qr)) {
                $status_map[$r['anggota_id']][$r['minggu_ke']] = $r['status'];
            }
        }

        $qa = mysqli_query($koneksi, "SELECT id, nama FROM anggota ORDER BY nama ASC");
        if ($qa) {
            while ($a = mysqli_fetch_assoc($qa)) {
                $cells = [];
                $jml = 0;
                foreach ($periode_bulan as $p) {
                    $ok = (($status_map[$a['id']][$p['nama']] ?? '') === 'Sudah Bayar');
                    $cells[] = $ok;
                    if ($ok) $jml++;
                }
                $baris_bulan[] = ['nama' => $a['nama'], 'cells' => $cells, 'jml' => $jml];
                $total_bayar_bulan += $jml;
            }
        }

        $total_siswa_bulan = count($baris_bulan);
        $total_kas_bulan   = $total_bayar_bulan * $IURAN;
        $target_bulan      = $total_siswa_bulan * $jml_minggu;
        $persen_bulan      = $target_bulan > 0 ? round($total_bayar_bulan / $target_bulan * 100) : 0;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap Uang Kas Kelas</title>
    <link rel="stylesheet" href="style.css?v=7">
</head>
<body>
<div class="container">

    <!-- HERO -->
    <div class="hero">
        <img class="hero-img" src="foto_kelas.jpeg" alt="Foto kelas" loading="eager">
        <div class="hero-bottom">
            <div>
                <h1>Rekap Uang Kas Kelas</h1>
                <p>Kelola iuran, cek status pembayaran, dan unduh laporan keuangan.</p>
            </div>
            <div class="hero-actions">
                <?php if ($is_admin) { ?>
                    <span class="pill pill-green">Mode Admin</span>
                    <a href="index.php?logout=1" class="pill pill-white"
                       onclick="return confirm('Yakin ingin keluar dari mode admin?')">Keluar</a>
                <?php } else { ?>
                    <span class="pill pill-dark">Lihat saja</span>
                    <a href="index.php?login=1" id="btnLogin" class="pill pill-white">Login admin</a>
                <?php } ?>
            </div>
        </div>
    </div>

    <!-- TAB -->
    <div class="tabs">
        <a href="index.php<?= $q_minggu !== '' ? '?minggu=' . $q_minggu : ''; ?>" class="tab <?= $tampil === 'mingguan' ? 'active' : ''; ?>">Rekap Mingguan</a>
        <a href="index.php?tampil=bulanan" class="tab <?= $tampil === 'bulanan' ? 'active' : ''; ?>">Rekap Bulanan</a>
        <a href="pengeluaran.php" class="tab">Pengeluaran</a>
    </div>

<?php if ($tampil === 'mingguan') { ?>

    <?php if ($is_admin) { ?><div class="grid-2"><?php } ?>

    <!-- PERIODE -->
    <div class="card">
        <h3>Periode minggu</h3>
        <form method="GET" action="">
            <label>Pilih periode</label>
            <div class="row">
                <select name="minggu" onchange="this.form.submit()">
                    <?php if (empty($semua_periode_arr)) { ?>
                        <option value="">Belum ada periode</option>
                    <?php } else { ?>
                        <?php foreach ($semua_periode_arr as $m) { ?>
                            <option value="<?= htmlspecialchars($m['nama_minggu']); ?>" <?= ($minggu_aktif === $m['nama_minggu']) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars(label_periode($m['nama_minggu'])); ?>
                            </option>
                        <?php } ?>
                    <?php } ?>
                </select>
                <?php if ($is_admin && $minggu_aktif !== '') { ?>
                    <a href="index.php?hapus_periode=<?= $q_minggu; ?>" class="btn btn-red"
                       onclick="return confirm('Yakin menghapus periode ini? Data rekap pembayaran periode ini ikut terhapus.')">Hapus</a>
                <?php } ?>
            </div>
        </form>

        <?php if ($is_admin) { ?>
        <form method="POST" action="" class="mt">
            <label>Buat periode dari tanggal mulai</label>
            <div class="row">
                <input type="date" name="tanggal_mulai" required>
                <button type="submit" name="tambah_minggu" class="btn btn-indigo">Buat Periode</button>
            </div>
            <p class="hint">Periode otomatis berlaku 7 hari dari tanggal mulai.</p>
        </form>
        <?php } ?>
    </div>

    <?php if ($is_admin) { ?>
    <!-- ANGGOTA KELAS -->
    <div class="card">
        <h3>Anggota kelas</h3>
        <form method="POST" action="">
            <input type="hidden" name="minggu" value="<?= htmlspecialchars($minggu_aktif); ?>">
            <label>Tambah siswa baru</label>
            <div class="row">
                <input type="text" name="nama_siswa" placeholder="Nama lengkap siswa" required>
                <button type="submit" name="tambah_siswa" class="btn btn-green">Simpan</button>
            </div>
            <p class="hint">Siswa baru otomatis masuk ke tagihan periode yang sedang dipilih.</p>
        </form>
    </div>
    </div>

    <!-- IMPOR (hanya admin) -->
    <details class="card">
        <summary>Impor banyak siswa sekaligus</summary>
        <div class="collapse-body">
            <form method="POST" action="import.php">
                <label>Tempel daftar nama (satu nama per baris)</label>
                <textarea name="daftar_nama" placeholder="Adhika Muhamad Fahrezi
Aditya Raihan Firdaus
Adri Fauzan" required></textarea>
                <div class="mt"><button type="submit" name="import" class="btn btn-indigo">Proses Import</button></div>
            </form>
        </div>
    </details>
    <?php } ?>

    <!-- RINGKASAN MINGGUAN -->
    <div class="card">
        <div class="card-head-flex">
            <h3>Ringkasan keuangan</h3>
            <?php if ($is_admin && $minggu_aktif !== '' && $total_siswa > 0) { ?>
                <div class="row">
                    <?php if (!$semua_lunas) { ?>
                        <form method="POST" action="" style="margin:0"
                              onsubmit="return confirm('Tandai semua <?= $belum_bayar; ?> siswa yang belum bayar pada minggu ini menjadi Sudah Bayar?')">
                            <input type="hidden" name="minggu" value="<?= htmlspecialchars($minggu_aktif); ?>">
                            <button type="submit" name="tandai_semua_lunas" class="btn btn-green btn-sm">
                                Tandai Semua Lunas (<?= $belum_bayar; ?>)
                            </button>
                        </form>
                    <?php } else { ?>
                        <span class="badge badge-sudah">Semua Lunas Minggu Ini</span>
                        <form method="POST" action="" style="margin:0"
                              onsubmit="return confirm('Reset semua status pembayaran minggu ini menjadi Belum Bayar?')">
                            <input type="hidden" name="minggu" value="<?= htmlspecialchars($minggu_aktif); ?>">
                            <button type="submit" name="batalkan_semua_lunas" class="btn btn-light btn-sm">
                                Reset Minggu Ini
                            </button>
                        </form>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
        <p class="meta">Periode <b><?= $minggu_aktif !== '' ? htmlspecialchars(label_periode($minggu_aktif)) : '-'; ?></b> · iuran Rp <?= number_format($IURAN, 0, ',', '.'); ?> per mahasiswa.</p>
        <div class="total-box">
            <span>Total kas terkumpul</span>
            <strong>Rp <?= number_format($total_kas, 0, ',', '.'); ?></strong>
        </div>
        <div class="progress"><div style="width: <?= $persen; ?>%"></div></div>
        <div class="progress-text">
            <span class="ok"><?= $sudah_bayar; ?> sudah bayar</span> dari <?= $total_siswa; ?> mahasiswa,
            <span class="no"><?= $belum_bayar; ?> belum</span>
        </div>
    </div>

    <!-- TABEL MINGGUAN -->
    <div class="card" style="padding: 14px 0 0;">
        <div class="toolbar">
            <input type="text" id="cari" placeholder="Cari nama siswa ...">
            <div class="tools">
                <a href="export_excel.php?minggu=<?= $q_minggu; ?>" class="btn btn-light btn-sm">Unduh Excel (.xls)</a>
                <a href="export_pdf.php?minggu=<?= $q_minggu; ?>" target="_blank" class="btn btn-light btn-sm">Cetak / PDF</a>
            </div>
        </div>

        <div class="table-scroll">
        <table id="tabel" class="tabel-mingguan">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>Nama Siswa</th>
                    <th>Status</th>
                    <th>Tanggal bayar</th>
                    <?php if ($is_admin) { ?><th class="aksi-th">Aksi</th><?php } ?>
                </tr>
            </thead>
            <tbody>
            <?php
            $no = 1;
            if (!empty($rows_mingguan)) {
                foreach ($rows_mingguan as $row) {
                    $sudah = ($row['status'] === 'Sudah Bayar');
                    $aid   = (int) $row['anggota_id'];
            ?>
                <tr data-anggota-id="<?= $aid; ?>">
                    <td data-label="No"><?= $no++; ?></td>
                    <td data-label="Nama Siswa">
                        <span class="nama-tampil"><?= htmlspecialchars($row['nama']); ?></span>
                        <?php if ($is_admin) { ?>
                            <form method="POST" action="" class="inline-edit-form" style="display:none;">
                                <input type="hidden" name="minggu" value="<?= htmlspecialchars($minggu_aktif); ?>">
                                <input type="hidden" name="anggota_id" value="<?= $aid; ?>">
                                <input type="text" name="nama_edit" class="inline-edit-input"
                                       value="<?= htmlspecialchars($row['nama']); ?>" required>
                                <button type="submit" name="simpan_edit_siswa" class="btn btn-sm btn-indigo">Simpan</button>
                                <button type="button" class="btn btn-sm btn-light btn-batal-edit">Batal</button>
                            </form>
                        <?php } ?>
                    </td>
                    <td data-label="Status"><span class="badge <?= $sudah ? 'badge-sudah' : 'badge-belum'; ?>"><?= htmlspecialchars($row['status']); ?></span></td>
                    <td data-label="Tanggal bayar" class="c-tgl"><?= $row['tanggal_bayar'] ? tgl_id($row['tanggal_bayar']) : '-'; ?></td>
                    <?php if ($is_admin) { ?>
                    <td data-label="Aksi">
                        <div class="aksi">
                            <a class="btn btn-sm <?= $sudah ? 'btn-orange' : 'btn-indigo'; ?>"
                               href="index.php?minggu=<?= $q_minggu; ?>&ubah_id=<?= (int) $row['rekap_id']; ?>&status=<?= urlencode($row['status']); ?>">
                                <?= $sudah ? 'Batalkan' : 'Tandai Sudah'; ?>
                            </a>
                            <button type="button" class="btn btn-sm btn-light btn-edit-inline">Edit</button>
                            <a class="btn btn-sm btn-red"
                               href="index.php?minggu=<?= $q_minggu; ?>&hapus_siswa=<?= $aid; ?>"
                               onclick="return confirm('Yakin ingin menghapus <?= htmlspecialchars(addslashes($row['nama'])); ?> dari kelas?')">Hapus</a>
                        </div>
                    </td>
                    <?php } ?>
                </tr>
            <?php
                }
            } else {
            ?>
                <tr><td colspan="<?= $is_admin ? 5 : 4; ?>" class="empty">Belum ada data untuk periode ini.</td></tr>
            <?php } ?>
            </tbody>
        </table>
        </div>
    </div>

<?php } else { ?>

    <?php if (empty($bulan_list)) { ?>
        <div class="card"><p class="empty" style="padding:10px">Belum ada periode. Rekap bulanan akan muncul setelah ada periode mingguan.</p></div>
    <?php } else { ?>

    <!-- PILIH BULAN -->
    <div class="card">
        <h3>Periode bulan</h3>
        <form method="GET" action="">
            <input type="hidden" name="tampil" value="bulanan">
            <label>Pilih bulan</label>
            <select name="bulan" onchange="this.form.submit()">
                <?php foreach ($bulan_list as $key => $b) { ?>
                    <option value="<?= htmlspecialchars($key); ?>" <?= ($bulan_aktif === (string) $key) ? 'selected' : ''; ?>><?= htmlspecialchars($b['label']); ?></option>
                <?php } ?>
            </select>
            <p class="hint">Setiap periode mingguan dihitung ke bulan tanggal mulainya.</p>
        </form>
    </div>

    <!-- RINGKASAN BULANAN -->
    <div class="card">
        <h3>Ringkasan keuangan</h3>
        <p class="meta">Bulan <b><?= htmlspecialchars($bulan_list[$bulan_aktif]['label']); ?></b> · <?= $jml_minggu; ?> minggu · iuran Rp <?= number_format($IURAN, 0, ',', '.'); ?> per mahasiswa per minggu.</p>
        <div class="total-box">
            <span>Total kas terkumpul bulan ini</span>
            <strong>Rp <?= number_format($total_kas_bulan, 0, ',', '.'); ?></strong>
        </div>
        <div class="progress"><div style="width: <?= $persen_bulan; ?>%"></div></div>
        <div class="progress-text">
            <span class="ok"><?= $total_bayar_bulan; ?> pembayaran masuk</span> dari <?= $target_bulan; ?> yang seharusnya,
            <span class="no"><?= $target_bulan - $total_bayar_bulan; ?> belum</span>
        </div>
    </div>

    <!-- TABEL BULANAN -->
    <div class="card" style="padding: 14px 0 0;">
        <div class="toolbar">
            <input type="text" id="cari" placeholder="Cari nama siswa ...">
            <div class="tools">
                <a href="export_excel_bulanan.php?bulan=<?= urlencode($bulan_aktif); ?>" class="btn btn-light btn-sm">Unduh Excel (.xls)</a>
                <a href="export_pdf_bulanan.php?bulan=<?= urlencode($bulan_aktif); ?>" target="_blank" class="btn btn-light btn-sm">Cetak / PDF</a>
            </div>
        </div>

        <div class="table-scroll">
        <table id="tabel" class="tabel-bulanan">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>Nama Siswa</th>
                    <?php foreach ($periode_bulan as $i => $p) { ?>
                        <th class="center" title="<?= htmlspecialchars(label_periode($p['nama'])); ?>">Minggu <?= $i + 1; ?></th>
                    <?php } ?>
                    <th>Total dibayar</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $no = 1;
            foreach ($baris_bulan as $b) {
                if ($b['jml'] === $jml_minggu && $jml_minggu > 0) { $kelas = 'badge-sudah'; $teks = 'Lunas'; }
                elseif ($b['jml'] === 0)                           { $kelas = 'badge-belum'; $teks = 'Belum bayar'; }
                else                                               { $kelas = 'badge-sebagian'; $teks = $b['jml'] . ' dari ' . $jml_minggu . ' minggu'; }
            ?>
                <tr>
                    <td data-label="No"><?= $no++; ?></td>
                    <td data-label="Nama Siswa"><span class="nama-tampil"><?= htmlspecialchars($b['nama']); ?></span></td>
                    <?php foreach ($b['cells'] as $i => $ok) {
                        $label_m = 'Minggu ' . ($i + 1) . ' (' . label_periode($periode_bulan[$i]['nama']) . ')';
                    ?>
                        <td class="center" data-label="<?= htmlspecialchars($label_m); ?>">
                            <span class="badge <?= $ok ? 'badge-sudah' : 'badge-belum'; ?>"><?= $ok ? '✔' : '✕'; ?></span>
                        </td>
                    <?php } ?>
                    <td data-label="Total dibayar">Rp <?= number_format($b['jml'] * $IURAN, 0, ',', '.'); ?></td>
                    <td data-label="Status"><span class="badge <?= $kelas; ?>"><?= $teks; ?></span></td>
                </tr>
            <?php } ?>
            <?php if (empty($baris_bulan)) { ?>
                <tr><td colspan="<?= $jml_minggu + 4; ?>" class="empty">Belum ada data siswa.</td></tr>
            <?php } ?>
            </tbody>
        </table>
        </div>

        <p class="hint" style="padding: 12px 16px 14px; margin: 0;">
            <?php foreach ($periode_bulan as $i => $p) { ?>
                <b>Minggu <?= $i + 1; ?>:</b> <?= htmlspecialchars(label_periode($p['nama'])); ?><?= $i < $jml_minggu - 1 ? ' · ' : ''; ?>
            <?php } ?>
        </p>
    </div>

    <?php } ?>

<?php } ?>

</div>

<?php if (!$is_admin) { ?>
<!-- POPUP LOGIN -->
<div class="modal-backdrop <?= $tampil_login ? 'show' : ''; ?>" id="modalLogin">
    <div class="modal">
        <h3>Login admin</h3>
        <p class="modal-sub">Masukkan password untuk mengubah data kas.</p>
        <?php if ($error_login) { ?><div class="alert"><?= htmlspecialchars($error_login); ?></div><?php } ?>
        <form method="POST" action="index.php">
            <input type="hidden" name="login" value="1">
            <label>Password</label>
            <input type="password" name="password" id="pw" required>
            <div class="modal-actions">
                <a href="index.php" class="btn btn-light" id="btnBatal">Batal</a>
                <button type="submit" class="btn btn-indigo">Masuk</button>
            </div>
        </form>
    </div>
</div>
<?php } ?>

<script>
    function tampilNotif(pesan, tipe, judulCustom) {
        tipe = tipe || 'info';

        var stack = document.getElementById('toastEdgeStack');
        if (!stack) {
            stack = document.createElement('div');
            stack.id = 'toastEdgeStack';
            stack.className = 'toast-edge-stack';
            document.body.appendChild(stack);
        }

        var judul = judulCustom || 'Informasi';
        var ikon  = 'i';
        if (tipe === 'danger') {
            judul = judulCustom || 'Peringatan / Hapus';
            ikon  = '!';
        } else if (tipe === 'success') {
            judul = judulCustom || 'Berhasil';
            ikon  = '✓';
        } else if (tipe === 'warning') {
            judul = judulCustom || 'Perhatian';
            ikon  = '!';
        }

        var el = document.createElement('div');
        el.className = 'toast-edge is-' + tipe;
        el.setAttribute('role', 'alert');

        el.innerHTML =
            '<span class="toast-edge-icon">' + ikon + '</span>' +
            '<div class="toast-edge-body">' +
                '<div class="toast-edge-title"></div>' +
                '<p class="toast-edge-desc"></p>' +
            '</div>' +
            '<button type="button" class="toast-edge-close" aria-label="Tutup">×</button>';

        el.querySelector('.toast-edge-title').textContent = judul;
        el.querySelector('.toast-edge-desc').textContent = pesan;

        function tutup() {
            el.classList.remove('show');
            setTimeout(function () {
                if (el.parentElement) el.remove();
            }, 200);
        }

        el.querySelector('.toast-edge-close').addEventListener('click', tutup);
        stack.appendChild(el);

        requestAnimationFrame(function () {
            el.classList.add('show');
        });

        setTimeout(tutup, 4500);
    }

    <?php if (!empty($flash)) { ?>
    window.addEventListener('DOMContentLoaded', function () {
        tampilNotif(
            <?= json_encode($flash['pesan']); ?>,
            <?= json_encode($flash['tipe']); ?>,
            <?= json_encode($flash['judul'] ?? ''); ?>
        );
    });
    <?php } ?>

    // Pencarian nama langsung tanpa reload (dengan cache DOM agar ringan)
    var cari = document.getElementById('cari');
    if (cari) {
        var daftarBaris = Array.prototype.map.call(
            document.querySelectorAll('#tabel tbody tr'),
            function (tr) {
                var namaEl = tr.querySelector('.nama-tampil');
                var teks = namaEl ? namaEl.textContent : (tr.children[1] ? tr.children[1].textContent : '');
                return { tr: tr, nama: teks.toLowerCase(), isEmpty: tr.querySelector('.empty') !== null };
            }
        );

        cari.addEventListener('input', function () {
            var kata = this.value.toLowerCase().trim();
            for (var i = 0; i < daftarBaris.length; i++) {
                if (daftarBaris[i].isEmpty) continue;
                daftarBaris[i].tr.style.display = (daftarBaris[i].nama.indexOf(kata) > -1) ? '' : 'none';
            }
        });
    }

    // Edit nama siswa inline di baris tabel (Event Delegation - 1 listener saja)
    var tabel = document.getElementById('tabel');
    function tutupSemuaEdit() {
        if (!tabel) return;
        tabel.querySelectorAll('tbody tr').forEach(function (tr) {
            var span = tr.querySelector('.nama-tampil');
            var form = tr.querySelector('.inline-edit-form');
            var btnEdit = tr.querySelector('.btn-edit-inline');
            if (span && form && form.style.display !== 'none') {
                form.style.display = 'none';
                span.style.display = '';
            }
            if (btnEdit) btnEdit.disabled = false;
        });
    }

    if (tabel) {
        tabel.addEventListener('click', function (e) {
            var btnEdit = e.target.closest('.btn-edit-inline');
            if (btnEdit) {
                var tr = btnEdit.closest('tr');
                if (!tr) return;
                tutupSemuaEdit();
                var span = tr.querySelector('.nama-tampil');
                var form = tr.querySelector('.inline-edit-form');
                var input = tr.querySelector('.inline-edit-input');
                if (span && form && input) {
                    span.style.display = 'none';
                    form.style.display = 'flex';
                    btnEdit.disabled = true;
                    input.value = span.textContent.trim();
                    input.focus();
                    input.select();
                }
                return;
            }

            if (e.target.closest('.btn-batal-edit')) {
                tutupSemuaEdit();
            }
        });
    }

    // Popup login
    var modal = document.getElementById('modalLogin');
    var pw = document.getElementById('pw');
    var btnLogin = document.getElementById('btnLogin');
    var btnBatal = document.getElementById('btnBatal');

    function bukaLogin() { if (modal && pw) { modal.classList.add('show'); pw.focus(); } }
    function tutupLogin() { if (modal) { modal.classList.remove('show'); } }

    if (btnLogin) btnLogin.addEventListener('click', function (e) { e.preventDefault(); bukaLogin(); });
    if (btnBatal) btnBatal.addEventListener('click', function (e) { e.preventDefault(); tutupLogin(); });
    if (modal) {
        modal.addEventListener('click', function (e) { if (e.target === modal) tutupLogin(); });
        if (modal.classList.contains('show') && pw) pw.focus();
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            tutupSemuaEdit();
            tutupLogin();
        }
    });
</script>
<script src="pagination.js"></script>
</body>
</html>