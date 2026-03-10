<?php
session_start();
include '../koneksi.php';

// Cek role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
  header("Location: ../login.php");
  exit;
}

$nama = $_SESSION['nama_lengkap'];

// === CREATE / UPDATE USER ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id_user = $_POST['id_user'] ?? '';
  $nama_lengkap = trim($_POST['nama_lengkap']);
  $username = trim($_POST['username']);
  $email = trim($_POST['email']);
  $no_hp = trim($_POST['no_hp']);
  $alamat = trim($_POST['alamat']);
  $role = $_POST['role'];
  $status = $_POST['status'];
  $password = $_POST['password'] ?? '';
  $nama_perusahaan = $_POST['nama_perusahaan'] ?? null;
$kontak_person   = $_POST['kontak_person'] ?? null;
$telp_gudang     = $_POST['telp_gudang'] ?? null;
$alamat_gudang   = $_POST['alamat_gudang'] ?? null;


  // Jika edit
  if ($id_user) {
    if (!empty($password)) {
      $hashed = password_hash($password, PASSWORD_DEFAULT);
      $sql = "UPDATE user SET 
                nama_lengkap='$nama_lengkap', username='$username', email='$email', 
                no_hp='$no_hp', alamat='$alamat', role='$role', status='$status', password='$hashed'
              WHERE id_user=$id_user";
    } else {
      $sql = "UPDATE user SET 
                nama_lengkap='$nama_lengkap', username='$username', email='$email', 
                no_hp='$no_hp', alamat='$alamat', role='$role', status='$status'
              WHERE id_user=$id_user";
    }
    $koneksi->query($sql);
  } else {
    // Tambah baru
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $sql = "INSERT INTO user (nama_lengkap, username, password, email, no_hp, alamat, role, status)
            VALUES ('$nama_lengkap','$username','$hashed','$email','$no_hp','$alamat','$role','$status')";
    $koneksi->query($sql);
    $new_id = $koneksi->insert_id;

    // Jika role gudang, tambahkan juga ke tabel gudang (mengikuti pola supplier sebelumnya)
    if ($role === 'Gudang') {
      // Gunakan nilai default NULL untuk kolom tambahan jika tidak ada data
      $koneksi->query("INSERT INTO gudang (id_gudang, nama_perusahaan, kontak_person, no_telp, alamat)
                       VALUES ($new_id, NULL, NULL, '$no_hp', '$alamat')");
    }
  }
  header("Location: data_user.php");
  exit;
}

// === DELETE USER ===
if (isset($_GET['hapus'])) {
  $id = (int)$_GET['hapus'];

  // Hapus record dari tabel gudang jika ada (safe fallback)
  // (Jika tabel gudang memiliki FK ON DELETE CASCADE, ini tidak masalah)
  $koneksi->query("DELETE FROM gudang WHERE id_gudang = $id");

  // Hapus user
  $koneksi->query("DELETE FROM user WHERE id_user=$id");

  header("Location: data_user.php");
  exit;
}

