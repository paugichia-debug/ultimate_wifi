<?php
require_once '../../config/database.php';

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../../auth/login.php');
    exit();
}

// Get all packages
$packages = $pdo->query("SELECT * FROM packages ORDER BY price ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Packages - Ultimate Networks Ltd</title>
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
        .table-container {
            background: #1e293b;
            border-radius: 15px;
            padding: 20px;
            border: 1px solid #334155;
        }
        .table-container table {
            color: #e2e8f0;
        }
        .table-container th {
            color: #94a3b8;
            font-weight: 600;
            border-bottom: 1px solid #334155;
        }
        .table-container td {
            border-bottom: 1px solid #1e293b;
            vertical-align: middle;
        }

        /* ===== BLUE THEME BADGES ===== */
        .badge-active {
            background: #1e293b;
            color: #38bdf8;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 12px;
            border: 1px solid #38bdf8;
        }
        .badge-inactive {
            background: #1e293b;
            color: #64748b;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 12px;
            border: 1px solid #64748b;
        }
        .badge-seasonal {
            background: #1e293b;
            color: #38bdf8;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 12px;
            border: 1px solid #38bdf8;
        }
        .badge-scheduled {
            background: #1e293b;
            color: #38bdf8;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 12px;
            border: 1px solid #38bdf8;
        }

        /* ===== BLUE THEME BUTTONS ===== */
        .btn-add {
            background: #38bdf8;
            color: #0f172a;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 10px;
            border: none;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-add:hover {
            background: #7dd3fc;
            color: #0f172a;
        }

        .btn-edit {
            background: transparent;
            color: #38bdf8;
            border: 1px solid #38bdf8;
            padding: 5px 14px;
            border-radius: 8px;
            font-size: 13px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-edit:hover {
            background: #38bdf8;
            color: #0f172a;
        }

        .btn-delete {
            background: transparent;
            color: #f87171;
            border: 1px solid #f87171;
            padding: 5px 14px;
            border-radius: 8px;
            font-size: 13px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-delete:hover {
            background: #f87171;
            color: #0f172a;
        }

        .seasonal-tag {
            font-size: 10px;
            background: #1e293b;
            color: #38bdf8;
            padding: 2px 10px;
            border-radius: 10px;
            margin-left: 5px;
            border: 1px solid #38bdf8;
        }

        .devices-unlimited {
            color: #38bdf8;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #94a3b8;
        }
        .empty-state i {
            font-size: 60px;
            color: #334155;
            margin-bottom: 20px;
        }
        .empty-state h4 {
            color: #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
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
                    <a href="index.php" class="nav-link active">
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
            <div class="col-md-10 main-content">
                <div class="page-header d-flex justify-content-between align-items-center">
                    <div>
                        <h2><i class="fas fa-box" style="color: #38bdf8;"></i> Packages</h2>
                        <p style="color: #94a3b8; margin: 0;">Manage your internet packages</p>
                    </div>
                    <a href="add.php" class="btn-add">
                        <i class="fas fa-plus"></i> Add New Package
                    </a>
                </div>

                <!-- Packages Table -->
                <div class="table-container">
                    <?php if (count($packages) > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Package Name</th>
                                    <th>Speed</th>
                                    <th>Price (KES)</th>
                                    <th>Devices</th>
                                    <th>Duration</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $count = 1; ?>
                                <?php foreach ($packages as $pkg): ?>
                                <tr>
                                    <td><?php echo $count++; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($pkg['name']); ?></strong>
                                        <?php if ($pkg['is_seasonal'] == 1): ?>
                                            <span class="seasonal-tag">Seasonal</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($pkg['speed']); ?></td>
                                    <td><strong>KES <?php echo number_format($pkg['price'], 2); ?></strong></td>
                                    <td>
                                        <?php if ($pkg['max_devices'] == 0): ?>
                                            <span class="devices-unlimited">♾️ Unlimited</span>
                                        <?php else: ?>
                                            <?php echo $pkg['max_devices']; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $pkg['duration_days']; ?> days</td>
                                    <td>
                                        <?php if ($pkg['status'] == 'active' && $pkg['is_seasonal'] == 0): ?>
                                            <span class="badge-active">● Active</span>
                                        <?php elseif ($pkg['is_seasonal'] == 1 && $pkg['status'] == 'active'): ?>
                                            <span class="badge-seasonal">● Seasonal</span>
                                        <?php elseif ($pkg['is_seasonal'] == 1): ?>
                                            <span class="badge-scheduled">● Scheduled</span>
                                        <?php else: ?>
                                            <span class="badge-inactive">● Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="edit.php?id=<?php echo $pkg['id']; ?>" class="btn-edit">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="delete.php?id=<?php echo $pkg['id']; ?>" class="btn-delete" onclick="return confirm('Delete this package?')">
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
                        <i class="fas fa-box"></i>
                        <h4>No Packages Yet</h4>
                        <p>Create your first internet package.</p>
                        <a href="add.php" class="btn-add" style="display: inline-block; margin-top: 15px;">
                            <i class="fas fa-plus"></i> Add First Package
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>