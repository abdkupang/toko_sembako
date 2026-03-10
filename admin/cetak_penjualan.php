<?php
session_start();
include '../koneksi.php';

// Hanya admin yang boleh akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
  header("Location: ../login.php");
  exit;
}

$nama = $_SESSION['nama_lengkap'];
$tanggal_hari_ini = date('Y-m-d');

// Ambil data transaksi hari ini
$q_penjualan = $koneksi->query("
  SELECT 
    t.kode_transaksi,
    u.nama_lengkap AS pelanggan,
    t.tanggal_transaksi,
    t.total_harga,
    t.dibayar,
    t.kembalian,
    t.metode_pembayaran,
    t.status_transaksi
  FROM transaksi t
  JOIN user u ON t.id_user = u.id_user
  WHERE DATE(t.tanggal_transaksi) = '$tanggal_hari_ini'
  ORDER BY t.tanggal_transaksi DESC
");

// Total harian
$q_total = $koneksi->query("
  SELECT 
    COUNT(*) AS total_transaksi,
    COALESCE(SUM(total_harga), 0) AS total_pendapatan
  FROM transaksi
  WHERE DATE(tanggal_transaksi) = '$tanggal_hari_ini'
");
$data_total = $q_total->fetch_assoc();
$total_transaksi = $data_total['total_transaksi'];
$total_pendapatan = $data_total['total_pendapatan'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cetak Laporan Penjualan Harian</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <style>
    @media print {
      @page { size: A4 portrait; margin: 12mm; }
      .no-print { display: none !important; }
      body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
    .struk-border {
      border: 2px dashed #16a34a;
      padding: 1rem;
      border-radius: 0.5rem;
    }
  </style>
</head>
<body class="bg-white text-gray-800" onload="setTimeout(() => window.print(), 800)">

  <div class="max-w-3xl mx-auto mt-6 p-6 struk-border shadow-sm">
    <!-- Header toko -->
    <div class="text-center border-b border-green-600 pb-3 mb-4">
      <h1 class="text-2xl font-bold text-green-700 uppercase tracking-wide">Toko Sembako Sejahtera</h1>
      <p class="text-sm text-gray-600">Jl. Perintis Kemerdekaan, Makassar</p>
      <p class="text-xs text-gray-500">Telp: 0812-3456-7890</p>
      <h2 class="text-lg font-semibold mt-2 text-green-700">Laporan Penjualan Harian</h2>
      <p class="text-xs text-gray-500">Tanggal: <?= date('d F Y') ?> | Dicetak oleh: <?= htmlspecialchars($nama) ?></p>
    </div>

    <!-- Ringkasan -->
    <div class="flex justify-between text-sm mb-3 border-b border-dashed border-gray-300 pb-2">
      <div><strong>Total Transaksi:</strong> <?= number_format($total_transaksi) ?></div>
      <div><strong>Total Pendapatan:</strong> Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></div>
    </div>

    <!-- Daftar Transaksi -->
    <table class="w-full text-xs border-collapse mb-4">
      <thead class="bg-green-100 text-green-800">
        <tr>
          <th class="border px-2 py-1 text-left">Kode</th>
          <th class="border px-2 py-1 text-left">Pelanggan</th>
          <th class="border px-2 py-1 text-center">Metode</th>
          <th class="border px-2 py-1 text-right">Total</th>
          <th class="border px-2 py-1 text-right">Bayar</th>
          <th class="border px-2 py-1 text-right">Kembali</th>
          <th class="border px-2 py-1 text-center">Status</th>
          <th class="border px-2 py-1 text-center">Waktu</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($q_penjualan->num_rows > 0): ?>
          <?php while ($row = $q_penjualan->fetch_assoc()): ?>
            <?php
              $warna = match($row['status_transaksi']) {
                'Selesai' => 'text-green-600',
                'Dikirim' => 'text-blue-600',
                'Diproses' => 'text-yellow-600',
                default => 'text-gray-500'
              };
            ?>
            <tr class="hover:bg-gray-50">
              <td class="border px-2 py-1"><?= htmlspecialchars($row['kode_transaksi']) ?></td>
              <td class="border px-2 py-1"><?= htmlspecialchars($row['pelanggan']) ?></td>
              <td class="border px-2 py-1 text-center"><?= htmlspecialchars($row['metode_pembayaran']) ?></td>
              <td class="border px-2 py-1 text-right">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
              <td class="border px-2 py-1 text-right">Rp <?= number_format($row['dibayar'], 0, ',', '.') ?></td>
              <td class="border px-2 py-1 text-right">Rp <?= number_format($row['kembalian'], 0, ',', '.') ?></td>
              <td class="border px-2 py-1 text-center"><span class="<?= $warna ?>"><?= $row['status_transaksi'] ?></span></td>
              <td class="border px-2 py-1 text-center"><?= date('H:i', strtotime($row['tanggal_transaksi'])) ?></td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="8" class="text-center py-4 text-gray-500">Belum ada transaksi hari ini.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>

    <!-- Footer laporan -->
    <div class="flex justify-between text-sm mt-8">
      <div>
        <p><strong>Dicetak oleh:</strong> <?= htmlspecialchars($nama) ?></p>
        <p><strong>Tanggal Cetak:</strong> <?= date('d M Y, H:i') ?></p>
      </div>
      <div class="text-center">
        <p><strong>Mengetahui,</strong></p>
        <p class="mt-10 font-semibold underline">Admin Toko</p>
      </div>
    </div>

    <!-- Tombol Cetak -->
    <div class="text-center mt-6 no-print">
      <button onclick="window.print()" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-md shadow">
        🖨️ Cetak Sekarang
      </button>
      <a href="penjualan.php" class="ml-3 text-gray-600 hover:underline">← Kembali</a>
    </div>
  </div>

</body>
</html>
