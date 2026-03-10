<?php
session_start();
include '../koneksi.php';

// Pastikan hanya admin yang bisa akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
  header("Location: ../login.php");
  exit;
}

$id_admin = $_SESSION['id_user'];

// ============= HANDLE PERMINTAAN RESTOK =============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['permintaan_restok'])) {
  $id_barang = isset($_POST['id_barang']) ? intval($_POST['id_barang']) : 0;
  $id_gudang = isset($_POST['id_gudang']) ? intval($_POST['id_gudang']) : 0;
  $jumlah_permintaan = isset($_POST['jumlah_permintaan']) ? intval($_POST['jumlah_permintaan']) : 0;

  // Validasi input minimal
  if ($id_barang <= 0 || $jumlah_permintaan <= 0) {
    header("Location: stok.php?error=invalid_input");
    exit;
  }

  // Jika id_gudang tidak tersedia -> batalkan dan beri pesan
  if ($id_gudang <= 0) {
    header("Location: stok.php?error=no_gudang");
    exit;
  }

  // Prepared statement insert (lebih aman)
  $stmt = $koneksi->prepare("INSERT INTO permintaan_restok (id_admin, id_gudang, id_barang, jumlah_permintaan) VALUES (?, ?, ?, ?)");
  $stmt->bind_param("iiii", $id_admin, $id_gudang, $id_barang, $jumlah_permintaan);

  if ($stmt->execute()) {
    header("Location: stok.php?success=1");
    exit;
  } else {
    header("Location: stok.php?error=db_error");
    exit;
  }
}

