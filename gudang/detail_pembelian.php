<?php
session_start();
include '../koneksi.php';

// Proteksi: hanya role Gudang yang boleh mengakses halaman ini
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Gudang') {
  header("Location: ../login.php");
  exit;
}

$id_permintaan = intval($_GET['id'] ?? 0);
if ($id_permintaan <= 0) {
  echo "<script>alert('ID tidak valid'); window.location='pembelian.php';</script>";
  exit;
}

$data_q = $koneksi->query("
  SELECT 
    p.*, 
    b.nama_barang, 
    b.satuan,
    b.kategori,
    b.gambar,
    u.nama_lengkap AS admin_peminta
  FROM permintaan_restok p
  JOIN barang b ON p.id_barang = b.id_barang
  JOIN user u ON p.id_admin = u.id_user
  WHERE p.id_permintaan = $id_permintaan
  LIMIT 1
");

$data = $data_q && $data_q->num_rows ? $data_q->fetch_assoc() : null;
if (!$data) {
  echo "<script>alert('Data tidak ditemukan!'); window.location='pembelian.php';</script>";
  exit;
}

function gambar_path($file) {
  $local = __DIR__ . "/../gambar/barang/" . $file;
  if (!empty($file) && file_exists($local)) return "../gambar/barang/" . $file;
  return "https://cdn-icons-png.flaticon.com/512/1046/1046784.png";
}

$img = gambar_path($data['gambar'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Detail Pembelian - Gudang</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 flex">
  <?php include 'sidebar.php'; ?>

  <main class="flex-1 ml-64 p-6">
    <header class="bg-white border border-green-200 rounded-lg p-4 shadow-sm mb-6">
      <h1 class="text-2xl font-bold text-green-800">📦 Detail Pembelian</h1>
    </header>

    <section class="bg-white border border-green-200 rounded-lg p-6 shadow-sm max-w-3xl mx-auto">
      <div class="flex gap-6">
        <div class="w-48 flex-shrink-0">
          <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($data['nama_barang']) ?>" class="w-48 h-48 object-cover rounded border">
        </div>

        <div class="flex-1">
          <h2 class="text-xl font-semibold text-green-800"><?= htmlspecialchars($data['nama_barang']) ?></h2>
          <p class="text-sm text-gray-600 mt-1">Kategori: <?= htmlspecialchars($data['kategori'] ?? '-') ?></p>
          <p class="text-sm text-gray-600 mt-1">Admin Peminta: <?= htmlspecialchars($data['admin_peminta']) ?></p>

          <div class="mt-4 grid grid-cols-1 gap-2 text-gray-700">
            <div><strong>Jumlah Permintaan:</strong> <?= intval($data['jumlah_permintaan']) ?> <?= htmlspecialchars($data['satuan']) ?></div>
            <div><strong>Tanggal Permintaan:</strong> <?= date('d M Y', strtotime($data['tanggal_permintaan'])) ?></div>
            <div><strong>Tanggal Pengiriman:</strong> <?= $data['tanggal_pengiriman'] ? date('d M Y', strtotime($data['tanggal_pengiriman'])) : '-' ?></div>
            <div><strong>Status:</strong>
              <?php if ($data['status'] == 'Menunggu'): ?>
                <span class="bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full text-sm">Menunggu</span>
              <?php elseif ($data['status'] == 'Dikirim'): ?>
                <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm">Dikirim</span>
              <?php elseif ($data['status'] == 'Ditolak'): ?>
                <span class="bg-red-100 text-red-800 px-3 py-1 rounded-full text-sm">Ditolak</span>
              <?php endif; ?>
            </div>
          </div>

          <div class="mt-6">
            <a href="pembelian.php" class="inline-block bg-gray-200 hover:bg-gray-300 text-gray-800 px-4 py-2 rounded-md">← Kembali</a>
            <?php if ($data['status'] == 'Menunggu'): ?>
              <form action="proses_pengiriman.php" method="POST" class="inline-block ml-3">
                <input type="hidden" name="id_permintaan" value="<?= (int)$data['id_permintaan'] ?>">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md">Kirim Sekarang</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>
  </main>
</body>
</html>
