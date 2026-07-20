<?php
require_once '../../config/database.php';

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../../auth/login.php');
    exit();
}

// Get all vouchers
$stmt = $pdo->query("
    SELECT v.*, p.name as package_name, c.full_name as used_by_name
    FROM vouchers v
    LEFT JOIN packages p ON v.package_id = p.id
    LEFT JOIN customers c ON v.used_by = c.id
    ORDER BY v.created_at DESC
");
$vouchers = $stmt->fetchAll();

// Get stats
$total_vouchers = $pdo->query("SELECT COUNT(*) FROM vouchers")->fetchColumn();
$used_vouchers = $pdo->query("SELECT COUNT(*) FROM vouchers WHERE status = 'used'")->fetchColumn();
$unused_vouchers = $pdo->query("SELECT COUNT(*) FROM vouchers WHERE status = 'unused'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vouchers - Ultimate Networks Ltd</title>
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
        .badge-unused { background: #065f46; color: #6ee7b7; padding: 5px 12px; border-radius: 20px; font-size: 12px; }
        .badge-used { background: #7f1d1d; color: #fca5a5; padding: 5px 12px; border-radius: 20px; font-size: 12px; }
        .badge-expired { background: #78350f; color: #fcd34d; padding: 5px 12px; border-radius: 20px; font-size: 12px; }
        .stat-card { background: #1e293b; border-radius: 15px; padding: 20px; color: #ffffff; border: 1px solid #334155; }
        .stat-card .number { font-size: 28px; font-weight: 700; color: #38bdf8; }
        .stat-card .label { color: #94a3b8; font-size: 14px; }
        .empty-state { text-align: center; padding: 60px 20px; color: #94a3b8; }
        .empty-state i { font-size: 60px; color: #334155; margin-bottom: 20px; }
        .empty-state h4 { color: #e2e8f0; }
        .pin-code { font-family: monospace; font-weight: 700; color: #38bdf8; font-size: 16px; letter-spacing: 1px; }
        .btn-delete { background: #1e293b; color: #f87171; border: 1px solid #f87171; padding: 5px 12px; border-radius: 8px; font-size: 13px; text-decoration: none; display: inline-block; }
        .btn-delete:hover { background: #f87171; color: #0f172a; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- SIDEBAR - CORRECT PATHS -->
            <div class="col-md-2 sidebar">
                <div class="brand">
                    <i class="fas fa-wifi" style="color: #38bdf8;"></i> Ultimate<span>Net</span>
                </div>
                <nav class="nav flex-column">
                    <a href="../../dashboard.php" class="nav-link">
                        <i class="fas fa-th-large"></i> Dashboard
                    </a>
                    <a href="../customers/index.php" class="nav-link">
                        <i class="fas fa-users"></i> Customers
                    </a>
                    <a href="../packages/index.php" class="nav-link">
                        <i class="fas fa-box"></i> Packages
                    </a>
                    <a href="../payments/index.php" class="nav-link">
                        <i class="fas fa-credit-card"></i> Payments
                    </a>
                    <a href="index.php" class="nav-link active">
                        <i class="fas fa-ticket-alt"></i> Vouchers
                    </a>
                    <a href="../reports/index.php" class="nav-link">
                        <i class="fas fa-chart-bar"></i> Reports
                    </a>
                    <a href="../settings/index.php" class="nav-link">
                        <i class="fas fa-cog"></i> Settings
                    </a>
                    <a href="../../auth/logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 main-content">
                <div class="page-header d-flex justify-content-between align-items-center">
                    <div>
                        <h2><i class="fas fa-ticket-alt" style="color: #38bdf8;"></i> Vouchers</h2>
                        <p style="color: #94a3b8; margin: 0;">Generate and manage voucher PIN codes</p>
                    </div>
                    <a href="generate.php" class="btn-add">
                        <i class="fas fa-plus"></i> Generate Vouchers
                    </a>
                </div>

                <!-- Stats -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="number"><?php echo $total_vouchers; ?></div>
                            <div class="label">Total Vouchers</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="number"><?php echo $unused_vouchers; ?></div>
                            <div class="label">Unused</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="number"><?php echo $used_vouchers; ?></div>
                            <div class="label">Used</div>
                        </div>
                    </div>
                </div>

                <!-- Vouchers Table -->
                <div class="table-container">
                    <?php if (count($vouchers) > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>PIN Code</th>
                                    <th>Package</th>
                                    <th>Price</th>
                                    <th>Duration</th>
                                    <th>Status</th>
                                    <th>Used By</th>
                                    <th>Created</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $count = 1; ?>
                                <?php foreach ($vouchers as $voucher): ?>
                                <tr>
                                    <td><?php echo $count++; ?></td>
                                    <td><span class="pin-code"><?php echo htmlspecialchars($voucher['pin']); ?></span></td>
                                    <td><?php echo $voucher['package_name'] ?? 'N/A'; ?></td>
                                    <td>KES <?php echo number_format($voucher['price'], 2); ?></td>
                                    <td><?php echo $voucher['duration_days']; ?> days</td>
                                    <td>
                                        <?php if ($voucher['status'] == 'unused'): ?>
                                            <span class="badge-unused">Unused</span>
                                        <?php elseif ($voucher['status'] == 'used'): ?>
                                            <span class="badge-used">Used</span>
                                        <?php else: ?>
                                            <span class="badge-expired">Expired</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $voucher['used_by_name'] ?? '-'; ?></td>
                                    <td><?php echo date('d M Y', strtotime($voucher['created_at'])); ?></td>
                                    <td>
                                        <a href="delete.php?id=<?php echo $voucher['id']; ?>" class="btn-delete" onclick="return confirm('Delete this voucher?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-ticket-alt"></i>
                        <h4>No Vouchers Yet</h4>
                        <p>Generate voucher PIN codes for your customers.</p>
                        <a href="generate.php" class="btn-add" style="display: inline-block; margin-top: 15px;">
                            <i class="fas fa-plus"></i> Generate First Voucher
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>