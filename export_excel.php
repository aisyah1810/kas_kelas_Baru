<?php
session_start();
include 'koneksi.php';
function esc($k, $t) { return mysqli_real_escape_string($k, $t); }
function bulan_id($t) { return strtr($t, ['May' => 'Mei', 'Aug' => 'Agu', 'Oct' => 'Okt', 'Dec' => 'Des']); }
function tgl_id($d) { return bulan_id(date('d M Y', strtotime($d))); }
function label_periode($n) { return bulan_id(str_replace('Periode: ', '', $n)); }

$minggu_aktif = $_GET['minggu'] ?? '';
$m_esc        = esc($koneksi, $minggu_aktif);
$nama_file    = preg_replace('/[^A-Za-z0-9_-]+/', '_', label_periode($minggu_aktif));

// Beritahu browser bahwa file ini adalah Excel
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=Rekap_Kas_" . $nama_file . ".xls");
?>
<meta charset="UTF-8">
<h3>Rekapitulasi Pembayaran Uang Kas - <?= htmlspecialchars(label_periode($minggu_aktif)); ?></h3>
<br>
<table border="1">
    <thead>
        <tr>
            <th>No</th>
            <th>Nama Siswa</th>
            <th>Status Pembayaran</th>
            <th>Tanggal Bayar</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $no = 1;
        $data = mysqli_query($koneksi, "SELECT anggota.nama, rekap_mingguan.status, rekap_mingguan.tanggal_bayar
                                        FROM anggota
                                        JOIN rekap_mingguan ON anggota.id = rekap_mingguan.anggota_id
                                        WHERE rekap_mingguan.minggu_ke = '$m_esc'
                                        ORDER BY anggota.nama ASC");
        while ($row = mysqli_fetch_assoc($data)) {
        ?>
        <tr>
            <td><?= $no++; ?></td>
            <td><?= htmlspecialchars($row['nama']); ?></td>
            <td><?= $row['status']; ?></td>
            <td><?= $row['tanggal_bayar'] ? tgl_id($row['tanggal_bayar']) : '-'; ?></td>
        </tr>
        <?php } ?>
    </tbody>
</table>
