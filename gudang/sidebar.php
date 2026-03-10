<?php
// gudang/sidebar.php
include '../koneksi.php';

// ambil id gudang dari session (fallback 0)
$id_user = $_SESSION['id_user'] ?? 0;
$id_gudang = 0;

if ($id_user > 0) {
    $q = $koneksi->query("
        SELECT id_gudang
        FROM gudang
        WHERE id_user = $id_user
        LIMIT 1
    ");
    if ($q && $q->num_rows > 0) {
        $id_gudang = (int)$q->fetch_assoc()['id_gudang'];
    }
}

// Hitung barang dengan stok < 5 milik gudang
$low_stock = 0;
if ($id_gudang > 0) {
    $rs = $koneksi->query("
        SELECT COUNT(*) AS cnt
        FROM barang
        WHERE id_gudang = $id_gudang
          AND stok < 5
    ");
    if ($rs && $r = $rs->fetch_assoc()) {
        $low_stock = (int)$r['cnt'];
    }
}
$pengiriman = 0;
if ($id_gudang > 0) {
    $qp = $koneksi->query("
        SELECT COUNT(DISTINCT t.id_transaksi) AS cnt
        FROM transaksi t
        JOIN detail_transaksi d ON t.id_transaksi = d.id_transaksi
        JOIN barang b ON d.id_barang = b.id_barang
        WHERE t.status_transaksi = 'Diproses'
          AND b.id_gudang = $id_gudang
    ");
    if ($qp && $rp = $qp->fetch_assoc()) {
        $pengiriman = (int)$rp['cnt'];
    }
}


$notif_pembelian = 0;

if ($id_gudang > 0) {
    $rq = $koneksi->query("
        SELECT COUNT(*) AS cnt
        FROM permintaan_restok
        WHERE id_gudang = $id_gudang
          AND status = 'Menunggu'
    ");
    if ($rq && $rr = $rq->fetch_assoc()) {
        $notif_pembelian = (int)$rr['cnt'];
    }
}


?>
<aside class="bg-green-900 text-green-100 w-64 min-h-screen p-5 flex flex-col fixed">
  <div class="mb-10 text-center">
    <img src="https://cdn-icons-png.flaticon.com/512/2331/2331953.png" alt="Logo" class="w-14 h-14 mx-auto mb-2">
    <h2 class="text-xl font-bold">Gudang Panel</h2>
  </div>

  <nav class="flex-1 space-y-3">
    <a href="dashboard.php" class="block px-4 py-2 rounded-lg hover:bg-green-700 transition">🏠 Dashboard</a>

    <!-- Stok Barang (badge stok menipis) -->
    <a href="stok_barang.php" class="relative flex items-center justify-between px-4 py-2 rounded-lg hover:bg-green-700 transition">
      <span>📦 Stok Barang</span>
      <?php if ($low_stock > 0): ?>
        <span class="bg-yellow-400 text-yellow-900 text-xs font-semibold px-2 py-0.5 rounded-full">
          <?= $low_stock ?>
        </span>
      <?php endif; ?>
    </a>

<!-- Pengiriman -->
<a href="pengiriman.php" class="relative flex items-center justify-between px-4 py-2 rounded-lg hover:bg-green-700 transition">
  <span>🚚 Pengiriman</span>
  <?php if ($pengiriman > 0): ?>
    <span class="bg-red-600 text-white text-xs font-bold px-2 py-0.5 rounded-full">
      <?= $pengiriman ?>
    </span>
  <?php endif; ?>
</a>

<!-- Pembelian -->
<a href="pembelian.php" class="relative flex items-center justify-between px-4 py-2 rounded-lg hover:bg-green-700 transition">
  <span>🛒 Pembelian</span>
<?php if ($notif_pembelian > 0): ?>
    <span class="bg-yellow-400 text-yellow-900 text-xs font-semibold px-2 py-0.5 rounded-full">
      <?= $notif_pembelian ?>
    </span>
  <?php endif; ?>
</a>
<a href="laporan.php" class="block px-4 py-2 rounded-lg hover:bg-green-700 transition">📊 Laporan</a>
  </nav>

  <div class="mt-auto">
    <a href="../logout.php" class="block px-4 py-2 bg-red-600 hover:bg-red-700 rounded-lg text-center transition">Keluar</a>
  </div>
</aside>
