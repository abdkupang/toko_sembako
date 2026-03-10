<?php
include '../koneksi.php';
session_start();

if (!isset($_SESSION['id_user'])) {
  header("Location: ../login.php");
  exit;
}

$id_user = $_SESSION['id_user'];
$id_barang = $_GET['id'] ?? null;

// Ambil data barang
if ($id_barang) {
  $query = mysqli_query($koneksi, "SELECT * FROM barang WHERE id_barang = '" . mysqli_real_escape_string($koneksi, $id_barang) . "'");
  $barang = mysqli_fetch_assoc($query);
  if (!$barang) {
    die("Barang tidak ditemukan!");
  }
} else {
  die("ID barang tidak diberikan!");
}

// Jika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $jumlah = intval($_POST['jumlah']);
  $metode = mysqli_real_escape_string($koneksi, $_POST['metode_pembayaran'] ?? 'Tunai');
  $metode_pengambilan = mysqli_real_escape_string($koneksi, $_POST['metode_pengambilan'] ?? 'Diantarkan');
  $alamat = trim($_POST['alamat'] ?? '');
  $harga_satuan = floatval($barang['harga_jual']);
  $subtotal = $harga_satuan * $jumlah;

  // Validasi dasar
  if ($jumlah < 1) {
    echo "<script>alert('Jumlah harus minimal 1.');</script>";
  } elseif ($jumlah > $barang['stok']) {
    echo "<script>alert('Jumlah pesanan melebihi stok tersedia!');</script>";
  } elseif ($metode_pengambilan === 'Diantarkan' && empty($alamat)) {
    echo "<script>alert('Silakan isi alamat pengantaran karena Anda memilih Diantarkan.');</script>";
  } else {
    // Buat kode transaksi unik
    $kode_transaksi = 'TRX-' . strtoupper(uniqid());

    // Escape untuk insert
    $kode_transaksi_q = mysqli_real_escape_string($koneksi, $kode_transaksi);
    $alamat_q = mysqli_real_escape_string($koneksi, $alamat);

    // Insert ke tabel transaksi (simpan total_harga dan metode_pembayaran, alamat, metode_pengambilan)
    $insert_transaksi_sql = "
      INSERT INTO transaksi (kode_transaksi, id_user, total_harga, metode_pembayaran, alamat, metode_pengambilan)
      VALUES ('$kode_transaksi_q', '$id_user', '$subtotal', '$metode', " . 
      ($alamat_q !== "" ? "'$alamat_q'" : "NULL") . ", '$metode_pengambilan')
    ";

    $insert_transaksi = mysqli_query($koneksi, $insert_transaksi_sql);

    if ($insert_transaksi) {
      $id_transaksi = mysqli_insert_id($koneksi);

      // Insert ke detail_transaksi
      $insert_detail = mysqli_query($koneksi, "
        INSERT INTO detail_transaksi (id_transaksi, id_barang, jumlah, harga_satuan, subtotal)
        VALUES ('$id_transaksi', '" . mysqli_real_escape_string($koneksi, $id_barang) . "', '$jumlah', '$harga_satuan', '$subtotal')
      ");

      // Kurangi stok barang
      $update_stok = mysqli_query($koneksi, "
        UPDATE barang SET stok = stok - $jumlah WHERE id_barang = '" . mysqli_real_escape_string($koneksi, $id_barang) . "'
      ");

      if ($insert_detail && $update_stok) {
        echo "<script>
          alert('Pesanan berhasil dikirim! Menunggu konfirmasi admin.');
          window.location.href='pesanan.php';
        </script>";
        exit;
      } else {
        echo "<script>alert('Terjadi kesalahan saat memproses pesanan.');</script>";
      }
    } else {
      echo "<script>alert('Gagal membuat transaksi.');</script>";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pesan Barang - <?= htmlspecialchars($barang['nama_barang']) ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 min-h-screen flex">
  <!-- Sidebar -->
  <?php include 'sidebar.php'; ?>

  <!-- Konten Utama -->
  <main class="flex-1 ml-64 p-8">
    <div class="bg-white rounded-xl shadow-lg border border-green-100 w-full max-w-3xl mx-auto p-6">
      <h1 class="text-2xl font-bold text-green-800 mb-4 text-center">Pesan Barang</h1>

      <div class="flex flex-col md:flex-row gap-6">
        <!-- Gambar Produk -->
        <div class="flex-shrink-0 w-full md:w-1/2">
          <?php if (!empty($barang['gambar']) && file_exists("../gambar/barang/" . $barang['gambar'])): ?>
            <img src="../gambar/barang/<?= htmlspecialchars($barang['gambar']) ?>" 
                 alt="<?= htmlspecialchars($barang['nama_barang']) ?>" 
                 class="w-full h-64 object-cover rounded-lg border border-green-200">
          <?php else: ?>
            <img src="https://cdn-icons-png.flaticon.com/512/1046/1046784.png" 
                 alt="Produk" class="w-full h-64 object-cover rounded-lg border border-green-200">
          <?php endif; ?>
        </div>

        <!-- Detail Produk -->
        <div class="flex-1">
          <h2 class="text-xl font-semibold text-green-700 mb-2"><?= htmlspecialchars($barang['nama_barang']); ?></h2>
          <p class="text-gray-600 text-sm mb-1">Kategori: <?= htmlspecialchars($barang['kategori'] ?: '-'); ?></p>
          <p class="text-gray-600 text-sm mb-1">Stok tersedia: <?= intval($barang['stok']); ?> <?= htmlspecialchars($barang['satuan']); ?></p>
          <p class="text-green-700 font-bold text-2xl mt-2 mb-4">Rp <?= number_format($barang['harga_jual'], 0, ',', '.'); ?></p>

          <!-- Form Pesanan -->
          <form method="POST" class="space-y-4" id="form-pesan">
            <div>
              <label class="block text-sm font-medium mb-1 text-gray-700">Jumlah Pesanan</label>
              <input type="number" name="jumlah" min="1" max="<?= intval($barang['stok']); ?>" required 
                     class="w-full border border-green-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500">
            </div>

            <div>
              <label class="block text-sm font-medium mb-1 text-gray-700">Metode Pembayaran</label>
              <select name="metode_pembayaran" 
                      class="w-full border border-green-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500">
                <option value="Tunai">Tunai</option>
                <option value="Transfer">Transfer</option>
                <option value="QRIS">QRIS</option>
              </select>
            </div>

            <!-- Metode Pengambilan -->
            <div>
              <label class="block text-sm font-medium mb-1 text-gray-700">Metode Pengambilan</label>
              <div class="flex gap-4 items-center">
                <label class="inline-flex items-center">
                  <input type="radio" name="metode_pengambilan" value="Diantarkan" checked class="form-radio" />
                  <span class="ml-2 text-sm text-gray-700">Diantarkan</span>
                </label>
                <label class="inline-flex items-center">
                  <input type="radio" name="metode_pengambilan" value="Diambil di Kantor Kurir" class="form-radio" />
                  <span class="ml-2 text-sm text-gray-700">Diambil di Kantor Kurir</span>
                </label>
              </div>
            </div>

            <!-- Alamat (tampil hanya bila Diantarkan) -->
            <div id="alamat-group">
              <label class="block text-sm font-medium mb-1 text-gray-700">Alamat Pengantaran</label>
<textarea 
    name="alamat"
    id="alamat"
    rows="3"
    placeholder="Masukkan alamat lengkap (jalan, kecamatan, kota, kode pos)"
    class="w-full border border-green-200 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500">
</textarea>

              <p class="text-xs text-gray-500 mt-1">Kosongkan jika ingin mengambil paket di kantor jasa kirim.</p>
            </div>

            <button type="submit" 
                    class="w-full bg-green-600 hover:bg-green-700 text-white font-medium py-2 rounded-lg transition">
              Konfirmasi Pesanan
            </button>
          </form>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <footer class="mt-10 text-center text-gray-500 text-sm">
      &copy; <?= date('Y') ?> <span class="text-green-700 font-semibold">Toko Sembako</span>. Semua hak dilindungi.
    </footer>
  </main>

<script>
(function () {

    const form = document.getElementById('form-pesan');
    const alamatGroup = document.getElementById('alamat-group');
    const alamatInput = document.getElementById('alamat');
    const radios = document.querySelectorAll('input[name="metode_pengambilan"]');

    function toggleAlamat() {
        const metode = document.querySelector('input[name="metode_pengambilan"]:checked').value;

        if (metode === 'Diantarkan') {
            alamatGroup.style.display = 'block';
            alamatInput.setAttribute('required', 'required');
        } else {
            alamatGroup.style.display = 'none';
            alamatInput.removeAttribute('required');
            alamatInput.value = '';
        }
    }

    radios.forEach(radio => {
        radio.addEventListener('change', toggleAlamat);
    });

    form.addEventListener('submit', function (e) {
        const metode = document.querySelector('input[name="metode_pengambilan"]:checked').value;
        const alamat = alamatInput.value.trim();

        if (metode === 'Diantarkan' && alamat === '') {
            e.preventDefault();
            alert('Alamat wajib diisi karena Anda memilih metode Diantarkan.');
            alamatInput.focus();
        }
    });

    // inisialisasi awal
    toggleAlamat();

})();
</script>

</body>
</html>
