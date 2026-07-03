<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) header('Location: idx.php');

// Proses transaksi
if (isset($_POST['bayar'])) {
    $items = json_decode($_POST['items'], true);
    $total = $_POST['total'];
    $kasir = $_SESSION['username'];
    $invoice = 'INV-' . date('Ymd') . '-' . rand(100, 999);
    
    // Simpan transaksi ke database
    $conn->query("INSERT INTO transaksi (no_invoice, total, kasir) VALUES ('$invoice', '$total', '$kasir')");
    $trans_id = $conn->insert_id;
    
    // Simpan detail & kurangi stok
    foreach ($items as $item) {
        $conn->query("INSERT INTO transaksi_detail (transaksi_id, produk_id, jumlah, harga) 
                        VALUES ($trans_id, {$item['id']}, {$item['qty']}, {$item['harga']})");
        $conn->query("UPDATE produk SET stok = stok - {$item['qty']} WHERE id = {$item['id']}");
    }
    
    // Simpan transaksi ke file JSON
    $transaksiJSON = [
        'no_invoice' => $invoice,
        'tanggal' => date('Y-m-d H:i:s'),
        'kasir' => $kasir,
        'total' => floatval($total),
        'items' => $items,
        'subtotal' => floatval($total / 1.11),
        'ppn' => floatval($total - ($total / 1.11))
    ];
    simpanKeJSON($transaksiJSON);
    
    // Redirect ke halaman pembayaran berhasil
    $items_encoded = base64_encode(json_encode($items));
    $tanggal = date('Y-m-d H:i:s');
    header("Location: pembayaran-berhasil.php?invoice=" . urlencode($invoice) . "&total=" . $total . "&items=" . $items_encoded . "&tanggal=" . urlencode($tanggal) . "&kasir=" . urlencode($kasir));
    exit();
}

$produk = $conn->query("SELECT * FROM produk WHERE stok > 0 ORDER BY nama");
$kategori = $conn->query("SELECT DISTINCT kategori FROM produk");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Kasir - TB PANGESTU</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="layout">
        <div class="sidebar">
            <img src="TB-putih.png" alt="Italian Trulli" style="width: 200px; height: auto; margin: 0 auto 0px; display: block;">
            <a href="pos.php" class="active"> Kasir </a>
            <a href="dasbord.php"> Dashboard</a>
            <a href="produk.php"> Produk</a>
            <a href="transaksi.php"> Transaksi</a>
            <a href="ganti-password.php"> Ganti Password</a>
            <a href="?logout=1"> Logout</a>
        </div>
        
        <div class="content">
            <h1> Kasir </h1>
            <p style="color:#666;margin-bottom:20px;">Pilih produk dan proses transaksi penjualan</p>
            
            <div class="pos-container">
                <!-- Produk -->
                <div>
                    <div class="filter">
                        <input type="text" id="search" placeholder="🔍 Cari produk..." onkeyup="filterProduk()">
                        <select id="filterKat" onchange="filterProduk()">
                            <option value="">Semua Kategori</option>
                            <?php 
                            $kategori->data_seek(0);
                            while ($k = $kategori->fetch_assoc()): 
                            ?>
                                <option><?= $k['kategori'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="products" id="productList">
                        <?php 
                        $produk->data_seek(0);
                        while ($p = $produk->fetch_assoc()): 
                        ?>
                        <div class="product-card" onclick="addToCart(<?= $p['id'] ?>, '<?= addslashes($p['nama']) ?>', <?= $p['harga_jual'] ?>, <?= $p['stok'] ?>)" 
                            data-nama="<?= strtolower($p['nama']) ?>" data-kat="<?= $p['kategori'] ?>">
                            <?php if (!empty($p['gambar'])): ?>
                                <img src="uploads/produk/<?= htmlspecialchars($p['gambar']) ?>" class="product-image" alt="<?= htmlspecialchars($p['nama']) ?>">
                            <?php else: ?>
                                <div class="product-placeholder">📦</div>
                            <?php endif; ?>
                            <h4><?= htmlspecialchars($p['nama']) ?></h4>
                            <div class="price"><?= formatRupiah($p['harga_jual']) ?></div>
                            <div class="stock">Stok: <?= $p['stok'] ?></div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
                
                <!-- Keranjang -->
                <div class="cart">
                    <h3> Keranjang Belanja</h3>
                    <div id="cartItems">
                        <p style="text-align:center;color:#999;padding:40px 0;">Keranjang kosong<br><small>Klik produk untuk menambah</small></p>
                    </div>
                    
                    <div class="cart-total">
                        <div class="row">
                            <span>Subtotal:</span>
                            <span id="subtotal">Rp 0</span>
                        </div>
                        <div class="row">
                            <span>PPN (11%):</span>
                            <span id="ppn">Rp 0</span>
                        </div>
                        <div class="row total">
                            <span>TOTAL:</span>
                            <span id="total">Rp 0</span>
                        </div>
                    </div>
                    
                    <form method="POST" id="formBayar">
                        <input type="hidden" name="items" id="itemsInput">
                        <input type="hidden" name="total" id="totalInput">
                        <button type="submit" name="bayar" class="btn btn-success btn-bayar" id="btnBayar" disabled>
                            BAYAR SEKARANG
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        let cart = [];
        
        function addToCart(id, nama, harga, stok) {
            const existing = cart.find(item => item.id === id);
            if (existing) {
                if (existing.qty < stok) {
                    existing.qty++;
                } else {
                    alert('!! Stok tidak mencukupi!\nStok tersedia: ' + stok);
                }
            } else {
                cart.push({ id, nama, harga, qty: 1, stok });
            }
            updateCart();
        }
        
        function updateQty(id, change) {
            const item = cart.find(item => item.id === id);
            if (item) {
                item.qty += change;
                if (item.qty <= 0) {
                    cart = cart.filter(i => i.id !== id);
                } else if (item.qty > item.stok) {
                    alert('⚠️ Stok tidak mencukupi!');
                    item.qty = item.stok;
                }
            }
            updateCart();
        }
        
        function updateCart() {
            const cartDiv = document.getElementById('cartItems');
            let subtotal = 0;
            
            if (cart.length === 0) {
                cartDiv.innerHTML = '<p style="text-align:center;color:#999;padding:40px 0;">Keranjang kosong<br><small>Klik produk untuk menambah</small></p>';
                document.getElementById('btnBayar').disabled = true;
            } else {
                cartDiv.innerHTML = cart.map(item => {
                    subtotal += item.harga * item.qty;
                    return `
                        <div class="cart-item">
                            <div class="info">
                                <strong>${item.nama}</strong>
                                <small>${formatRupiah(item.harga)} x ${item.qty}</small>
                            </div>
                            <div class="qty">
                                <button onclick="updateQty(${item.id}, -1)">-</button>
                                <span>${item.qty}</span>
                                <button onclick="updateQty(${item.id}, 1)">+</button>
                            </div>
                        </div>
                    `;
                }).join('');
                document.getElementById('btnBayar').disabled = false;
            }
            
            const ppn = subtotal * 0.11;
            const total = subtotal + ppn;
            
            document.getElementById('subtotal').textContent = formatRupiah(subtotal);
            document.getElementById('ppn').textContent = formatRupiah(ppn);
            document.getElementById('total').textContent = formatRupiah(total);
            document.getElementById('itemsInput').value = JSON.stringify(cart);
            document.getElementById('totalInput').value = total;
        }
        
        function formatRupiah(angka) {
            return 'Rp ' + angka.toLocaleString('id-ID');
        }
        
        function filterProduk() {
            const search = document.getElementById('search').value.toLowerCase();
            const kat = document.getElementById('filterKat').value;
            const products = document.querySelectorAll('.product-card');
            
            products.forEach(p => {
                const nama = p.getAttribute('data-nama');
                const kategori = p.getAttribute('data-kat');
                const matchNama = nama.includes(search);
                const matchKat = kat === '' || kategori === kat;
                p.style.display = (matchNama && matchKat) ? 'block' : 'none';
            });
        }
    </script>
</body>
</html>