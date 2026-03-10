<?php
session_start();
include '../koneksi.php';

// Cek role admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
  header("Location: ../login.php");
  exit;
}

$periode = $_GET['periode'] ?? 'mingguan';

// Tentukan rentang tanggal berdasarkan periode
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

// Ambil data pengguna (per role)
$q_user = mysqli_query($koneksi, "SELECT role, COUNT(*) AS total FROM user GROUP BY role");
$users = [];
if ($q_user && mysqli_num_rows($q_user) > 0) {
  while ($r = mysqli_fetch_assoc($q_user)) {
    $users[] = $r;
  }
}

// Ambil data barang
$q_barang = mysqli_query($koneksi, "SELECT COUNT(*) AS total_barang, SUM(stok) AS total_stok FROM barang");
$barang = $q_barang ? mysqli_fetch_assoc($q_barang) : ['total_barang' => 0, 'total_stok' => 0];

$q_stok_menipis = mysqli_query($koneksi, "SELECT COUNT(*) AS stok_menipis FROM stok_menipis");
$stok_menipis = $q_stok_menipis ? mysqli_fetch_assoc($q_stok_menipis) : ['stok_menipis' => 0];

// Ambil data transaksi ringkasan
$q_transaksi = mysqli_query($koneksi, "
  SELECT 
    COUNT(*) AS total_transaksi, 
    SUM(total_harga) AS total_penjualan 
  FROM transaksi 
  WHERE DATE(tanggal_transaksi) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
");
$transaksi = $q_transaksi ? mysqli_fetch_assoc($q_transaksi) : ['total_transaksi' => 0, 'total_penjualan' => 0];
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan - Toko Sembako</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 min-h-screen flex">

  <?php include 'sidebar.php'; ?>

  <main class="flex-1 ml-64 p-8">
    <div class="flex justify-between items-center mb-6">
      <div>
        <h1 class="text-3xl font-bold text-green-800">Laporan Rekapitulasi</h1>
        <p class="text-gray-600">Periode: <?= ucfirst(htmlspecialchars($periode)) ?> (<?= htmlspecialchars($tanggal_awal) ?> s/d <?= htmlspecialchars($tanggal_akhir) ?>)</p>
      </div>
      <div>
        <a href="cetak_laporan.php?periode=<?= urlencode($periode) ?>" target="_blank"
           class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800">🖨 Cetak Laporan</a>
      </div>
    </div>

    <!-- Filter Periode -->
    <form method="get" class="mb-6">
      <label class="text-gray-600 mr-2 font-semibold">Filter Periode:</label>
      <select name="periode" onchange="this.form.submit()" class="border rounded-lg p-2">
        <option value="mingguan" <?= $periode == 'mingguan' ? 'selected' : '' ?>>Mingguan</option>
        <option value="bulanan" <?= $periode == 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
        <option value="tahunan" <?= $periode == 'tahunan' ? 'selected' : '' ?>>Tahunan</option>
      </select>
    </form>

    <!-- Ringkasan Data -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
      <div class="bg-white rounded-xl shadow p-5 border border-green-100">
        <h3 class="text-sm text-gray-500">Total Transaksi (<?= ucfirst(htmlspecialchars($periode)) ?>)</h3>
        <p class="text-2xl font-bold text-green-700 mt-1"><?= intval($transaksi['total_transaksi'] ?? 0) ?></p>
        <p class="text-sm text-gray-600">Total Penjualan: Rp<?= number_format(floatval($transaksi['total_penjualan'] ?? 0), 2, ',', '.') ?></p>
      </div>

      <div class="bg-white rounded-xl shadow p-5 border border-green-100">
        <h3 class="text-sm text-gray-500">Total Barang</h3>
        <p class="text-2xl font-bold text-green-700 mt-1"><?= intval($barang['total_barang'] ?? 0) ?></p>
        <p class="text-sm text-gray-600">Stok Menipis: <?= intval($stok_menipis['stok_menipis'] ?? 0) ?></p>
      </div>

      <div class="bg-white rounded-xl shadow p-5 border border-green-100">
        <h3 class="text-sm text-gray-500">Total Pengguna per Role</h3>
        <?php if (!empty($users)): ?>
          <?php foreach ($users as $u): ?>
            <p class="text-sm text-gray-700 mt-1"><?= htmlspecialchars($u['role']) ?>: <strong><?= intval($u['total']) ?></strong></p>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-sm text-gray-500">Tidak ada data pengguna.</p>
        <?php endif; ?>
      </div>
    </section>

    <!-- Tabel Transaksi -->
    <section class="bg-white p-6 rounded-xl shadow border border-green-100">
      <h2 class="text-xl font-semibold text-green-800 mb-4">Daftar Transaksi (<?= ucfirst(htmlspecialchars($periode)) ?>)</h2>
      <table class="w-full border-collapse">
        <thead>
          <tr class="bg-green-100 text-left">
            <th class="p-3 border">Kode Transaksi</th>
            <th class="p-3 border">Tanggal</th>
            <th class="p-3 border">Total Harga</th>
            <th class="p-3 border">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $detail_transaksi = mysqli_query($koneksi, "
            SELECT kode_transaksi, tanggal_transaksi, total_harga, status_transaksi 
            FROM transaksi 
            WHERE DATE(tanggal_transaksi) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
            ORDER BY tanggal_transaksi DESC
          ");
          if ($detail_transaksi && mysqli_num_rows($detail_transaksi) > 0):
            while ($row = mysqli_fetch_assoc($detail_transaksi)): ?>
              <tr class="hover:bg-green-50">
                <td class="p-3 border"><?= htmlspecialchars($row['kode_transaksi']) ?></td>
                <td class="p-3 border"><?= htmlspecialchars($row['tanggal_transaksi']) ?></td>
                <td class="p-3 border">Rp<?= number_format(floatval($row['total_harga']), 2, ',', '.') ?></td>
                <td class="p-3 border"><?= htmlspecialchars($row['status_transaksi']) ?></td>
              </tr>
          <?php endwhile; else: ?>
              <tr><td colspan="4" class="text-center p-4 text-gray-500">Tidak ada data transaksi.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </section>
  </main>
</body>
</html>
