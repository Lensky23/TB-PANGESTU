<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) header('Location: idx.php');

// Tambah produk
if (isset($_POST['tambah'])) {
    $nama = trim($_POST['nama']);
    $kategori = trim($_POST['kategori']);
    $harga = (int)$_POST['harga'];
    $stok = (int)$_POST['stok'];
    $gambarFile = '';

    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['gambar']['size'] <= 2 * 1024 * 1024) {
            $namaFile = 'produk-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
            $target = 'uploads/produk/' . $namaFile;
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target)) {
                $gambarFile = $namaFile;
            }
        }
    }

    $stmt = $conn->prepare("INSERT INTO produk (nama, kategori, harga_jual, stok, gambar) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssis", $nama, $kategori, $harga, $stok, $gambarFile);
    $stmt->execute();
    $stmt->close();
    header('Location: produk.php');
    exit();
}

// Hapus
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $conn->query("DELETE FROM produk WHERE id=$id");
    header('Location: produk.php');
    exit();
}

$produk = $conn->query("SELECT * FROM produk ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manajemen Produk - TB PANGESTU</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="layout">
        <div class="sidebar">
            <img src="TB-putih.png" alt="Italian Trulli" style="width: 200px; height: auto; margin: 0 auto 20px; display: block;">
            <a href="pos.php"> Kasir </a>
            <a href="dasbord.php"> Dashboard</a>
            <a href="produk.php" class="active"> Produk</a>
            <a href="transaksi.php"> Transaksi</a>
            <a href="ganti-password.php"> Ganti Password</a>
            <a href="?logout=1"> Logout</a>
        </div>
        
        <div class="content">
            <h1> Manajemen Produk</h1>
            <p style="color:#666;margin-bottom:20px;">Kelola data produk dan stok barang</p>
            
            <div class="table-box">
                <button class="btn btn-success" onclick="document.getElementById('modal').style.display='block'" style="margin-bottom:15px;">
                    Tambah Produk
                </button>
                
                <table>
                    <thead>
                        <tr>
                            <th>Gambar</th>
                            <th>Nama</th>
                            <th>Kategori</th>
                            <th>Harga Jual</th>
                            <th>Stok</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $produk->fetch_assoc()): 
                            $status = $row['stok'] == 0 ? 'Habis' : ($row['stok'] <= 10 ? 'Menipis' : 'OK');
                            $badge = $row['stok'] == 0 ? 'badge-low' : ($row['stok'] <= 10 ? 'badge-low' : 'badge-ok');
                        ?>
                        <tr>
                            <td>
                                <?php if (!empty($row['gambar'])): ?>
                                    <img src="uploads/produk/<?= htmlspecialchars($row['gambar']) ?>" class="product-thumb" alt="<?= htmlspecialchars($row['nama']) ?>">
                                <?php else: ?>
                                    <span class="text-muted">Tidak ada</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= htmlspecialchars($row['nama']) ?></strong></td>
                            <td><?= htmlspecialchars($row['kategori']) ?></td>
                            <td><?= formatRupiah($row['harga_jual']) ?></td>
                            <td><?= $row['stok'] ?></td>
                            <td><span class="badge <?= $badge ?>"><?= $status ?></span></td>
                            <td>
                                <a href="?hapus=<?= $row['id'] ?>" class="btn btn-danger" onclick="return confirm('Yakin ingin menghapus produk ini?')">🗑️ Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Modal Tambah -->
    <div id="modal" class="modal">
        <div class="modal-content">
            <h3><b>+</b> Tambah Produk Baru</h3>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Nama Produk</label>
                    <input type="text" name="nama" required placeholder="Contoh: Semen Gresik 50kg">
                </div>
                <div class="form-group">
                    <label>Kategori</label>
                    <select name="kategori" required>
                        <option value="">Pilih Kategori</option>
                        <option>Semen</option>
                        <option>Cat</option>
                        <option>Pipa</option>
                        <option>Perkakas</option>
                        <option>Alat</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Harga Jual (Rp)</label>
                    <input type="number" name="harga" required placeholder="Contoh: 85000">
                </div>
                <div class="form-group">
                    <label>Stok Awal</label>
                    <input type="number" name="stok" required placeholder="Contoh: 50">
                </div>
                <div class="form-group">
                    <label>Gambar Produk</label>
                    <input type="file" name="gambar" accept="image/png,image/jpeg,image/webp">
                </div>
                <button type="submit" name="tambah" class="btn btn-success"> Simpan</button>
                <button type="button" class="btn btn-danger" onclick="document.getElementById('modal').style.display='none'"> Batal</button>
            </form>
        </div>
    </div>
</body>
</html>