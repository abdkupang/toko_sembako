<?php
session_start();
include '../koneksi.php';

// Proteksi akses: hanya role Gudang yang boleh
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Gudang') {
  header("Location: ../login.php");
  exit;
}

$id_gudang = intval($_SESSION['id_user']);
$nama = $_SESSION['nama_lengkap'] ?? 'Gudang';
$id_user = (int)$_SESSION['id_user'];
$nama = $_SESSION['nama_lengkap'] ?? 'Gudang';

/* Ambil id_gudang berdasarkan user login */
$qGudang = $koneksi->query("
    SELECT id_gudang
    FROM gudang
    WHERE id_user = $id_user
    LIMIT 1
");

if (!$qGudang || $qGudang->num_rows === 0) {
    die('Akun gudang tidak terdaftar.');
}

$id_gudang = (int)$qGudang->fetch_assoc()['id_gudang'];

// Ambil data stok barang milik gudang
$barang = $koneksi->query("
  SELECT id_barang, nama_barang, kategori, stok, satuan, harga_jual, gambar
  FROM barang 
  WHERE id_gudang = $id_gudang
  ORDER BY nama_barang ASC
");

// Ambil data stok menipis
$stok_menipis = $koneksi->query("
  SELECT id_barang, nama_barang, stok, satuan, gambar
  FROM barang 
  WHERE id_gudang = $id_gudang AND stok <= 5
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Stok Barang - Gudang</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 flex">

  <!-- Sidebar -->
  <?php include 'sidebar.php'; ?>

  <!-- Konten Utama -->
  <main class="flex-1 ml-64 p-6">

    <!-- Header -->
    <header class="bg-white border border-green-200 rounded-lg p-4 shadow-sm flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-green-800">📦 Stok Barang</h1>
      <span class="text-green-600"><?= htmlspecialchars($nama) ?> - Gudang</span>
    </header>

    <!-- Stok Menipis -->
    <section class="bg-red-50 border border-red-200 rounded-lg p-5 mb-8 shadow-sm">
      <h2 class="text-lg font-semibold text-red-700 mb-3">⚠️ Barang dengan Stok Menipis</h2>

      <?php if ($stok_menipis && $stok_menipis->num_rows > 0): ?>
        <div class="overflow-x-auto">
          <table class="min-w-full bg-white rounded-lg overflow-hidden shadow">
            <thead class="bg-red-100 text-red-800">
              <tr>
                <th class="px-4 py-2 text-left">Gambar</th>
                <th class="px-4 py-2 text-left">Nama Barang</th>
                <th class="px-4 py-2 text-center">Stok</th>
                <th class="px-4 py-2 text-center">Satuan</th>
                <th class="px-4 py-2 text-center">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-red-100">
              <?php while ($row = $stok_menipis->fetch_assoc()): 

                // Cek gambar
                $gambar = (!empty($row['gambar']) && file_exists("../gambar/barang/" . $row['gambar']))
                  ? "../gambar/barang/" . $row['gambar']
                  : "https://cdn-icons-png.flaticon.com/512/1046/1046784.png";
              ?>
                <tr class="hover:bg-red-50">
                  
                  <!-- Gambar Barang -->
                  <td class="px-4 py-2">
                    <img src="<?= htmlspecialchars($gambar) ?>" class="w-14 h-14 object-cover rounded border border-red-200" alt="<?= htmlspecialchars($row['nama_barang']) ?>">
                  </td>

                  <td class="px-4 py-2"><?= htmlspecialchars($row['nama_barang']) ?></td>
                  <td class="px-4 py-2 text-center text-red-600 font-semibold"><?= (int)$row['stok'] ?></td>
                  <td class="px-4 py-2 text-center"><?= htmlspecialchars($row['satuan']) ?></td>

                  <td class="px-4 py-2 text-center">
                    <form action="ajukan_pengiriman.php" method="POST" class="inline">
                      <input type="hidden" name="id_barang" value="<?= (int)$row['id_barang'] ?>">
                      <input type="number" name="jumlah_permintaan" min="1" placeholder="Jumlah" required
                             class="border border-gray-300 rounded-md px-2 py-1 w-24 text-center">
                      <button type="submit"
                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-1 rounded-md ml-2">
                        Ajukan
                      </button>
                    </form>
                  </td>

                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="text-gray-600 text-center">Tidak ada barang dengan stok menipis 🎉</p>
      <?php endif; ?>
    </section>

    <!-- Daftar Semua Barang -->
    <section class="bg-white border border-green-200 rounded-lg p-6 shadow-sm">
      <h2 class="text-lg font-semibold text-green-800 mb-3">📋 Daftar Semua Barang</h2>

      <?php if ($barang && $barang->num_rows > 0): ?>
        <div class="overflow-x-auto">
          <table class="min-w-full bg-white rounded-lg overflow-hidden shadow">
            <thead class="bg-green-100 text-green-800">
              <tr>
                <th class="px-4 py-2 text-left">Gambar</th>
                <th class="px-4 py-2 text-left">Nama Barang</th>
                <th class="px-4 py-2 text-center">Kategori</th>
                <th class="px-4 py-2 text-center">Harga Jual</th>
                <th class="px-4 py-2 text-center">Stok</th>
                <th class="px-4 py-2 text-center">Satuan</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-green-100">
              <?php while ($row = $barang->fetch_assoc()): 

                $gambar = (!empty($row['gambar']) && file_exists("../gambar/barang/" . $row['gambar']))
                  ? "../gambar/barang/" . $row['gambar']
                  : "https://cdn-icons-png.flaticon.com/512/1046/1046784.png";
              ?>

                <tr class="hover:bg-green-50 <?= ($row['stok'] <= 5) ? 'bg-red-50' : '' ?>">

                  <!-- Gambar -->
                  <td class="px-4 py-2">
                    <img src="<?= htmlspecialchars($gambar) ?>" class="w-14 h-14 object-cover rounded border border-green-200" alt="<?= htmlspecialchars($row['nama_barang']) ?>">
                  </td>

                  <td class="px-4 py-2"><?= htmlspecialchars($row['nama_barang']) ?></td>
                  <td class="px-4 py-2 text-center"><?= htmlspecialchars($row['kategori']) ?></td>
                  <td class="px-4 py-2 text-center">Rp <?= number_format((float)$row['harga_jual'], 0, ',', '.') ?></td>

                  <td class="px-4 py-2 text-center <?= ($row['stok'] <= 5) ? 'text-red-600 font-semibold' : '' ?>">
                    <?= (int)$row['stok'] ?>
                  </td>

                  <td class="px-4 py-2 text-center"><?= htmlspecialchars($row['satuan']) ?></td>

                </tr>
              <?php endwhile; ?>
            </tbody>

          </table>
        </div>

      <?php else: ?>
        <p class="text-gray-500 text-center py-4">Belum ada barang yang terdaftar.</p>
      <?php endif; ?>
    </section>

  </main>
</body>
</html>
