<!-- pelanggan/sidebar.php -->
<aside class="bg-green-700 text-green-50 w-64 h-screen flex flex-col fixed left-0 top-0 shadow-lg">
  <div class="flex items-center justify-center py-6 border-b border-green-600">
    <img src="https://cdn-icons-png.flaticon.com/512/2331/2331953.png" alt="Logo" class="w-12 h-12 mr-2">
    <span class="text-xl font-semibold">Pelanggan</span>
  </div>

  <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
    <a href="dashboard.php" class="block px-4 py-2 rounded-lg hover:bg-green-600 transition">🏠 Dashboard</a>
    <a href="belanja.php" class="block px-4 py-2 rounded-lg hover:bg-green-600 transition">🛒 Belanja</a>
    <a href="pesanan.php" class="block px-4 py-2 rounded-lg hover:bg-green-600 transition">📦 Pesanan Saya</a>
    <a href="profil.php" class="block px-4 py-2 rounded-lg hover:bg-green-600 transition">👤 Profil</a>
  </nav>

  <div class="p-4 border-t border-green-600">
    <a href="../logout.php" class="block text-center bg-red-600 hover:bg-red-700 text-white py-2 rounded-lg transition">
      Keluar
    </a>
  </div>
</aside>
