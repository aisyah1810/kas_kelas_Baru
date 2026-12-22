<?php
session_start();
include 'koneksi.php';

function esc($k, $t) { return mysqli_real_escape_string($k, $t); }
function bulan_id($t) { return strtr($t, ['May' => 'Mei', 'Aug' => 'Agu', 'Oct' => 'Okt', 'Dec' => 'Des']); }
function label_periode($n) { return bulan_id(str_replace('Periode: ', '', $n)); }
function tgl_mulai_periode($nama) {
    $label = str_replace('Periode: ', '', $nama);
    $awal  = trim(explode(' s.d', $label)[0]);
    $awal  = strtr($awal, ['Mei' => 'May', 'Agu' => 'Aug', 'Okt' => 'Oct', 'Des' => 'Dec']);
    return strtotime($awal);
}

$NAMA_BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
               'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$IURAN = 5000;
$bulan_aktif = $_GET['bulan'] ?? '';

$periode_bulan = [];
$q_periode = mysqli_query($koneksi, "SELECT nama_minggu FROM periode_minggu ORDER BY id ASC");
if ($q_periode) {
    while ($p = mysqli_fetch_assoc($q_periode)) {
        $ts = tgl_mulai_periode($p['nama_minggu']);
        if (!$ts) continue;
        if (date('Y-m', $ts) === $bulan_aktif) {
            $periode_bulan[] = ['ts' => $ts, 'nama' => $p['nama_minggu']];
        }
    }
}
usort($periode_bulan, function ($a, $b) { return $a['ts'] <=> $b['ts']; });
$jml_minggu = count($periode_bulan);

$label_bulan = $bulan_aktif;
if ($bulan_aktif !== '' && preg_match('/^(\d{4})-(\d{2})$/', $bulan_aktif, $m)) {
    $label_bulan = $NAMA_BULAN[(int)$m[2]] . ' ' . $m[1];
}

$status_map = [];
if ($jml_minggu > 0) {
    $in = implode(',', array_map(function ($p) use ($koneksi) {
        return "'" . esc($koneksi, $p['nama']) . "'";
    }, $periode_bulan));
    $qr = mysqli_query($koneksi, "SELECT anggota_id, minggu_ke, status FROM rekap_mingguan WHERE minggu_ke IN ($in)");
    if ($qr) {
        while ($r = mysqli_fetch_assoc($qr)) {
            $status_map[$r['anggota_id']][$r['minggu_ke']] = $r['status'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Kas Bulanan - <?= htmlspecialchars($label_bulan); ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #111; margin: 20px; }
        h2, p { margin: 0 0 6px; }
        .sub { color: #555; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #333; padding: 6px 8px; }
        th { background: #f2f2f2; text-align: left; }
        .center { text-align: center; }
        .ok { color: #15803d; font-weight: bold; }
        .no { color: #b91c1c; font-weight: bold; }
        .catatan { margin-top: 10px; font-size: 11px; color: #444; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <h2>Rekapitulasi Pembayaran Uang Kas Bulanan</h2>
    <p class="sub">Bulan: <b><?= htmlspecialchars($label_bulan); ?></b> · <?= $jml_minggu; ?> minggu · Iuran Rp <?= number_format($IURAN, 0, ',', '.'); ?>/minggu</p>

    <table>
        <thead>
            <tr>
                <th class="center" style="width:36px;">No</th>
                <th>Nama Siswa</th>
                <?php foreach ($periode_bulan as $i => $p) { ?>
                    <th class="center">M<?= $i + 1; ?></th>
                <?php } ?>
                <th>Total Dibayar</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            $total_semua_kas = 0;
            $qa = mysqli_query($koneksi, "SELECT id, nama FROM anggota ORDER BY nama ASC");
            if ($qa) {
                while ($a = mysqli_fetch_assoc($qa)) {
                    $jml = 0;
            ?>
            <tr>
                <td class="center"><?= $no++; ?></td>
                <td><?= htmlspecialchars($a['nama']); ?></td>
                <?php foreach ($periode_bulan as $p) {
                    $ok = (($status_map[$a['id']][$p['nama']] ?? '') === 'Sudah Bayar');
                    if ($ok) $jml++;
                ?>
                    <td class="center <?= $ok ? 'ok' : 'no'; ?>"><?= $ok ? '✔' : '✕'; ?></td>
                <?php }
                    $total_orang = $jml * $IURAN;
                    $total_semua_kas += $total_orang;
                    if ($jml === $jml_minggu && $jml_minggu > 0) { $teks = 'Lunas'; }
                    elseif ($jml === 0) { $teks = 'Belum bayar'; }
                    else { $teks = $jml . ' dari ' . $jml_minggu . ' minggu'; }
                ?>
                <td>Rp <?= number_format($total_orang, 0, ',', '.'); ?></td>
                <td><?= $teks; ?></td>
            </tr>
            <?php } } ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="<?= $jml_minggu + 2; ?>" style="text-align:right;">Total Kas Terkumpul Bulan Ini</th>
                <th colspan="2">Rp <?= number_format($total_semua_kas, 0, ',', '.'); ?></th>
            </tr>
        </tfoot>
    </table>

    <p class="catatan">
        <?php foreach ($periode_bulan as $i => $p) { ?>
            <b>M<?= $i + 1; ?>:</b> <?= htmlspecialchars(label_periode($p['nama'])); ?><?= $i < $jml_minggu - 1 ? ' · ' : ''; ?>
        <?php } ?>
    </p>
</body>
</html>