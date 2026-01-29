<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'config.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
 $user_id = $_SESSION['user_id'];

if (isset($_GET['pinjam'])) {
    $book_id = (int)$_GET['pinjam'];
    $loan_date = date('Y-m-d');
    $return_date = date('Y-m-d', strtotime('+7 days'));
    $check_stock = mysqli_query($conn, "SELECT stock FROM books WHERE id = '$book_id'");
    
    if ($check_stock && mysqli_num_rows($check_stock) > 0) {
        $s = mysqli_fetch_assoc($check_stock);
        
        if ($s['stock'] > 0) {
            $insert = mysqli_query($conn, "INSERT INTO loans (user_id, book_id, loan_date, return_date, status) VALUES ('$user_id', '$book_id', '$loan_date', '$return_date', 'dipinjam')");
            $update = mysqli_query($conn, "UPDATE books SET stock = stock - 1 WHERE id = '$book_id'");
            
            if ($insert && $update) {
                header("Location: index.php?msg=Buku berhasil dipinjam!");
            } else {
                header("Location: index.php?msg=Gagal memproses peminjaman.");
            }
        } else {
            header("Location: index.php?msg=Maaf, stok habis!");
        }
    } else {
        header("Location: index.php?msg=Buku tidak ditemukan.");
    }
    exit();
}

if (isset($_GET['kembali'])) {
    $loan_id = $_GET['kembali'];
    $qLoan = mysqli_query($conn, "SELECT * FROM loans WHERE id = '$loan_id' AND user_id = '$user_id' AND status = 'dipinjam'");
    
    if ($qLoan && mysqli_num_rows($qLoan) > 0) {
        $dLoan = mysqli_fetch_assoc($qLoan);
        $book_id = $dLoan['book_id'];
        $upLoan = mysqli_query($conn, "UPDATE loans SET status = 'kembali' WHERE id = '$loan_id'");
        $upBook = mysqli_query($conn, "UPDATE books SET stock = stock + 1 WHERE id = '$book_id'");
        
        if ($upLoan && $upBook) {
            header("Location: index.php?msg=Buku berhasil dikembalikan!");
        } else {
            header("Location: index.php?msg=Gagal update database.");
        }
    } else {
        header("Location: index.php?msg=Data peminjaman tidak valid.");
    }
    exit();
}

 $search = "";
