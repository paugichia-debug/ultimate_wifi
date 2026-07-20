<?php
require_once '../../config/database.php';

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../../auth/login.php');
    exit();
}

// Get customer ID
$id = $_GET['id'] ?? 0;

// Get customer details
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch();

if (!$customer) {
    header('Location: index.php');
    exit();
}

// Get all packages
$packages = $pdo->query("SELECT * FROM packages WHERE status = 'active' ORDER BY price ASC")->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $package_id = $_POST['package_id'] ?? '';
    $status = $_POST['status'] ?? 'active';
    $customer_type = $_POST['customer_type'] ?? 'hotspot';
    $pppoe_username = trim($_POST['pppoe_username'] ?? '');
    $pppoe_password = trim($_POST['pppoe_password'] ?? '');

    if (empty($full_name) || empty($phone) || empty($package_id)) {
        $error = 'Please fill in all required fields';
    } else {
        // Check if phone exists for other customers
        $check = $pdo->prepare("SELECT id FROM customers WHERE phone = ? AND id != ?");
        $check->execute([$phone, $id]);
        if ($check->fetch()) {
            $error = 'Phone number already registered to another customer';
        } else {
            // Get package details
            $pkg = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
            $pkg->execute([$package_id]);
            $package = $pkg->fetch();

            // Calculate new expiry date
            $expiry_date = date('Y-m-d', strtotime("+{$package['duration_days']} days"));

            // Update customer
            $stmt = $pdo->prepare("
                UPDATE customers 
                SET full_name = ?, phone = ?, email = ?, address = ?, 
                    package_id = ?, expiry_date = ?, status = ?,
                    customer_type = ?, pppoe_username = ?, pppoe_password = ?
                WHERE id = ?
            ");
            $stmt->execute([$full_name, $phone, $email, $address, $package_id, $expiry_date, $status, $customer_type, $pppoe_username, $pppoe_password, $id]);

            $success = "Customer updated successfully!";
            
            // Refresh customer data
            $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
            $stmt->execute([$id]);
            $customer = $stmt->fetch();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Customer - Ultimate Networks Ltd</title>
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
            max-width: 800px;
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
        .form-container .input-group .btn {
            border-radius: 0 10px 10px 0;
            padding: 10px 15px;
            background: #1e293b;
            color: #38bdf8;
            border: 1px solid #334155;
        }
        .form-container .input-group .btn:hover {
            background: #38bdf8;
            color: #0f172a;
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
        .customer-id {
            color: #38bdf8;
            font-weight: 600;
        }
        .pppoe-fields {
            background: #0f172a;
            border-radius: 10px;
            padding: 15px;
            margin-top: 10px;
            border: 1px solid #334155;
            display: none;
        }
        .pppoe-fields.show {
            display: block;
        }
        .pppoe-fields label {
            color: #94a3b8;
            font-size: 13px;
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
                    <a href="/ultimate_wifi/modules/customers/index.php" class="nav-link active">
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
            <div class="col-md-10 main-content">
                <div class="page-header">
                    <h2><i class="fas fa-user-edit" style="color: #38bdf8;"></i> Edit Customer</h2>
                    <p style="color: #94a3b8;">Customer ID: <span class="customer-id"><?php echo $customer['customer_id']; ?></span></p>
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
                                <label>Full Name <span class="required">*</span></label>
                                <input type="text" name="full_name" id="full_name" class="form-control" value="<?php echo htmlspecialchars($customer['full_name']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Phone Number <span class="required">*</span></label>
                                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($customer['phone']); ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($customer['email']); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Customer Type <span class="required">*</span></label>
                                <select name="customer_type" id="customer_type" required onchange="togglePppoeFields()">
                                    <option value="hotspot" <?php echo $customer['customer_type'] == 'hotspot' ? 'selected' : ''; ?>>Hotspot (WiFi/Voucher)</option>
                                    <option value="pppoe" <?php echo $customer['customer_type'] == 'pppoe' ? 'selected' : ''; ?>>PPPoE (Fixed/Router)</option>
                                </select>
                            </div>
                        </div>

                        <!-- PPPoE Fields -->
                        <div class="pppoe-fields <?php echo $customer['customer_type'] == 'pppoe' ? 'show' : ''; ?>" id="pppoeFields">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>PPPoE Username</label>
                                    <div class="input-group">
                                        <input type="text" name="pppoe_username" id="pppoe_username" class="form-control" value="<?php echo htmlspecialchars($customer['pppoe_username']); ?>" placeholder="Auto-generated">
                                        <button type="button" class="btn" onclick="generateUsername()">
                                            <i class="fas fa-sync"></i>
                                        </button>
                                    </div>
                                    <small style="color: #64748b;">Click refresh to generate new username</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>PPPoE Password</label>
                                    <div class="input-group">
                                        <input type="text" name="pppoe_password" id="pppoe_password" class="form-control" value="<?php echo htmlspecialchars($customer['pppoe_password']); ?>" placeholder="Auto-generated">
                                        <button type="button" class="btn" onclick="generatePassword()">
                                            <i class="fas fa-sync"></i>
                                        </button>
                                    </div>
                                    <small style="color: #64748b;">Click refresh to generate new password</small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Package <span class="required">*</span></label>
                                <select name="package_id" required>
                                    <option value="">Select Package</option>
                                    <?php foreach ($packages as $pkg): ?>
                                        <option value="<?php echo $pkg['id']; ?>" <?php echo $customer['package_id'] == $pkg['id'] ? 'selected' : ''; ?>>
                                            <?php echo $pkg['name']; ?> - <?php echo $pkg['speed']; ?> (KES <?php echo number_format($pkg['price'], 2); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Address</label>
                                <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($customer['address']); ?>">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Status</label>
                                <select name="status">
                                    <option value="active" <?php echo $customer['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="expired" <?php echo $customer['status'] == 'expired' ? 'selected' : ''; ?>>Expired</option>
                                    <option value="suspended" <?php echo $customer['status'] == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn-save">
                                <i class="fas fa-save"></i> Update Customer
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

    <script>
        function togglePppoeFields() {
            var type = document.getElementById('customer_type').value;
            var fields = document.getElementById('pppoeFields');
            if (type === 'pppoe') {
                fields.classList.add('show');
                if (!document.getElementById('pppoe_username').value) {
                    generateUsername();
                }
                if (!document.getElementById('pppoe_password').value) {
                    generatePassword();
                }
            } else {
                fields.classList.remove('show');
            }
        }

        function generateUsername() {
            var name = document.getElementById('full_name').value;
            if (name.length < 2) {
                document.getElementById('pppoe_username').value = 'pppoe_user' + Math.floor(Math.random() * 100);
                return;
            }
            var firstName = name.split(' ')[0].toLowerCase();
            var random = Math.floor(Math.random() * 90) + 10;
            document.getElementById('pppoe_username').value = 'pppoe_' + firstName + random;
        }

        function generatePassword() {
            var chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*()';
            var password = '';
            for (var i = 0; i < 12; i++) {
                password += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            document.getElementById('pppoe_password').value = password;
        }

        // Auto-generate when name changes
        document.getElementById('full_name').addEventListener('input', function() {
            if (document.getElementById('customer_type').value === 'pppoe') {
                generateUsername();
            }
        });
    </script>
</body>
</html>