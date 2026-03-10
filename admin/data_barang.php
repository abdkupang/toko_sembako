<?php
session_start();
include '../koneksi.php';

// Cek role admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
  header("Location: ../login.php");
  exit;
}

$upload_dir = '../gambar/barang/';
if (!file_exists($upload_dir)) {
  mkdir($upload_dir, 0777, true);
}

// === CREATE / UPDATE BARANG ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id_barang = $_POST['id_barang'] ?? '';
  $kode_barang = trim($_POST['kode_barang']);
  $nama_barang = trim($_POST['nama_barang']);
  $kategori = trim($_POST['kategori']);
  $satuan = trim($_POST['satuan']);
  $harga_beli = $_POST['harga_beli'];
  $harga_jual = $_POST['harga_jual'];
  $stok = $_POST['stok'];
  // ganti id_supplier -> id_gudang
  $id_gudang = isset($_POST['id_gudang']) && $_POST['id_gudang'] !== '' ? intval($_POST['id_gudang']) : "NULL";
  $gambar_baru = null;

  // Upload file gambar jika ada
  if (!empty($_FILES['gambar']['name'])) {
    $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
    $nama_file = uniqid('barang_') . '.' . strtolower($ext);
    $target = $upload_dir . $nama_file;

    if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target)) {
      $gambar_baru = $nama_file;
    }
  }

  if ($id_barang) {
    // Cek gambar lama
    $old_img_query = $koneksi->query("SELECT gambar FROM barang WHERE id_barang=$id_barang");
    $old_img = $old_img_query->fetch_assoc()['gambar'] ?? '';

    // Update data (pakai id_gudang)
    $update_gambar = $gambar_baru ? ", gambar='$gambar_baru'" : '';
    $sql = "UPDATE barang SET 
              kode_barang='$kode_barang', nama_barang='$nama_barang', kategori='$kategori',
              satuan='$satuan', harga_beli='$harga_beli', harga_jual='$harga_jual', 
              stok='$stok', id_gudang=" . ($id_gudang === "NULL" ? "NULL" : $id_gudang) . " $update_gambar
            WHERE id_barang=$id_barang";
    $koneksi->query($sql);

    // Hapus gambar lama jika diganti
    if ($gambar_baru && $old_img && file_exists($upload_dir . $old_img)) {
      unlink($upload_dir . $old_img);
    }
  } else {
    // Tambah data baru (pakai id_gudang)
    $gambar_sql = $gambar_baru ? "'$gambar_baru'" : "NULL";
    $sql = "INSERT INTO barang (kode_barang, nama_barang, kategori, satuan, harga_beli, harga_jual, stok, id_gudang, gambar)
            VALUES ('$kode_barang', '$nama_barang', '$kategori', '$satuan', '$harga_beli', '$harga_jual', '$stok', " . ($id_gudang === "NULL" ? "NULL" : $id_gudang) . ", $gambar_sql)";
    $koneksi->query($sql);
  }

  header("Location: data_barang.php");
  exit;
}

// === DELETE BARANG ===
if (isset($_GET['hapus'])) {
  $id = (int)$_GET['hapus'];
  $result = $koneksi->query("SELECT gambar FROM barang WHERE id_barang=$id");
  if ($row = $result->fetch_assoc()) {
    $file = $upload_dir . $row['gambar'];
    if ($row['gambar'] && file_exists($file)) {
      unlink($file);
    }
  }
  $koneksi->query("DELETE FROM barang WHERE id_barang=$id");
  header("Location: data_barang.php");
  exit;
}

