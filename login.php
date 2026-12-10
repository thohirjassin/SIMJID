<?php
// login.php — TIDAK pakai header.php, jadi session_start di sini sendiri
require_once __DIR__ . '/includes/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    redirect(APP_URL . '/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id']     = $user['id'];
                $_SESSION['username']    = $user['username'];
                $_SESSION['user_name']   = $user['full_name'];
                $_SESSION['user_role']   = $user['role'];
                $_SESSION['user_avatar'] = $user['avatar'];
                $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
                redirect(APP_URL . '/index.php');
            } else {
                $error = 'Username atau password salah.';
            }
        } catch (Exception $e) {
            $error = 'Gagal terhubung ke database. Pastikan konfigurasi benar.';
        }
    }
}

$masjidNama = 'Masjid';
try { $masjidNama = getSetting('masjid_nama', 'Masjid Al-Ikhlas'); } catch(Exception $e) {}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Sistem Informasi Masjid</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <style>
        body { margin: 0; }
        .login-bg-pattern {
            position: absolute; inset: 0;
            background-image: repeating-linear-gradient(45deg, transparent, transparent 40px, rgba(255,255,255,0.02) 40px, rgba(255,255,255,0.02) 80px);
        }
        .arabic-text {
            font-family: 'Amiri', serif;
            font-size: 22px;
            color: rgba(212,160,23,0.7);
            text-align: center;
            margin-bottom: 8px;
            letter-spacing: 2px;
        }
    </style>
</head>
<body>
<div class="login-page">
    <div class="login-bg-pattern"></div>
    <div class="login-box">
        <div class="login-brand">
            <div class="login-brand-icon"><i class="fas fa-mosque"></i></div>
            <div class="arabic-text">بِسْمِ اللَّهِ الرَّحْمَنِ الرَّحِيمِ</div>
            <h1>SIMJID</h1>
            <p><?= htmlspecialchars($masjidNama) ?></p>
        </div>

        <?php if ($error): ?>
        <div style="background:#fee2e2;color:#991b1b;padding:12px 16px;border-radius:8px;margin-bottom:20px;font-size:13px;display:flex;gap:8px;align-items:center;">
            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-user" style="color:var(--primary);margin-right:6px;"></i>Username
                </label>
                <input type="text" name="username" class="form-control"
                       placeholder="Masukkan username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       required autofocus autocomplete="username">
            </div>
            <div class="form-group" style="margin-bottom:24px;">
                <label class="form-label">
                    <i class="fas fa-lock" style="color:var(--primary);margin-right:6px;"></i>Password
                </label>
                <div style="position:relative;">
                    <input type="password" name="password" id="passInput" class="form-control"
                           placeholder="Masukkan password" required style="padding-right:42px;"
                           autocomplete="current-password">
                    <button type="button" onclick="togglePass()"
                            style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:14px;">
                        <i class="fas fa-eye" id="passIcon"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 btn-lg" style="justify-content:center;">
                <i class="fas fa-sign-in-alt"></i> Masuk ke Sistem
            </button>
        </form>

        <div style="text-align:center;margin-top:24px;padding-top:20px;border-top:1px solid var(--border);">
            <p style="font-size:11px;color:var(--text-muted);">
                Default: <strong>admin</strong> / <strong>password</strong>
            </p>
            <p style="font-size:11px;color:var(--text-muted);margin-top:4px;">
                © <?= date('Y') ?> Sistem Informasi Masjid v1.0
            </p>
        </div>
    </div>
</div>
<script>
function togglePass() {
    const inp  = document.getElementById('passInput');
    const icon = document.getElementById('passIcon');
    inp.type   = inp.type === 'password' ? 'text' : 'password';
    icon.className = inp.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
}
</script>
</body>
</html>
