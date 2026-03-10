<?php
    session_start();
    include '../koneksi.php';

    // ============================================
    // Proteksi akses
    // ============================================
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Gudang') {
        header("Location: ../login.php");
        exit;
    }

    if (!isset($_POST['id_transaksi'])) {
        header("Location: pengiriman.php");
        exit;
    }

    $id_transaksi = (int)$_POST['id_transaksi'];
    $id_user      = (int)$_SESSION['id_user'];

    if ($id_transaksi <= 0) {
        $_SESSION['flash_error'] = "ID transaksi tidak valid.";
        header("Location: pengiriman.php");
        exit;
    }

    $koneksi->begin_transaction();

    try {

        // ========================================
        // 1. Validasi transaksi
        // ========================================
        $qTransaksi = $koneksi->query("
            SELECT status_transaksi
            FROM transaksi
            WHERE id_transaksi = $id_transaksi
            FOR UPDATE
        ");

        if (!$qTransaksi || $qTransaksi->num_rows === 0) {
            throw new Exception("Transaksi tidak ditemukan.");
        }

        $transaksi = $qTransaksi->fetch_assoc();

        if ($transaksi['status_transaksi'] !== 'Diproses') {
            throw new Exception("Transaksi tidak dalam status Diproses.");
        }

        // ========================================
        // 2. Update status transaksi
        // ========================================
        $updateTransaksi = $koneksi->query("
            UPDATE transaksi
            SET status_transaksi = 'Dikirim'
            WHERE id_transaksi = $id_transaksi
        ");

        if (!$updateTransaksi) {
            throw new Exception("Gagal memperbarui status transaksi.");
        }

        // ========================================
        // 3. Ambil detail transaksi
        // ========================================
        $qDetail = $koneksi->query("
            SELECT id_barang, jumlah
            FROM detail_transaksi
            WHERE id_transaksi = $id_transaksi
        ");

        if (!$qDetail || $qDetail->num_rows === 0) {
            throw new Exception("Detail transaksi tidak ditemukan.");
        }

        // ========================================
        // 4. Kurangi stok & catat riwayat
        // ========================================
        while ($row = $qDetail->fetch_assoc()) {

            $id_barang = (int)$row['id_barang'];
            $jumlah    = (int)$row['jumlah'];

            $updateStok = $koneksi->query("
                UPDATE barang
                SET stok = stok - $jumlah
                WHERE id_barang = $id_barang
            ");

            if (!$updateStok) {
                throw new Exception("Gagal memperbarui stok barang.");
            }

            $keterangan = "Pengiriman pesanan pelanggan (Transaksi ID $id_transaksi)";

            $insertRiwayat = $koneksi->query("
                INSERT INTO riwayat_stok
                (id_barang, perubahan_stok, keterangan, id_user)
                VALUES
                ($id_barang, -$jumlah, '" . $koneksi->real_escape_string($keterangan) . "', $id_user)
            ");

            if (!$insertRiwayat) {
                throw new Exception("Gagal mencatat riwayat stok.");
            }
        }

        // ========================================
        // Commit
        // ========================================
        $koneksi->commit();

        $_SESSION['flash_success'] =
            "Pengiriman berhasil diproses. Status transaksi diperbarui dan stok barang telah dikurangi.";

        header("Location: pengiriman.php");
        exit;

    } catch (Exception $e) {

        $koneksi->rollback();

        $_SESSION['flash_error'] = $e->getMessage();
        header("Location: pengiriman.php");
        exit;
    }
?>
