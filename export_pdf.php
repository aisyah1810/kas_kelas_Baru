<?php
session_start();
include 'koneksi.php';
function esc($k, $t) { return mysqli_real_escape_string($k, $t); }
function bulan_id($t) { return strtr($t, ['May' => 'Mei', 'Aug' => 'Agu', 'Oct' => 'Okt', 'Dec' => 'Des']); }
function tgl_id($d) { return bulan_id(date('d M Y', strtotime($d))); }
function label_periode($n) { return bulan_id(str_replace('Periode: ', '', $n)); }

$minggu_aktif = $_GET['minggu'] ?? '';
$m_esc        = esc($koneksi, $minggu_aktif);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan PDF - <?= htmlspecialchars(label_periode($minggu_aktif)); ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; color: #333; }
        h2, h4 { text-align: center; margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #333; padding: 8px 12px; text-align: left; font-size: 14px; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body onload="window.print()">

    <h2>LAPORAN KAS KELAS</h2>
    <h4>Periode: <?= htmlspecialchars(label_periode($minggu_aktif)); ?></h4>

    <table>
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

</body>
</html>
