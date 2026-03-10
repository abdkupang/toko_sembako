<?php
    session_start();
    include '../koneksi.php';

    // =====================================================
    // Proteksi akses
    // =====================================================
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Gudang') {
        header("Location: ../login.php");
        exit;
    }

    $id_user = (int)$_SESSION['id_user'];
    $nama    = $_SESSION['nama_lengkap'];

    // =====================================================
    // Ambil id_gudang
    // =====================================================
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

    // =====================================================
    // Ambil transaksi pelanggan (status Diproses)
    // =====================================================
    $pesanan = $koneksi->query("
        SELECT
            t.id_transaksi,
            t.kode_transaksi,
            t.tanggal_transaksi,
            t.status_transaksi,
            t.metode_pengambilan,
            u.nama_lengkap AS pelanggan
        FROM transaksi t
        JOIN detail_transaksi d ON t.id_transaksi = d.id_transaksi
        JOIN barang b ON d.id_barang = b.id_barang
        JOIN gudang g ON b.id_gudang = g.id_gudang
        JOIN user u ON t.id_user = u.id_user
        WHERE t.status_transaksi = 'Diproses'
          AND g.id_gudang = $id_gudang
        GROUP BY t.id_transaksi
        ORDER BY t.tanggal_transaksi DESC
    ");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengiriman Pesanan - Gudang</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-green-50 flex">

    <?php include 'sidebar.php'; ?>

    <main class="flex-1 ml-64 p-6">

        <header class="bg-white border border-green-200 rounded-lg p-4 shadow-sm flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-green-800">🚚 Pengiriman Pesanan Pelanggan</h1>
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

            <h2 class="text-lg font-semibold text-green-800 mb-4">
                Daftar Pesanan Pelanggan (Status: Diproses)
            </h2>

            <?php if ($pesanan && $pesanan->num_rows > 0): ?>

                <?php while ($trx = $pesanan->fetch_assoc()): ?>

                    <div class="border border-gray-200 rounded-lg mb-6 overflow-hidden">

                        <!-- Header Transaksi -->
                        <div class="bg-green-100 px-4 py-3 flex justify-between items-center">
                            <div>
                                <p class="font-semibold text-green-800">
                                    Kode Transaksi: <?= htmlspecialchars($trx['kode_transaksi']) ?>
                                </p>
                                <p class="text-sm text-gray-600">
                                    Pelanggan: <?= htmlspecialchars($trx['pelanggan']) ?> |
                                    <?= date('d M Y H:i', strtotime($trx['tanggal_transaksi'])) ?>
                                </p>
                            </div>

                            <form action="proses_kirim_pesanan.php" method="POST">
                                <input type="hidden" name="id_transaksi" value="<?= (int)$trx['id_transaksi'] ?>">
                                <button type="submit"
                                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-1 rounded-md">
                                    Kirim Pesanan
                                </button>
                            </form>
                        </div>

                        <!-- Detail Produk -->
                        <div class="p-4">
                            <table class="w-full text-sm border border-gray-200">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="border px-3 py-2 text-left">Nama Barang</th>
                                        <th class="border px-3 py-2 text-center">Jumlah</th>
                                        <th class="border px-3 py-2 text-center">Harga Satuan</th>
                                        <th class="border px-3 py-2 text-center">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                        $detail = $koneksi->query("
                                            SELECT
                                                b.nama_barang,
                                                d.jumlah,
                                                d.harga_satuan,
                                                d.subtotal
                                            FROM detail_transaksi d
                                            JOIN barang b ON d.id_barang = b.id_barang
                                            WHERE d.id_transaksi = {$trx['id_transaksi']}
                                        ");
                                    ?>

                                    <?php while ($d = $detail->fetch_assoc()): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="border px-3 py-2">
                                                <?= htmlspecialchars($d['nama_barang']) ?>
                                            </td>
                                            <td class="border px-3 py-2 text-center">
                                                <?= (int)$d['jumlah'] ?>
                                            </td>
                                            <td class="border px-3 py-2 text-center">
                                                Rp <?= number_format((float)$d['harga_satuan'], 0, ',', '.') ?>
                                            </td>
                                            <td class="border px-3 py-2 text-center">
                                                Rp <?= number_format((float)$d['subtotal'], 0, ',', '.') ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="text-gray-600 text-center py-6">
                    Tidak ada pesanan pelanggan yang perlu dikirim.
                </p>

            <?php endif; ?>

        </section>

    </main>
</body>
</html>
