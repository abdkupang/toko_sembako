<?php
session_start();
include '../koneksi.php';

// Proteksi: hanya role Gudang yang boleh mengakses halaman ini
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Gudang') {
  header("Location: ../login.php");
  exit;
}

$id_gudang = isset($_SESSION['id_user']) ? intval($_SESSION['id_user']) : 0;
$nama = isset($_SESSION['nama_lengkap']) ? $_SESSION['nama_lengkap'] : 'Gudang';

// ===== Ambil Data Statistik =====

// Total Barang milik gudang
$total_barang = 0;
if ($id_gudang > 0) {
    $res = $koneksi->query("SELECT COUNT(*) AS total FROM barang WHERE id_gudang = $id_gudang");
    $total_barang = ($res && $r = $res->fetch_assoc()) ? (int)$r['total'] : 0;
}

// Pesanan aktif (permintaan restok berstatus 'Menunggu' atau 'Dikirim')
$pesanan_aktif = 0;
if ($id_gudang > 0) {
    $res = $koneksi->query("
      SELECT COUNT(*) AS total 
      FROM permintaan_restok 
      WHERE id_gudang = $id_gudang 
      AND status IN ('Menunggu', 'Dikirim')
    ");
    $pesanan_aktif = ($res && $r = $res->fetch_assoc()) ? (int)$r['total'] : 0;
}

// Total pengiriman selesai bulan ini
$total_pengiriman = 0;
if ($id_gudang > 0) {
    $res = $koneksi->query("
      SELECT COUNT(*) AS total 
      FROM permintaan_restok 
      WHERE id_gudang = $id_gudang 
      AND status = 'Dikirim'
      AND MONTH(tanggal_pengiriman) = MONTH(CURRENT_DATE())
      AND YEAR(tanggal_pengiriman) = YEAR(CURRENT_DATE())
    ");
    $total_pengiriman = ($res && $r = $res->fetch_assoc()) ? (int)$r['total'] : 0;
}

// Aktivitas terbaru (riwayat stok + permintaan restok)
$aktivitas_sql = "
  (SELECT 'Barang' AS tipe, b.nama_barang AS deskripsi, r.tanggal AS waktu, r.keterangan 
   FROM riwayat_stok r
   JOIN barang b ON r.id_barang = b.id_barang
   WHERE b.id_gudang = $id_gudang)
  UNION ALL
  (SELECT 'Permintaan' AS tipe, b.nama_barang AS deskripsi, p.tanggal_permintaan AS waktu, p.status AS keterangan 
   FROM permintaan_restok p
   JOIN barang b ON p.id_barang = b.id_barang
   WHERE p.id_gudang = $id_gudang)
  ORDER BY waktu DESC
  LIMIT 5
";

$aktivitas = $koneksi->query($aktivitas_sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Gudang - Toko Sembako</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 flex">

  <!-- Sidebar -->
  <?php include 'sidebar.php'; ?>

  <!-- Konten Utama -->
  <main class="flex-1 ml-64 p-6">
    <!-- Header -->
    <header class="bg-white border border-green-200 rounded-lg p-4 shadow-sm flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-green-800">Selamat Datang, <?= htmlspecialchars($nama) ?> 👋</h1>
      <span class="text-green-600">Gudang</span>
    </header>

    <!-- Statistik -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div class="bg-white border border-green-200 rounded-xl p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-green-800 mb-2">Total Barang</h2>
        <p class="text-3xl font-bold text-green-700"><?= $total_barang ?></p>
        <p class="text-sm text-green-500">Barang terdaftar di gudang Anda</p>
      </div>

      <div class="bg-white border border-green-200 rounded-xl p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-green-800 mb-2">Pesanan Aktif</h2>
        <p class="text-3xl font-bold text-green-700"><?= $pesanan_aktif ?></p>
        <p class="text-sm text-green-500">Permintaan restok menunggu atau dalam pengiriman</p>
      </div>

      <div class="bg-white border border-green-200 rounded-xl p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-green-800 mb-2">Total Pengiriman Bulan Ini</h2>
        <p class="text-3xl font-bold text-green-700"><?= $total_pengiriman ?></p>
        <p class="text-sm text-green-500">Permintaan yang dikirim pada bulan ini</p>
      </div>
    </section>

    <!-- Aktivitas Terbaru -->
    <section class="mt-8 bg-white p-6 rounded-xl border border-green-200 shadow-sm">
      <h2 class="text-xl font-semibold text-green-800 mb-4">Aktivitas Terbaru</h2>

      <?php if ($aktivitas && $aktivitas->num_rows > 0): ?>
        <ul class="divide-y divide-green-100">
          <?php while ($row = $aktivitas->fetch_assoc()): ?>
            <li class="py-3 flex justify-between items-center">
              <div>
                <span class="font-medium text-green-800">
                  <?= ($row['tipe'] === 'Barang') ? '📦' : '🚚' ?> 
                  <?= htmlspecialchars($row['deskripsi']) ?>
                </span>
                <p class="text-sm text-gray-500"><?= htmlspecialchars($row['keterangan']) ?></p>
              </div>
              <span class="text-sm text-green-500">
                <?= date('d M Y, H:i', strtotime($row['waktu'])) ?>
              </span>
            </li>
          <?php endwhile; ?>
        </ul>
      <?php else: ?>
        <p class="text-gray-500 text-center py-4">Belum ada aktivitas terbaru.</p>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