// ============= QUERY DATA =============
$q_barang = $koneksi->query("
    SELECT 
        b.id_barang,
        b.kode_barang,
        b.nama_barang,
        b.stok,
        b.satuan,
        b.harga_beli,
        b.harga_jual,
        b.id_gudang,
        b.gambar,
        g.nama_perusahaan AS gudang
    FROM barang b
    LEFT JOIN gudang g ON b.id_gudang = g.id_gudang
    ORDER BY b.nama_barang ASC
");

// daftar gudang (user dengan role = 'Gudang') untuk dropdown di modal
$q_gudangs = $koneksi->query("
    SELECT 
        g.id_gudang,
        g.nama_perusahaan
    FROM gudang g
    INNER JOIN user u ON g.id_user = u.id_user
    WHERE u.status = 'Aktif'
    ORDER BY g.nama_perusahaan ASC
");

$q_stok_menipis = $koneksi->query("SELECT * FROM stok_menipis");

$q_riwayat = $koneksi->query("
  SELECT r.*, b.nama_barang, u.nama_lengkap AS user
  FROM riwayat_stok r
  LEFT JOIN barang b ON r.id_barang = b.id_barang
  LEFT JOIN user u ON r.id_user = u.id_user
  ORDER BY r.tanggal DESC
");

function gambar_path($file) {
  $path = __DIR__ . "/../gambar/barang/" . $file;
  if (!empty($file) && file_exists($path)) {
    return "../gambar/barang/" . $file;
  }
  // fallback
  return "https://cdn-icons-png.flaticon.com/512/1046/1046784.png";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manajemen Stok - Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 flex">

  <!-- Sidebar -->
  <?php include 'sidebar.php'; ?>

  <!-- Konten utama -->
  <main class="flex-1 ml-64 p-8">
    <header class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-green-800">Manajemen Stok Barang</h1>
    </header>

    <!-- Notifikasi -->
    <?php if (isset($_GET['success'])): ?>
      <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-2 rounded mb-4">
        ✅ Permintaan restok berhasil dikirim!
      </div>
    <?php elseif (isset($_GET['error'])): ?>
      <div class="bg-red-100 border border-red-300 text-red-700 px-4 py-2 rounded mb-4">
        ⚠️ Terjadi kesalahan: <?= htmlspecialchars($_GET['error']) ?>
      </div>
    <?php endif; ?>

    <!-- Tabel stok barang (dengan gambar & tombol minta restok yang jelas) -->
    <section class="bg-white border border-green-100 shadow rounded-xl p-6 mb-8">
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold text-green-800">📦 Data Stok Barang</h2>
        <div class="text-sm text-gray-500">Total item: <?= $q_barang->num_rows ?></div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-sm border border-gray-200">
          <thead class="bg-green-100 text-green-800">
            <tr>
              <th class="border px-3 py-2">No</th>
              <th class="border px-3 py-2 text-left">Produk</th>
              <th class="border px-3 py-2">Kode</th>
              <th class="border px-3 py-2">Stok</th>
              <th class="border px-3 py-2">Satuan</th>
              <th class="border px-3 py-2 text-left">Gudang</th>
              <th class="border px-3 py-2 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($q_barang->num_rows > 0): $no = 1; ?>
              <?php while ($row = $q_barang->fetch_assoc()): 
                $is_low = intval($row['stok']) <= 5;
                $img = gambar_path($row['gambar'] ?? '');
                $has_gudang = !empty($row['id_gudang']) && $row['id_gudang'] > 0;
              ?>
                <tr class="hover:bg-gray-50 <?= $is_low ? 'bg-red-50' : '' ?>">
                  <td class="border px-3 py-2 text-center align-middle"><?= $no++ ?></td>

                  <!-- Nama & gambar -->
                  <td class="border px-3 py-2 align-middle">
                    <div class="flex items-center gap-3">
                      <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($row['nama_barang']) ?>" class="w-12 h-12 object-cover rounded-md border border-green-200">
                      <div>
                        <div class="font-medium text-gray-800"><?= htmlspecialchars($row['nama_barang']) ?></div>
                        <div class="text-xs text-gray-500">Rp <?= number_format($row['harga_jual'], 0, ',', '.') ?> / <?= htmlspecialchars($row['satuan']) ?></div>
                        <?php if ($is_low): ?>
                          <div class="text-xs text-red-600 font-semibold mt-1">Stok menipis</div>
                        <?php endif; ?>
                      </div>
                    </div>
                  </td>

                  <td class="border px-3 py-2 text-center align-middle"><?= htmlspecialchars($row['kode_barang']) ?></td>

                  <td class="border px-3 py-2 text-center font-semibold <?= $is_low ? 'text-red-600' : 'text-green-700' ?> align-middle">
                    <?= intval($row['stok']) ?>
                  </td>

                  <td class="border px-3 py-2 text-center align-middle"><?= htmlspecialchars($row['satuan']) ?></td>

                  <td class="border px-3 py-2 align-middle">
                    <?php if ($has_gudang): ?>
                      <div class="text-sm"><?= htmlspecialchars($row['gudang']) ?></div>
                    <?php else: ?>
                      <div class="text-sm text-gray-400 italic">Tidak ada gudang</div>
                    <?php endif; ?>
                  </td>

                  <td class="border px-3 py-2 text-center align-middle">
                    <!-- Tombol Minta Restok: jelas & berwarna, nonaktif jika tidak ada gudang -->
                    <?php if ($has_gudang): ?>
                      <button
                        onclick='bukaModalPermintaan(<?= json_encode([
                          'id_barang' => (int)$row['id_barang'],
                          'nama_barang' => $row['nama_barang'],
                          'gudang' => $row['gudang'],
                          'id_gudang' => (int)$row['id_gudang'],
                          'gambar' => $row['gambar']
                        ], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'
                        class="inline-flex items-center gap-2 bg-yellow-500 hover:bg-yellow-600 text-black font-semibold px-3 py-1 rounded-md shadow">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7h18M3 12h18M3 17h18" />
                        </svg>
                        Minta Restok
                      </button>
                    <?php else: ?>
                      <button title="Tidak ada gudang untuk barang ini" disabled
                              class="inline-flex items-center gap-2 bg-gray-200 text-gray-500 px-3 py-1 rounded-md cursor-not-allowed">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        Tidak Tersedia
                      </button>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="7" class="text-center py-4 text-gray-500">Belum ada data barang.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Barang stok menipis -->
    <section class="bg-white border border-yellow-200 shadow rounded-xl p-6 mb-8">
      <h2 class="text-lg font-semibold text-yellow-700 mb-3">⚠️ Barang dengan Stok Menipis (≤ 5)</h2>
      <ul class="list-disc ml-6 text-sm">
        <?php if ($q_stok_menipis->num_rows > 0): ?>
          <?php while ($s = $q_stok_menipis->fetch_assoc()): ?>
            <li><?= htmlspecialchars($s['nama_barang']) ?> — <strong><?= $s['stok'] ?> <?= $s['satuan'] ?></strong></li>
          <?php endwhile; ?>
        <?php else: ?>
          <li class="text-gray-500">Tidak ada stok menipis saat ini.</li>
        <?php endif; ?>
      </ul>
    </section>

    <!-- Riwayat Stok -->
    <section class="bg-white border border-green-100 shadow rounded-xl p-6">
      <h2 class="text-lg font-semibold text-green-800 mb-3">📜 Riwayat Perubahan Stok</h2>
      <div class="overflow-x-auto">
        <table class="w-full text-sm border border-gray-200">
          <thead class="bg-gray-100 text-green-800">
            <tr>
              <th class="border px-3 py-2">Tanggal</th>
              <th class="border px-3 py-2">Nama Barang</th>
              <th class="border px-3 py-2 text-center">Perubahan</th>
              <th class="border px-3 py-2">Keterangan</th>
              <th class="border px-3 py-2">User</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($q_riwayat->num_rows > 0): ?>
              <?php while ($r = $q_riwayat->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50">
                  <td class="border px-3 py-2"><?= date('d-m-Y H:i', strtotime($r['tanggal'])) ?></td>
                  <td class="border px-3 py-2"><?= htmlspecialchars($r['nama_barang']) ?></td>
                  <td class="border px-3 py-2 text-center font-semibold <?= $r['perubahan_stok'] < 0 ? 'text-red-600' : 'text-green-600' ?>">
                    <?= $r['perubahan_stok'] ?>
                  </td>
                  <td class="border px-3 py-2"><?= htmlspecialchars($r['keterangan']) ?></td>
                  <td class="border px-3 py-2"><?= htmlspecialchars($r['user']) ?></td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="5" class="text-center py-4 text-gray-500">Belum ada riwayat stok.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>

  <!-- Modal Permintaan Restok -->
  <dialog id="modalPermintaan" class="rounded-lg shadow-xl p-6 w-11/12 max-w-md">
    <form method="POST" class="space-y-3" id="formPermintaan">
      <h2 class="text-xl font-semibold text-green-800 mb-1">Permintaan Restok</h2>

      <input type="hidden" name="id_barang" id="id_barang">
      <input type="hidden" name="permintaan_restok" value="1">

      <div class="flex gap-3 items-start">
        <img id="preview_gambar" src="https://cdn-icons-png.flaticon.com/512/1046/1046784.png" alt="Preview" class="w-20 h-20 object-cover rounded border">
        <div class="flex-1">
          <div>
            <label class="block text-sm font-medium">Nama Barang</label>
            <input type="text" id="nama_barang" class="border w-full px-3 py-2 rounded bg-gray-100" readonly>
          </div>

          <div class="mt-2">
            <label class="block text-sm font-medium">Pilih Gudang</label>
            <select name="id_gudang" id="id_gudang_select" class="border w-full px-3 py-2 rounded" required>
              <option value="">-- Pilih Gudang --</option>
              <?php
              // render options dari daftar gudang
              if ($q_gudangs->num_rows > 0) {
while ($s = $q_gudangs->fetch_assoc()) {
    echo '<option value="'.(int)$s['id_gudang'].'">'
        . htmlspecialchars($s['nama_perusahaan'])
        . '</option>';
}
$q_gudangs->data_seek(0);

              }
              ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">Jika gudang default tidak sesuai, pilih gudang lain.</p>
          </div>
        </div>
      </div>

      <div>
        <label class="block text-sm font-medium">Jumlah Permintaan</label>
        <input type="number" name="jumlah_permintaan" id="jumlah_permintaan" min="1" value="10" required class="border w-full px-3 py-2 rounded">
      </div>

      <div class="flex justify-end gap-3 pt-2">
        <button type="button" onclick="document.getElementById('modalPermintaan').close()" class="px-4 py-2 border rounded">Batal</button>
        <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Kirim Permintaan</button>
      </div>
    </form>
  </dialog>

  <script>
    // bukaModalPermintaan sekarang mengisi gambar, nama, gudang default, dan validasi
    function bukaModalPermintaan(data) {
      // data dikirim dari PHP encoded JSON
      console.log('bukaModalPermintaan data:', data);

      document.getElementById('id_barang').value = data.id_barang;
      document.getElementById('nama_barang').value = data.nama_barang;

      // preview gambar
      var gambar = data.gambar ? ("../gambar/barang/" + data.gambar) : "https://cdn-icons-png.flaticon.com/512/1046/1046784.png";
      // cek file mungkin tidak ada — tetap set src (browser akan fallback)
      document.getElementById('preview_gambar').src = gambar;

      // set gudang default jika ada
      var select = document.getElementById('id_gudang_select');
      if (data.id_gudang && data.id_gudang !== '') {
        // try set value, jika option ada maka akan memilih
        select.value = data.id_gudang;
      } else {
        // kosongkan pilihan jika tidak tersedia
        select.value = "";
      }

      // show modal
      document.getElementById('modalPermintaan').showModal();
    }

    // Validasi sebelum submit: pastikan gudang dipilih
    document.getElementById('formPermintaan').addEventListener('submit', function(e){
      var select = document.getElementById('id_gudang_select');
      if (!select.value) {
        e.preventDefault();
        alert('Silakan pilih gudang untuk permintaan restok.');
        return false;
      }
      var jumlah = parseInt(document.getElementById('jumlah_permintaan').value) || 0;
      if (jumlah <= 0) {
        e.preventDefault();
        alert('Jumlah permintaan harus lebih besar dari 0.');
        return false;
      }
      // boleh submit
    });
  </script>
</body>
</html>
