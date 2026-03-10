<?php
session_start();
include '../koneksi.php';

// Pastikan hanya admin yang bisa akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
  header("Location: ../login.php");
  exit;
}

// ============= HANDLE UPDATE STATUS (AJAX) =============
if (isset($_POST['update_status'])) {
  $id_transaksi = mysqli_real_escape_string($koneksi, $_POST['id_transaksi']);
  $status = mysqli_real_escape_string($koneksi, $_POST['status_transaksi']);
  $koneksi->query("UPDATE transaksi SET status_transaksi='$status' WHERE id_transaksi='$id_transaksi'");
  echo "success";
  exit;
}

// ============= QUERY DATA TRANSAKSI =============
$q_transaksi = $koneksi->query("
  SELECT t.*, u.nama_lengkap 
  FROM transaksi t 
  JOIN user u ON t.id_user = u.id_user 
  ORDER BY t.tanggal_transaksi DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Kelola Pesanan - Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 flex min-h-screen">

  <!-- Sidebar -->
  <?php include 'sidebar.php'; ?>

  <!-- Konten Utama -->
  <main class="flex-1 ml-64 p-8">
    <header class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
      <div>
        <h1 class="text-2xl font-bold text-green-800">🛒 Kelola Pesanan Pelanggan</h1>
        <p class="text-sm text-gray-600 mt-1">Lihat dan kelola transaksi — ubah status, lihat detail, dan cek metode pengambilan.</p>
      </div>
      <div class="text-sm text-gray-600">
        <?= date('l, d F Y') ?>
      </div>
    </header>

    <!-- Cards container -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php if ($q_transaksi && $q_transaksi->num_rows > 0): ?>
        <?php while ($row = $q_transaksi->fetch_assoc()): ?>
          <div class="bg-white rounded-2xl shadow-md border border-green-100 p-4 flex flex-col justify-between">
            <!-- Top: kode, nama, tanggal -->
            <div>
              <div class="flex items-start justify-between gap-3">
                <div>
                  <h3 class="text-lg font-semibold text-green-800">#<?= htmlspecialchars($row['kode_transaksi']) ?></h3>
                  <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($row['nama_lengkap']) ?></p>
                </div>
                <div class="text-right text-xs text-gray-400">
                  <?= date('d/m/Y H:i', strtotime($row['tanggal_transaksi'])) ?>
                </div>
              </div>

              <!-- Ringkasan harga & metode -->
              <div class="mt-4 grid grid-cols-1 gap-2 text-sm text-gray-700">
                <div class="flex items-center justify-between">
                  <span class="text-sm">Total Harga</span>
                  <span class="font-bold text-green-800">Rp<?= number_format($row['total_harga'], 0, ',', '.') ?></span>
                </div>
                <div class="flex items-center justify-between">
                  <span class="text-sm">Metode Pembayaran</span>
                  <span class="text-sm text-gray-700"><?= htmlspecialchars($row['metode_pembayaran']) ?></span>
                </div>
                <div class="flex items-center justify-between">
                  <span class="text-sm">Metode Pengambilan</span>
                  <span class="text-sm inline-block px-2 py-0.5 rounded-md border bg-white text-gray-700">
                    <?= htmlspecialchars($row['metode_pengambilan'] ?? 'Diantarkan') ?>
                  </span>
                </div>
              </div>
            </div>

            <!-- Bottom: status select + action -->
            <div class="mt-4 flex items-center justify-between gap-3">
              <div class="flex-1">
                <label class="text-xs text-gray-500">Status</label>
                <select onchange="ubahStatus(<?= (int)$row['id_transaksi'] ?>, this.value)"
                        class="mt-1 w-full border rounded px-2 py-1 text-sm">
                  <?php
                    $statusList = ['Menunggu Konfirmasi Admin', 'Diproses', 'Dikirim', 'Selesai'];
                    foreach ($statusList as $status) {
                      $selected = ($status == $row['status_transaksi']) ? 'selected' : '';
                      echo "<option value='" . htmlspecialchars($status, ENT_QUOTES) . "' $selected>" . htmlspecialchars($status) . "</option>";
                    }
                  ?>
                </select>
              </div>

              <div class="flex-shrink-0 flex flex-col gap-2 items-end">
                <button onclick="lihatDetail(<?= (int)$row['id_transaksi'] ?>)"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded-md text-sm">
                  Detail
                </button>
                <!-- Optional: tombol Cetak / Resi nanti -->
              </div>
            </div>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="col-span-full text-center text-gray-500 italic py-10">
          Belum ada pesanan.
        </div>
      <?php endif; ?>
    </div>

    <!-- Pagination placeholder (jika diperlukan) -->
    <!-- <div class="mt-6 flex justify-center"> pagination buttons </div> -->

  </main>

  <!-- Modal Detail Pesanan -->
  <dialog id="modalDetail" class="rounded-lg shadow-xl p-6 w-11/12 max-w-4xl">
    <h2 class="text-xl font-semibold text-green-800 mb-4">Detail Pesanan</h2>
    <div id="detailContainer" class="overflow-auto max-h-[60vh]"></div>
    <div class="flex justify-end mt-4">
      <button onclick="document.getElementById('modalDetail').close()" 
              class="px-4 py-2 rounded border">Tutup</button>
    </div>
  </dialog>

  <script>
    // 🔹 Fungsi ubah status transaksi (langsung update via AJAX)
    function ubahStatus(id_transaksi, status) {
      const formData = new FormData();
      formData.append('update_status', true);
      formData.append('id_transaksi', id_transaksi);
      formData.append('status_transaksi', status);

      fetch('kelola_pesanan.php', {
        method: 'POST',
        body: formData
      }).then(res => res.text())
        .then(data => {
          if (data.trim() === 'success') {
            alert('Status transaksi berhasil diperbarui.');
          } else {
            alert('Gagal memperbarui status.');
          }
        }).catch(() => alert('Gagal memperbarui status (network).'));
    }

    // 🔹 Fungsi untuk melihat detail transaksi
    function lihatDetail(id_transaksi) {
      fetch('lihat_detail_pesanan.php?id_transaksi=' + encodeURIComponent(id_transaksi))
        .then(res => res.text())
        .then(html => {
          document.getElementById('detailContainer').innerHTML = html;
          document.getElementById('modalDetail').showModal();
        }).catch(err => {
          alert('Gagal memuat detail: ' + err);
        });
    }
  </script>

</body>
</html>