// === AMBIL DATA USER ===
$q_user = $koneksi->query("SELECT * FROM user ORDER BY tanggal_daftar DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data User - Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 flex">

  <!-- Sidebar -->
  <?php include 'sidebar.php'; ?>

  <!-- Konten Utama -->
  <main class="flex-1 ml-64 p-8">
    <header class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-green-800">Manajemen Data User</h1>
      <button onclick="document.getElementById('modalTambah').showModal()" 
              class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700">+ Tambah User</button>
    </header>

    <!-- Tabel User -->
    <div class="bg-white shadow rounded-xl border border-green-100 p-6">
      <table class="w-full text-sm border border-gray-200">
        <thead class="bg-green-100 text-green-800">
          <tr>
            <th class="border px-3 py-2">No</th>
            <th class="border px-3 py-2 text-left">Nama</th>
            <th class="border px-3 py-2 text-left">Username</th>
            <th class="border px-3 py-2 text-left">Email</th>
            <th class="border px-3 py-2 text-left">Role</th>
            <th class="border px-3 py-2 text-center">Status</th>
            <th class="border px-3 py-2 text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($q_user->num_rows > 0): ?>
            <?php $no = 1; while ($row = $q_user->fetch_assoc()): ?>
              <tr class="hover:bg-gray-50">
                <td class="border px-3 py-2 text-center"><?= $no++ ?></td>
                <td class="border px-3 py-2"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                <td class="border px-3 py-2"><?= htmlspecialchars($row['username']) ?></td>
                <td class="border px-3 py-2"><?= htmlspecialchars($row['email']) ?></td>
                <td class="border px-3 py-2"><?= htmlspecialchars($row['role']) ?></td>
                <td class="border px-3 py-2 text-center">
                  <span class="px-2 py-1 rounded text-white <?= $row['status'] == 'Aktif' ? 'bg-green-500' : 'bg-gray-400' ?>">
                    <?= $row['status'] ?>
                  </span>
                </td>
                <td class="border px-3 py-2 text-center">
                  <button onclick='editUser(<?= json_encode($row) ?>)' 
                          class="bg-yellow-400 hover:bg-yellow-500 text-white px-3 py-1 rounded">Edit</button>
                  <a href="?hapus=<?= $row['id_user'] ?>" 
                     onclick="return confirm('Yakin hapus user ini?')" 
                     class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded">Hapus</a>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="7" class="text-center py-4 text-gray-500">Belum ada data user.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>

  <!-- Modal Tambah/Edit User -->
  <dialog id="modalTambah" class="rounded-lg shadow-xl p-6 w-1/2">
    <form method="POST" class="space-y-3">
      <h2 class="text-xl font-semibold text-green-800 mb-3" id="modalTitle">Tambah User</h2>

      <input type="hidden" name="id_user" id="id_user">

      <div>
        <label class="block text-sm font-medium">Nama Lengkap</label>
        <input type="text" name="nama_lengkap" id="nama_lengkap" required class="border w-full px-3 py-2 rounded">
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-sm font-medium">Username</label>
          <input type="text" name="username" id="username" required class="border w-full px-3 py-2 rounded">
        </div>
        <div>
          <label class="block text-sm font-medium">Password</label>
          <input type="password" name="password" id="password" placeholder="Isi untuk set password baru" class="border w-full px-3 py-2 rounded">
        </div>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-sm font-medium">Email</label>
          <input type="email" name="email" id="email" class="border w-full px-3 py-2 rounded">
        </div>
        <div>
          <label class="block text-sm font-medium">No HP</label>
          <input type="text" name="no_hp" id="no_hp" class="border w-full px-3 py-2 rounded">
        </div>
      </div>

      <div>
        <label class="block text-sm font-medium">Alamat</label>
        <textarea name="alamat" id="alamat" rows="2" class="border w-full px-3 py-2 rounded"></textarea>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-sm font-medium">Role</label>
          <select name="role" id="role" class="border w-full px-3 py-2 rounded">
            <option>Admin</option>
            <option>Pelanggan</option>
            <option>Gudang</option>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium">Status</label>
          <select name="status" id="status" class="border w-full px-3 py-2 rounded">
            <option>Aktif</option>
            <option>Nonaktif</option>
          </select>
        </div>
      </div>
<div id="formGudang" class="border-t pt-3 mt-3 hidden">
  <h3 class="text-sm font-semibold text-green-700 mb-2">Data Gudang</h3>

  <div>
    <label class="block text-sm font-medium">Nama Perusahaan</label>
    <input type="text" name="nama_perusahaan" class="border w-full px-3 py-2 rounded">
  </div>

  <div class="grid grid-cols-2 gap-3 mt-2">
    <div>
      <label class="block text-sm font-medium">Kontak Person</label>
      <input type="text" name="kontak_person" class="border w-full px-3 py-2 rounded">
    </div>
    <div>
      <label class="block text-sm font-medium">No Telp Gudang</label>
      <input type="text" name="telp_gudang" class="border w-full px-3 py-2 rounded">
    </div>
  </div>

  <div class="mt-2">
    <label class="block text-sm font-medium">Alamat Gudang</label>
    <textarea name="alamat_gudang" rows="2" class="border w-full px-3 py-2 rounded"></textarea>
  </div>
</div>

      <div class="flex justify-end gap-3 pt-4">
        <button type="button" onclick="document.getElementById('modalTambah').close()" class="px-4 py-2 rounded border">Batal</button>
        <button type="submit" class="px-4 py-2 rounded bg-green-600 text-white hover:bg-green-700">Simpan</button>
      </div>
    </form>
  </dialog>

  <script>
    function editUser(data) {
      document.getElementById('modalTitle').textContent = "Edit User";
      document.getElementById('id_user').value = data.id_user;
      document.getElementById('nama_lengkap').value = data.nama_lengkap;
      document.getElementById('username').value = data.username;
      document.getElementById('email').value = data.email;
      document.getElementById('no_hp').value = data.no_hp;
      document.getElementById('alamat').value = data.alamat;
      document.getElementById('role').value = data.role;
      document.getElementById('status').value = data.status;
      document.getElementById('password').value = '';
      document.getElementById('modalTambah').showModal();
    }
    const roleSelect = document.getElementById('role');
const formGudang = document.getElementById('formGudang');

function toggleGudangForm() {
  if (roleSelect.value === 'Gudang') {
    formGudang.classList.remove('hidden');
  } else {
    formGudang.classList.add('hidden');
  }
}

roleSelect.addEventListener('change', toggleGudangForm);
toggleGudangForm(); // initial

  </script>
</body>
</html>
