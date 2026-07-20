<?php
require_once 'config/database.php';

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: auth/login.php');
    exit();
}

// Get stats
$total_customers = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$active_customers = $pdo->query("SELECT COUNT(*) FROM customers WHERE status = 'active'")->fetchColumn();
$total_payments = $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'completed'")->fetchColumn() ?: 0;
$expiring_soon = $pdo->query("SELECT COUNT(*) FROM customers WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)")->fetchColumn();

// Base URL for Railway
$base_url = 'https://ultimatewifi-production.up.railway.app';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Ultimate Networks Ltd</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #0f172a; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .sidebar { background: #1e293b; min-height: 100vh; padding: 20px 0; border-right: 1px solid #334155; }
        .sidebar .brand { color: #ffffff; font-size: 22px; font-weight: 700; padding: 0 20px 30px 20px; border-bottom: 1px solid #334155; }
        .sidebar .brand span { color: #38bdf8; }
        .sidebar .nav-link { color: #94a3b8; padding: 12px 20px; margin: 5px 15px; border-radius: 10px; text-decoration: none; display: block; transition: all 0.3s; }
        .sidebar .nav-link:hover { background: #0f172a; color: #ffffff; }
        .sidebar .nav-link.active { background: #0f172a; color: #38bdf8; }
        .sidebar .nav-link i { width: 25px; }
        .main-content { padding: 30px; }
        .logout-btn { color: #94a3b8; padding: 12px 20px; margin: 5px 15px; border-radius: 10px; text-decoration: none; display: block; transition: all 0.3s; }
        .logout-btn:hover { background: #7f1d1d; color: #fca5a5; }
        .stat-card { background: #1e293b; border-radius: 15px; padding: 25px; color: #ffffff; border: 1px solid #334155; }
        .stat-card .icon { font-size: 35px; color: #38bdf8; margin-bottom: 10px; }
        .stat-card .number { font-size: 28px; font-weight: 700; }
        .stat-card .label { color: #94a3b8; font-size: 14px; }
        .welcome-text { color: #ffffff; font-size: 24px; font-weight: 600; }
        .welcome-text small { color: #94a3b8; font-size: 16px; font-weight: 400; }
        .main-wrapper { display: flex; flex-direction: column; min-height: 100vh; }
        .content-wrapper { flex: 1; }
        .footer-wrapper { margin-top: auto; }
        .custom-footer {
            background: #1e293b;
            color: #94a3b8;
            padding: 15px 30px;
            border-top: 1px solid #334155;
            text-align: center;
            font-size: 14px;
            width: 100%;
            border-radius: 15px;
            margin-bottom: 10px;
        }
        .custom-footer strong { color: #38bdf8; }
        .custom-footer .footer-text { color: #64748b; }
    </style>
</head>
<body>
    <div class="main-wrapper">
        <div class="container-fluid">
            <div class="row g-0">
                <!-- SIDEBAR -->
                <div class="col-md-2 sidebar">
                    <div class="brand">
                        <i class="fas fa-wifi" style="color: #38bdf8;"></i> Ultimate<span>Net</span>
                    </div>
                    <nav class="nav flex-column">
                        <a href="<?php echo $base_url; ?>/dashboard.php" class="nav-link active">
                            <i class="fas fa-th-large"></i> Dashboard
                        </a>
                        <a href="<?php echo $base_url; ?>/modules/customers/index.php" class="nav-link">
                            <i class="fas fa-users"></i> Customers
                        </a>
                        <a href="<?php echo $base_url; ?>/modules/packages/index.php" class="nav-link">
                            <i class="fas fa-box"></i> Packages
                        </a>
                        <a href="<?php echo $base_url; ?>/modules/payments/index.php" class="nav-link">
                            <i class="fas fa-credit-card"></i> Payments
                        </a>
                        <a href="<?php echo $base_url; ?>/modules/vouchers/index.php" class="nav-link">
                            <i class="fas fa-ticket-alt"></i> Vouchers
                        </a>
                        <a href="<?php echo $base_url; ?>/modules/reports/index.php" class="nav-link">
                            <i class="fas fa-chart-bar"></i> Reports
                        </a>
                        <a href="<?php echo $base_url; ?>/modules/settings/index.php" class="nav-link">
                            <i class="fas fa-cog"></i> Settings
                        </a>
                        <a href="<?php echo $base_url; ?>/auth/logout.php" class="logout-btn">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </nav>
                </div>

                <!-- Main Content -->
                <div class="col-md-10 main-content content-wrapper">
                    <div class="welcome-text">
                        Good <?php echo date('H') < 12 ? 'Morning' : (date('H') < 17 ? 'Afternoon' : 'Evening'); ?>, Admin 👋
                        <small>Welcome to Ultimate Networks WiFi Billing System</small>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="icon"><i class="fas fa-users"></i></div>
                                <div class="number"><?php echo $total_customers; ?></div>
                                <div class="label">Total Customers</div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="icon"><i class="fas fa-user-check"></i></div>
                                <div class="number"><?php echo $active_customers; ?></div>
                                <div class="label">Active Users</div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
                                <div class="number">KES <?php echo number_format($total_payments, 2); ?></div>
                                <div class="label">Total Revenue</div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card">
                                <div class="icon"><i class="fas fa-clock"></i></div>
                                <div class="number"><?php echo $expiring_soon; ?></div>
                                <div class="label">Expiring Soon</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FOOTER -->
        <div class="footer-wrapper">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-2"></div>
                    <div class="col-md-10">
                        <div class="custom-footer">
                            <div class="row">
                                <div class="col-md-6 text-md-start text-center mb-2 mb-md-0">
                                    <strong>Ultimate Networks Ltd</strong> &copy; <?php echo date('Y'); ?> 
                                    <span class="footer-text">| All Rights Reserved</span>
                                </div>
                                <div class="col-md-6 text-md-end text-center">
                                    <span class="footer-text">Powered by</span> 
                                    <strong>UltimateNet</strong>
                                    <span class="footer-text" style="margin-left: 15px;">
                                        <i class="fas fa-wifi" style="color: #38bdf8;"></i>
                                        v1.0
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
