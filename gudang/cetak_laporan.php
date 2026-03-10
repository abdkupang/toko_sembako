<?php
    session_start();
    include '../koneksi.php';

    // Proteksi akses
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Gudang') {
        header("Location: ../login.php");
        exit;
    }

    $id_user = (int)$_SESSION['id_user'];
    $nama    = $_SESSION['nama_lengkap'];

    // Ambil id_gudang dari tabel gudang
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

    // Filter tanggal
    $tgl_awal  = $_GET['tgl_awal']  ?? '';
    $tgl_akhir = $_GET['tgl_akhir'] ?? '';

    // Query laporan
    $query = "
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
        JOIN barang b ON p.id_barang = b.id_barang
        LEFT JOIN user u ON p.id_admin = u.id_user
        WHERE p.id_gudang = $id_gudang
    ";

    if (!empty($tgl_awal) && !empty($tgl_akhir)) {
        $query .= "
            AND DATE(p.tanggal_permintaan)
            BETWEEN '$tgl_awal' AND '$tgl_akhir'
        ";
    }

    $query .= " ORDER BY p.tanggal_permintaan DESC";

    $hasil = $koneksi->query($query);

    // Hitung total permintaan
    $total_permintaan = 0;
    if ($hasil) {
        while ($r = $hasil->fetch_assoc()) {
            $total_permintaan += (int)$r['jumlah_permintaan'];
        }
        $hasil->data_seek(0);
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Pembelian / Pengiriman Gudang</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">

    <style>
        @media print {
            @page {
                margin: 15mm;
                size: A4 portrait;
            }
            body {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<body class="bg-white text-gray-800" onload="setTimeout(() => window.print(), 500)">
<div class="max-w-4xl mx-auto py-6">

    <!-- Header -->
    <div class="text-center border-b-2 border-green-600 pb-4 mb-4">
        <h1 class="text-2xl font-bold text-green-700 uppercase">
            Toko Sembako Sejahtera
        </h1>
        <p class="text-sm">
            Jl. Perintis Kemerdekaan, Makassar | Telp: 0812-3456-7890
        </p>

        <h2 class="text-lg font-semibold mt-2">
            Laporan Pembelian / Pengiriman Gudang
        </h2>

        <?php if ($tgl_awal && $tgl_akhir): ?>
            <p class="text-sm text-gray-600">
                Periode:
                <?= date('d M Y', strtotime($tgl_awal)) ?>
                -
                <?= date('d M Y', strtotime($tgl_akhir)) ?>
            </p>
        <?php else: ?>
            <p class="text-sm text-gray-600">
                Periode: Semua Data
            </p>
        <?php endif; ?>

        <p class="text-sm text-gray-600">
            Dicetak oleh: <?= htmlspecialchars($nama) ?> |
            <?= date('d M Y, H:i') ?>
        </p>
    </div>

    <!-- Tabel -->
    <table class="w-full text-sm border border-gray-300 mb-6">
        <thead class="bg-green-100 text-green-800">
        <tr>
            <th class="border px-3 py-2">No</th>
            <th class="border px-3 py-2 text-left">Nama Barang</th>
            <th class="border px-3 py-2 text-center">Jumlah</th>
            <th class="border px-3 py-2 text-center">Satuan</th>
            <th class="border px-3 py-2 text-center">Tanggal Permintaan</th>
            <th class="border px-3 py-2 text-center">Tanggal Pengiriman</th>
            <th class="border px-3 py-2 text-center">Status</th>
            <th class="border px-3 py-2 text-left">Admin Peminta</th>
        </tr>
        </thead>

        <tbody>
        <?php if ($hasil && $hasil->num_rows > 0): ?>
            <?php $no = 1; while ($row = $hasil->fetch_assoc()): ?>
                <tr>
                    <td class="border px-3 py-2 text-center"><?= $no++ ?></td>
                    <td class="border px-3 py-2"><?= htmlspecialchars($row['nama_barang']) ?></td>
                    <td class="border px-3 py-2 text-center"><?= $row['jumlah_permintaan'] ?></td>
                    <td class="border px-3 py-2 text-center"><?= htmlspecialchars($row['satuan']) ?></td>
                    <td class="border px-3 py-2 text-center">
                        <?= date('d M Y', strtotime($row['tanggal_permintaan'])) ?>
                    </td>
                    <td class="border px-3 py-2 text-center">
                        <?= $row['tanggal_pengiriman']
                            ? date('d M Y', strtotime($row['tanggal_pengiriman']))
                            : '-' ?>
                    </td>
                    <td class="border px-3 py-2 text-center">
                        <?= $row['status'] ?>
                    </td>
                    <td class="border px-3 py-2">
                        <?= $row['admin_peminta'] ?? '-' ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="8" class="text-center py-4 text-gray-500">
                    Tidak ada data laporan.
                </td>
            </tr>
        <?php endif; ?>
        </tbody>

        <tfoot class="bg-green-50 font-semibold">
        <tr>
            <td colspan="2" class="border px-3 py-2 text-right">
                Total Permintaan:
            </td>
            <td class="border px-3 py-2 text-center">
                <?= $total_permintaan ?>
            </td>
            <td colspan="5" class="border px-3 py-2"></td>
        </tr>
        </tfoot>
    </table>

    <!-- Footer -->
    <div class="flex justify-between text-sm mt-10">
        <div>
            <p><strong>Gudang:</strong> <?= htmlspecialchars($nama) ?></p>
            <p><strong>Tanggal Cetak:</strong> <?= date('d M Y') ?></p>
        </div>

        <div class="text-center">
            <p><strong>Mengetahui,</strong></p>
            <p class="mt-12 font-semibold underline">Admin Toko</p>
        </div>
    </div>

    <!-- Tombol -->
    <div class="text-center mt-6 no-print">
        <button onclick="window.print()"
                class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-md">
            Cetak Sekarang
        </button>
    </div>

</div>
</body>
</html>
