<?php
require_once '../config/database.php';

// If already logged in, go to dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: ../dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];

            header('Location: ../dashboard.php');
            exit();
        } else {
            $error = 'Invalid username or password';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Ultimate Networks Ltd</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0f172a;
            overflow: hidden;
        }

        /* ===== ANIMATED NETWORK BACKGROUND ===== */
        .network-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            background: radial-gradient(ellipse at center, #0f172a 0%, #020617 100%);
            overflow: hidden;
        }

        /* Glowing orbs */
        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.3;
            animation: floatOrb 8s ease-in-out infinite alternate;
        }
        .orb-1 {
            width: 400px;
            height: 400px;
            background: #38bdf8;
            top: -100px;
            right: -100px;
            animation-delay: 0s;
        }
        .orb-2 {
            width: 300px;
            height: 300px;
            background: #8b5cf6;
            bottom: -50px;
            left: -50px;
            animation-delay: -3s;
        }
        .orb-3 {
            width: 200px;
            height: 200px;
            background: #06b6d4;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            animation-delay: -5s;
            opacity: 0.15;
        }

        @keyframes floatOrb {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(80px, 60px) scale(1.2); }
        }

        /* Floating dots (network nodes) */
        .dots-container {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
        }
        .dot {
            position: absolute;
            width: 4px;
            height: 4px;
            background: #38bdf8;
            border-radius: 50%;
            opacity: 0.3;
            animation: pulseDot 3s ease-in-out infinite;
        }
        .dot:nth-child(1) { top: 10%; left: 20%; animation-delay: 0s; }
        .dot:nth-child(2) { top: 30%; left: 80%; animation-delay: 0.5s; }
        .dot:nth-child(3) { top: 60%; left: 10%; animation-delay: 1s; }
        .dot:nth-child(4) { top: 80%; left: 70%; animation-delay: 1.5s; }
        .dot:nth-child(5) { top: 20%; left: 50%; animation-delay: 2s; }
        .dot:nth-child(6) { top: 70%; left: 40%; animation-delay: 2.5s; }
        .dot:nth-child(7) { top: 45%; left: 90%; animation-delay: 0.8s; }
        .dot:nth-child(8) { top: 90%; left: 25%; animation-delay: 1.8s; }

        @keyframes pulseDot {
            0%, 100% { opacity: 0.2; transform: scale(1); }
            50% { opacity: 0.8; transform: scale(2); }
        }

        /* Connecting lines (network) */
        .lines {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
        }
        .line {
            position: absolute;
            background: linear-gradient(to right, transparent, #38bdf8, transparent);
            height: 1px;
            opacity: 0.1;
            animation: lineMove 10s linear infinite;
        }
        .line:nth-child(1) { top: 20%; left: 0; width: 40%; animation-delay: 0s; }
        .line:nth-child(2) { top: 50%; right: 0; width: 30%; animation-delay: 3s; }
        .line:nth-child(3) { top: 75%; left: 20%; width: 50%; animation-delay: 6s; }

        @keyframes lineMove {
            0% { opacity: 0.05; transform: scaleX(0); transform-origin: left; }
            50% { opacity: 0.15; transform: scaleX(1); transform-origin: left; }
            100% { opacity: 0.05; transform: scaleX(0); transform-origin: right; }
        }

        /* ===== LOGIN CARD ===== */
        .login-wrapper {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 420px;
            padding: 20px;
        }

        .login-card {
            background: rgba(30, 41, 59, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 45px 35px;
            border: 1px solid rgba(56, 189, 248, 0.15);
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.6);
            transition: all 0.3s;
        }
        .login-card:hover {
            border-color: rgba(56, 189, 248, 0.3);
            box-shadow: 0 30px 80px rgba(56, 189, 248, 0.08);
        }

        .login-card .logo {
            text-align: center;
            margin-bottom: 35px;
        }
        .login-card .logo .icon {
            font-size: 45px;
            color: #38bdf8;
            margin-bottom: 10px;
            display: block;
            animation: pulseIcon 3s ease-in-out infinite;
        }
        @keyframes pulseIcon {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.1); opacity: 0.8; }
        }
        .login-card .logo h2 {
            color: #ffffff;
            font-weight: 700;
            font-size: 28px;
            letter-spacing: 1px;
        }
        .login-card .logo h2 span {
            color: #38bdf8;
        }
        .login-card .logo p {
            color: #94a3b8;
            font-size: 14px;
            margin-top: 5px;
            letter-spacing: 2px;
        }

        .form-control {
            background: rgba(15, 23, 42, 0.7);
            border: 1px solid #334155;
            color: #ffffff;
            padding: 14px 18px;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s;
        }
        .form-control:focus {
            background: rgba(15, 23, 42, 0.9);
            border-color: #38bdf8;
            color: #ffffff;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.15);
        }
        .form-control::placeholder {
            color: #64748b;
        }

        .input-group-text {
            background: rgba(15, 23, 42, 0.7);
            border: 1px solid #334155;
            color: #64748b;
            border-radius: 12px 0 0 12px;
            padding: 14px 16px;
        }
        .input-group .form-control {
            border-radius: 0 12px 12px 0;
            border-left: none;
        }
        .input-group .form-control:focus {
            border-left: none;
        }

        .btn-login {
            background: linear-gradient(135deg, #38bdf8, #0ea5e9);
            color: #0f172a;
            font-weight: 700;
            padding: 14px;
            border-radius: 12px;
            width: 100%;
            border: none;
            font-size: 16px;
            transition: all 0.3s;
            letter-spacing: 1px;
        }
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(56, 189, 248, 0.25);
            background: linear-gradient(135deg, #7dd3fc, #38bdf8);
        }
        .btn-login i {
            margin-right: 8px;
        }

        .error-message {
            background: rgba(127, 29, 29, 0.8);
            color: #fca5a5;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 14px;
            margin-bottom: 18px;
            border-left: 3px solid #f87171;
        }

        .login-footer {
            text-align: center;
            color: #64748b;
            font-size: 12px;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid rgba(51, 65, 85, 0.4);
            letter-spacing: 0.5px;
        }
        .login-footer .brand {
            color: #38bdf8;
            font-weight: 600;
        }
        .login-footer .heart {
            color: #f87171;
        }

        label {
            color: #e2e8f0;
            font-weight: 500;
            font-size: 14px;
            margin-bottom: 6px;
        }

        .form-group {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

    <!-- ===== NETWORK BACKGROUND ===== -->
    <div class="network-bg">
        <!-- Glowing Orbs -->
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>

        <!-- Floating Dots -->
        <div class="dots-container">
            <div class="dot"></div>
            <div class="dot"></div>
            <div class="dot"></div>
            <div class="dot"></div>
            <div class="dot"></div>
            <div class="dot"></div>
            <div class="dot"></div>
            <div class="dot"></div>
        </div>

        <!-- Lines -->
        <div class="lines">
            <div class="line"></div>
            <div class="line"></div>
            <div class="line"></div>
        </div>
    </div>

    <!-- ===== LOGIN CARD ===== -->
    <div class="login-wrapper">
        <div class="login-card">
            <div class="logo">
                <span class="icon"><i class="fas fa-wifi"></i></span>
                <h2>Ultimate<span>Net</span></h2>
                <p>WiFi Billing System</p>
            </div>

            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="Enter username" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="Enter password" required>
                    </div>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>

            <div class="login-footer">
                &copy; <?php echo date('Y'); ?> 
                <span class="brand">Ultimate Networks Ltd</span>
                <span style="color: #334155; margin: 0 8px;">|</span>
                All Rights Reserved
                <br>
                <span style="font-size: 11px; color: #475569; margin-top: 4px; display: inline-block;">
                    Powered by <span class="brand">UltimateNet</span> v1.0
                </span>
            </div>
        </div>
    </div>

</body>
</html>