if (isset($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $query = "SELECT * FROM books WHERE title LIKE '%$search%' OR author LIKE '%$search%' ORDER BY id DESC";
} else {
    $query = "SELECT * FROM books ORDER BY id DESC";
}
 $books = mysqli_query($conn, $query);
 $myLoans = mysqli_query($conn, "SELECT l.*, b.title 
                                FROM loans l 
                                JOIN books b ON l.book_id = b.id 
                                WHERE l.user_id = '$user_id' AND l.status = 'dipinjam' 
                                ORDER BY l.loan_date DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <title>Dashboard Siswa - PerpusSmecha</title>
</head>
<body class="bg-slate-50 min-h-screen">
    <nav class="bg-gradient-to-r from-blue-400 to-blue-500 text-white px-8 py-4 flex justify-between items-center shadow-lg sticky top-0 z-50">
        <div class="flex items-center gap-2">
            <i class="fas fa-book-reader text-2xl"></i>
            <h1 class="text-2xl font-bold italic tracking-tighter">PerpusSmecha</h1>
        </div>
        <div class="flex items-center gap-6">
            <a href="index.php" class="font-bold border-b-2 border-white pb-1">Katalog</a>
            <a href="logout.php" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm px-5 py-2 rounded-full font-bold text-xs transition shadow-sm">Logout</a>
        </div>
    </nav>

    <div class="p-8 max-w-7xl mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-10 gap-4">
            <div>
                <h2 class="text-3xl font-extrabold text-gray-800">Katalog Perpustakaan</h2>
                <p class="text-gray-500">Halo <span class="text-blue-600 font-bold"><?= $_SESSION['username'] ?? 'Siswa' ?></span>, temukan bukumu!</p>
            </div>
            
            <form action="" method="GET" class="relative w-full md:w-80">
                <input type="text" name="search" value="<?= $search ?>" placeholder="Cari judul atau penulis..." 
                       class="w-full pl-10 pr-4 py-3 rounded-xl border border-gray-200 focus:ring-2 focus:ring-blue-500 outline-none shadow-sm">
                <i class="fas fa-search absolute left-4 top-4 text-gray-400"></i>
            </form>
        </div>

        <?php if(isset($_GET['msg'])): ?>
            <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 text-green-700 rounded shadow-sm">
                <i class="fas fa-check-circle mr-2"></i> <?= htmlspecialchars($_GET['msg']) ?>
            </div>
        <?php endif; ?>

        <h3 class="text-xl font-bold text-gray-700 mb-4 border-b pb-2"><i class="fas fa-layer-group mr-2"></i>Daftar Buku</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
            <?php if($books && mysqli_num_rows($books) > 0): ?>
                <?php while($b = mysqli_fetch_assoc($books)): ?>
                <div class="bg-white rounded-2xl p-6 shadow-sm hover:shadow-xl transition-all border border-gray-100 flex flex-col h-full justify-between group">
                    <div>
                        <div class="mb-3 flex justify-between items-start">
                            <span class="<?= $b['stock'] > 0 ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?> text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-wide">
                                <?= $b['stock'] > 0 ? 'Stok: ' . $b['stock'] : 'Habis' ?>
                            </span>
                            <div class="w-8 h-8 bg-blue-50 rounded-full flex items-center justify-center text-blue-400">
                                <i class="fas fa-book"></i>
                            </div>
                        </div>
                        
                        <h3 class="font-bold text-lg text-gray-800 mb-2 leading-snug line-clamp-2">
                            <?= $b['title'] ?>
                        </h3>
                        
                        <p class="text-sm text-gray-500 flex items-center gap-2 mb-1">
                            <i class="fas fa-pen-nib text-xs"></i> <?= $b['author'] ?>
                        </p>
                    </div>

                    <div class="mt-6 pt-4 border-t border-gray-100">
                        <?php if($b['stock'] > 0): ?>
                            <a href="?pinjam=<?= $b['id'] ?>" 
                               onclick="return confirm('Apakah Anda yakin ingin meminjam buku \'<?= addslashes($b['title']) ?>\'?')" 
                               class="block w-full text-center bg-blue-600 hover:bg-blue-700 text-white py-2.5 rounded-xl text-sm font-bold shadow-md shadow-blue-100 transition-all active:scale-95">
                                <i class="fas fa-plus mr-1"></i> Pinjam
                            </a>
                        <?php else: ?>
                            <button disabled class="w-full bg-gray-100 text-gray-400 py-2.5 rounded-xl text-sm font-bold cursor-not-allowed border border-gray-200">
                                Stok Kosong
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-span-full text-center py-10">
                    <p class="text-gray-500">Buku tidak ditemukan.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden mb-12">
            <div class="bg-blue-50 px-6 py-4 border-b border-blue-100 flex justify-between items-center">
                <h3 class="text-xl font-bold text-blue-800"><i class="fas fa-clock mr-2"></i>Buku Sedang Dipinjam</h3>
                <span class="bg-blue-200 text-blue-800 text-xs font-bold px-3 py-1 rounded-full">
                    <?= ($myLoans) ? mysqli_num_rows($myLoans) : 0 ?> Buku Aktif
                </span>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="text-gray-400 text-xs uppercase bg-gray-50 border-b">
                            <th class="px-6 py-4 font-semibold">Judul Buku</th>
                            <th class="px-6 py-4 font-semibold">Tanggal Pinjam</th>
                            <th class="px-6 py-4 font-semibold">Batas Kembali</th>
                            <th class="px-6 py-4 font-semibold text-center">Status</th>
                            <th class="px-6 py-4 font-semibold text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        <?php if($myLoans && mysqli_num_rows($myLoans) > 0): ?>
                            <?php while($l = mysqli_fetch_assoc($myLoans)): ?>
                            <tr class="hover:bg-gray-50 border-b border-gray-100 transition">
                                <td class="px-6 py-4 font-bold text-gray-700"><?= $l['title'] ?></td>
                                <td class="px-6 py-4 text-gray-500"><?= date('d/m/Y', strtotime($l['loan_date'])) ?></td>
                                <td class="px-6 py-4 text-gray-500"><?= date('d/m/Y', strtotime($l['return_date'])) ?></td>
                                <td class="px-6 py-4 text-center">
                                    <span class="bg-yellow-100 text-yellow-700 px-3 py-1 rounded-full text-xs font-bold border border-yellow-200">
                                        Dipinjam
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <a href="?kembali=<?= $l['id'] ?>" 
                                       onclick="return confirm('Kembalikan buku ini sekarang?')"
                                       class="inline-block bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-lg text-xs font-bold transition shadow-sm hover:shadow">
                                        <i class="fas fa-undo mr-1"></i> Kembalikan
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-400">
                                    <i class="fas fa-inbox text-3xl mb-2 block"></i>
                                    Anda tidak sedang meminjam buku apapun.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <footer class="text-center py-8 text-gray-400 text-sm border-t border-gray-200">
        &copy; 2026 Perpustakaan Digital smechatwolasma &bull; Sistem Sempurna
    </footer> 
</body>
</html>