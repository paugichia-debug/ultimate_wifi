<?php
require_once '../../config/database.php';

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../../auth/login.php');
    exit();
}

// Get date filters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Get summary stats
$total_customers = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$active_customers = $pdo->query("SELECT COUNT(*) FROM customers WHERE status = 'active'")->fetchColumn();
$expired_customers = $pdo->query("SELECT COUNT(*) FROM customers WHERE status = 'expired'")->fetchColumn();
$hotspot_customers = $pdo->query("SELECT COUNT(*) FROM customers WHERE customer_type = 'hotspot'")->fetchColumn();
$pppoe_customers = $pdo->query("SELECT COUNT(*) FROM customers WHERE customer_type = 'pppoe'")->fetchColumn();

// Get revenue stats
$stmt = $pdo->prepare("
    SELECT 
        SUM(amount) as total_revenue,
        COUNT(*) as total_payments,
        COUNT(CASE WHEN payment_method = 'mpesa' THEN 1 END) as mpesa_count,
        COUNT(CASE WHEN payment_method = 'cash' THEN 1 END) as cash_count
    FROM payments 
    WHERE status = 'completed' 
    AND DATE(payment_date) BETWEEN ? AND ?
");
$stmt->execute([$start_date, $end_date]);
$revenue_stats = $stmt->fetch();

// Get top packages
$top_packages = $pdo->query("
    SELECT p.name, COUNT(c.id) as customer_count 
    FROM customers c 
    JOIN packages p ON c.package_id = p.id 
    WHERE c.status = 'active' 
    GROUP BY c.package_id 
    ORDER BY customer_count DESC 
    LIMIT 5
")->fetchAll();

// Get recent payments
$recent_payments = $pdo->query("
    SELECT p.*, c.full_name, c.customer_id, c.customer_type
    FROM payments p 
    JOIN customers c ON p.customer_id = c.id 
    WHERE p.status = 'completed' 
    ORDER BY p.payment_date DESC 
    LIMIT 10
")->fetchAll();

// Get daily revenue for chart
$daily_revenue = $pdo->prepare("
    SELECT DATE(payment_date) as date, SUM(amount) as total 
    FROM payments 
    WHERE status = 'completed' 
    AND DATE(payment_date) BETWEEN ? AND ? 
    GROUP BY DATE(payment_date) 
    ORDER BY date ASC
");
$daily_revenue->execute([$start_date, $end_date]);
$daily_data = $daily_revenue->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Ultimate Networks Ltd</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .page-header { color: #ffffff; margin-bottom: 30px; }
        .page-header h2 { font-weight: 600; }
        .stat-card { background: #1e293b; border-radius: 15px; padding: 20px; color: #ffffff; border: 1px solid #334155; height: 100%; }
        .stat-card .number { font-size: 28px; font-weight: 700; }
        .stat-card .label { color: #94a3b8; font-size: 14px; }
        .stat-card.blue .number { color: #38bdf8; }
        .stat-card.green .number { color: #6ee7b7; }
        .stat-card.red .number { color: #f87171; }
        .stat-card.orange .number { color: #fcd34d; }
        .stat-card.purple .number { color: #a78bfa; }
        .table-container { background: #1e293b; border-radius: 15px; padding: 20px; border: 1px solid #334155; }
        .table-container table { color: #e2e8f0; }
        .table-container th { color: #94a3b8; font-weight: 600; border-bottom: 1px solid #334155; }
        .table-container td { border-bottom: 1px solid #1e293b; }
        .chart-container { background: #1e293b; border-radius: 15px; padding: 20px; border: 1px solid #334155; }
        .filter-form { background: #1e293b; border-radius: 15px; padding: 15px 20px; border: 1px solid #334155; margin-bottom: 20px; }
        .filter-form label { color: #e2e8f0; }
        .filter-form .form-control { background: #0f172a; border: 1px solid #334155; color: #ffffff; border-radius: 8px; }
        .btn-filter { background: #38bdf8; color: #0f172a; font-weight: 600; padding: 8px 25px; border-radius: 8px; border: none; }
        .btn-filter:hover { background: #7dd3fc; }
        .badge-mpesa { background: #065f46; color: #6ee7b7; padding: 3px 10px; border-radius: 12px; font-size: 11px; }
        .badge-cash { background: #78350f; color: #fcd34d; padding: 3px 10px; border-radius: 12px; font-size: 11px; }
        .badge-hotspot { background: #065f46; color: #6ee7b7; padding: 3px 10px; border-radius: 12px; font-size: 11px; }
        .badge-pppoe { background: #78350f; color: #fcd34d; padding: 3px 10px; border-radius: 12px; font-size: 11px; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- SIDEBAR -->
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
                    <a href="index.php" class="nav-link active">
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
            <div class="col-md-10 main-content">
                <div class="page-header">
                    <h2><i class="fas fa-chart-bar" style="color: #38bdf8;"></i> Reports</h2>
                    <p style="color: #94a3b8; margin: 0;">View your business performance and analytics</p>
                </div>

                <!-- Filter -->
                <div class="filter-form">
                    <form method="GET" class="row align-items-end">
                        <div class="col-md-4">
                            <label>Start Date</label>
                            <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                        </div>
                        <div class="col-md-4">
                            <label>End Date</label>
                            <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn-filter">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                            <a href="index.php" class="btn-filter" style="background: #334155; margin-left: 10px; text-decoration: none;">
                                <i class="fas fa-undo"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Stats -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="stat-card blue">
                            <div class="number"><?php echo $total_customers; ?></div>
                            <div class="label">Total Customers</div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card green">
                            <div class="number"><?php echo $active_customers; ?></div>
                            <div class="label">Active Customers</div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card purple">
                            <div class="number"><?php echo $hotspot_customers; ?> / <?php echo $pppoe_customers; ?></div>
                            <div class="label">Hotspot / PPPoE</div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="stat-card orange">
                            <div class="number">KES <?php echo number_format($revenue_stats['total_revenue'] ?? 0, 2); ?></div>
                            <div class="label">Revenue (<?php echo date('d M Y', strtotime($start_date)); ?> - <?php echo date('d M Y', strtotime($end_date)); ?>)</div>
                        </div>
                    </div>
                </div>

                <!-- Chart -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="chart-container">
                            <h5 style="color: #e2e8f0; margin-bottom: 15px;">Daily Revenue</h5>
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="chart-container">
                            <h5 style="color: #e2e8f0; margin-bottom: 15px;">Payment Methods</h5>
                            <canvas id="paymentChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Top Packages & Recent Payments -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="table-container">
                            <h5 style="color: #e2e8f0; margin-bottom: 15px;">Top Packages</h5>
                            <?php if (count($top_packages) > 0): ?>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Package</th>
                                        <th>Active Users</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($top_packages as $pkg): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($pkg['name']); ?></td>
                                        <td><strong><?php echo $pkg['customer_count']; ?></strong></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php else: ?>
                            <p style="color: #94a3b8; text-align: center; padding: 20px;">No data available</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="table-container">
                            <h5 style="color: #e2e8f0; margin-bottom: 15px;">Recent Payments</h5>
                            <?php if (count($recent_payments) > 0): ?>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Customer</th>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_payments as $payment): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($payment['full_name']); ?></td>
                                        <td>
                                            <?php if ($payment['customer_type'] == 'hotspot'): ?>
                                                <span class="badge-hotspot">Hotspot</span>
                                            <?php elseif ($payment['customer_type'] == 'pppoe'): ?>
                                                <span class="badge-pppoe">PPPoE</span>
                                            <?php else: ?>
                                                <span style="color:#64748b;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong>KES <?php echo number_format($payment['amount'], 2); ?></strong></td>
                                        <td>
                                            <span class="badge-<?php echo $payment['payment_method']; ?>">
                                                <?php echo ucfirst($payment['payment_method']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d M', strtotime($payment['payment_date'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php else: ?>
                            <p style="color: #94a3b8; text-align: center; padding: 20px;">No payments recorded</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Revenue Chart
        const ctx1 = document.getElementById('revenueChart').getContext('2d');
        const dailyData = <?php echo json_encode($daily_data); ?>;
        
        new Chart(ctx1, {
            type: 'bar',
            data: {
                labels: dailyData.map(d => d.date),
                datasets: [{
                    label: 'Revenue (KES)',
                    data: dailyData.map(d => d.total),
                    backgroundColor: 'rgba(56, 189, 248, 0.7)',
                    borderColor: 'rgba(56, 189, 248, 1)',
                    borderWidth: 2,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        labels: { color: '#94a3b8' }
                    }
                },
                scales: {
                    y: {
                        ticks: { color: '#94a3b8' }
                    },
                    x: {
                        ticks: { color: '#94a3b8' }
                    }
                }
            }
        });

        // Payment Methods Chart
        const ctx2 = document.getElementById('paymentChart').getContext('2d');
        const mpesaCount = <?php echo $revenue_stats['mpesa_count'] ?? 0; ?>;
        const cashCount = <?php echo $revenue_stats['cash_count'] ?? 0; ?>;
        
        new Chart(ctx2, {
            type: 'doughnut',
            data: {
                labels: ['M-Pesa', 'Cash'],
                datasets: [{
                    data: [mpesaCount, cashCount],
                    backgroundColor: ['#6ee7b7', '#fcd34d'],
                    borderColor: ['#065f46', '#78350f'],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        labels: { color: '#94a3b8' }
                    }
                }
            }
        });
    </script>
</body>
</html>