<?php
include '../koneksi.php';
session_start();
$nama = $_SESSION['nama'] ?? 'Admin';

// Ambil periode laporan
$periode = $_GET['periode'] ?? 'mingguan';
switch ($periode) {
  case 'bulanan':
    $tanggal_awal = date('Y-m-01');
    $tanggal_akhir = date('Y-m-t');
    break;
  case 'tahunan':
    $tanggal_awal = date('Y-01-01');
    $tanggal_akhir = date('Y-12-31');
    break;
  default:
    $tanggal_awal = date('Y-m-d', strtotime('-7 days'));
    $tanggal_akhir = date('Y-m-d');
}

// Ambil data transaksi
$q_transaksi = mysqli_query($koneksi, "
  SELECT kode_transaksi, tanggal_transaksi, total_harga, status_transaksi 
  FROM transaksi 
  WHERE DATE(tanggal_transaksi) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
  ORDER BY tanggal_transaksi DESC
");

$total_penjualan = 0;
if (mysqli_num_rows($q_transaksi) > 0) {
  mysqli_data_seek($q_transaksi, 0);
  while ($row = mysqli_fetch_assoc($q_transaksi)) {
    $total_penjualan += $row['total_harga'];
  }
  mysqli_data_seek($q_transaksi, 0);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cetak Laporan Penjualan - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <style>
    @media print {
      @page {
        margin: 15mm;
        size: A4 portrait;
      }
      body {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
      }
      .no-print {
        display: none !important;
      }
    }
  </style>
</head>
<body class="bg-white text-gray-800" onload="setTimeout(() => window.print(), 500)">
  <div class="max-w-4xl mx-auto py-6">
    <!-- HEADER -->
    <div class="text-center border-b-2 border-blue-600 pb-4 mb-4">
      <h1 class="text-2xl font-bold text-blue-700 uppercase">Toko Sembako Sejahtera</h1>
      <p class="text-sm">Jl. Perintis Kemerdekaan, Makassar | Telp: 0812-3456-7890</p>
      <h2 class="text-lg font-semibold mt-2">Laporan Penjualan (<?= ucfirst($periode) ?>)</h2>
      <p class="text-sm text-gray-600">
        Periode: <?= date('d M Y', strtotime($tanggal_awal)) ?> - <?= date('d M Y', strtotime($tanggal_akhir)) ?><br>
        Dicetak oleh: <?= htmlspecialchars($nama) ?> | <?= date('d M Y, H:i') ?>
      </p>
    </div>

    <!-- TABEL DATA -->
    <table class="w-full text-sm border border-gray-300 mb-6">
      <thead>
        <tr class="bg-blue-100 text-blue-800">
          <th class="py-2 px-3 border text-center">No</th>
          <th class="py-2 px-3 border text-left">Kode Transaksi</th>
          <th class="py-2 px-3 border text-left">Tanggal Transaksi</th>
          <th class="py-2 px-3 border text-right">Total Harga</th>
          <th class="py-2 px-3 border text-center">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (mysqli_num_rows($q_transaksi) > 0): ?>
          <?php $no = 1; while ($row = mysqli_fetch_assoc($q_transaksi)): ?>
            <tr class="hover:bg-gray-50">
              <td class="border px-3 py-2 text-center"><?= $no++ ?></td>
              <td class="border px-3 py-2"><?= htmlspecialchars($row['kode_transaksi']) ?></td>
              <td class="border px-3 py-2"><?= date('d M Y, H:i', strtotime($row['tanggal_transaksi'])) ?></td>
              <td class="border px-3 py-2 text-right">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
              <td class="border px-3 py-2 text-center"><?= htmlspecialchars($row['status_transaksi']) ?></td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr>
            <td colspan="5" class="text-center py-4 text-gray-500">Tidak ada transaksi dalam periode ini.</td>
          </tr>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr class="bg-blue-50 font-semibold">
          <td colspan="3" class="border px-3 py-2 text-right">Total Penjualan:</td>
          <td class="border px-3 py-2 text-right text-blue-700">Rp <?= number_format($total_penjualan, 0, ',', '.') ?></td>
          <td class="border px-3 py-2"></td>
        </tr>
      </tfoot>
    </table>

    <!-- TANDA TANGAN -->
    <div class="flex justify-between text-sm mt-10">
      <div>
        <p><strong>Admin:</strong> <?= htmlspecialchars($nama) ?></p>
        <p><strong>Tanggal Cetak:</strong> <?= date('d M Y') ?></p>
      </div>
      <div class="text-center">
        <p><strong>Mengetahui,</strong></p>
        <p class="mt-12 font-semibold underline">Pimpinan Toko</p>
      </div>
    </div>

    <!-- TOMBOL CETAK -->
    <div class="text-center mt-6 no-print">
      <button onclick="window.print()" 
        class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-md">
        🖨️ Cetak Sekarang
      </button>
    </div>
  </div>
</body>
</html>
