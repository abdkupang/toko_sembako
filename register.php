<?php
session_start();
include 'koneksi.php';

// Jika sudah login, arahkan ke dashboard sesuai role
if (isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'Admin':
            header("Location: admin/dashboard.php"); exit;
        case 'Pelanggan':
            header("Location: pelanggan/dashboard.php"); exit;
        case 'Gudang':
            header("Location: gudang/dashboard.php"); exit;
    }
}

$error = "";
$success = "";

// Proses registrasi
if (isset($_POST['register'])) {

    $nama_lengkap = mysqli_real_escape_string($koneksi, trim($_POST['nama_lengkap']));
    $username     = mysqli_real_escape_string($koneksi, trim($_POST['username']));
    $email        = mysqli_real_escape_string($koneksi, trim($_POST['email']));
    $no_hp        = mysqli_real_escape_string($koneksi, trim($_POST['no_hp']));
    $alamat       = mysqli_real_escape_string($koneksi, trim($_POST['alamat']));
    $password_raw = trim($_POST['password']);

    // Role sudah fix → hanya Pelanggan
    $role = "Pelanggan";

    // Validasi wajib
    if (empty($nama_lengkap) || empty($username) || empty($password_raw)) {
        $error = "Nama lengkap, username, dan password wajib diisi.";
    } else {

        // Cek duplikat username/email
        $cek = mysqli_query($koneksi, 
                "SELECT * FROM user WHERE username='$username' OR email='$email' ");

        if (mysqli_num_rows($cek) > 0) {
            $error = "Username atau email sudah digunakan.";
        } else {
            // Hash password
            $password = password_hash($password_raw, PASSWORD_DEFAULT);

            // Simpan ke tabel user (sebagai Pelanggan)
            $query = "INSERT INTO user (nama_lengkap, username, password, email, no_hp, alamat, role, status)
                      VALUES ('$nama_lengkap', '$username', '$password', '$email', '$no_hp', '$alamat', '$role', 'Aktif')";

            if (mysqli_query($koneksi, $query)) {
                $success = "Pendaftaran berhasil! Silakan login.";
            } else {
                $error = "Terjadi kesalahan saat menyimpan data.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Registrasi Pengguna - Toko Sembako</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen flex items-center justify-center"
      style="background-image: url('gambar/assets/bg-login.jpg'); background-size: cover; background-position: center;">

  <div class="w-full max-w-4xl bg-white/85 backdrop-blur-sm rounded-2xl shadow-xl border border-green-100 overflow-hidden flex flex-col md:flex-row">

    <!-- Gambar samping -->
    <div class="hidden md:block md:w-1/2 bg-cover bg-center"
         style="background-image: url('gambar/assets/side.png'); min-height: 420px;"></div>

    <!-- Form -->
    <div class="w-full md:w-1/2 p-6 md:p-8">

      <h2 class="text-2xl font-bold text-center text-green-700 mb-4">Daftar Akun Pelanggan</h2>

      <?php if (!empty($error)): ?>
      <div class="bg-red-100 border border-red-300 text-red-700 text-sm p-3 rounded mb-4 text-center">
        <?= htmlspecialchars($error) ?>
      </div>
      <?php endif; ?>

      <?php if (!empty($success)): ?>
      <div class="bg-green-100 border border-green-300 text-green-700 text-sm p-3 rounded mb-4 text-center">
        <?= $success ?>
      </div>
      <?php endif; ?>

      <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-3" autocomplete="off">

        <div class="relative md:col-span-2">
          <input type="text" name="nama_lengkap" required
                 class="peer w-full border border-gray-300 rounded-md px-3 pt-4 pb-2 text-sm"
                 placeholder="Nama Lengkap">
          <label class="absolute left-3 top-1 text-gray-500 text-xs">Nama Lengkap</label>
        </div>

        <div class="relative">
          <input type="text" name="username" required
                 class="peer w-full border border-gray-300 rounded-md px-3 pt-4 pb-2 text-sm"
                 placeholder="Username">
          <label class="absolute left-3 top-1 text-gray-500 text-xs">Username</label>
        </div>

        <div class="relative">
          <input type="email" name="email"
                 class="peer w-full border border-gray-300 rounded-md px-3 pt-4 pb-2 text-sm"
                 placeholder="Email">
          <label class="absolute left-3 top-1 text-gray-500 text-xs">Email</label>
        </div>

        <div class="relative">
          <input type="text" name="no_hp"
                 class="peer w-full border border-gray-300 rounded-md px-3 pt-4 pb-2 text-sm"
                 placeholder="No. HP">
          <label class="absolute left-3 top-1 text-gray-500 text-xs">No. HP</label>
        </div>

        <div class="relative md:col-span-2">
          <textarea name="alamat" rows="2"
                    class="peer w-full border border-gray-300 rounded-md px-3 pt-4 pb-2 text-sm"
                    placeholder="Alamat"></textarea>
          <label class="absolute left-3 top-1 text-gray-500 text-xs">Alamat</label>
        </div>

        <div class="relative md:col-span-2">
          <input type="password" name="password" required
                 class="peer w-full border border-gray-300 rounded-md px-3 pt-4 pb-2 text-sm"
                 placeholder="Password">
          <label class="absolute left-3 top-1 text-gray-500 text-xs">Password</label>
        </div>

        <div class="md:col-span-2">
          <button type="submit" name="register"
                  class="w-full bg-green-600 hover:bg-green-700 text-white font-semibold py-2.5 rounded-md">
            Daftar Sekarang
          </button>

          <p class="text-center text-gray-600 text-sm mt-3">
            Sudah punya akun?
            <a href="login.php" class="text-green-700 font-medium hover:underline">Login</a>
          </p>
        </div>

      </form>

    </div>
  </div>
</body>
</html>
