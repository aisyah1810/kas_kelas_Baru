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

$nama_file = 'Laporan_Pengeluaran_Kas_' . date('Y-m-d') . '.xls';
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=" . $nama_file);

$data = mysqli_query($koneksi, "SELECT * FROM pengeluaran ORDER BY tanggal DESC, id DESC");
?>
<meta charset="UTF-8">
<h3>Laporan Pengeluaran Kas Kelas</h3>
<p>Dicetak pada: <?= date('d/m/Y'); ?></p>
<p>
    Total Pemasukan: <b><?= rupiah($pemasukan); ?></b> |
    Total Pengeluaran: <b><?= rupiah($pengeluaran); ?></b> |
    Sisa Saldo: <b><?= rupiah($saldo); ?></b>
</p>
<br>
<table border="1">
    <thead>
        <tr>
            <th>No</th>
            <th>Tanggal</th>
            <th>Keterangan</th>
            <th>Jumlah</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $no = 1;
        while ($data && ($r = mysqli_fetch_assoc($data))) {
        ?>
        <tr>
            <td><?= $no++; ?></td>
            <td><?= date('d/m/Y', strtotime($r['tanggal'])); ?></td>
            <td><?= htmlspecialchars($r['keterangan']); ?></td>
            <td><?= rupiah($r['jumlah']); ?></td>
        </tr>
        <?php } ?>
        <?php if ($no === 1) { ?>
        <tr>
            <td colspan="4" style="text-align:center;">Belum ada pengeluaran.</td>
        </tr>
        <?php } ?>
    </tbody>
    <tfoot>
        <tr>
            <th colspan="3" style="text-align:right;">Total Pengeluaran</th>
            <th style="text-align:left;"><?= rupiah($pengeluaran); ?></th>
        </tr>
        <tr>
            <th colspan="3" style="text-align:right;">Sisa Saldo Kas</th>
            <th style="text-align:left;"><?= rupiah($saldo); ?></th>
        </tr>
    </tfoot>
</table>