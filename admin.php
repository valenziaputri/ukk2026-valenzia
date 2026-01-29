<?php 
include 'config.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

if (isset($_POST['add_book'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $author = mysqli_real_escape_string($conn, $_POST['author']);
    $stock = (int)$_POST['stock'];

    mysqli_query($conn, "INSERT INTO books (title, author, stock) VALUES ('$title', '$author', '$stock')");
    header("Location: admin.php?msg=Buku Berhasil Ditambahkan");
    exit();
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM loans WHERE book_id = $id");
    mysqli_query($conn, "DELETE FROM books WHERE id = $id");
    header("Location: admin.php?msg=Buku Berhasil Dihapus");
    exit();
}

if (isset($_GET['delete_user'])) {
    $id = (int)$_GET['delete_user'];
    mysqli_query($conn, "DELETE FROM loans WHERE user_id = $id");
    mysqli_query($conn, "DELETE FROM users WHERE id = $id");
    header("Location: admin.php?msg=Anggota Berhasil Dihapus");
    exit();
}

if (isset($_GET['kembalikan'])) {
    $loan_id = (int)$_GET['kembalikan'];
    $loan_data = mysqli_query($conn, "SELECT book_id FROM loans WHERE id=$loan_id");
    if(mysqli_num_rows($loan_data) > 0){
        $loan = mysqli_fetch_assoc($loan_data);
        $book_id = $loan['book_id'];

        mysqli_query($conn, "UPDATE loans SET status='kembali' WHERE id=$loan_id");
        mysqli_query($conn, "UPDATE books SET stock = stock + 1 WHERE id=$book_id");
    }
    header("Location: admin.php?msg=Buku Telah Dikembalikan");
    exit();
}

 $books = mysqli_query($conn, "SELECT * FROM books ORDER BY id DESC");
 $loans = mysqli_query($conn, "SELECT loans.*, users.username, books.title
                              FROM loans
                              JOIN users ON loans.user_id = users.id
                              JOIN books ON loans.book_id = books.id
                              WHERE status = 'dipinjam' ORDER BY loan_date ASC");

 $history = mysqli_query($conn, "SELECT loans.*, users.username, books.title
                                FROM loans
                                JOIN users ON loans.user_id = users.id
                                JOIN books ON loans.book_id = books.id
                                WHERE status != 'dipinjam' ORDER BY loan_date DESC");

 $members = mysqli_query($conn, "SELECT * FROM users WHERE role='siswa' ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <title>Dashboard Admin - PerpusSmecha</title>
</head>
<body class="bg-slate-50 font-sans">

    <nav class="bg-white shadow-sm px-8 py-4 flex justify-between items-center sticky top-0 z-50 border-b">
        <div class="flex items-center gap-2">
            <div class="bg-blue-600 p-2 rounded-lg text-white shadow-lg shadow-blue-200">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h1 class="text-xl font-bold text-gray-800 tracking-tight">Dashboard Admin</h1>
        </div>
        <div class="flex items-center gap-6">
            <span class="text-sm text-gray-500">Halo, <b class="text-blue-600"><?= $_SESSION['username'] ?? 'Administrator' ?></b></span>
            <a href="logout.php" class="bg-red-50 text-red-600 px-4 py-2 rounded-xl text-sm font-bold hover:bg-red-600 hover:text-white transition-all shadow-sm">Logout</a>
        </div>
    </nav>

    <main class="p-6 max-w-7xl mx-auto space-y-8">
        
        <?php if(isset($_GET['msg'])): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-xl shadow-sm flex items-center justify-between">
                <span><i class="fas fa-check-circle mr-2"></i> <?= htmlspecialchars($_GET['msg']) ?></span>
                <a href="admin.php" class="text-green-800 font-bold text-xs uppercase">Tutup</a>
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['err'])): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-xl shadow-sm flex items-center justify-between">
                <span><i class="fas fa-exclamation-circle mr-2"></i> <?= htmlspecialchars($_GET['err']) ?></span>
                <a href="admin.php" class="text-red-800 font-bold text-xs uppercase">Tutup</a>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-1">
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6 sticky top-24">
                    <h2 class="text-lg font-bold text-gray-800 mb-6 flex items-center">
                        <i class="fas fa-plus-circle mr-2 text-blue-600"></i>Tambah Buku Baru
                    </h2>
                    <form method="POST" action="" class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-1 ml-1">Judul Buku</label>
                            <input type="text" name="title" class="w-full p-3 bg-gray-50 border border-gray-100 rounded-2xl focus:ring-2 focus:ring-blue-500 outline-none transition" placeholder="Judul Buku..." required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-1 ml-1">Penulis</label>
                            <input type="text" name="author" class="w-full p-3 bg-gray-50 border border-gray-100 rounded-2xl focus:ring-2 focus:ring-blue-500 outline-none transition" placeholder="Nama Penulis..." required>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-1 ml-1">Stok</label>
                                <input type="number" name="stock" class="w-full p-3 bg-gray-50 border border-gray-100 rounded-2xl focus:ring-2 focus:ring-blue-500 outline-none transition" placeholder="0" required>
                            </div>
                        </div>
                        <button type="submit" name="add_book" class="w-full bg-blue-600 text-white font-bold py-4 rounded-2xl shadow-xl shadow-blue-100 hover:bg-blue-700 transition transform active:scale-95">
                            Simpan Koleksi
                        </button>
                    </form>
                </div>
            </div>

            <div class="lg:col-span-2 space-y-8">
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-50 bg-orange-50/30 flex justify-between items-center">
                        <h2 class="font-bold text-orange-700 flex items-center uppercase text-sm tracking-wider">
                            <i class="fas fa-hourglass-half mr-2 text-orange-500"></i> Pinjaman Berlangsung
                        </h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50/50 text-gray-400 text-[10px] uppercase tracking-widest font-black">
                                <tr>
                                    <th class="p-5">Peminjam</th>
                                    <th class="p-5">Judul Buku</th>
                                    <th class="p-5 text-center">Batas</th>
                                    <th class="p-5 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 text-sm">
                                <?php while($l = mysqli_fetch_assoc($loans)): ?>
                                <tr class="hover:bg-gray-50/50 transition">
                                    <td class="p-5 font-bold text-gray-700"><?= $l['username'] ?></td>
                                    <td class="p-5 text-gray-600"><?= $l['title'] ?></td>
                                    <td class="p-5 text-center"><span class="text-red-500 font-bold px-3 py-1 bg-red-50 rounded-full text-xs"><?= $l['return_date'] ?></span></td>
                                    <td class="p-5 text-center">
                                        <a href="?kembalikan=<?= $l['id'] ?>" class="bg-green-500 text-white px-4 py-2 rounded-xl text-[10px] font-black uppercase hover:bg-green-600 shadow-lg shadow-green-100 inline-block transition">Selesai</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-50 bg-gray-100/50 flex justify-between items-center">
                        <h2 class="font-bold text-gray-600 flex items-center uppercase text-sm tracking-wider">
                            <i class="fas fa-history mr-2 text-gray-500"></i> Riwayat Pinjaman
                        </h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50/50 text-gray-400 text-[10px] uppercase tracking-widest font-black">
                                <tr>
                                    <th class="p-5">Peminjam</th>
                                    <th class="p-5">Judul Buku</th>
                                    <th class="p-5 text-center">Tgl Kembali</th>
                                    <th class="p-5 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 text-sm">
                                <?php while($h = mysqli_fetch_assoc($history)): ?>
                                <tr class="hover:bg-gray-50/50 transition">
                                    <td class="p-5 font-medium text-gray-700"><?= $h['username'] ?></td>
                                    <td class="p-5 text-gray-600"><?= $h['title'] ?></td>
                                    <td class="p-5 text-center text-gray-400 text-xs"><?= $h['return_date'] ?></td>
                                    <td class="p-5 text-center">
                                        <span class="bg-gray-200 text-gray-600 px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wide">
                                            <?= $h['status'] ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-50 bg-blue-50/30">
                        <h2 class="font-bold text-blue-700 flex items-center uppercase text-sm tracking-wider">
                            <i class="fas fa-layer-group mr-2 text-blue-500"></i> Katalog Data Buku
                        </h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-gray-50/50 text-gray-400 text-[10px] uppercase tracking-widest font-black">
                                <tr>
                                    <th class="p-5">Info Buku</th>
                                    <th class="p-5 text-center">Stok</th>
                                    <th class="p-5 text-center">Opsi</th>
                                </tr>
                            </thead> 
                            <tbody class="divide-y divide-gray-50 text-sm">
                                <?php while($row = mysqli_fetch_assoc($books)): ?>
                                <tr class="hover:bg-gray-50/50 transition">
                                    <td class="p-5">
                                        <div class="font-bold text-gray-800"><?= $row['title'] ?></div>
                                        <div class="text-xs text-gray-400 italic"><?= $row['author'] ?></div>
                                    </td>
                                    <td class="p-5 text-center">
                                        <span class="bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-[10px] font-black"><?= $row['stock'] ?></span>
                                    </td>
                                    <td class="p-5 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <a href="edit_buku.php?id=<?= $row['id'] ?>" class="w-8 h-8 flex items-center justify-center bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-600 hover:text-white transition">
                                                <i class="fas fa-edit text-xs"></i>
                                            </a>
                                            <a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Hapus buku ini?')" class="w-8 h-8 flex items-center justify-center bg-red-50 text-red-400 rounded-lg hover:bg-red-500 hover:text-white transition">
                                                <i class="fas fa-trash-alt text-xs"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-50 bg-purple-50/30 flex justify-between items-center">
                        <h2 class="font-bold text-purple-700 flex items-center uppercase text-sm tracking-wider">
                            <i class="fas fa-users mr-2 text-purple-500"></i> Kelola Anggota
                        </h2>
                        <span class="text-xs font-bold bg-purple-100 text-purple-600 px-3 py-1 rounded-full">
                            Total: <?= mysqli_num_rows($members) ?>
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-gray-50/50 text-gray-400 text-[10px] uppercase tracking-widest font-black">
                                <tr>
                                    <th class="p-5">Username</th>
                                    <th class="p-5">Role</th>
                                    <th class="p-5 text-center">ID Anggota</th>
                                    <th class="p-5 text-center">Aksi</th>
                                </tr>
                            </thead> 
                            <tbody class="divide-y divide-gray-50 text-sm">
                                <?php 
                                if(mysqli_num_rows($members) > 0):
                                    while($m = mysqli_fetch_assoc($members)): 
                                ?>
                                <tr class="hover:bg-gray-50/50 transition">
                                    <td class="p-5">
                                        <div class="font-bold text-gray-800 flex items-center gap-2">
                                            <div class="w-8 h-8 rounded-full bg-purple-100 flex items-center justify-center text-purple-600">
                                                <i class="fas fa-user text-xs"></i>
                                            </div>
                                            <?= $m['username'] ?>
                                        </div>
                                    </td>
                                    <td class="p-5">
                                        <span class="bg-gray-100 text-gray-600 px-2 py-1 rounded text-[10px] font-bold uppercase tracking-wider"><?= $m['role'] ?></span>
                                    </td>
                                    <td class="p-5 text-center text-gray-400 text-xs font-mono">
                                        #<?= $m['id'] ?>
                                    </td>
                                    <td class="p-5 text-center">
                                        <a href="?delete_user=<?= $m['id'] ?>" onclick="return confirm('Hapus anggota ini? Data tidak bisa dikembalikan.')" class="text-red-400 hover:text-red-600 transition flex items-center justify-center gap-1">
                                            <i class="fas fa-trash-alt text-xs"></i> Hapus
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr>
                                    <td colspan="4" class="p-8 text-center text-gray-400 text-sm">Belum ada anggota terdaftar.</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </main>
</body>
</html>