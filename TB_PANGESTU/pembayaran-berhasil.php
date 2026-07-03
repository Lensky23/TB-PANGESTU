<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) header('Location: idx.php');

// Ambil data dari parameter
$no_invoice = isset($_GET['invoice']) ? $_GET['invoice'] : '';
$total = isset($_GET['total']) ? floatval($_GET['total']) : 0;
$items = isset($_GET['items']) ? json_decode(base64_decode($_GET['items']), true) : [];
$tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d H:i:s');
$kasir = isset($_GET['kasir']) ? $_GET['kasir'] : $_SESSION['username'];

// Hitung subtotal dan PPN
$subtotal = $total / 1.11;
$ppn = $total - $subtotal;
?>
<!DOCTYPE html>
<html>
<head>
    <title>Status Pembayaran - TB PANGESTU</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="success-container">
        <div class="success-card">
            <div class="checkmark">✅</div>
            
            <h1>Pembayaran Berhasil!</h1>
            <p>Transaksi Anda telah diproses dengan sukses</p>
            
            <div class="invoice-number">
                No. Invoice: <?= htmlspecialchars($no_invoice) ?>
            </div>
            
            <div class="invoice-details">
                <div class="detail-row">
                    <span class="detail-label">Kasir:</span>
                    <span class="detail-value"><?= htmlspecialchars($kasir) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Tanggal & Waktu:</span>
                    <span class="detail-value"><?= $tanggal ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Toko:</span>
                    <span class="detail-value"><?= htmlspecialchars($_SESSION['nama_toko']) ?></span>
                </div>
            </div>
            
            <?php if (!empty($items)): ?>
            <div style="text-align: left; margin: 20px 0;">
                <h4 style="margin: 0 0 15px 0; color: #333;"> Detail Produk:</h4>
                <div class="items-summary">
                    <?php foreach ($items as $item): ?>
                    <div class="item-row">
                        <span><?= htmlspecialchars($item['nama']) ?></span>
                        <span><?= $item['qty'] ?>x <?= formatRupiah($item['harga']) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="total-section">
                <div style="margin-bottom: 10px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span>Subtotal:</span>
                        <span><?= formatRupiah($subtotal) ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; border-top: 1px solid rgba(255,255,255,0.3); padding-top: 8px;">
                        <span>PPN (11%):</span>
                        <span><?= formatRupiah($ppn) ?></span>
                    </div>
                </div>
                <div style="border-top: 2px solid white; padding-top: 15px; margin-top: 10px; text-align: right;">
                    <span>Total Pembayaran:</span><br>
                    <div class="total-amount"><?= formatRupiah($total) ?></div>
                </div>
            </div>
            
            <div class="button-group">
                <button onclick="window.print()" class="btn-cetak"> Cetak Struk</button>
                <a href="pos.php" class="btn-kembali"> Kembali ke Kasir</a>
            </div>
            
            <div class="countdown">
            Halaman akan kembali otomatis ke halaman Kasir dalam <span id="countdown">5</span> detik
            </div>
        </div>
    </div>
    
    <script>
        let count = 5;
        const interval = setInterval(() => {
            count--;
            document.getElementById('countdown').textContent = count;
            if (count === 0) {
                clearInterval(interval);
                window.location.href = 'pos.php';
            }
        }, 1000);
        
        // Fungsi cetak struk
        window.addEventListener('beforeprint', () => {
            document.querySelector('.button-group').style.display = 'none';
            document.querySelector('.countdown').style.display = 'none';
        });
        
        window.addEventListener('afterprint', () => {
            document.querySelector('.button-group').style.display = 'flex';
            document.querySelector('.countdown').style.display = 'block';
        });
    </script>
</body>
</html>
