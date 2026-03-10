<?php
    session_start();
    include '../koneksi.php';

    // =====================================================
    // Proteksi akses: hanya Gudang
    // =====================================================
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Gudang') {
        header("Location: ../login.php");
        exit;
    }

    $id_user = (int)$_SESSION['id_user'];

    // =====================================================
    // Ambil id_gudang dari tabel gudang
    // =====================================================
    $qGudang = $koneksi->query("
        SELECT id_gudang
        FROM gudang
        WHERE id_user = $id_user
        LIMIT 1
    ");

    if (!$qGudang || $qGudang->num_rows === 0) {
        $_SESSION['flash_error'] = "Akun gudang tidak terdaftar.";
        header("Location: pembelian.php");
        exit;
    }

    $id_gudang = (int)$qGudang->fetch_assoc()['id_gudang'];

    // =====================================================
    // Validasi input
    // =====================================================
    if (!isset($_POST['id_permintaan'])) {
        header("Location: pembelian.php");
        exit;
    }

    $id_permintaan = (int)$_POST['id_permintaan'];
    if ($id_permintaan <= 0) {
        $_SESSION['flash_error'] = "ID permintaan tidak valid.";
        header("Location: pembelian.php");
        exit;
    }

    // =====================================================
    // Ambil data permintaan restok
    // =====================================================
    $qPermintaan = $koneksi->query("
        SELECT id_barang, jumlah_permintaan, status
        FROM permintaan_restok
        WHERE id_permintaan = $id_permintaan
          AND id_gudang = $id_gudang
        LIMIT 1
    ");

    if (!$qPermintaan || $qPermintaan->num_rows === 0) {
        $_SESSION['flash_error'] = "Data permintaan tidak ditemukan.";
        header("Location: pembelian.php");
        exit;
    }

    $permintaan = $qPermintaan->fetch_assoc();

    if ($permintaan['status'] !== 'Menunggu') {
        $_SESSION['flash_error'] = "Permintaan ini sudah diproses sebelumnya.";
        header("Location: pembelian.php");
        exit;
    }

    $id_barang = (int)$permintaan['id_barang'];
    $jumlah    = (int)$permintaan['jumlah_permintaan'];
    $tanggal_pengiriman = date('Y-m-d');

    // =====================================================
    // Gunakan transaksi database
    // =====================================================
    $koneksi->begin_transaction();

    try {

        // -------------------------------------------------
        // 1. Update status permintaan restok
        // -------------------------------------------------
        $stmtUpdate = $koneksi->prepare("
            UPDATE permintaan_restok
            SET status = 'Dikirim',
                tanggal_pengiriman = ?
            WHERE id_permintaan = ?
              AND id_gudang = ?
        ");

        $stmtUpdate->bind_param(
            "sii",
            $tanggal_pengiriman,
            $id_permintaan,
            $id_gudang
        );

        if (!$stmtUpdate->execute()) {
            throw new Exception("Gagal memperbarui status permintaan.");
        }

        $stmtUpdate->close();

        // -------------------------------------------------
        // 2. Ambil stok barang saat ini
        // -------------------------------------------------
        $qStok = $koneksi->query("
            SELECT stok
            FROM barang
            WHERE id_barang = $id_barang
            LIMIT 1
        ");

        if (!$qStok || $qStok->num_rows === 0) {
            throw new Exception("Barang tidak ditemukan.");
        }

        $stokLama = (int)$qStok->fetch_assoc()['stok'];
        $stokBaru = $stokLama + $jumlah;

        // -------------------------------------------------
        // 3. Update stok barang
        // -------------------------------------------------
        $stmtStok = $koneksi->prepare("
            UPDATE barang
            SET stok = ?
            WHERE id_barang = ?
        ");

        $stmtStok->bind_param(
            "ii",
            $stokBaru,
            $id_barang
        );

        if (!$stmtStok->execute()) {
            throw new Exception("Gagal memperbarui stok barang.");
        }

        $stmtStok->close();

        // -------------------------------------------------
        // 4. Tambahkan riwayat stok
        // -------------------------------------------------
        $keterangan = "Barang masuk dari gudang, pengiriman tanggal $tanggal_pengiriman (+$jumlah)";

        $stmtRiwayat = $koneksi->prepare("
            INSERT INTO riwayat_stok
            (id_barang, perubahan_stok, keterangan, id_user)
            VALUES (?, ?, ?, ?)
        ");

        $stmtRiwayat->bind_param(
            "iisi",
            $id_barang,
            $jumlah,
            $keterangan,
            $id_user
        );

        if (!$stmtRiwayat->execute()) {
            throw new Exception("Gagal mencatat riwayat stok.");
        }

        $stmtRiwayat->close();

        // -------------------------------------------------
        // Commit
        // -------------------------------------------------
        $koneksi->commit();

        $_SESSION['flash_success'] =
            "Barang berhasil diterima. Stok bertambah menjadi $stokBaru unit.";

        header("Location: pembelian.php");
        exit;

    } catch (Exception $e) {

        $koneksi->rollback();

        $_SESSION['flash_error'] = $e->getMessage();
        header("Location: pembelian.php");
        exit;
    }
?>
