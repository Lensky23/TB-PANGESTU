<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: idx.php');
    exit;
}

$total_produk = $conn->query("SELECT COUNT(*) as c FROM produk")->fetch_assoc()['c'];
$stok_tersedia = $conn->query("SELECT SUM(stok) as s FROM produk WHERE stok > 0")->fetch_assoc()['s'] ?? 0;
$stok_menipis = $conn->query("SELECT COUNT(*) as c FROM produk WHERE stok > 0 AND stok <= 10")->fetch_assoc()['c'];
$total_transaksi = $conn->query("SELECT COUNT(*) as c FROM transaksi")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - TB PANGESTU</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="layout">
        <div class="sidebar">
            <img src="TB-putih.png" alt="Italian Trulli" style="width: 200px; height: auto; margin: 0 auto 20px; display: block;">
            <a href="pos.php"> Kasir </a>
            <a href="dasbord.php" class="active"> Dashboard</a>
            <a href="produk.php"> Produk</a>
            <a href="transaksi.php"> Transaksi</a>
            <a href="ganti-password.php"> Ganti Password</a>
            <a href="?logout=1"> Logout</a>
        </div>
        
        <div class="content">
            <h1> Dashboard</h1>
            <p style="color:#666;margin-bottom:20px;">Selamat datang, <?= $_SESSION['username'] ?>!</p>
            
            <div class="stats">
                <div class="stat-card">
                    <h3> Total Produk</h3>
                    <div class="value"><?= $total_produk ?></div>
                </div>
                <div class="stat-card">
                    <h3> Stok Tersedia</h3>
                    <div class="value"><?= $stok_tersedia ?></div>
                </div>
                <div class="stat-card">
                    <h3> Stok Menipis</h3>
                    <div class="value orange"><?= $stok_menipis ?></div>
                </div>
                <div class="stat-card">
                    <h3> Total Transaksi</h3>
                    <div class="value"><?= $total_transaksi ?></div>
                </div>
            </div>
            
            <div class="table-box">
                <h3> Transaksi Terbaru</h3>
                <table>
                    <thead>
                        <tr><th>No Invoice</th><th>Tanggal</th><th>Kasir</th><th>Total</th></tr>
                    </thead>
                    <tbody>
                        <?php
                        $trans = $conn->query("SELECT * FROM transaksi ORDER BY tanggal DESC LIMIT 5");
                        if ($trans->num_rows > 0):
                            while ($row = $trans->fetch_assoc()):
                        ?>
                        <tr>
                            <td><?= $row['no_invoice'] ?></td>
                            <td><?= $row['tanggal'] ?></td>
                            <td><?= $row['kasir'] ?></td>
                            <td><?= formatRupiah($row['total']) ?></td>
                        </tr>
                        <?php 
                            endwhile;
                        else:
                        ?>
                        <tr><td colspan="4" style="text-align:center;color:#999;">Belum ada transaksi</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>