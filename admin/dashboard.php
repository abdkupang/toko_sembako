<?php
session_start();
include '../koneksi.php';

// Cek role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
  header("Location: ../login.php");
  exit;
}

$nama = $_SESSION['nama_lengkap'];

// =====================
// Query Data Dashboard
// =====================

// Total pengguna aktif
$q_user = $koneksi->query("SELECT COUNT(*) AS total FROM user WHERE status = 'Aktif'");
$total_user = $q_user->fetch_assoc()['total'] ?? 0;

// Total barang
$q_barang = $koneksi->query("SELECT COUNT(*) AS total FROM barang");
$total_barang = $q_barang->fetch_assoc()['total'] ?? 0;

// Barang stok menipis (stok <= 5)
$q_stok_menipis = $koneksi->query("SELECT COUNT(*) AS total FROM stok_menipis");
$stok_menipis = $q_stok_menipis->fetch_assoc()['total'] ?? 0;

// Transaksi hari ini
$tgl_hari_ini = date('Y-m-d');
$q_transaksi = $koneksi->query("
  SELECT COUNT(*) AS total 
  FROM transaksi 
  WHERE DATE(tanggal_transaksi) = '$tgl_hari_ini'
");
$transaksi_hari_ini = $q_transaksi->fetch_assoc()['total'] ?? 0;

// Ambil 5 transaksi terbaru untuk riwayat singkat
$q_riwayat = $koneksi->query("
  SELECT 
    t.kode_transaksi, 
    u.nama_lengkap AS pelanggan, 
    t.tanggal_transaksi, 
    t.total_harga, 
    t.status_transaksi 
  FROM transaksi t
  JOIN user u ON t.id_user = u.id_user
  ORDER BY t.tanggal_transaksi DESC
  LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Admin - Toko Sembako</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 min-h-screen flex">

  <!-- Sidebar -->
  <?php include 'sidebar.php'; ?>

  <!-- Konten utama -->
  <main class="flex-1 ml-64 p-8">
    <header class="flex justify-between items-center mb-8">
      <div>
        <h1 class="text-3xl font-bold text-green-800">Selamat Datang, <?= htmlspecialchars($nama) ?> 👋</h1>
        <p class="text-green-600 mt-1">Anda login sebagai <strong>Admin</strong></p>
      </div>
      <div class="text-sm text-gray-600">
        <span><?= date('l, d F Y') ?></span>
      </div>
    </header>

    <!-- Statistik singkat -->
    <section class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
      <div class="bg-white rounded-xl shadow p-5 border border-green-100">
        <h3 class="text-sm text-gray-500">Total Pengguna Aktif</h3>
        <p class="text-2xl font-bold text-green-700 mt-1"><?= number_format($total_user) ?></p>
      </div>

      <div class="bg-white rounded-xl shadow p-5 border border-green-100">
        <h3 class="text-sm text-gray-500">Total Barang</h3>
        <p class="text-2xl font-bold text-green-700 mt-1"><?= number_format($total_barang) ?></p>
      </div>

      <div class="bg-white rounded-xl shadow p-5 border border-green-100">
        <h3 class="text-sm text-gray-500">Stok Menipis</h3>
        <p class="text-2xl font-bold text-red-600 mt-1"><?= number_format($stok_menipis) ?></p>
      </div>

      <div class="bg-white rounded-xl shadow p-5 border border-green-100">
        <h3 class="text-sm text-gray-500">Transaksi Hari Ini</h3>
        <p class="text-2xl font-bold text-green-700 mt-1"><?= number_format($transaksi_hari_ini) ?></p>
      </div>
    </section>

    <!-- Riwayat Transaksi Terbaru -->
    <section class="bg-white rounded-xl shadow p-6 border border-green-100 mb-8">
      <h2 class="text-xl font-semibold text-green-800 mb-4">Transaksi Terbaru</h2>
      <table class="w-full text-sm border border-gray-200">
        <thead class="bg-green-100 text-green-800">
          <tr>
            <th class="border px-3 py-2 text-left">Kode Transaksi</th>
            <th class="border px-3 py-2 text-left">Pelanggan</th>
            <th class="border px-3 py-2 text-left">Tanggal</th>
            <th class="border px-3 py-2 text-right">Total</th>
            <th class="border px-3 py-2 text-center">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($q_riwayat->num_rows > 0): ?>
            <?php while ($row = $q_riwayat->fetch_assoc()): ?>
              <tr class="hover:bg-gray-50">
                <td class="border px-3 py-2"><?= htmlspecialchars($row['kode_transaksi']) ?></td>
                <td class="border px-3 py-2"><?= htmlspecialchars($row['pelanggan']) ?></td>
                <td class="border px-3 py-2"><?= date('d M Y, H:i', strtotime($row['tanggal_transaksi'])) ?></td>
                <td class="border px-3 py-2 text-right">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
                <td class="border px-3 py-2 text-center">
                  <?php
                    $warna = match($row['status_transaksi']) {
                      'Selesai' => 'text-green-600',
                      'Dikirim' => 'text-blue-600',
                      'Diproses' => 'text-yellow-600',
                      default => 'text-gray-500'
                    };
                  ?>
                  <span class="<?= $warna ?>"><?= htmlspecialchars($row['status_transaksi']) ?></span>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="5" class="text-center py-4 text-gray-500">Belum ada transaksi terbaru.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </section>

<!-- Grafik ringkasan -->
<section class="bg-white rounded-xl shadow p-6 border border-green-100">
  <h2 class="text-xl font-semibold text-green-800 mb-4">Ringkasan Penjualan Mingguan</h2>

  <?php
  // Ambil data penjualan 7 hari terakhir (termasuk hari ini)
  // Pastikan $koneksi (mysqli) sudah di-include di file ini
  $days = 7;
  $start_date = date('Y-m-d', strtotime("-" . ($days - 1) . " days")); // 6 hari lalu sampai hari ini

  $sql = "
    SELECT DATE(tanggal_transaksi) AS tanggal, 
           COALESCE(SUM(total_harga), 0) AS total
    FROM transaksi
    WHERE DATE(tanggal_transaksi) >= '$start_date'
    GROUP BY DATE(tanggal_transaksi)
    ORDER BY DATE(tanggal_transaksi) ASC
  ";

  $res = $koneksi->query($sql);

  // Map hasil query keyed by date
  $totals_by_date = [];
  if ($res) {
    while ($r = $res->fetch_assoc()) {
      $totals_by_date[$r['tanggal']] = (float)$r['total'];
    }
  }

  // Siapkan arrays untuk label dan data (urut dari oldest -> newest)
  $labels = [];
  $data = [];
  $total_week = 0.0;
  for ($i = $days - 1; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('d M', strtotime($d)); // contoh: 18 Nov
    $val = isset($totals_by_date[$d]) ? $totals_by_date[$d] : 0.0;
    $data[] = $val;
    $total_week += $val;
  }

  // Encode untuk JS
  $js_labels = json_encode($labels);
  $js_data = json_encode($data);
  ?>

  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="md:col-span-2">
      <!-- canvas untuk Chart.js -->
      <canvas id="salesChart" class="w-full h-64"></canvas>
    </div>

    <div class="p-4 border rounded-lg bg-green-50">
      <p class="text-sm text-gray-600">Total Penjualan 7 Hari</p>
      <p class="text-2xl font-bold text-green-800 mt-2">Rp <?= number_format($total_week, 0, ',', '.') ?></p>
      <p class="text-xs text-gray-500 mt-2">Periode: <?= htmlspecialchars(date('d M Y', strtotime($start_date))) ?> — <?= date('d M Y') ?></p>
    </div>
  </div>

  <!-- Chart.js CDN -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <script>
    (function(){
      const labels = <?= $js_labels ?>;
      const data = <?= $js_data ?>;

      const ctx = document.getElementById('salesChart').getContext('2d');

      // jika chart instance sudah pernah dibuat di halaman ini, hapus dulu (prevent duplicate)
      if (window._salesChartInstance) {
        window._salesChartInstance.destroy();
      }

      window._salesChartInstance = new Chart(ctx, {
        type: 'line',
        data: {
          labels: labels,
          datasets: [{
            label: 'Total Penjualan (Rp)',
            data: data,
            fill: true,
            tension: 0.3,
            borderWidth: 2,
            pointRadius: 3,
            // biarkan Chart.js default warna, tapi kita set gradient fill programmatically
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          scales: {
            y: {
              ticks: {
                // format angka ke Rupiah pendek di axis
                callback: function(value) {
                  // simple formatting: 1000 -> 1.000
                  return value.toLocaleString('id-ID');
                }
              },
              beginAtZero: true
            }
          },
          plugins: {
            tooltip: {
              callbacks: {
                label: function(context) {
                  let v = context.parsed.y || 0;
                  return 'Rp ' + v.toLocaleString('id-ID');
                }
              }
            },
            legend: { display: false }
          }
        },
        plugins: [{
          id: 'customGradient',
          beforeDraw: (chart) => {
            const ctx = chart.ctx;
            const chartArea = chart.chartArea;
            const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
            gradient.addColorStop(0, 'rgba(16, 185, 129, 0.25)'); // emerald-500 (tailwind) with alpha
            gradient.addColorStop(1, 'rgba(16, 185, 129, 0)');

            chart.data.datasets[0].backgroundColor = gradient;
            chart.data.datasets[0].borderColor = 'rgba(16,185,129,1)'; // border color
          }
        }]
      });
    })();
  </script>
</section>

  </main>

</body>
</html>
