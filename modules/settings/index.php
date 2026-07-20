<?php
require_once '../../vendor/autoload.php';
require_once '../../config/database.php';

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../../auth/login.php');
    exit();
}

// Get all settings
$settings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mikrotik_ip = trim($_POST['mikrotik_ip'] ?? '');
    $mikrotik_username = trim($_POST['mikrotik_username'] ?? '');
    $mikrotik_password = trim($_POST['mikrotik_password'] ?? '');
    $mikrotik_port = trim($_POST['mikrotik_port'] ?? '8728');
    $mikrotik_ssl = isset($_POST['mikrotik_ssl']) ? '1' : '0';
    
    // ============================================
    // VALIDATION: Check if fields are empty
    // ============================================
    if (empty($mikrotik_ip)) {
        $error = 'Please enter the Router IP / Hostname';
    } elseif (empty($mikrotik_username)) {
        $error = 'Please enter the MikroTik Username';
    } elseif (empty($mikrotik_password)) {
        $error = 'Please enter the MikroTik Password';
    } elseif (empty($mikrotik_port) || !is_numeric($mikrotik_port) || $mikrotik_port < 1 || $mikrotik_port > 65535) {
        $error = 'Please enter a valid API Port (1-65535)';
    } else {
        // ============================================
        // TRY TO CONNECT TO MIKROTIK
        // ============================================
        try {
            // Update status to "testing"
            $stmt = $pdo->prepare("UPDATE settings SET setting_value = 'testing' WHERE setting_key = 'mikrotik_status'");
            $stmt->execute();
            
            // Check if MikroTik SDK is installed
            if (!class_exists('\\Bennito254\\RouterOS\\Client\\Client')) {
                throw new Exception('MikroTik SDK not installed. Run: composer require bennito254/routeros-client');
            }
            
            // Try to connect
            $client = new \Bennito254\RouterOS\Client\Client([
                'host' => $mikrotik_ip,
                'username' => $mikrotik_username,
                'password' => $mikrotik_password,
                'port' => (int)$mikrotik_port,
                'timeout' => 10,
            ]);
            
            // Test connection by getting system identity
            $query = new \Bennito254\RouterOS\Query\Query('/system/identity/print');
            $response = $client->query($query)->toArray();
            
            // Connection successful!
            $stmt = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
            $stmt->execute([$mikrotik_ip, 'mikrotik_ip']);
            $stmt->execute([$mikrotik_username, 'mikrotik_username']);
            $stmt->execute([$mikrotik_password, 'mikrotik_password']);
            $stmt->execute([$mikrotik_port, 'mikrotik_port']);
            $stmt->execute([$mikrotik_ssl, 'mikrotik_ssl']);
            $stmt->execute(['connected', 'mikrotik_status']);
            
            $success = "✅ MikroTik connected successfully! Router: " . ($response[0]['name'] ?? 'Unknown');
            
            // Refresh settings
            $settings = [];
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
            while ($row = $stmt->fetch()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
            
        } catch (Exception $e) {
            // ============================================
            // CONNECTION FAILED - SHOW ERROR
            // ============================================
            $stmt = $pdo->prepare("UPDATE settings SET setting_value = 'disconnected' WHERE setting_key = 'mikrotik_status'");
            $stmt->execute();
            
            $error = "❌ Connection failed: " . $e->getMessage();
            
            // Refresh settings
            $settings = [];
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
            while ($row = $stmt->fetch()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }
    }
}

// Get MikroTik status
$mikrotik_status = $settings['mikrotik_status'] ?? 'disconnected';
$mikrotik_ip = $settings['mikrotik_ip'] ?? '';
$mikrotik_username = $settings['mikrotik_username'] ?? '';
$mikrotik_password = $settings['mikrotik_password'] ?? '';
$mikrotik_port = $settings['mikrotik_port'] ?? '8728';
$mikrotik_ssl = $settings['mikrotik_ssl'] ?? '0';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Ultimate Networks Ltd</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #0f172a;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .sidebar {
            background: #1e293b;
            min-height: 100vh;
            padding: 20px 0;
            border-right: 1px solid #334155;
        }
        .sidebar .brand {
            color: #ffffff;
            font-size: 22px;
            font-weight: 700;
            padding: 0 20px 30px 20px;
            border-bottom: 1px solid #334155;
        }
        .sidebar .brand span {
            color: #38bdf8;
        }
        .sidebar .nav-link {
            color: #94a3b8;
            padding: 12px 20px;
            margin: 5px 15px;
            border-radius: 10px;
            text-decoration: none;
            display: block;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover {
            background: #0f172a;
            color: #ffffff;
        }
        .sidebar .nav-link.active {
            background: #0f172a;
            color: #38bdf8;
        }
        .sidebar .nav-link i {
            width: 25px;
        }
        .main-content {
            padding: 30px;
        }
        .logout-btn {
            color: #94a3b8;
            padding: 12px 20px;
            margin: 5px 15px;
            border-radius: 10px;
            text-decoration: none;
            display: block;
            transition: all 0.3s;
        }
        .logout-btn:hover {
            background: #7f1d1d;
            color: #fca5a5;
        }
        .page-header {
            color: #ffffff;
            margin-bottom: 30px;
        }
        .page-header h2 {
            font-weight: 600;
        }
        .settings-card {
            background: #1e293b;
            border-radius: 15px;
            padding: 25px;
            border: 1px solid #334155;
            color: #e2e8f0;
            margin-bottom: 20px;
        }
        .settings-card h5 {
            color: #38bdf8;
            margin-bottom: 15px;
        }
        .settings-card label {
            color: #94a3b8;
            font-size: 14px;
            font-weight: 500;
        }
        .settings-card .form-control {
            background: #0f172a;
            border: 1px solid #334155;
            color: #ffffff;
            padding: 10px 15px;
            border-radius: 10px;
        }
        .settings-card .form-control:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 0 0.2rem rgba(56, 189, 248, 0.25);
        }
        .settings-card .form-control::placeholder {
            color: #64748b;
        }
        .settings-card .form-check-input {
            background: #0f172a;
            border: 1px solid #334155;
        }
        .settings-card .form-check-input:checked {
            background-color: #38bdf8;
            border-color: #38bdf8;
        }
        .settings-card .form-check-label {
            color: #94a3b8;
            font-size: 14px;
        }
        .btn-save {
            background: #38bdf8;
            color: #0f172a;
            font-weight: 600;
            padding: 10px 30px;
            border-radius: 10px;
            border: none;
        }
        .btn-save:hover {
            background: #7dd3fc;
        }
        .btn-test {
            background: transparent;
            color: #38bdf8;
            border: 1px solid #38bdf8;
            padding: 10px 30px;
            border-radius: 10px;
            font-weight: 600;
        }
        .btn-test:hover {
            background: #38bdf8;
            color: #0f172a;
        }
        .error-message {
            background: #7f1d1d;
            color: #fca5a5;
            padding: 10px 15px;
            border-radius: 10px;
            margin-bottom: 15px;
        }
        .success-message {
            background: #065f46;
            color: #6ee7b7;
            padding: 10px 15px;
            border-radius: 10px;
            margin-bottom: 15px;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        .status-connected {
            background: #065f46;
            color: #6ee7b7;
            border: 1px solid #6ee7b7;
        }
        .status-disconnected {
            background: #7f1d1d;
            color: #fca5a5;
            border: 1px solid #fca5a5;
        }
        .status-testing {
            background: #78350f;
            color: #fcd34d;
            border: 1px solid #fcd34d;
        }
        .small-text {
            color: #64748b;
            font-size: 12px;
            margin-top: 4px;
            display: block;
        }
        .row.g-0 {
            margin-right: 0;
            margin-left: 0;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row g-0">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar">
                <div class="brand">
                    <i class="fas fa-wifi" style="color: #38bdf8;"></i> Ultimate<span>Net</span>
                </div>
                <nav class="nav flex-column">
                    <a href="/ultimate_wifi/dashboard.php" class="nav-link">
                        <i class="fas fa-th-large"></i> Dashboard
                    </a>
                    <a href="/ultimate_wifi/modules/customers/index.php" class="nav-link">
                        <i class="fas fa-users"></i> Customers
                    </a>
                    <a href="/ultimate_wifi/modules/packages/index.php" class="nav-link">
                        <i class="fas fa-box"></i> Packages
                    </a>
                    <a href="/ultimate_wifi/modules/payments/index.php" class="nav-link">
                        <i class="fas fa-credit-card"></i> Payments
                    </a>
                    <a href="/ultimate_wifi/modules/vouchers/index.php" class="nav-link">
                        <i class="fas fa-ticket-alt"></i> Vouchers
                    </a>
                    <a href="/ultimate_wifi/modules/reports/index.php" class="nav-link">
                        <i class="fas fa-chart-bar"></i> Reports
                    </a>
                    <a href="index.php" class="nav-link active">
                        <i class="fas fa-cog"></i> Settings
                    </a>
                    <a href="/ultimate_wifi/auth/logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 main-content">
                <div class="page-header">
                    <h2><i class="fas fa-cog" style="color: #38bdf8;"></i> Settings</h2>
                    <p style="color: #94a3b8;">Configure your system settings</p>
                </div>

                <?php if ($error): ?>
                    <div class="error-message"><?php echo $error; ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="success-message"><?php echo $success; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <!-- MikroTik Configuration -->
                    <div class="settings-card">
                        <h5><i class="fas fa-server" style="color: #38bdf8;"></i> MikroTik Configuration</h5>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Router IP / Hostname <span style="color: #f87171;">*</span></label>
                                <input type="text" name="mikrotik_ip" class="form-control" 
                                       value="<?php echo htmlspecialchars($mikrotik_ip); ?>" 
                                       placeholder="e.g. 192.168.1.1 or xxxxx.sn.mynetname.net">
                                <span class="small-text">Public IP or DDNS hostname of the router</span>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>API Port <span style="color: #f87171;">*</span></label>
                                <input type="number" name="mikrotik_port" class="form-control" 
                                       value="<?php echo htmlspecialchars($mikrotik_port); ?>" 
                                       placeholder="8728">
                                <span class="small-text">Default: 8728 (SSL: 8729)</span>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Username <span style="color: #f87171;">*</span></label>
                                <input type="text" name="mikrotik_username" class="form-control" 
                                       value="<?php echo htmlspecialchars($mikrotik_username); ?>" 
                                       placeholder="e.g. admin">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Password <span style="color: #f87171;">*</span></label>
                                <input type="password" name="mikrotik_password" class="form-control" 
                                       value="<?php echo htmlspecialchars($mikrotik_password); ?>" 
                                       placeholder="Enter password">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="mikrotik_ssl" id="mikrotik_ssl" 
                                           <?php echo $mikrotik_ssl == '1' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="mikrotik_ssl">
                                        Enable SSL (Port 8729)
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Connection Status</label>
                                <br>
                                <span class="status-badge <?php 
                                    echo $mikrotik_status == 'connected' ? 'status-connected' : 
                                        ($mikrotik_status == 'testing' ? 'status-testing' : 'status-disconnected'); 
                                ?>">
                                    <?php if ($mikrotik_status == 'connected'): ?>
                                        <i class="fas fa-check-circle"></i> ✅ Connected
                                    <?php elseif ($mikrotik_status == 'testing'): ?>
                                        <i class="fas fa-spinner fa-spin"></i> Testing...
                                    <?php else: ?>
                                        <i class="fas fa-times-circle"></i> ❌ Disconnected
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn-save">
                                <i class="fas fa-save"></i> Save & Test Connection
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Company Details (Display Only) -->
                <div class="settings-card">
                    <h5><i class="fas fa-building" style="color: #38bdf8;"></i> Company Details</h5>
                    <div class="row">
                        <div class="col-md-4">
                            <p><strong>Name:</strong> Ultimate Networks Ltd</p>
                        </div>
                        <div class="col-md-4">
                            <p><strong>Phone:</strong> +254710369528</p>
                        </div>
                        <div class="col-md-4">
                            <p><strong>Email:</strong> nicholasodiwuor@gmail.com</p>
                        </div>
                    </div>
                </div>

                <!-- Other Configs (Display Only) -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="settings-card">
                            <h5><i class="fas fa-money-bill-wave" style="color: #38bdf8;"></i> M-Pesa</h5>
                            <p><strong>Mode:</strong> Simulation</p>
                            <p><strong>Paybill:</strong> Not configured</p>
                            <p class="text-secondary" style="font-size:13px;">Configure when going live</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="settings-card">
                            <h5><i class="fas fa-sms" style="color: #38bdf8;"></i> SMS</h5>
                            <p><strong>Mode:</strong> Simulation</p>
                            <p><strong>Gateway:</strong> Africa's Talking</p>
                            <p class="text-secondary" style="font-size:13px;">Configure when going live</p>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div style="text-align: center; color: #64748b; font-size: 13px; margin-top: 20px; padding: 15px; border-top: 1px solid #334155;">
                    &copy; <?php echo date('Y'); ?> Ultimate Networks Ltd | All Rights Reserved
                </div>
            </div>
        </div>
    </div>
</body>
</html>