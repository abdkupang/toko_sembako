<?php
include '../koneksi.php';

// Hitung jumlah pesanan yang menunggu konfirmasi admin
$notif_q = $koneksi->query("
  SELECT COUNT(*) AS total_pending
  FROM transaksi
  WHERE status_transaksi = 'Menunggu Konfirmasi Admin'
");
$notif = 0;
if ($notif_q && $notif_q->num_rows) {
  $notif = (int) $notif_q->fetch_assoc()['total_pending'];
}

// Hitung jumlah barang dengan stok < 5
$low_stock_q = $koneksi->query("
  SELECT COUNT(*) AS low_stock_count
  FROM barang
  WHERE stok < 5
");
$low_stock = 0;
if ($low_stock_q && $low_stock_q->num_rows) {
  $low_stock = (int) $low_stock_q->fetch_assoc()['low_stock_count'];
}
?>

<aside class="bg-green-800 text-green-100 w-64 h-screen flex flex-col fixed left-0 top-0 shadow-lg">

  <!-- Header Logo -->
  <div class="flex items-center justify-center py-6 border-b border-green-700">
    <img src="https://cdn-icons-png.flaticon.com/512/2331/2331953.png" alt="Logo" class="w-12 h-12 mr-2">
    <span class="text-xl font-bold">Admin Panel</span>
  </div>

  <!-- Navigasi -->
  <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">

    <a href="dashboard.php" class="block px-4 py-2 rounded-lg hover:bg-green-700 transition">🏠 Dashboard</a>

    <!-- 🔹 Menu Kelola Pesanan dengan Notifikasi -->
    <a href="kelola_pesanan.php" class="relative flex items-center justify-between px-4 py-2 rounded-lg hover:bg-green-700 transition">
      <span>🛒 Kelola Pesanan</span>

      <?php if ($notif > 0): ?>
        <span class="bg-red-600 text-white text-xs font-bold px-2 py-0.5 rounded-full">
          <?= $notif ?>
        </span>
      <?php endif; ?>
    </a>

    <a href="data_user.php" class="block px-4 py-2 rounded-lg hover:bg-green-700 transition">👥 Data Pengguna</a>
    <a href="data_barang.php" class="block px-4 py-2 rounded-lg hover:bg-green-700 transition">📦 Data Barang</a>

    <!-- Menu Stok dengan badge stok menipis -->
    <a href="stok.php" class="relative flex items-center justify-between px-4 py-2 rounded-lg hover:bg-green-700 transition">
      <span>📊 Stok Barang</span>

      <?php if ($low_stock > 0): ?>
        <span class="bg-yellow-400 text-yellow-900 text-xs font-semibold px-2 py-0.5 rounded-full">
          <?= $low_stock ?>
        </span>
      <?php endif; ?>
    </a>

    <a href="penjualan.php" class="block px-4 py-2 rounded-lg hover:bg-green-700 transition">💰 Penjualan</a>
    <a href="laporan.php" class="block px-4 py-2 rounded-lg hover:bg-green-700 transition">🧾 Laporan</a>

  </nav>

  <!-- Tombol Keluar -->
  <div class="p-4 border-t border-green-700">
    <a href="../logout.php" class="block text-center bg-red-600 hover:bg-red-700 text-white py-2 rounded-lg transition">
      Keluar
    </a>
  </div>

</aside>
