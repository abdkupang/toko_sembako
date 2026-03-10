<?php
session_start();
include '../koneksi.php';

// Proteksi akses: hanya role Gudang yang boleh masuk
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Gudang') {
  header("Location: ../login.php");
  exit;
}

$id_gudang = intval($_SESSION['id_user']);
$nama = $_SESSION['nama_lengkap'] ?? 'Gudang';
$id_user = (int)$_SESSION['id_user'];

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

// Ambil data pembelian / permintaan restok dari admin ke gudang (termasuk gambar)
$pembelian = $koneksi->query("
  SELECT 
    p.id_permintaan,
    b.nama_barang,
    b.satuan,
    b.gambar,
    p.jumlah_permintaan,
    p.tanggal_permintaan,
    p.tanggal_pengiriman,
    p.status,
    u.nama_lengkap AS admin_peminta
  FROM permintaan_restok p
  JOIN barang b ON p.id_barang = b.id_barang
  JOIN user u ON p.id_admin = u.id_user
  WHERE p.id_gudang = $id_gudang
  ORDER BY p.tanggal_permintaan DESC
");

// helper untuk path gambar
function gambar_path($file) {
  $local = __DIR__ . "/../gambar/barang/" . $file;
  if (!empty($file) && file_exists($local)) return "../gambar/barang/" . $file;
  return "https://cdn-icons-png.flaticon.com/512/1046/1046784.png";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Pembelian dari Toko - Gudang</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 flex">

  <!-- Sidebar -->
  <?php include 'sidebar.php'; ?>

  <!-- Konten Utama -->
  <main class="flex-1 ml-64 p-6">
    <header class="bg-white border border-green-200 rounded-lg p-4 shadow-sm flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-green-800">🧾 Riwayat Pembelian dari Toko</h1>
      <span class="text-green-600"><?= htmlspecialchars($nama) ?> - Gudang</span>
    </header>
<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="mb-4 p-4 rounded-lg bg-green-100 border border-green-300 text-green-800">
        <?= htmlspecialchars($_SESSION['flash_success']) ?>
    </div>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>

<?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="mb-4 p-4 rounded-lg bg-red-100 border border-red-300 text-red-800">
        <?= htmlspecialchars($_SESSION['flash_error']) ?>
    </div>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

    <section class="bg-white border border-green-200 rounded-lg p-6 shadow-sm">
      <h2 class="text-lg font-semibold text-green-800 mb-4">Data Pembelian / Permintaan Restok</h2>

      <?php if ($pembelian && $pembelian->num_rows > 0): ?>
        <!-- Grid cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          <?php while ($row = $pembelian->fetch_assoc()): 
            $img = gambar_path($row['gambar'] ?? '');
            $status = $row['status'];
          ?>
            <article class="bg-white rounded-xl shadow border border-green-100 overflow-hidden flex flex-col">
              <div class="flex gap-4 p-4">
                <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($row['nama_barang']) ?>"
                     class="w-24 h-24 object-cover rounded-md border">
                <div class="flex-1">
                  <h3 class="font-semibold text-green-800"><?= htmlspecialchars($row['nama_barang']) ?></h3>
                  <p class="text-sm text-gray-600 mt-1">Jumlah: <strong><?= intval($row['jumlah_permintaan']) ?></strong> <?= htmlspecialchars($row['satuan']) ?></p>
                  <p class="text-xs text-gray-500 mt-1">Diminta: <?= date('d M Y', strtotime($row['tanggal_permintaan'])) ?></p>
                  <p class="text-xs text-gray-500">Admin: <?= htmlspecialchars($row['admin_peminta']) ?></p>
                </div>
              </div>

              <div class="px-4 pb-4 mt-auto flex items-center justify-between">
                <div>
                  <?php if ($status == 'Menunggu'): ?>
                    <span class="bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full text-sm">Menunggu</span>
                  <?php elseif ($status == 'Dikirim'): ?>
                    <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm">Dikirim</span>
                  <?php elseif ($status == 'Ditolak'): ?>
                    <span class="bg-red-100 text-red-800 px-3 py-1 rounded-full text-sm">Ditolak</span>
                  <?php endif; ?>
                </div>

                <div class="flex items-center gap-2">

                  <?php if ($status == 'Menunggu'): ?>
<div class="flex items-center gap-2">
  <a href="detail_pembelian.php?id=<?= (int)$row['id_permintaan'] ?>"
     class="text-sm bg-green-600 hover:bg-green-700 text-white px-4 py-1 rounded-md">
     Lihat & Konfirmasi
  </a>
</div>

                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endwhile; ?>
        </div>
      <?php else: ?>
        <p class="text-gray-600 text-center py-6">Belum ada pembelian atau permintaan restok dari toko.</p>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
