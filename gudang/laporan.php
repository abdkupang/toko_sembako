<?php
session_start();
include '../koneksi.php';

/*
|--------------------------------------------------------------------------
| Proteksi Akses
|--------------------------------------------------------------------------
*/
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Gudang') {
    header("Location: ../login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];
$nama    = $_SESSION['nama_lengkap'] ?? 'Gudang';

/*
|--------------------------------------------------------------------------
| Ambil ID Gudang dari tabel gudang
|--------------------------------------------------------------------------
*/
$qGudang = $koneksi->query("
    SELECT id_gudang
    FROM gudang
    WHERE id_user = $id_user
    LIMIT 1
");

if (!$qGudang || $qGudang->num_rows === 0) {
    die('Akun gudang tidak terdaftar.');
}

$id_gudang = (int) $qGudang->fetch_assoc()['id_gudang'];

/*
|--------------------------------------------------------------------------
| Ambil Filter Tanggal
|--------------------------------------------------------------------------
*/
$tgl_awal  = $_GET['tgl_awal']  ?? '';
$tgl_akhir = $_GET['tgl_akhir'] ?? '';

/*
|--------------------------------------------------------------------------
| Query Laporan (AMAN & KONSISTEN)
|--------------------------------------------------------------------------
*/
$sql = "
    SELECT 
        p.id_permintaan,
        b.nama_barang,
        b.satuan,
        p.jumlah_permintaan,
        p.tanggal_permintaan,
        p.tanggal_pengiriman,
        p.status,
        u.nama_lengkap AS admin_peminta
    FROM permintaan_restok p
    INNER JOIN barang b ON p.id_barang = b.id_barang
    INNER JOIN user u   ON p.id_admin  = u.id_user
    WHERE p.id_gudang = ?
";

$params = [];
$types  = "i";
$params[] = $id_gudang;

if ($tgl_awal !== '' && $tgl_akhir !== '') {
    $sql .= " AND DATE(p.tanggal_permintaan) BETWEEN ? AND ?";
    $types  .= "ss";
    $params[] = $tgl_awal;
    $params[] = $tgl_akhir;
}

$sql .= " ORDER BY p.tanggal_permintaan DESC";

$stmt = $koneksi->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$laporan = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pembelian / Pengiriman - Gudang</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 flex">

<?php include 'sidebar.php'; ?>

<main class="flex-1 ml-64 p-6">

<header class="bg-white border border-green-200 rounded-lg p-4 shadow-sm flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-green-800">Laporan Pembelian / Pengiriman</h1>
    <span class="text-green-600"><?= htmlspecialchars($nama) ?> - Gudang</span>
</header>

<section class="bg-white border border-green-200 rounded-lg p-6 shadow-sm">

<form method="GET" class="flex flex-wrap gap-3 mb-4">
    <div>
        <label class="block text-sm">Tanggal Awal</label>
        <input type="date" name="tgl_awal" value="<?= htmlspecialchars($tgl_awal) ?>" class="border px-2 py-1 rounded">
    </div>

    <div>
        <label class="block text-sm">Tanggal Akhir</label>
        <input type="date" name="tgl_akhir" value="<?= htmlspecialchars($tgl_akhir) ?>" class="border px-2 py-1 rounded">
    </div>

    <div class="flex items-end gap-2">
        <button class="bg-green-600 text-white px-4 py-2 rounded">
            Tampilkan
        </button>

        <a href="cetak_laporan.php?tgl_awal=<?= urlencode($tgl_awal) ?>&tgl_akhir=<?= urlencode($tgl_akhir) ?>"
           target="_blank"
           class="bg-blue-600 text-white px-4 py-2 rounded">
            Cetak
        </a>
    </div>
</form>

<?php if ($laporan && $laporan->num_rows > 0): ?>

<div class="overflow-x-auto">
<table class="min-w-full bg-white border rounded shadow">
<thead class="bg-green-100">
<tr>
    <th class="px-4 py-2 text-left">Barang</th>
    <th class="px-4 py-2 text-center">Jumlah</th>
    <th class="px-4 py-2 text-center">Satuan</th>
    <th class="px-4 py-2 text-center">Tgl Permintaan</th>
    <th class="px-4 py-2 text-center">Tgl Pengiriman</th>
    <th class="px-4 py-2 text-center">Status</th>
    <th class="px-4 py-2 text-center">Admin</th>
</tr>
</thead>

<tbody>
<?php while ($row = $laporan->fetch_assoc()): ?>
<tr class="border-t">
    <td class="px-4 py-2"><?= htmlspecialchars($row['nama_barang']) ?></td>
    <td class="px-4 py-2 text-center"><?= (int)$row['jumlah_permintaan'] ?></td>
    <td class="px-4 py-2 text-center"><?= htmlspecialchars($row['satuan']) ?></td>
    <td class="px-4 py-2 text-center"><?= date('d-m-Y', strtotime($row['tanggal_permintaan'])) ?></td>
    <td class="px-4 py-2 text-center">
        <?= $row['tanggal_pengiriman'] ? date('d-m-Y', strtotime($row['tanggal_pengiriman'])) : '-' ?>
    </td>
    <td class="px-4 py-2 text-center"><?= $row['status'] ?></td>
    <td class="px-4 py-2 text-center"><?= htmlspecialchars($row['admin_peminta']) ?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>

<?php else: ?>
<p class="text-center text-gray-600 py-6">Tidak ada data laporan.</p>
<?php endif; ?>

</section>
</main>
</body>
</html>
