<?php
session_start();
include '../koneksi.php';

// Pastikan user sudah login
if (!isset($_SESSION['id_user'])) {
  header("Location: login.php");
  exit;
}

$nama = $_SESSION['nama'] ?? 'Pelanggan';

// Ambil filter
$kategori = $_GET['kategori'] ?? '';
$sort = $_GET['sort'] ?? '';
$search = $_GET['search'] ?? '';

// Query dasar
$query = "SELECT * FROM barang WHERE stok > 0";

// Filter pencarian nama
if (!empty($search)) {
    $query .= " AND nama_barang LIKE '%" . mysqli_real_escape_string($conn, $search) . "%'";
}

// Filter kategori
if (!empty($kategori)) {
    $query .= " AND kategori = '" . mysqli_real_escape_string($conn, $kategori) . "'";
}

// Urutan harga
if ($sort == 'harga_asc') {
    $query .= " ORDER BY harga_jual ASC";
} elseif ($sort == 'harga_desc') {
    $query .= " ORDER BY harga_jual DESC";
} else {
    $query .= " ORDER BY tanggal_input DESC";
}

$result = mysqli_query($koneksi, $query);
$kategori_result = mysqli_query($koneksi, "SELECT DISTINCT kategori FROM barang WHERE kategori IS NOT NULL");
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Belanja - Toko Sembako</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 min-h-screen flex">

  <!-- Sidebar -->
  <?php include 'sidebar.php'; ?>

  <!-- Konten Utama -->
  <main class="flex-1 ml-64 p-8">

    <!-- Header -->
    <header class="flex justify-between items-center mb-8">
      <div>
        <h1 class="text-3xl font-bold text-green-800">🛒 Belanja Produk</h1>
        <p class="text-green-600 mt-1">Temukan berbagai kebutuhan harian Anda di sini.</p>
      </div>
      <div class="text-sm text-gray-600">
        <?= date('l, d F Y') ?>
      </div>
    </header>

    <!-- Filter dan Pencarian -->
    <form method="GET" class="bg-white rounded-xl shadow p-5 border border-green-100 mb-8">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-center">
        <!-- Kategori -->
        <div>
          <label class="block text-sm text-gray-600 mb-1">Kategori</label>
          <select name="kategori" class="w-full border border-green-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-400">
            <option value="">Semua Kategori</option>
            <?php while ($row = mysqli_fetch_assoc($kategori_result)): ?>
              <option value="<?= $row['kategori']; ?>" <?= ($kategori == $row['kategori']) ? 'selected' : ''; ?>>
                <?= ucfirst($row['kategori']); ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <!-- Urutkan -->
        <div>
          <label class="block text-sm text-gray-600 mb-1">Urutkan Harga</label>
          <select name="sort" class="w-full border border-green-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-400">
            <option value="">Default</option>
            <option value="harga_asc" <?= ($sort == 'harga_asc') ? 'selected' : ''; ?>>Termurah</option>
            <option value="harga_desc" <?= ($sort == 'harga_desc') ? 'selected' : ''; ?>>Termahal</option>
          </select>
        </div>

        <!-- Pencarian -->
        <div class="md:col-span-2">
          <label class="block text-sm text-gray-600 mb-1">Cari Produk</label>
          <div class="flex gap-2">
            <input type="text" name="search" value="<?= htmlspecialchars($search); ?>"
                   placeholder="Cari nama produk..." 
                   class="flex-1 border border-green-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-400">
            <button type="submit" 
                    class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
              Cari
            </button>
          </div>
        </div>
      </div>
    </form>

<!-- Daftar Produk -->
<section class="bg-white rounded-xl shadow p-6 border border-green-100">
  <h2 class="text-xl font-semibold text-green-800 mb-4">Semua Produk</h2>

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
    <?php if (mysqli_num_rows($result) > 0): ?>
      <?php while ($barang = mysqli_fetch_assoc($result)): ?>
        <div class="bg-green-50 rounded-lg p-4 border border-green-200 hover:shadow-lg transition flex flex-col">
          
          <!-- Gambar Produk -->
          <?php if (!empty($barang['gambar']) && file_exists("../gambar/barang/" . $barang['gambar'])): ?>
            <img src="../gambar/barang/<?= htmlspecialchars($barang['gambar']) ?>" 
                 alt="<?= htmlspecialchars($barang['nama_barang']) ?>" 
                 class="w-full h-40 object-cover rounded mb-3">
          <?php else: ?>
            <img src="https://cdn-icons-png.flaticon.com/512/1046/1046784.png" 
                 alt="Produk" class="w-full h-40 object-cover rounded mb-3">
          <?php endif; ?>

          <!-- Nama Produk -->
          <h3 class="font-semibold text-green-800 truncate">
            <?= htmlspecialchars($barang['nama_barang']); ?>
          </h3>

          <!-- Kategori -->
          <p class="text-sm text-gray-500 mb-1">
            Kategori: <?= $barang['kategori'] ?: '-'; ?>
          </p>

          <!-- Harga -->
          <p class="text-green-700 font-bold text-lg mb-1">
            Rp <?= number_format($barang['harga_jual'], 0, ',', '.'); ?>
          </p>

          <!-- Stok -->
          <p class="text-gray-600 text-sm mb-3">
            Stok: <?= $barang['stok']; ?> <?= htmlspecialchars($barang['satuan']); ?>
          </p>

          <!-- Tombol -->
          <a href="pesan_barang.php?id=<?= $barang['id_barang'] ?>" 
             class="mt-auto bg-green-600 text-white w-full py-2 rounded-lg hover:bg-green-700 text-sm text-center font-medium transition">
            Pesan Sekarang
          </a>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <div class="col-span-full text-center text-gray-500 italic py-6">
        Tidak ada produk ditemukan.
      </div>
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
