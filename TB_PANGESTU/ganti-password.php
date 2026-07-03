<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: idx.php');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($current) || empty($new) || empty($confirm)) {
        $error = 'Semua field harus diisi.';
    } elseif ($new !== $confirm) {
        $error = 'Password baru dan konfirmasi tidak cocok.';
    } elseif (strlen($new) < 6) {
        $error = 'Password baru minimal 6 karakter.';
    } else {
        $stmt = $conn->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->bind_param('i', $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($current, $user['password'])) {
            $error = 'Password lama salah.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $update = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
            $update->bind_param('si', $hash, $_SESSION['user_id']);
            if ($update->execute()) {
                $message = 'Password berhasil diperbarui.';
            } else {
                $error = 'Terjadi kesalahan saat memperbarui password.';
            }
            $update->close();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Ganti Password - TB PANGESTU</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="layout">
        <div class="sidebar">
            <img src="TB-putih.png" alt="Italian Trulli" style="width: 200px; height: auto; margin: 0 auto 20px; display: block;">
            <a href="pos.php"> Kasir </a>
            <a href="dasbord.php"> Dashboard</a>
            <a href="produk.php"> Produk</a>
            <a href="transaksi.php"> Transaksi</a>
            <a href="ganti-password.php" class="active"> Ganti Password</a>
            <a href="?logout=1"> Logout</a>
        </div>
        <div class="content">
            <h1> Ganti Password </h1>
            <p style="color:#666;margin-bottom:20px;">Ubah password akun Anda.</p>

            <div class="table-box" style="max-width: 500px;">
                <?php if ($message): ?>
                    <div style="padding:12px;background:#d1fae5;border-left:4px solid #10b981;color:#059669;margin-bottom:20px;border-radius:4px;">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div style="padding:12px;background:#fee2e2;border-left:4px solid #ef4444;color:#991b1b;margin-bottom:20px;border-radius:4px;">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label>Password Lama</label>
                        <input type="password" name="current_password" required placeholder="Masukkan password lama">
                    </div>
                    <div class="form-group">
                        <label>Password Baru</label>
                        <input type="password" name="new_password" required placeholder="Masukkan password baru">
                    </div>
                    <div class="form-group">
                        <label>Konfirmasi Password Baru</label>
                        <input type="password" name="confirm_password" required placeholder="Konfirmasi password baru">
                    </div>
                    <button type="submit" class="btn btn-success">Simpan Password</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
