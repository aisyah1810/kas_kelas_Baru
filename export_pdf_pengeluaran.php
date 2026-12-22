<?php
session_start();
include 'koneksi.php';

$IURAN = 5000; // samakan dengan index.php & pengeluaran.php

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

$data = mysqli_query($koneksi, "SELECT * FROM pengeluaran ORDER BY tanggal DESC, id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pengeluaran Kas Kelas</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #111; margin: 20px; }
        h2, p { margin: 0 0 6px; }
        .sub { color: #555; margin-bottom: 14px; }
        .ringkasan { margin: 10px 0 14px; padding: 10px; border: 1px solid #ccc; background: #f9f9f9; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #333; padding: 6px 8px; }
        th { background: #f2f2f2; text-align: left; }
        .center { text-align: center; }
        .right { text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <h2>Laporan Pengeluaran Kas Kelas</h2>
    <p class="sub">Dicetak pada: <?= date('d/m/Y'); ?></p>

    <div class="ringkasan">
        Total Pemasukan: <b><?= rupiah($pemasukan); ?></b>  | 
        Total Pengeluaran: <b><?= rupiah($pengeluaran); ?></b>  | 
        Sisa Saldo: <b><?= rupiah($saldo); ?></b>
    </div>

    <table>
        <thead>
            <tr>
                <th class="center" style="width:40px;">No</th>
                <th style="width:110px;">Tanggal</th>
                <th>Keterangan</th>
                <th class="right" style="width:140px;">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            while ($data && ($r = mysqli_fetch_assoc($data))) {
            ?>
            <tr>
                <td class="center"><?= $no++; ?></td>
                <td><?= date('d/m/Y', strtotime($r['tanggal'])); ?></td>
                <td><?= htmlspecialchars($r['keterangan']); ?></td>
                <td class="right"><?= rupiah($r['jumlah']); ?></td>
            </tr>
            <?php } ?>
            <?php if ($no === 1) { ?>
            <tr>
                <td colspan="4" class="center">Belum ada pengeluaran.</td>
            </tr>
            <?php } ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3" class="right">Total Pengeluaran</th>
                <th class="right"><?= rupiah($pengeluaran); ?></th>
            </tr>
            <tr>
                <th colspan="3" class="right">Sisa Saldo Kas</th>
                <th class="right"><?= rupiah($saldo); ?></th>
            </tr>
        </tfoot>
    </table>
</body>
</html>