<?php
session_start();
include '../koneksi.php';

// Pastikan hanya pelanggan yang bisa masuk
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pelanggan') {
  header("Location: ../login.php");
  exit;
}

$nama = $_SESSION['nama_lengkap'];
$id_user = $_SESSION['id_user'];
// Hitung total pesanan
$total_pesanan_query = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM transaksi WHERE id_user = '$id_user'");
$total_pesanan = mysqli_fetch_assoc($total_pesanan_query)['total'] ?? 0;

// Hitung pesanan yang sedang diproses
$diproses_query = mysqli_query($koneksi, "
  SELECT COUNT(*) AS total 
  FROM transaksi 
  WHERE id_user = '$id_user' 
    AND status_transaksi IN ('Menunggu Konfirmasi Admin', 'Diproses', 'Dikirim')
");
$diproses = mysqli_fetch_assoc($diproses_query)['total'] ?? 0;

// Hitung pesanan selesai
$selesai_query = mysqli_query($koneksi, "
  SELECT COUNT(*) AS total 
  FROM transaksi 
  WHERE id_user = '$id_user' 
    AND status_transaksi = 'Selesai'
");
$selesai = mysqli_fetch_assoc($selesai_query)['total'] ?? 0;
// Ambil 8 produk terbaru dari tabel barang
$query = "SELECT * FROM barang ORDER BY tanggal_input DESC LIMIT 8";
$result = mysqli_query($koneksi, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Pelanggan - Toko Sembako</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 min-h-screen flex">

  <!-- Sidebar -->
  <?php include 'sidebar.php'; ?>

  <!-- Konten utama -->
  <main class="flex-1 ml-64 p-8">
    <!-- Header -->
    <header class="flex justify-between items-center mb-8">
      <div>
        <h1 class="text-3xl font-bold text-green-800">Selamat Datang, <?= htmlspecialchars($nama) ?> 🌿</h1>
        <p class="text-green-600 mt-1">Anda login sebagai <strong>Pelanggan</strong></p>
      </div>
      <div class="text-sm text-gray-600">
        <?= date('l, d F Y') ?>
      </div>
    </header>

<!-- Ringkasan Aktivitas -->
<section class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
  <div class="bg-white rounded-xl shadow p-5 border border-green-100">
    <h3 class="text-sm text-gray-500">Total Pesanan</h3>
    <p class="text-2xl font-bold text-green-700 mt-1">
      <?= $total_pesanan ?>
    </p>
  </div>

  <div class="bg-white rounded-xl shadow p-5 border border-green-100">
    <h3 class="text-sm text-gray-500">Pesanan Sedang Diproses</h3>
    <p class="text-2xl font-bold text-yellow-600 mt-1">
      <?= $diproses ?>
    </p>
  </div>

  <div class="bg-white rounded-xl shadow p-5 border border-green-100">
    <h3 class="text-sm text-gray-500">Pesanan Selesai</h3>
    <p class="text-2xl font-bold text-green-600 mt-1">
      <?= $selesai ?>
    </p>
  </div>
</section>
<!-- Rekomendasi Produk -->
<section class="bg-white rounded-xl shadow p-6 border border-green-100">
  <h2 class="text-xl font-semibold text-green-800 mb-4">Rekomendasi Produk untuk Anda</h2>

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
    <?php if (mysqli_num_rows($result) > 0): ?>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <div class="bg-green-50 rounded-lg p-4 border border-green-200 hover:shadow-lg transition">
          
          <!-- Gambar produk -->
          <?php if (!empty($row['gambar']) && file_exists("../gambar/barang/" . $row['gambar'])): ?>
            <img src="../gambar/barang/<?= htmlspecialchars($row['gambar']) ?>" 
                 alt="<?= htmlspecialchars($row['nama_barang']) ?>" 
                 class="w-full h-40 object-cover rounded mb-3">
          <?php else: ?>
            <img src="https://cdn-icons-png.flaticon.com/512/1046/1046784.png" 
                 alt="Produk" class="w-full h-40 object-cover rounded mb-3">
          <?php endif; ?>

          <!-- Nama Produk -->
          <h3 class="font-semibold text-green-800 text-lg">
            <?= htmlspecialchars($row['nama_barang']) ?>
          </h3>

          <!-- Harga -->
          <p class="text-green-600 text-sm mt-1">
            Rp <?= number_format($row['harga_jual'], 0, ',', '.') ?>
          </p>

          <!-- Stok -->
          <p class="text-gray-500 text-xs mt-1 mb-2">
            Stok: <?= $row['stok'] ?>
          </p>

          <!-- Tombol Pesan -->
          <a href="pesan_barang.php?id=<?= $row['id_barang'] ?>" 
             class="block w-full bg-green-600 hover:bg-green-700 text-white text-center py-2 rounded-md text-sm font-medium transition">
            Pesan Sekarang
          </a>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p class="text-gray-500 italic col-span-full text-center py-6">
        Belum ada produk yang tersedia saat ini.
      </p>
    <?php endif; ?>
  </div>
</section>


    <!-- Footer -->
    <footer class="mt-10 text-center text-gray-500 text-sm">
      &copy; <?= date('Y') ?> <span class="text-green-700 font-semibold">Toko Sembako</span>. Semua hak dilindungi.
    </footer>
  </main>

</body>
</html>
