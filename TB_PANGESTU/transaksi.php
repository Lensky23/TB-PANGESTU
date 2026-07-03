<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) header('Location: idx.php');


// Handle penghapusan transaksi
if (isset($_GET['hapus_transaksi'])) {
    $trans_id = intval($_GET['trans_id']);
    $no_invoice = $conn->real_escape_string($_GET['invoice']);
    
    // Ambil detail transaksi untuk restore stok
    $detail = $conn->query("SELECT produk_id, jumlah FROM transaksi_detail WHERE transaksi_id = $trans_id");
    
    if ($detail && $detail->num_rows > 0) {
        // Restore stok produk
        while ($item = $detail->fetch_assoc()) {
            $conn->query("UPDATE produk SET stok = stok + {$item['jumlah']} WHERE id = {$item['produk_id']}");
        }
    }
    
    // Hapus detail transaksi
    $conn->query("DELETE FROM transaksi_detail WHERE transaksi_id = $trans_id");
    
    // Hapus transaksi
    $conn->query("DELETE FROM transaksi WHERE id = $trans_id");
    
    // Hapus dari JSON
    hapusFromJSON($no_invoice);
    
    header('Location: transaksi.php?success=1');
    exit();
}

$trans = $conn->query("SELECT id, no_invoice, tanggal, kasir, total FROM transaksi ORDER BY tanggal DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Riwayat Transaksi - TB PANGESTU</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="layout">
        <div class="sidebar">
            <img src="TB-putih.png" alt="Italian Trulli" style="width: 200px; height: auto; margin: 0 auto 20px; display: block;">
            <a href="pos.php"> Kasir </a>
            <a href="dasbord.php"> Dashboard</a>
            <a href="produk.php"> Produk</a>
            <a href="transaksi.php" class="active"> Transaksi</a>
            <a href="ganti-password.php"> Ganti Password</a>
            <a href="?logout=1"> Logout</a>
        </div>
        
        <div class="content">
            <h1> Riwayat Transaksi</h1>
            <p style="color:#666;margin-bottom:20px;">Daftar semua transaksi penjualan</p>
            
            <?php if (isset($_GET['success'])): ?>
                <div style="padding:12px;background:#d1fae5;border-left:4px solid #10b981;color:#059669;margin-bottom:20px;border-radius:4px;">
                    ✓ Transaksi berhasil dihapus
                </div>
            <?php endif; ?>
            
            <div class="table-box">
                <table>
                    <thead>
                        <tr>
                            <th>No Invoice</th>
                            <th>Tanggal & Waktu</th>
                            <th>Kasir</th>
                            <th>Total</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($trans->num_rows > 0): ?>
                            <?php while ($row = $trans->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?= $row['no_invoice'] ?></strong></td>
                                <td><?= $row['tanggal'] ?></td>
                                <td><?= $row['kasir'] ?></td>
                                <td style="font-weight:bold;color:#f97316;"><?= formatRupiah($row['total']) ?></td>
                                <td>
                                    <a href="transaksi.php?hapus_transaksi=1&trans_id=<?= $row['id'] ?>&invoice=<?= urlencode($row['no_invoice']) ?>" 
                                    style="color:#ef4444;text-decoration:none;font-weight:bold;cursor:pointer;" 
                                    onclick="return confirm('Apakah Anda yakin ingin menghapus transaksi ini? Stok produk akan di-restore.');">
                                        🗑️ Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align:center;color:#999;padding:40px;">
                                    Belum ada transaksi<br>
                                    <small>Silakan buat transaksi di menu Kasir </small>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>