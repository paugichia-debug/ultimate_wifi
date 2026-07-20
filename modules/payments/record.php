<?php
require_once '../../config/database.php';

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../../auth/login.php');
    exit();
}

// Get all customers and packages for dropdowns
$customers = $pdo->query("SELECT id, customer_id, full_name, phone FROM customers WHERE status = 'active' ORDER BY full_name")->fetchAll();
$packages = $pdo->query("SELECT * FROM packages WHERE status = 'active' ORDER BY price ASC")->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = $_POST['customer_id'] ?? '';
    $package_id = $_POST['package_id'] ?? '';
    $amount = $_POST['amount'] ?? '';
    $payment_method = $_POST['payment_method'] ?? 'mpesa';
    $mpesa_receipt = trim($_POST['mpesa_receipt'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if (empty($customer_id) || empty($package_id) || empty($amount)) {
        $error = 'Please fill in all required fields';
    } else {
        // Get package details
        $pkg = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
        $pkg->execute([$package_id]);
        $package = $pkg->fetch();

        // Get customer current expiry
        $cust = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
        $cust->execute([$customer_id]);
        $customer = $cust->fetch();

        // Calculate new expiry date
        if ($customer['expiry_date'] && strtotime($customer['expiry_date']) > time()) {
            $expiry_date = date('Y-m-d', strtotime($customer['expiry_date'] . " + {$package['duration_days']} days"));
        } else {
            $expiry_date = date('Y-m-d', strtotime("+{$package['duration_days']} days"));
        }

        // Insert payment
        $stmt = $pdo->prepare("
            INSERT INTO payments (customer_id, amount, payment_method, mpesa_receipt, package_id, duration_days, expiry_date, status, notes) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'completed', ?)
        ");
        $stmt->execute([$customer_id, $amount, $payment_method, $mpesa_receipt, $package_id, $package['duration_days'], $expiry_date, $notes]);

        // Update customer package and expiry
        $update = $pdo->prepare("
            UPDATE customers 
            SET package_id = ?, expiry_date = ?, status = 'active' 
            WHERE id = ?
        ");
        $update->execute([$package_id, $expiry_date, $customer_id]);

        $success = "Payment recorded successfully! Customer updated until " . date('d M Y', strtotime($expiry_date));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Payment - Ultimate Networks Ltd</title>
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
        .form-container { background: #1e293b; border-radius: 15px; padding: 30px; border: 1px solid #334155; max-width: 700px; }
        .form-container label { color: #e2e8f0; font-weight: 500; }
        .form-container .form-control, .form-container select { background: #0f172a; border: 1px solid #334155; color: #ffffff; padding: 10px 15px; border-radius: 10px; width: 100%; }
        .form-container .form-control:focus, .form-container select:focus { border-color: #38bdf8; box-shadow: 0 0 0 0.2rem rgba(56, 189, 248, 0.25); }
        .form-container select option { background: #1e293b; }
        .btn-save { background: #38bdf8; color: #0f172a; font-weight: 600; padding: 12px 30px; border-radius: 10px; border: none; }
        .btn-save:hover { background: #7dd3fc; }
        .btn-cancel { background: transparent; color: #94a3b8; padding: 12px 30px; border-radius: 10px; border: 1px solid #334155; text-decoration: none; }
        .btn-cancel:hover { background: #334155; color: #ffffff; }
        .error-message { background: #7f1d1d; color: #fca5a5; padding: 10px 15px; border-radius: 10px; margin-bottom: 15px; }
        .success-message { background: #065f46; color: #6ee7b7; padding: 10px 15px; border-radius: 10px; margin-bottom: 15px; }
        .required { color: #f87171; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- SIDEBAR WITH ABSOLUTE PATHS -->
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
                    <a href="/ultimate_wifi/modules/payments/index.php" class="nav-link active">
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
                    <h2><i class="fas fa-hand-holding-usd" style="color: #38bdf8;"></i> Record Payment</h2>
                    <p style="color: #94a3b8;">Record a customer's payment and extend their internet access</p>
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
                                <label>Customer <span class="required">*</span></label>
                                <select name="customer_id" required>
                                    <option value="">Select Customer</option>
                                    <?php foreach ($customers as $cust): ?>
                                        <option value="<?php echo $cust['id']; ?>">
                                            <?php echo htmlspecialchars($cust['full_name']); ?> (<?php echo $cust['customer_id']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Package <span class="required">*</span></label>
                                <select name="package_id" required>
                                    <option value="">Select Package</option>
                                    <?php foreach ($packages as $pkg): ?>
                                        <option value="<?php echo $pkg['id']; ?>">
                                            <?php echo $pkg['name']; ?> - <?php echo $pkg['speed']; ?> (KES <?php echo number_format($pkg['price'], 2); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Amount (KES) <span class="required">*</span></label>
                                <input type="number" name="amount" class="form-control" placeholder="e.g. 1500" step="0.01" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Payment Method <span class="required">*</span></label>
                                <select name="payment_method" required>
                                    <option value="mpesa">M-Pesa</option>
                                    <option value="cash">Cash</option>
                                    <option value="bank">Bank Transfer</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label>M-Pesa Receipt Number</label>
                            <input type="text" name="mpesa_receipt" class="form-control" placeholder="e.g. QWE123456">
                        </div>

                        <div class="mb-3">
                            <label>Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Additional notes..."></textarea>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn-save">
                                <i class="fas fa-save"></i> Record Payment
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