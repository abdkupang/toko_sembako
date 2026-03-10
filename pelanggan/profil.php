<?php
session_start();
include '../koneksi.php';

// Pastikan hanya pelanggan yang bisa masuk
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pelanggan') {
  header("Location: ../login.php");
  exit;
}

$id_user = $_SESSION['id_user'];
$nama = $_SESSION['nama_lengkap'];

// Ambil data pengguna
$query = mysqli_query($koneksi, "SELECT * FROM user WHERE id_user = '$id_user'");
$user = mysqli_fetch_assoc($query);

// Update profil
if (isset($_POST['update'])) {
  $nama_lengkap = mysqli_real_escape_string($koneksi, $_POST['nama_lengkap']);
  $username = mysqli_real_escape_string($koneksi, $_POST['username']);
  $email = mysqli_real_escape_string($koneksi, $_POST['email']);
  $no_hp = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
  $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
  $password = $_POST['password'];

  if (!empty($password)) {
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    $update = mysqli_query($koneksi, "
      UPDATE user SET 
      nama_lengkap='$nama_lengkap',
      username='$username',
      email='$email',
      no_hp='$no_hp',
      alamat='$alamat',
      password='$password_hash'
      WHERE id_user='$id_user'");
  } else {
    $update = mysqli_query($koneksi, "
      UPDATE user SET 
      nama_lengkap='$nama_lengkap',
      username='$username',
      email='$email',
      no_hp='$no_hp',
      alamat='$alamat'
      WHERE id_user='$id_user'");
  }

  if ($update) {
    $_SESSION['nama_lengkap'] = $nama_lengkap;
    echo "<script>alert('Profil berhasil diperbarui!'); window.location='profil.php';</script>";
  } else {
    echo "<script>alert('Gagal memperbarui profil.');</script>";
  }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profil Saya - Toko Sembako</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 min-h-screen flex">

  <!-- Sidebar -->
  <?php include 'sidebar.php'; ?>
<main class="flex-1 ml-0 md:ml-64 p-4 sm:p-6 lg:p-8 transition-all duration-300">
  <header class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 gap-3">
    <div>
      <h1 class="text-2xl sm:text-3xl font-bold text-green-800">Profil Saya 🌿</h1>
      <p class="text-green-600 mt-1 text-sm sm:text-base">Lihat dan ubah informasi akun Anda</p>
    </div>
    <div class="text-sm text-gray-600"><?= date('l, d F Y') ?></div>
  </header>

  <!-- Card Profil -->
  <section id="profileView" class="bg-white rounded-xl shadow p-5 sm:p-6 border border-green-100 w-full max-w-2xl mx-auto transition">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 gap-2">
      <h2 class="text-lg font-semibold text-green-800">Informasi Pengguna</h2>
      <button id="editButton" class="text-green-700 hover:text-green-900 text-sm font-medium flex items-center gap-1">
        ✏️ <span>Ubah Profil</span>
      </button>
    </div>

    <div class="grid grid-cols-1 gap-3 text-gray-700 text-sm sm:text-base">
      <div><span class="font-medium text-green-700">Nama Lengkap:</span> <?= htmlspecialchars($user['nama_lengkap']) ?></div>
      <div><span class="font-medium text-green-700">Username:</span> <?= htmlspecialchars($user['username']) ?></div>
      <div><span class="font-medium text-green-700">Email:</span> <?= htmlspecialchars($user['email']) ?: '-' ?></div>
      <div><span class="font-medium text-green-700">Nomor HP:</span> <?= htmlspecialchars($user['no_hp']) ?: '-' ?></div>
      <div><span class="font-medium text-green-700">Alamat:</span> <?= htmlspecialchars($user['alamat']) ?: '-' ?></div>
      <div><span class="font-medium text-green-700">Peran:</span> <?= htmlspecialchars($user['role']) ?></div>
      <div>
        <span class="font-medium text-green-700">Status:</span> 
        <span class="px-2 py-0.5 rounded-md text-sm <?= $user['status'] == 'Aktif' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
          <?= htmlspecialchars($user['status']) ?>
        </span>
      </div>
      <div class="text-xs text-gray-500 mt-3">Terdaftar sejak <?= date('d M Y', strtotime($user['tanggal_daftar'])) ?></div>
    </div>
  </section>

  <!-- Form Edit Profil -->
  <section id="profileEdit" class="hidden bg-white rounded-xl shadow p-5 sm:p-6 border border-green-100 w-full max-w-2xl mx-auto transition">
    <form method="POST" class="space-y-3">
      <div class="grid grid-cols-1 gap-3">
        <input type="text" name="nama_lengkap" value="<?= htmlspecialchars($user['nama_lengkap']) ?>" placeholder="Nama Lengkap"
               class="w-full border border-green-200 rounded-md px-3 py-2 focus:ring-green-400 focus:outline-none text-sm sm:text-base">
        <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" placeholder="Username"
               class="w-full border border-green-200 rounded-md px-3 py-2 focus:ring-green-400 focus:outline-none text-sm sm:text-base">
        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" placeholder="Email"
               class="w-full border border-green-200 rounded-md px-3 py-2 focus:ring-green-400 focus:outline-none text-sm sm:text-base">
        <input type="text" name="no_hp" value="<?= htmlspecialchars($user['no_hp']) ?>" placeholder="Nomor HP"
               class="w-full border border-green-200 rounded-md px-3 py-2 focus:ring-green-400 focus:outline-none text-sm sm:text-base">
        <textarea name="alamat" rows="2" placeholder="Alamat"
                  class="w-full border border-green-200 rounded-md px-3 py-2 focus:ring-green-400 focus:outline-none text-sm sm:text-base"><?= htmlspecialchars($user['alamat']) ?></textarea>
        <input type="password" name="password" placeholder="Password Baru (Opsional)"
               class="w-full border border-green-200 rounded-md px-3 py-2 focus:ring-green-400 focus:outline-none text-sm sm:text-base">
      </div>

      <div class="flex flex-col sm:flex-row justify-between items-center gap-3 pt-4">
        <button type="button" id="cancelEdit"
                class="w-full sm:w-auto bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-md text-sm sm:text-base transition">
          Batal
        </button>
        <button type="submit" name="update"
                class="w-full sm:w-auto bg-green-600 hover:bg-green-700 text-white px-5 py-2 rounded-md font-semibold text-sm sm:text-base transition">
          Simpan
        </button>
      </div>
    </form>
  </section>

  <!-- Footer -->
  <footer class="mt-10 text-center text-gray-500 text-sm">
    &copy; <?= date('Y') ?> <span class="text-green-700 font-semibold">Toko Sembako</span>. Semua hak dilindungi.
  </footer>
</main>




<script>
  const editButton = document.getElementById("editButton");
  const cancelEdit = document.getElementById("cancelEdit");
  const profileView = document.getElementById("profileView");
  const profileEdit = document.getElementById("profileEdit");

  editButton.addEventListener("click", () => {
    profileView.classList.add("hidden");
    profileEdit.classList.remove("hidden");
  });

  cancelEdit.addEventListener("click", () => {
    profileEdit.classList.add("hidden");
    profileView.classList.remove("hidden");
  });
</script>
</html>