$q_barang = $koneksi->query("
    SELECT 
        b.*,
        g.nama_perusahaan AS nama_gudang
    FROM barang b
    LEFT JOIN gudang g ON b.id_gudang = g.id_gudang
    ORDER BY b.tanggal_input DESC
");


// Ambil daftar gudang (role Gudang)
$q_gudang = $koneksi->query("
    SELECT 
        g.id_gudang,
        g.nama_perusahaan
    FROM gudang g
    INNER JOIN user u ON g.id_user = u.id_user
    WHERE u.status = 'Aktif'
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Barang - Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 flex">

  <!-- Sidebar -->
  <?php include 'sidebar.php'; ?>

  <!-- Konten Utama -->
  <main class="flex-1 ml-64 p-8">
    <header class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-green-800">Manajemen Data Barang</h1>
      <button onclick="document.getElementById('modalBarang').showModal()" 
              class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700">+ Tambah Barang</button>
    </header>

    <!-- Tabel Barang -->
    <div class="bg-white shadow rounded-xl border border-green-100 p-6 overflow-x-auto">
      <table class="w-full text-sm border border-gray-200">
        <thead class="bg-green-100 text-green-800">
          <tr>
            <th class="border px-3 py-2">No</th>
            <th class="border px-3 py-2">Gambar</th>
            <th class="border px-3 py-2">Kode</th>
            <th class="border px-3 py-2 text-left">Nama Barang</th>
            <th class="border px-3 py-2 text-left">Kategori</th>
            <th class="border px-3 py-2 text-left">Satuan</th>
            <th class="border px-3 py-2 text-right">Harga Beli</th>
            <th class="border px-3 py-2 text-right">Harga Jual</th>
            <th class="border px-3 py-2 text-center">Stok</th>
            <th class="border px-3 py-2 text-left">Gudang</th>
            <th class="border px-3 py-2 text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($q_barang->num_rows > 0): ?>
            <?php $no = 1; while ($row = $q_barang->fetch_assoc()): ?>
              <tr class="hover:bg-gray-50">
                <td class="border px-3 py-2 text-center"><?= $no++ ?></td>
                <td class="border px-3 py-2 text-center">
                  <?php if (!empty($row['gambar'])): ?>
                    <img src="../gambar/barang/<?= htmlspecialchars($row['gambar']) ?>" alt="Gambar" class="h-12 w-12 object-cover rounded">
                  <?php else: ?>
                    <span class="text-gray-400">Tidak ada</span>
                  <?php endif; ?>
                </td>
                <td class="border px-3 py-2"><?= htmlspecialchars($row['kode_barang']) ?></td>
                <td class="border px-3 py-2"><?= htmlspecialchars($row['nama_barang']) ?></td>
                <td class="border px-3 py-2"><?= htmlspecialchars($row['kategori']) ?></td>
                <td class="border px-3 py-2"><?= htmlspecialchars($row['satuan']) ?></td>
                <td class="border px-3 py-2 text-right">Rp<?= number_format($row['harga_beli'], 2, ',', '.') ?></td>
                <td class="border px-3 py-2 text-right">Rp<?= number_format($row['harga_jual'], 2, ',', '.') ?></td>
                <td class="border px-3 py-2 text-center"><?= (int)$row['stok'] ?></td>
                <td class="border px-3 py-2"><?= $row['nama_gudang'] ?: '-' ?></td>
                <td class="border px-3 py-2 text-center">
                  <button onclick='editBarang(<?= json_encode($row) ?>)'
                          class="bg-yellow-400 hover:bg-yellow-500 text-white px-3 py-1 rounded">Edit</button>
                  <a href="?hapus=<?= $row['id_barang'] ?>" 
                     onclick="return confirm('Yakin ingin menghapus barang ini?')"
                     class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded">Hapus</a>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="11" class="text-center py-4 text-gray-500">Belum ada data barang.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>

  <!-- Modal Tambah/Edit Barang -->
  <dialog id="modalBarang" class="rounded-lg shadow-xl p-6 w-1/2">
    <form method="POST" enctype="multipart/form-data" class="space-y-3">
      <h2 class="text-xl font-semibold text-green-800 mb-3" id="modalTitle">Tambah Barang</h2>

      <input type="hidden" name="id_barang" id="id_barang">

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-sm font-medium">Kode Barang</label>
          <input type="text" name="kode_barang" id="kode_barang" required class="border w-full px-3 py-2 rounded">
        </div>
        <div>
          <label class="block text-sm font-medium">Nama Barang</label>
          <input type="text" name="nama_barang" id="nama_barang" required class="border w-full px-3 py-2 rounded">
        </div>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-sm font-medium">Kategori</label>
          <input type="text" name="kategori" id="kategori" class="border w-full px-3 py-2 rounded">
        </div>
        <div>
          <label class="block text-sm font-medium">Satuan</label>
          <input type="text" name="satuan" id="satuan" class="border w-full px-3 py-2 rounded">
        </div>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-sm font-medium">Harga Beli</label>
          <input type="number" name="harga_beli" id="harga_beli" step="0.01" required class="border w-full px-3 py-2 rounded">
        </div>
        <div>
          <label class="block text-sm font-medium">Harga Jual</label>
          <input type="number" name="harga_jual" id="harga_jual" step="0.01" required class="border w-full px-3 py-2 rounded">
        </div>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-sm font-medium">Stok</label>
          <input type="number" name="stok" id="stok" min="0" class="border w-full px-3 py-2 rounded">
        </div>
        <div>
          <label class="block text-sm font-medium">Gudang</label>
          <select name="id_gudang" id="id_gudang" class="border w-full px-3 py-2 rounded">
            <option value="">-- Pilih Gudang --</option>
            <?php while ($gud = $q_gudang->fetch_assoc()): ?>
              <option value="<?= $gud['id_gudang'] ?>"><?= htmlspecialchars($gud['nama_perusahaan']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
      </div>

      <div>
        <label class="block text-sm font-medium">Gambar Barang</label>
        <input type="file" name="gambar" accept="image/*" class="border w-full px-3 py-2 rounded">
      </div>

      <div class="flex justify-end gap-3 pt-4">
        <button type="button" onclick="document.getElementById('modalBarang').close()" class="px-4 py-2 rounded border">Batal</button>
        <button type="submit" class="px-4 py-2 rounded bg-green-600 text-white hover:bg-green-700">Simpan</button>
      </div>
    </form>
  </dialog>

  <script>
    function editBarang(data) {
      document.getElementById('modalTitle').textContent = "Edit Barang";
      document.getElementById('id_barang').value = data.id_barang;
      document.getElementById('kode_barang').value = data.kode_barang;
      document.getElementById('nama_barang').value = data.nama_barang;
      document.getElementById('kategori').value = data.kategori;
      document.getElementById('satuan').value = data.satuan;
      document.getElementById('harga_beli').value = data.harga_beli;
      document.getElementById('harga_jual').value = data.harga_jual;
      document.getElementById('stok').value = data.stok;
      // sesuaikan id_gudang (fallback: data.id_gudang atau data.id_supplier jika ada)
      var gudangId = data.id_gudang ?? data.id_supplier ?? '';
      document.getElementById('id_gudang').value = gudangId;
      document.getElementById('modalBarang').showModal();
    }
  </script>
</body>
</html>
