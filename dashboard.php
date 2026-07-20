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
        body { 
            background: #0f172a; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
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
        .sidebar .brand span { color: #38bdf8; }
        .sidebar .nav-link { 
            color: #94a3b8; 
            padding: 12px 20px; 
            margin: 5px 15px; 
            border-radius: 10px; 
            text-decoration: none; 
            display: block; 
            transition: all 0.3s; 
        }
        .sidebar .nav-link:hover { background: #0f172a; color: #ffffff; }
        .sidebar .nav-link.active { background: #0f172a; color: #38bdf8; }
        .sidebar .nav-link i { width: 25px; }
        .main-content { padding: 30px; }
        .logout-btn { 
            color: #94a3b8; 
            padding: 12px 20px; 
            margin: 5px 15px; 
            border-radius: 10px; 
            text-decoration: none; 
            display: block; 
            transition: all 0.3s; 
        }
        .logout-btn:hover { background: #7f1d1d; color: #fca5a5; }
        .stat-card { 
            background: #1e293b; 
            border-radius: 15px; 
            padding: 25px; 
            color: #ffffff; 
            border: 1px solid #334155; 
            transition: all 0.3s;
        }
        .stat-card:hover { border-color: #38bdf8; transform: translateY(-3px); }
        .stat-card .icon { font-size: 35px; color: #38bdf8; margin-bottom: 10px; }
        .stat-card .number { font-size: 28px; font-weight: 700; }
        .stat-card .label { color: #94a3b8; font-size: 14px; }
        .welcome-text { color: #ffffff; font-size: 24px; font-weight: 600; }
        .welcome-text small { color: #94a3b8; font-size: 16px; font-weight: 400; }

        /* Top Bar */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .clock {
            color: #94a3b8;
            font-size: 16px;
            background: #1e293b;
            padding: 8px 20px;
            border-radius: 10px;
            border: 1px solid #334155;
        }
        .clock i {
            color: #38bdf8;
            margin-right: 8px;
        }
        .clock .time {
            color: #ffffff;
            font-weight: 600;
        }
        .clock .date {
            color: #64748b;
            font-size: 13px;
            margin-left: 10px;
        }

        /* Footer Styles */
        .footer {
            background: #1e293b;
            color: #94a3b8;
            padding: 18px 0 12px 0;
            border-top: 1px solid #334155;
            margin-top: 30px;
            font-size: 14px;
        }
        .footer a {
            color: #38bdf8;
            text-decoration: none;
        }
        .footer a:hover {
            color: #7dd3fc;
            text-decoration: underline;
        }
        .footer .heart {
            color: #f87171;
        }
        .footer .footer-brand {
            font-size: 16px;
            font-weight: 700;
            color: #38bdf8;
        }
        .footer .footer-divider {
            color: #334155;
            margin: 0 10px;
        }
        .main-wrapper {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        .content-wrapper {
            flex: 1;
        }
        .row.g-0 {
            margin-right: 0;
            margin-left: 0;
        }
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
                        <a href="/ultimate_wifi/dashboard.php" class="nav-link active">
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
                        <a href="/ultimate_wifi/modules/settings/index.php" class="nav-link">
                            <i class="fas fa-cog"></i> Settings
                        </a>
                        <a href="/ultimate_wifi/auth/logout.php" class="logout-btn">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </nav>
                </div>

                <!-- Main Content -->
                <div class="col-md-10 main-content content-wrapper">
                    
                    <!-- TOP BAR WITH TIME -->
                    <div class="top-bar">
                        <div class="welcome-text" style="margin-bottom: 0;">
                            Good <?php echo date('H') < 12 ? 'Morning' : (date('H') < 17 ? 'Afternoon' : 'Evening'); ?>, Admin 👋
                            <small>Welcome to Ultimate Networks WiFi Billing System</small>
                        </div>
                        <div class="clock">
                            <i class="fas fa-clock"></i>
                            <span class="time" id="liveTime"><?php echo date('h:i:s A'); ?></span>
                            <span class="date"><?php echo date('d M Y'); ?></span>
                        </div>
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

        <!-- ============================================ -->
        <!-- FOOTER -->
        <!-- ============================================ -->
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-2">
                    <!-- Empty to match sidebar width -->
                </div>
                <div class="col-md-10">
                    <div class="footer">
                        <div class="text-center">
                            <div>
                                <i class="fas fa-wifi" style="color: #38bdf8;"></i>
                                <span class="footer-brand">Ultimate Networks Ltd</span>
                                <span style="color: #64748b;">&copy; <?php echo date('Y'); ?></span>
                                <span class="footer-divider">|</span>
                                <span style="color: #64748b;">All Rights Reserved</span>
                            </div>
                            <div style="margin-top: 6px; font-size: 13px; color: #64748b;">
                                <span>Developed by </span>
                                <a href="#" target="_blank"><strong>Henry Joshua</strong></a>
                                <span class="footer-divider">|</span>
                                <span>Powered by <strong style="color: #38bdf8;">UltimateNet</strong> v1.0</span>
                            </div>
                            <div style="margin-top: 8px; font-size: 13px; border-top: 1px dashed #334155; padding-top: 8px;">
                                <span style="color: #64748b;">
                                    <i class="fas fa-crown" style="color:#fcd34d;"></i>
                                    CEO: <strong style="color: #38bdf8;">Nicholas Odiwuor</strong>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Live Clock
        function updateClock() {
            var now = new Date();
            var hours = String(now.getHours()).padStart(2, '0');
            var minutes = String(now.getMinutes()).padStart(2, '0');
            var seconds = String(now.getSeconds()).padStart(2, '0');
            var ampm = now.getHours() >= 12 ? 'PM' : 'AM';
            var hour12 = now.getHours() % 12 || 12;
            var timeString = String(hour12).padStart(2, '0') + ':' + minutes + ':' + seconds + ' ' + ampm;
            document.getElementById('liveTime').textContent = timeString;
        }
        updateClock();
        setInterval(updateClock, 1000);
    </script>
</body>
</html>