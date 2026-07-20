<?php
require_once '../../config/database.php';

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../../auth/login.php');
    exit();
}

// Get package ID
$id = $_GET['id'] ?? 0;

// Get package details
$stmt = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
$stmt->execute([$id]);
$package = $stmt->fetch();

if (!$package) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $speed = trim($_POST['speed'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $duration_days = trim($_POST['duration_days'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $max_devices = $_POST['max_devices'] ?? 1;

    if (empty($name) || empty($speed) || empty($price) || empty($duration_days)) {
        $error = 'Please fill in all required fields';
    } else {
        $stmt = $pdo->prepare("
            UPDATE packages 
            SET name = ?, speed = ?, price = ?, duration_days = ?, description = ?, status = ?, max_devices = ?
            WHERE id = ?
        ");
        $stmt->execute([$name, $speed, $price, $duration_days, $description, $status, $max_devices, $id]);
        $success = "Package updated successfully!";
        
        // Refresh package data
        $stmt = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
        $stmt->execute([$id]);
        $package = $stmt->fetch();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Package - Ultimate Networks Ltd</title>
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
        .form-container {
            background: #1e293b;
            border-radius: 15px;
            padding: 30px;
            border: 1px solid #334155;
            max-width: 700px;
        }
        .form-container label {
            color: #e2e8f0;
            font-weight: 500;
        }
        .form-container .form-control, .form-container select {
            background: #0f172a;
            border: 1px solid #334155;
            color: #ffffff;
            padding: 10px 15px;
            border-radius: 10px;
            width: 100%;
        }
        .form-container .form-control:focus, .form-container select:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 0 0.2rem rgba(56, 189, 248, 0.25);
        }
        .form-container select option {
            background: #1e293b;
        }
        .btn-save {
            background: #38bdf8;
            color: #0f172a;
            font-weight: 600;
            padding: 12px 30px;
            border-radius: 10px;
            border: none;
        }
        .btn-save:hover {
            background: #7dd3fc;
        }
        .btn-cancel {
            background: transparent;
            color: #94a3b8;
            padding: 12px 30px;
            border-radius: 10px;
            border: 1px solid #334155;
            text-decoration: none;
        }
        .btn-cancel:hover {
            background: #334155;
            color: #ffffff;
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
        .required {
            color: #f87171;
        }
        .small-text {
            color: #64748b;
            font-size: 12px;
            margin-top: 4px;
            display: block;
        }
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
                    <a href="/ultimate_wifi/modules/packages/index.php" class="nav-link active">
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
                <div class="page-header">
                    <h2><i class="fas fa-edit" style="color: #38bdf8;"></i> Edit Package</h2>
                    <p style="color: #94a3b8;">Update package details</p>
                </div>

                <div class="form-container">
                    <?php if ($error): ?>
                        <div class="error-message"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="success-message"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Package Name <span class="required">*</span></label>
                                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($package['name']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Speed <span class="required">*</span></label>
                                <input type="text" name="speed" class="form-control" value="<?php echo htmlspecialchars($package['speed']); ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Price (KES) <span class="required">*</span></label>
                                <input type="number" name="price" class="form-control" value="<?php echo $package['price']; ?>" step="0.01" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Duration (Days) <span class="required">*</span></label>
                                <input type="number" name="duration_days" class="form-control" value="<?php echo $package['duration_days']; ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Max Devices <span class="required">*</span></label>
                                <select name="max_devices" class="form-control" required>
                                    <option value="1" <?php echo $package['max_devices'] == 1 ? 'selected' : ''; ?>>1 Device</option>
                                    <option value="2" <?php echo $package['max_devices'] == 2 ? 'selected' : ''; ?>>2 Devices</option>
                                    <option value="3" <?php echo $package['max_devices'] == 3 ? 'selected' : ''; ?>>3 Devices</option>
                                    <option value="4" <?php echo $package['max_devices'] == 4 ? 'selected' : ''; ?>>4 Devices</option>
                                    <option value="5" <?php echo $package['max_devices'] == 5 ? 'selected' : ''; ?>>5 Devices</option>
                                    <option value="10" <?php echo $package['max_devices'] == 10 ? 'selected' : ''; ?>>10 Devices</option>
                                    <option value="0" <?php echo $package['max_devices'] == 0 ? 'selected' : ''; ?>>Unlimited</option>
                                </select>
                                <span class="small-text">Number of devices allowed per customer</span>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="active" <?php echo $package['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo $package['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label>Description</label>
                                <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($package['description']); ?></textarea>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn-save">
                                <i class="fas fa-save"></i> Update Package
                            </button>
                            <a href="index.php" class="btn-cancel">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>