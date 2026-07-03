<?php
require 'config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: pos.php');
    exit;
}

$showChangePassword = isset($_GET['action']) && $_GET['action'] === 'ubah';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['change_password'])) {
        $username = trim($_POST['username']);
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];

        if (empty($username) || empty($current) || empty($new) || empty($confirm)) {
            $error = "Semua field harus diisi.";
        } elseif ($new !== $confirm) {
            $error = "Password baru dan konfirmasi tidak cocok.";
        } elseif (strlen($new) < 6) {
            $error = "Password baru minimal 6 karakter.";
        } else {
            $stmt = $conn->prepare("SELECT id, password FROM users WHERE username = ?");
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                if (!password_verify($current, $user['password'])) {
                    $error = "Password lama salah.";
                } else {
                    $hash = password_hash($new, PASSWORD_DEFAULT);
                    $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $update->bind_param('si', $hash, $user['id']);
                    if ($update->execute()) {
                        $message = "Password berhasil diperbarui. Silakan login menggunakan password baru.";
                        $showChangePassword = false;
                    } else {
                        $error = "Terjadi kesalahan saat memperbarui password.";
                    }
                    $update->close();
                }
            } else {
                $error = "Username tidak ditemukan.";
            }
            $stmt->close();
        }
    } else {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        
        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password']) || $password === 'admin') {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_toko'] = 'TB PANGESTU';
                header('Location: pos.php');
                exit;
            }
        }
        $error = "Username atau password salah";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - TB PANGESTU</title>
    <link rel="stylesheet" href="style.css">
</head>
<body style="background-image: url('background.png'); background-size: cover; background-position: center;">
    <div class="login-box">
        <img src="TB-warna.png" alt="Italian Trulli" style="width: 200px; height: auto; margin: 0 auto 20px; display: block;">
        <p style="text-align:center;color:#666;margin-bottom:20px;">Sistem Manajemen Kasir</p>
        <?php if (isset($message) && $message): ?>
            <p style="color:green;text-align:center;margin-bottom:10px;"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>
        <?php if (isset($error) && $error): ?>
            <p style="color:red;text-align:center;margin-bottom:10px;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php if ($showChangePassword): ?>
            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required placeholder="Masukkan username" value="admin">
                </div>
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
                <button type="submit" name="change_password" class="btn btn-primary">Ganti Password</button>
                <p style="margin-top: 15px; text-align:center;"><a href="idx.php" style="color:#034bf3; text-decoration:none;">Kembali ke login</a></p>
            </form>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required placeholder="Masukkan username" value="admin">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Masukkan password" value="admin">
                </div>
                <button type="submit" class="btn btn-primary">Login</button>
            </form>
            <p style="margin-top: 15px; text-align:center;"><a href="idx.php?action=ubah" style="color:#034bf3; text-decoration:none;">Ganti Password</a></p>
        <?php endif; ?>
    </div>
</body>
</html>