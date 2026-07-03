<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'toko_bangunan');

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

function ensureProdukImageColumn($conn) {
    $checkTable = $conn->query("SHOW TABLES LIKE 'produk'");
    $tableExists = $checkTable && $checkTable->num_rows > 0;

    if ($tableExists) {
        try {
            $checkColumn = $conn->query("SHOW COLUMNS FROM produk LIKE 'gambar'");
            if ($checkColumn && $checkColumn->num_rows === 0) {
                $conn->query("ALTER TABLE produk ADD COLUMN gambar VARCHAR(255) DEFAULT NULL");
            }
        } catch (mysqli_sql_exception $e) {
            // Jika tabel terkunci atau metadata rusak, hapus dan buat ulang.
            $conn->query("DROP TABLE IF EXISTS produk");
            $tableExists = false;
        }
    }

    if (!$tableExists) {
        $sql = "CREATE TABLE IF NOT EXISTS produk (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(255) NOT NULL,
            kategori VARCHAR(255) NOT NULL,
            harga_jual DECIMAL(10,2) NOT NULL,
            stok INT DEFAULT 0,
            gambar VARCHAR(255) DEFAULT NULL
        )";
        $conn->query($sql);
    }
}

ensureProdukImageColumn($conn);
ensureUsersTable($conn);
ensureTransaksiTables($conn);

function ensureUsersTable($conn) {
    $check = $conn->query("SHOW TABLES LIKE 'users'");
    if (!$check || $check->num_rows === 0) {
        createUsersTable($conn);
    }

    $result = $conn->query("SELECT COUNT(*) AS c FROM users");
    if ($result) {
        $count = (int) ($result->fetch_assoc()['c'] ?? 0);
        if ($count === 0) {
            $hash = password_hash('admin', PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
            $username = 'admin';
            $stmt->bind_param('ss', $username, $hash);
            $stmt->execute();
            $stmt->close();
        }
    }
}

function ensureTransaksiTables($conn) {
    $checkTransaksi = $conn->query("SHOW TABLES LIKE 'transaksi'");
    if (!$checkTransaksi || $checkTransaksi->num_rows === 0) {
        createTransaksiTable($conn);
    }

    $checkDetail = $conn->query("SHOW TABLES LIKE 'transaksi_detail'");
    if (!$checkDetail || $checkDetail->num_rows === 0) {
        createTransaksiDetailTable($conn);
    }
}

function createUsersTable($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function createTransaksiTable($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS transaksi (
        id INT AUTO_INCREMENT PRIMARY KEY,
        no_invoice VARCHAR(50) NOT NULL,
        tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        kasir VARCHAR(100) NOT NULL,
        total DECIMAL(15,2) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function createTransaksiDetailTable($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS transaksi_detail (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transaksi_id INT NOT NULL,
        produk_id INT NOT NULL,
        jumlah INT NOT NULL,
        harga DECIMAL(15,2) NOT NULL,
        FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE,
        FOREIGN KEY (produk_id) REFERENCES produk(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function readTransaksiJSON() {
    $file = __DIR__ . '/transaksi.json';
    if (!file_exists($file)) {
        return [];
    }
    $json = file_get_contents($file);
    return json_decode($json, true) ?: [];
}

function simpanKeJSON($data) {
    $file = __DIR__ . '/transaksi.json';
    $all = readTransaksiJSON();
    $all[] = $data;
    file_put_contents($file, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function hapusFromJSON($no_invoice) {
    $file = __DIR__ . '/transaksi.json';
    $all = readTransaksiJSON();
    $filtered = array_values(array_filter($all, function ($item) use ($no_invoice) {
        return isset($item['no_invoice']) && $item['no_invoice'] !== $no_invoice;
    }));
    file_put_contents($file, json_encode($filtered, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

if (empty($_SESSION['nama_toko'])) {
    $_SESSION['nama_toko'] = 'TB PANGESTU';
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: idx.php');
    exit();
}
?>