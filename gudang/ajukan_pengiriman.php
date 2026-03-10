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
| Ambil ID Gudang
|--------------------------------------------------------------------------
*/
$qGudang = $koneksi->query("
    SELECT id_gudang
    FROM gudang
    WHERE id_user = $id_user
    LIMIT 1
");

if (!$qGudang || $qGudang->num_rows === 0) {
    $_SESSION['pesan_error'] = 'Akun gudang tidak terdaftar.';
    header("Location: stok_barang.php");
    exit;
}

$id_gudang = (int) $qGudang->fetch_assoc()['id_gudang'];

/*
|--------------------------------------------------------------------------
| Ambil SATU Admin Aktif (WAJIB untuk FK)
|--------------------------------------------------------------------------
*/
$qAdmin = $koneksi->query("
    SELECT id_user
    FROM user
    WHERE role = 'Admin'
      AND status = 'Aktif'
    ORDER BY id_user ASC
    LIMIT 1
");

if (!$qAdmin || $qAdmin->num_rows === 0) {
    $_SESSION['pesan_error'] = 'Tidak ada admin aktif di sistem.';
    header("Location: stok_barang.php");
    exit;
}

$id_admin = (int) $qAdmin->fetch_assoc()['id_user'];

/*
|--------------------------------------------------------------------------
| PROSES SUBMIT
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id_barang         = (int) ($_POST['id_barang'] ?? 0);
    $jumlah_permintaan = (int) ($_POST['jumlah_permintaan'] ?? 0);
    $catatan           = trim($_POST['catatan'] ?? '');

    if ($id_barang <= 0 || $jumlah_permintaan <= 0) {
        $_SESSION['pesan_error'] = 'Data tidak valid.';
        header("Location: stok_barang.php");
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | Validasi barang milik gudang
    |--------------------------------------------------------------------------
    */
    $qBarang = $koneksi->query("
        SELECT nama_barang
        FROM barang
        WHERE id_barang = $id_barang
          AND id_gudang = $id_gudang
        LIMIT 1
    ");

    if (!$qBarang || $qBarang->num_rows === 0) {
        $_SESSION['pesan_error'] = 'Barang tidak ditemukan.';
        header("Location: stok_barang.php");
        exit;
    }

    $barang = $qBarang->fetch_assoc();
    $nama_barang = $barang['nama_barang'];

    /*
    |--------------------------------------------------------------------------
    | INSERT permintaan_restok (VALID FK)
    |--------------------------------------------------------------------------
    */
    $stmt = $koneksi->prepare("
        INSERT INTO permintaan_restok
        (id_admin, id_gudang, id_barang, jumlah_permintaan, status)
        VALUES (?, ?, ?, ?, 'Menunggu')
    ");

    if (!$stmt) {
        $_SESSION['pesan_error'] = $koneksi->error;
        header("Location: stok_barang.php");
        exit;
    }

    $stmt->bind_param(
        "iiii",
        $id_admin,
        $id_gudang,
        $id_barang,
        $jumlah_permintaan
    );

    $stmt->execute();
    $stmt->close();

    /*
    |--------------------------------------------------------------------------
    | Riwayat stok (log)
    |--------------------------------------------------------------------------
    */
    $keterangan = "Pengajuan restok '{$nama_barang}' sebanyak {$jumlah_permintaan} unit";

    $log = $koneksi->prepare("
        INSERT INTO riwayat_stok
        (id_barang, perubahan_stok, keterangan, id_user)
        VALUES (?, 0, ?, ?)
    ");

    if ($log) {
        $log->bind_param("isi", $id_barang, $keterangan, $id_user);
        $log->execute();
        $log->close();
    }

    $_SESSION['pesan_sukses'] = 'Permintaan restok berhasil diajukan.';
    header("Location: stok_barang.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| MODE GET (untuk form)
|--------------------------------------------------------------------------
*/
$id_barang = (int) ($_GET['id_barang'] ?? 0);
$nama_barang = '';

if ($id_barang > 0) {
    $q = $koneksi->query("
        SELECT nama_barang
        FROM barang
        WHERE id_barang = $id_barang
          AND id_gudang = $id_gudang
        LIMIT 1
    ");

    if ($q && $q->num_rows > 0) {
        $nama_barang = $q->fetch_assoc()['nama_barang'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Ajukan Permintaan Restok</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 min-h-screen flex justify-center py-10">

<div class="w-full max-w-xl bg-white rounded-xl shadow p-6">
    <h1 class="text-xl font-semibold text-green-800 mb-4">
        Ajukan Permintaan Restok
    </h1>

    <?php if (!empty($_SESSION['pesan_error'])): ?>
        <div class="mb-3 p-3 bg-red-100 text-red-800 rounded">
            <?= htmlspecialchars($_SESSION['pesan_error']) ?>
        </div>
        <?php unset($_SESSION['pesan_error']); ?>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
        <input type="hidden" name="id_barang" value="<?= $id_barang ?>">

        <div>
            <label class="block text-sm">Nama Barang</label>
            <input type="text" readonly value="<?= htmlspecialchars($nama_barang) ?>"
                   class="w-full border rounded px-3 py-2 bg-gray-100">
        </div>

        <div>
            <label class="block text-sm">Jumlah</label>
            <input type="number" name="jumlah_permintaan" min="1" required
                   class="w-full border rounded px-3 py-2">
        </div>

        <div>
            <label class="block text-sm">Catatan</label>
            <textarea name="catatan" rows="3"
                      class="w-full border rounded px-3 py-2"></textarea>
        </div>

        <div class="flex gap-3">
            <button class="bg-green-600 text-white px-4 py-2 rounded">
                Ajukan
            </button>
            <a href="stok_barang.php" class="px-4 py-2 border rounded">
                Batal
            </a>
        </div>
    </form>
</div>

</body>
</html>
