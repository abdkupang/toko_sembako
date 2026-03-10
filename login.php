<?php
session_start();
include 'koneksi.php';

// Jika sudah login, arahkan langsung ke dashboard sesuai role
if (isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'Admin':
            header("Location: admin/dashboard.php");
            exit;
        case 'Pelanggan':
            header("Location: pelanggan/dashboard.php");
            exit;
        case 'Gudang':
            header("Location: gudang/dashboard.php");
            exit;
        default:
            // jika role tidak dikenal, hapus session untuk menghindari loop
            session_unset();
            session_destroy();
            header("Location: login.php");
            exit;
    }
}

// Inisialisasi variabel error
$error = "";

// Proses login ketika form disubmit
if (isset($_POST['login'])) {
    $input = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Validasi input kosong
    if (empty($input) || empty($password)) {
        $error = "Silakan isi username/email dan password.";
    } else {
        // Escape karakter berbahaya
        $input_esc = mysqli_real_escape_string($koneksi, $input);
        $password_esc = mysqli_real_escape_string($koneksi, $password);

        // Cek apakah input berupa email atau username
        if (filter_var($input_esc, FILTER_VALIDATE_EMAIL)) {
            $query = "SELECT * FROM `user` WHERE `email` = '$input_esc' LIMIT 1";
        } else {
            $query = "SELECT * FROM `user` WHERE `username` = '$input_esc' LIMIT 1";
        }

        $result = mysqli_query($koneksi, $query);

        // Jika akun ditemukan
        if ($result && mysqli_num_rows($result) === 1) {
            $data = mysqli_fetch_assoc($result);

            // Verifikasi password
            if (password_verify($password_esc, $data['password'])) {
                // Simpan sesi login
                $_SESSION['id_user'] = $data['id_user'];
                $_SESSION['nama_lengkap'] = $data['nama_lengkap'];
                $_SESSION['role'] = $data['role'];

                // Arahkan berdasarkan role (sesuaikan folder dashboard masing-masing)
                switch ($data['role']) {
                    case 'Admin':
                        header("Location: admin/dashboard.php");
                        exit;
                    case 'Pelanggan':
                        header("Location: pelanggan/dashboard.php");
                        exit;
                    case 'Gudang':
                        header("Location: gudang/dashboard.php");
                        exit;
                    default:
                        // Role tidak dikenali
                        session_unset();
                        session_destroy();
                        $error = "Peran pengguna tidak dikenali. Hubungi administrator.";
                }
            } else {
                $error = "Password salah. Coba lagi.";
            }
        } else {
            $error = "Akun tidak ditemukan. <a href='register.php' class='text-green-600 underline'>Daftar sekarang</a>.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Login - Sistem Penjualan Toko Sembako</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
      body { -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center bg-cover bg-center"
      style="background-image: url('gambar/assets/bg-login.jpg');">

  <!-- Wrapper (Form + Gambar Samping) -->
  <div class="w-full max-w-4xl flex bg-white/80 backdrop-blur-xl rounded-2xl shadow-xl border border-green-100 overflow-hidden">

    <!-- Gambar Samping -->
    <div class="hidden md:block w-1/2 bg-cover bg-center"
         style="background-image: url('gambar/assets/side.png');">
    </div>

    <!-- Form Login -->
    <div class="w-full md:w-1/2 p-8">
      <div class="text-center mb-6">
        <h1 class="text-2xl font-extrabold text-green-800">Toko Sembako</h1>
        <p class="text-sm text-green-600/80 mt-1">Sistem Penjualan dan Stok Barang</p>
      </div>

      <?php if (!empty($error)) : ?>
        <div class="mb-4 px-4 py-3 rounded-md bg-red-50 border border-red-200 text-red-700 text-sm">
          <?= $error ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="" class="space-y-4" autocomplete="off" novalidate>
        <div>
          <label for="username" class="block text-sm font-medium text-green-700">Username atau Email</label>
          <input id="username" name="username" type="text" required autofocus placeholder="Masukkan username atau email"
            class="mt-1 block w-full px-4 py-2 rounded-lg border border-green-200 focus:outline-none focus:ring-2 focus:ring-green-300 focus:border-transparent shadow-sm"/>
        </div>

        <div>
          <label for="password" class="block text-sm font-medium text-green-700">Password</label>
          <input id="password" name="password" type="password" required placeholder="Masukkan password"
            class="mt-1 block w-full px-4 py-2 rounded-lg border border-green-200 focus:outline-none focus:ring-2 focus:ring-green-300 focus:border-transparent shadow-sm"/>
        </div>

        <div class="flex items-center justify-between text-sm">
          <div class="flex items-center">
            <input id="remember" name="remember" type="checkbox" class="h-4 w-4 text-green-600 border-gray-300 rounded" />
            <label for="remember" class="ml-2 text-gray-600">Ingat saya</label>
          </div>
          <a href="#" class="text-green-600 hover:underline">Lupa password?</a>
        </div>

        <button type="submit" name="login" class="w-full inline-flex items-center justify-center px-4 py-2 rounded-lg bg-green-600 hover:bg-green-700 text-white font-semibold shadow-sm transition">
          Login
        </button>
      </form>

      <div class="mt-6 text-center text-sm text-gray-600">
        <span>Belum punya akun?</span>
        <a href="register.php" class="text-green-600 font-medium hover:underline"> Daftar sekarang</a>
      </div>
    </div>
  </div>
</body>
</html>
