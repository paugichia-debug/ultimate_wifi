<?php
require_once '../../config/database.php';
require_once '../../config/config.php';

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../../auth/login.php');
    exit();
}

// Get all payments with customer details
$stmt = $pdo->query("
    SELECT p.*, c.full_name, c.phone, c.customer_id, c.customer_type, pkg.name as package_name
    FROM payments p
    LEFT JOIN customers c ON p.customer_id = c.id
    LEFT JOIN packages pkg ON p.package_id = pkg.id
    ORDER BY p.payment_date DESC
");
$payments = $stmt->fetchAll();

// Get total revenue
$total_revenue = $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'completed'")->fetchColumn() ?: 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - Ultimate Networks Ltd</title>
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
        .page-header { color: #ffffff; margin-bottom: 30px; }
        .page-header h2 { font-weight: 600; }
        .table-container { background: #1e293b; border-radius: 15px; padding: 20px; border: 1px solid #334155; }
        .table-container table { color: #e2e8f0; }
        .table-container th { color: #94a3b8; font-weight: 600; border-bottom: 1px solid #334155; }
        .table-container td { border-bottom: 1px solid #1e293b; vertical-align: middle; }
        .btn-add { background: #38bdf8; color: #0f172a; font-weight: 600; padding: 10px 20px; border-radius: 10px; border: none; text-decoration: none; display: inline-block; }
        .btn-add:hover { background: #7dd3fc; color: #0f172a; }
        .badge-completed { background: #065f46; color: #6ee7b7; padding: 5px 12px; border-radius: 20px; font-size: 12px; }
        .badge-pending { background: #78350f; color: #fcd34d; padding: 5px 12px; border-radius: 20px; font-size: 12px; }
        .badge-failed { background: #7f1d1d; color: #fca5a5; padding: 5px 12px; border-radius: 20px; font-size: 12px; }
        .badge-hotspot { background: #065f46; color: #6ee7b7; padding: 3px 10px; border-radius: 12px; font-size: 11px; }
        .badge-pppoe { background: #78350f; color: #fcd34d; padding: 3px 10px; border-radius: 12px; font-size: 11px; }
        .stat-card { background: #1e293b; border-radius: 15px; padding: 20px; color: #ffffff; border: 1px solid #334155; }
        .stat-card .number { font-size: 28px; font-weight: 700; color: #38bdf8; }
        .stat-card .label { color: #94a3b8; font-size: 14px; }
        .empty-state { text-align: center; padding: 60px 20px; color: #94a3b8; }
        .empty-state i { font-size: 60px; color: #334155; margin-bottom: 20px; }
        .empty-state h4 { color: #e2e8f0; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row g-0">
            <!-- SIDEBAR -->
            <div class="col-md-2 sidebar">
                <div class="brand">
                    <i class="fas fa-wifi" style="color: #38bdf8;"></i> Ultimate<span>Net</span>
                </div>
                <nav class="nav flex-column">
                    <a href="<?php echo BASE_URL; ?>/dashboard.php" class="nav-link">
                        <i class="fas fa-th-large"></i> Dashboard
                    </a>
                    <a href="<?php echo BASE_URL; ?>/modules/customers/index.php" class="nav-link">
                        <i class="fas fa-users"></i> Customers
                    </a>
                    <a href="<?php echo BASE_URL; ?>/modules/packages/index.php" class="nav-link">
                        <i class="fas fa-box"></i> Packages
                    </a>
                    <a href="<?php echo BASE_URL; ?>/modules/payments/index.php" class="nav-link active">
                        <i class="fas fa-credit-card"></i> Payments
                    </a>
                    <a href="<?php echo BASE_URL; ?>/modules/vouchers/index.php" class="nav-link">
                        <i class="fas fa-ticket-alt"></i> Vouchers
                    </a>
                    <a href="<?php echo BASE_URL; ?>/modules/reports/index.php" class="nav-link">
                        <i class="fas fa-chart-bar"></i> Reports
                    </a>
                    <a href="<?php echo BASE_URL; ?>/modules/settings/index.php" class="nav-link">
                        <i class="fas fa-cog"></i> Settings
                    </a>
                    <a href="<?php echo BASE_URL; ?>/auth/logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 main-content">
                <div class="page-header d-flex justify-content-between align-items-center">
                    <div>
                        <h2><i class="fas fa-credit-card" style="color: #38bdf8;"></i> Payments</h2>
                        <p style="color: #94a3b8; margin: 0;">View all payment transactions</p>
                    </div>
                    <a href="<?php echo BASE_URL; ?>/modules/payments/record.php" class="btn-add">
                        <i class="fas fa-plus"></i> Record Payment
                    </a>
                </div>

                <!-- Stats -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="number">KES <?php echo number_format($total_revenue, 2); ?></div>
                            <div class="label">Total Revenue</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="number"><?php echo count($payments); ?></div>
                            <div class="label">Total Payments</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="number"><?php echo date('d M Y'); ?></div>
                            <div class="label">Today's Date</div>
                        </div>
                    </div>
                </div>

                <!-- Payments Table -->
                <div class="table-container">
                    <?php if (count($payments) > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Customer</th>
                                    <th>Phone</th>
                                    <th>Type</th>
                                    <th>Package</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Receipt</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $count = 1; ?>
                                <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td><?php echo $count++; ?></td>
                                    <td><strong><?php echo htmlspecialchars($payment['full_name'] ?? 'Unknown'); ?></strong></td>
                                    <td><?php echo htmlspecialchars($payment['phone'] ?? ''); ?></td>
                                    <td>
                                        <?php if ($payment['customer_type'] == 'hotspot'): ?>
                                            <span class="badge-hotspot">Hotspot</span>
                                        <?php elseif ($payment['customer_type'] == 'pppoe'): ?>
                                            <span class="badge-pppoe">PPPoE</span>
                                        <?php else: ?>
                                            <span style="color:#64748b;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $payment['package_name'] ?? 'N/A'; ?></td>
                                    <td><strong>KES <?php echo number_format($payment['amount'], 2); ?></strong></td>
                                    <td><?php echo ucfirst($payment['payment_method']); ?></td>
                                    <td><?php echo $payment['mpesa_receipt'] ?? '-'; ?></td>
                                    <td>
                                        <?php if ($payment['status'] == 'completed'): ?>
                                            <span class="badge-completed">Completed</span>
                                        <?php elseif ($payment['status'] == 'pending'): ?>
                                            <span class="badge-pending">Pending</span>
                                        <?php else: ?>
                                            <span class="badge-failed">Failed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d M Y H:i', strtotime($payment['payment_date'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-credit-card"></i>
                        <h4>No Payments Yet</h4>
                        <p>Record your first payment transaction.</p>
                        <a href="<?php echo BASE_URL; ?>/modules/payments/record.php" class="btn-add" style="display: inline-block; margin-top: 15px;">
                            <i class="fas fa-plus"></i> Record First Payment
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
