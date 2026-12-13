<?php
/**
 * Admin Register Page
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

// Redirect if already logged in
if (isAdmin()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    if (!$username || !$email || !$password) {
        $error = 'Semua field harus diisi';
    } elseif (strlen($username) < 3) {
        $error = 'Username minimal 3 karakter';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter';
    } elseif ($password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok';
    } else {
        // Check if username or email exists
        $existingUser = fetchOne("SELECT id FROM users WHERE username = ? OR email = ?", [$username, $email]);

        if ($existingUser) {
            $error = 'Username atau email sudah terdaftar';
        } else {
            try {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                query(
                    "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')",
                    [$username, $email, $hashedPassword]
                );

                $success = 'Registrasi berhasil! Silakan login.';
            } catch (Exception $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Register - English Learning</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/components.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/utilities.css">
    <script>
        const BASE_URL = '<?php echo BASE_URL; ?>';
    </script>
    <style>
        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary-600), var(--primary-800));
            padding: var(--spacing-4);
        }

        .login-card {
            background: var(--bg-card);
            border-radius: var(--radius-2xl);
            padding: var(--spacing-8);
            width: 100%;
            max-width: 420px;
            box-shadow: var(--shadow-xl);
        }

        .login-logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: var(--spacing-6);
        }

        .login-logo-icon {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, var(--primary-500), var(--primary-700));
            border-radius: var(--radius-xl);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            margin-bottom: var(--spacing-4);
        }

        .login-title {
            font-size: var(--font-size-2xl);
            font-weight: 800;
            text-align: center;
        }

        .login-subtitle {
            color: var(--text-tertiary);
            text-align: center;
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper .form-input {
            padding-right: 45px;
        }

        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-tertiary);
            cursor: pointer;
            padding: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .password-toggle:hover {
            color: var(--text-primary);
        }
    </style>
</head>

<body>
    <div class="login-wrapper">
        <div class="login-card animate-fade-in-up">
            <div class="login-logo">
                <div class="login-logo-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h1 class="login-title">Register Admin</h1>
                <p class="login-subtitle">Buat akun admin baru</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-input" placeholder="Masukkan username"
                        value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required minlength="3">
                </div>

                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-input" placeholder="Masukkan email"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="password" class="form-input"
                            placeholder="Masukkan password" required minlength="6">
                        <button type="button" class="password-toggle" onclick="togglePassword('password', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Konfirmasi Password</label>
                    <div class="password-wrapper">
                        <input type="password" name="confirm_password" id="confirm_password" class="form-input"
                            placeholder="Ulangi password" required>
                        <button type="button" class="password-toggle"
                            onclick="togglePassword('confirm_password', this)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-top: var(--spacing-4);">
                    <i class="fas fa-user-plus"></i> Register
                </button>
            </form>

            <div style="text-align: center; margin-top: var(--spacing-6);">
                <p style="color: var(--text-secondary); margin-bottom: var(--spacing-2);">
                    Sudah punya akun?
                </p>
                <a href="login.php" class="btn btn-secondary" style="width: 100%;">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
            </div>

            <div style="text-align: center; margin-top: var(--spacing-4);">
                <a href="<?php echo BASE_URL; ?>/public/" style="color: var(--text-tertiary);">
                    <i class="fas fa-arrow-left"></i> Kembali ke Website
                </a>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(inputId, button) {
            const input = document.getElementById(inputId);
            const icon = button.querySelector('i');

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
    <script src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>
</body>

</html>