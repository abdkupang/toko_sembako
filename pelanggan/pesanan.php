<?php
session_start();
include '../koneksi.php';

// Pastikan user sudah login
if (!isset($_SESSION['id_user'])) {
  header("Location: login.php");
  exit;
}

$id_user = $_SESSION['id_user'];
$nama = $_SESSION['nama'] ?? 'Pelanggan';

// Ambil semua transaksi milik user ini
$query = "
  SELECT * FROM transaksi 
  WHERE id_user = '" . mysqli_real_escape_string($koneksi, $id_user) . "'
  ORDER BY tanggal_transaksi DESC
";
$result = mysqli_query($koneksi, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pesanan Saya - Toko Sembako</title>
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
        <h1 class="text-3xl font-bold text-green-800">📦 Pesanan Saya</h1>
        <p class="text-green-600 mt-1">Lihat status pesanan dan riwayat transaksi Anda.</p>
      </div>
      <div class="text-sm text-gray-600">
        <?= date('l, d F Y') ?>
      </div>
    </header>

<!-- Daftar Pesanan -->
<section class="bg-white rounded-xl shadow p-6 border border-green-100">
  <h2 class="text-xl font-semibold text-green-800 mb-4">Riwayat Transaksi</h2>

  <?php if (mysqli_num_rows($result) > 0): ?>
    <div class="space-y-6">
      <?php while ($trx = mysqli_fetch_assoc($result)): ?>
        <?php
          // Ambil detail barang di transaksi ini
          $id_transaksi = $trx['id_transaksi'];
          $detail_query = "
            SELECT d.*, b.nama_barang, b.gambar
            FROM detail_transaksi d
            JOIN barang b ON d.id_barang = b.id_barang
            WHERE d.id_transaksi = '" . mysqli_real_escape_string($koneksi, $id_transaksi) . "'
          ";
          $detail_result = mysqli_query($koneksi, $detail_query);

          // Ambil alamat & metode_pengambilan (pastikan kolom ada)
          $alamat_raw = $trx['alamat'] ?? '';
          $metode_pengambilan = $trx['metode_pengambilan'] ?? 'Diantarkan';
        ?>

        <div class="bg-green-50 rounded-lg border border-green-200 p-5 hover:shadow-md transition">
          <!-- Header transaksi -->
          <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-3 gap-3">
            <div>
              <h3 class="font-bold text-green-800">#<?= htmlspecialchars($trx['kode_transaksi']); ?></h3>
              <p class="text-sm text-gray-500"><?= date('d F Y, H:i', strtotime($trx['tanggal_transaksi'])); ?></p>
            </div>

            <!-- Status -->
            <div class="flex items-center gap-3">
              <span class="px-3 py-1 text-sm rounded-full 
                <?php 
                  if ($trx['status_transaksi'] == 'Menunggu Konfirmasi Admin') echo 'bg-yellow-100 text-yellow-700';
                  elseif ($trx['status_transaksi'] == 'Diproses') echo 'bg-blue-100 text-blue-700';
                  elseif ($trx['status_transaksi'] == 'Dikirim') echo 'bg-purple-100 text-purple-700';
                  else echo 'bg-green-100 text-green-700';
                ?>">
                <?= htmlspecialchars($trx['status_transaksi']); ?>
              </span>

              <!-- Metode Pengambilan badge -->
              <span class="px-2 py-1 text-xs rounded-md border text-gray-700 bg-white">
                <?= htmlspecialchars($metode_pengambilan); ?>
              </span>
            </div>
          </div>

          <!-- Detail Produk -->
          <table class="w-full text-sm text-left border-t border-green-200 mt-3">
            <thead>
              <tr class="text-green-700">
                <th class="py-2">Produk</th>
                <th class="py-2 text-center">Jumlah</th>
                <th class="py-2 text-center">Harga Satuan</th>
                <th class="py-2 text-right">Subtotal</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($detail = mysqli_fetch_assoc($detail_result)): ?>
                <tr class="border-t border-green-100 text-gray-700 align-middle">
                  <td class="py-3 flex items-center gap-3">
                    <?php
                      $gambarPath = !empty($detail['gambar']) && file_exists("../gambar/barang/" . $detail['gambar'])
                        ? "../gambar/barang/" . $detail['gambar']
                        : "https://cdn-icons-png.flaticon.com/512/1046/1046784.png";
                    ?>
                    <img src="<?= $gambarPath ?>" alt="<?= htmlspecialchars($detail['nama_barang']); ?>" 
                         class="w-12 h-12 object-cover rounded-md border border-green-200">
                    <span><?= htmlspecialchars($detail['nama_barang']); ?></span>
                  </td>
                  <td class="py-2 text-center"><?= intval($detail['jumlah']); ?></td>
                  <td class="py-2 text-center">Rp <?= number_format($detail['harga_satuan'], 0, ',', '.'); ?></td>
                  <td class="py-2 text-right">Rp <?= number_format($detail['subtotal'], 0, ',', '.'); ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>

          <!-- Alamat Pengantaran & Ringkasan -->
          <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-700">
            <div>
              <p class="font-medium text-gray-800">Metode Pembayaran: 
                <span class="font-semibold text-green-700"><?= htmlspecialchars($trx['metode_pembayaran']); ?></span>
              </p>

              <?php if (!empty($alamat_raw) && strtolower(trim($metode_pengambilan)) === 'diantarkan'): ?>
                <div class="mt-2">
                  <p class="text-sm font-medium text-gray-800">Alamat Pengantaran:</p>
                  <p class="text-sm text-gray-600 whitespace-pre-line border rounded p-3 bg-white/50 mt-1">
                    <?= nl2br(htmlspecialchars($alamat_raw)); ?>
                  </p>
                </div>
              <?php elseif (strtolower(trim($metode_pengambilan)) === 'diambil di kantor kurir'): ?>
                <div class="mt-2">
                  <p class="text-sm font-medium text-gray-800">Pengambilan:</p>
                  <p class="text-sm text-gray-600 mt-1">Pembeli akan mengambil paket di kantor jasa kirim.</p>
                </div>
              <?php else: ?>
                <!-- jika metode Diantarkan tapi alamat kosong -->
                <?php if (strtolower(trim($metode_pengambilan)) === 'diantarkan'): ?>
                  <div class="mt-2">
                    <p class="text-sm font-medium text-gray-800">Alamat Pengantaran:</p>
                    <p class="text-sm text-red-600 mt-1">Belum ada alamat (harap hubungi admin untuk konfirmasi pengantaran).</p>
                  </div>
                <?php endif; ?>
              <?php endif; ?>
            </div>

            <div class="text-right">
              <p>Total Harga: <span class="font-bold text-green-800">Rp <?= number_format($trx['total_harga'], 0, ',', '.'); ?></span></p>
              <?php if (isset($trx['dibayar']) && floatval($trx['dibayar']) > 0): ?>
                <p class="mt-1">Dibayar: <span class="font-medium">Rp <?= number_format($trx['dibayar'], 0, ',', '.'); ?></span></p>
                <p class="mt-1">Kembalian: <span class="font-medium">Rp <?= number_format($trx['kembalian'], 0, ',', '.'); ?></span></p>
              <?php endif; ?>

              <?php if ($trx['status_transaksi'] == 'Selesai'): ?>
                <p class="text-green-600 font-semibold mt-2">✅ Pesanan Selesai</p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    </div>

  <?php else: ?>
    <div class="text-center text-gray-500 italic py-10">
      Anda belum memiliki pesanan.
    </div>
  <?php endif; ?>
</section>


    <!-- Footer -->
    <footer class="mt-10 text-center text-gray-500 text-sm">
      &copy; <?= date('Y') ?> <span class="text-green-700 font-semibold">Toko Sembako</span>. Semua hak dilindungi.
    </footer>
  </main>

</body>
</html>
