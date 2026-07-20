<?php
require_once '../../config/database.php';
require_once '../../config/config.php';

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../../auth/login.php');
    exit();
}

// Get all customers with package details
$stmt = $pdo->query("
    SELECT c.*, p.name as package_name, p.speed 
    FROM customers c 
    LEFT JOIN packages p ON c.package_id = p.id 
    ORDER BY c.created_at DESC
");
$customers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - Ultimate Networks Ltd</title>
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
        .badge-active {
            background: #065f46;
            color: #6ee7b7;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
        }
        .badge-expired {
            background: #7f1d1d;
            color: #fca5a5;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
        }
        .badge-suspended {
            background: #78350f;
            color: #fcd34d;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
        }
        .badge-hotspot {
            background: #065f46;
            color: #6ee7b7;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
        }
        .badge-pppoe {
            background: #78350f;
            color: #fcd34d;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
        }
        .btn-add {
            background: #38bdf8;
            color: #0f172a;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 10px;
            border: none;
            text-decoration: none;
            display: inline-block;
        }
        .btn-add:hover {
            background: #7dd3fc;
            color: #0f172a;
        }
        .btn-edit {
            background: #1e293b;
            color: #38bdf8;
            border: 1px solid #38bdf8;
            padding: 5px 12px;
            border-radius: 8px;
            font-size: 13px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-edit:hover {
            background: #38bdf8;
            color: #0f172a;
        }
        .btn-delete {
            background: #1e293b;
            color: #f87171;
            border: 1px solid #f87171;
            padding: 5px 12px;
            border-radius: 8px;
            font-size: 13px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-delete:hover {
            background: #f87171;
            color: #0f172a;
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
                    <a href="<?php echo BASE_URL; ?>/modules/customers/index.php" class="nav-link active">
                        <i class="fas fa-users"></i> Customers
                    </a>
                    <a href="<?php echo BASE_URL; ?>/modules/packages/index.php" class="nav-link">
                        <i class="fas fa-box"></i> Packages
                    </a>
                    <a href="<?php echo BASE_URL; ?>/modules/payments/index.php" class="nav-link">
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
                        <h2><i class="fas fa-users" style="color: #38bdf8;"></i> Customers</h2>
                        <p style="color: #94a3b8; margin: 0;">Manage all your WiFi customers</p>
                    </div>
                    <a href="<?php echo BASE_URL; ?>/modules/customers/add.php" class="btn-add">
                        <i class="fas fa-plus"></i> Add New Customer
                    </a>
                </div>

                <!-- Customer Table -->
                <div class="table-container">
                    <?php if (count($customers) > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Customer ID</th>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Type</th>
                                    <th>Package</th>
                                    <th>Speed</th>
                                    <th>Expiry Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $count = 1; ?>
                                <?php foreach ($customers as $customer): ?>
                                <tr>
                                    <td><?php echo $count++; ?></td>
                                    <td><strong><?php echo $customer['customer_id']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($customer['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($customer['phone']); ?></td>
                                    <td>
                                        <?php if ($customer['customer_type'] == 'hotspot'): ?>
                                            <span class="badge-hotspot">Hotspot</span>
                                        <?php else: ?>
                                            <span class="badge-pppoe">PPPoE</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $customer['package_name'] ?? 'No Package'; ?></td>
                                    <td><?php echo $customer['speed'] ?? '-'; ?></td>
                                    <td><?php echo $customer['expiry_date'] ? date('d M Y', strtotime($customer['expiry_date'])) : 'N/A'; ?></td>
                                    <td>
                                        <?php if ($customer['status'] == 'active'): ?>
                                            <span class="badge-active">Active</span>
                                        <?php elseif ($customer['status'] == 'expired'): ?>
                                            <span class="badge-expired">Expired</span>
                                        <?php else: ?>
                                            <span class="badge-suspended">Suspended</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo BASE_URL; ?>/modules/customers/edit.php?id=<?php echo $customer['id']; ?>" class="btn-edit">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>/modules/customers/delete.php?id=<?php echo $customer['id']; ?>" class="btn-delete" onclick="return confirm('Delete this customer?')">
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
                        <i class="fas fa-users"></i>
                        <h4>No Customers Yet</h4>
                        <p>Start by adding your first customer.</p>
                        <a href="<?php echo BASE_URL; ?>/modules/customers/add.php" class="btn-add" style="display: inline-block; margin-top: 15px;">
                            <i class="fas fa-plus"></i> Add First Customer
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
