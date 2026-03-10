<?php
session_start();
include '../koneksi.php';

// Cek role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
  header("Location: ../login.php");
  exit;
}

$nama = $_SESSION['nama_lengkap'];

// =====================
// Query Penjualan Harian
// =====================
$tanggal_hari_ini = date('Y-m-d');

$q_penjualan = $koneksi->query("
  SELECT 
    t.id_transaksi,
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

// Total penjualan hari ini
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
  <title>Penjualan Harian - Toko Sembako</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 min-h-screen flex">

  <!-- Sidebar -->
  <?php include 'sidebar.php'; ?>

  <!-- Konten utama -->
  <main class="flex-1 ml-64 p-8">
    <header class="flex justify-between items-center mb-8">
      <div>
        <h1 class="text-3xl font-bold text-green-800">Data Penjualan Harian</h1>
        <p class="text-green-600 mt-1">Tanggal: <strong><?= date('d F Y') ?></strong></p>
      </div>
      <div class="text-sm text-gray-600">
        <a href="cetak_penjualan.php" target="_blank" 
           class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
          🖨️ Cetak Penjualan Hari Ini
        </a>
      </div>
    </header>

    <!-- Statistik singkat -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
      <div class="bg-white rounded-xl shadow p-5 border border-green-100">
        <h3 class="text-sm text-gray-500">Total Transaksi Hari Ini</h3>
        <p class="text-3xl font-bold text-green-700 mt-1"><?= number_format($total_transaksi) ?></p>
      </div>

      <div class="bg-white rounded-xl shadow p-5 border border-green-100">
        <h3 class="text-sm text-gray-500">Total Pendapatan</h3>
        <p class="text-3xl font-bold text-green-700 mt-1">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></p>
      </div>

      <div class="bg-white rounded-xl shadow p-5 border border-green-100">
        <h3 class="text-sm text-gray-500">Rata-rata Transaksi</h3>
        <p class="text-3xl font-bold text-green-700 mt-1">
          Rp <?= $total_transaksi > 0 ? number_format($total_pendapatan / $total_transaksi, 0, ',', '.') : '0' ?>
        </p>
      </div>
    </section>

    <!-- Tabel Penjualan Hari Ini -->
    <section class="bg-white rounded-xl shadow p-6 border border-green-100">
      <h2 class="text-xl font-semibold text-green-800 mb-4">Daftar Transaksi Hari Ini</h2>
      <table class="w-full text-sm border border-gray-200">
        <thead class="bg-green-100 text-green-800">
          <tr>
            <th class="border px-3 py-2 text-left">Kode Transaksi</th>
            <th class="border px-3 py-2 text-left">Pelanggan</th>
            <th class="border px-3 py-2 text-left">Metode</th>
            <th class="border px-3 py-2 text-right">Total</th>
            <th class="border px-3 py-2 text-right">Dibayar</th>
            <th class="border px-3 py-2 text-right">Kembalian</th>
            <th class="border px-3 py-2 text-center">Status</th>
            <th class="border px-3 py-2 text-left">Waktu</th>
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
                <td class="border px-3 py-2"><?= htmlspecialchars($row['kode_transaksi']) ?></td>
                <td class="border px-3 py-2"><?= htmlspecialchars($row['pelanggan']) ?></td>
                <td class="border px-3 py-2"><?= htmlspecialchars($row['metode_pembayaran']) ?></td>
                <td class="border px-3 py-2 text-right">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                <td class="border px-3 py-2 text-right">Rp <?= number_format($row['dibayar'], 0, ',', '.') ?></td>
                <td class="border px-3 py-2 text-right">Rp <?= number_format($row['kembalian'], 0, ',', '.') ?></td>
                <td class="border px-3 py-2 text-center"><span class="<?= $warna ?>"><?= $row['status_transaksi'] ?></span></td>
                <td class="border px-3 py-2"><?= date('H:i', strtotime($row['tanggal_transaksi'])) ?></td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="8" class="text-center py-4 text-gray-500">Belum ada transaksi hari ini.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </section>
  </main>
</body>
</html>
