<?php
include '../koneksi.php';

$id_transaksi = $_GET['id_transaksi'] ?? '';
$id_transaksi = mysqli_real_escape_string($koneksi, $id_transaksi);

// Ambil info transaksi (alamat & metode_pengambilan)
$trx_q = $koneksi->query("
  SELECT alamat, metode_pengambilan, kode_transaksi
  FROM transaksi
  WHERE id_transaksi = '$id_transaksi'
  LIMIT 1
");

$trx = $trx_q && $trx_q->num_rows ? $trx_q->fetch_assoc() : null;

// Ambil detail barang beserta data gambar
$q = $koneksi->query("
  SELECT d.*, b.nama_barang, b.gambar
  FROM detail_transaksi d
  JOIN barang b ON d.id_barang = b.id_barang
  WHERE d.id_transaksi = '$id_transaksi'
");

if (!$trx) {
  echo '<p class="text-center text-red-600">Transaksi tidak ditemukan.</p>';
  exit;
}
?>

<!-- Informasi Transaksi -->
<div class="mb-4 text-sm text-gray-700">
  <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
    <div>
      <p class="font-medium text-gray-800">Kode Transaksi</p>
      <p class="text-gray-600 mb-2"><?= htmlspecialchars($trx['kode_transaksi'] ?? '-') ?></p>

      <p class="font-medium text-gray-800">Metode Pengambilan</p>
      <p class="text-gray-600 mb-2"><?= htmlspecialchars($trx['metode_pengambilan'] ?? 'Diantarkan') ?></p>
    </div>

    <div>
      <p class="font-medium text-gray-800">Alamat Pengantaran</p>
      <?php if (!empty($trx['alamat']) && strtolower(trim($trx['metode_pengambilan'] ?? '')) === 'diantarkan'): ?>
        <div class="mt-1 p-3 bg-white border rounded text-sm text-gray-600 whitespace-pre-line">
          <?= nl2br(htmlspecialchars($trx['alamat'])) ?>
        </div>
      <?php elseif (strtolower(trim($trx['metode_pengambilan'] ?? '')) === 'diambil di kantor kurir'): ?>
        <p class="text-gray-600 mt-1">Pelanggan memilih untuk mengambil paket di kantor jasa kirim.</p>
      <?php else: ?>
        <p class="text-red-600 mt-1">Belum ada alamat tercatat.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($q && $q->num_rows > 0): ?>
  <table class="w-full text-sm border border-gray-200">
    <thead class="bg-green-100 text-green-800">
      <tr>
        <th class="border px-3 py-2">No</th>
        <th class="border px-3 py-2 text-left">Produk</th>
        <th class="border px-3 py-2 text-center">Jumlah</th>
        <th class="border px-3 py-2 text-right">Harga Satuan</th>
        <th class="border px-3 py-2 text-right">Subtotal</th>
      </tr>
    </thead>
    <tbody>
      <?php $no = 1; while ($r = $q->fetch_assoc()): ?>
        <?php
          // tentukan path gambar
          $gambarFile = $r['gambar'] ?? '';
          $gambarPath = (!empty($gambarFile) && file_exists(__DIR__ . "/../gambar/barang/" . $gambarFile))
            ? "../gambar/barang/" . $gambarFile
            : "https://cdn-icons-png.flaticon.com/512/1046/1046784.png";
        ?>
        <tr class="align-middle">
          <td class="border px-3 py-2 text-center"><?= $no++ ?></td>
          <td class="border px-3 py-2">
            <div class="flex items-center gap-3">
              <img src="<?= htmlspecialchars($gambarPath) ?>" alt="<?= htmlspecialchars($r['nama_barang']) ?>"
                   class="w-12 h-12 object-cover rounded-md border border-green-200">
              <div>
                <div class="font-medium text-gray-800"><?= htmlspecialchars($r['nama_barang']) ?></div>
                <?php if (!empty($r['keterangan'] ?? '')): ?>
                  <div class="text-xs text-gray-500"><?= htmlspecialchars($r['keterangan']) ?></div>
                <?php endif; ?>
              </div>
            </div>
          </td>
          <td class="border px-3 py-2 text-center"><?= intval($r['jumlah']) ?></td>
          <td class="border px-3 py-2 text-right">Rp<?= number_format($r['harga_satuan'], 2, ',', '.') ?></td>
          <td class="border px-3 py-2 text-right">Rp<?= number_format($r['subtotal'], 2, ',', '.') ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
<?php else: ?>
  <p class="text-center text-gray-500">Tidak ada detail pesanan.</p>
<?php endif; ?>
