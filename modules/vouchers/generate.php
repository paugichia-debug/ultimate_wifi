<?php
require_once '../../config/database.php';

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../../auth/login.php');
    exit();
}

// Get all active packages
$packages = $pdo->query("SELECT * FROM packages WHERE status = 'active' ORDER BY price ASC")->fetchAll();

$error = '';
$success = '';
$generated_vouchers = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $package_id = $_POST['package_id'] ?? '';
    $quantity = (int)($_POST['quantity'] ?? 1);
    $prefix = $_POST['prefix'] ?? 'WIFI';

    if (empty($package_id) || $quantity < 1) {
        $error = 'Please select a package and enter a valid quantity';
    } else {
        // Get package details
        $pkg = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
        $pkg->execute([$package_id]);
        $package = $pkg->fetch();

        if (!$package) {
            $error = 'Package not found';
        } else {
            // Generate vouchers
            $generated = 0;
            for ($i = 0; $i < $quantity; $i++) {
                // Generate unique PIN
                $pin = generateUniquePin($pdo, $prefix);
                
                // Calculate expiry date (1 year from now)
                $expiry_date = date('Y-m-d', strtotime('+1 year'));
                
                $stmt = $pdo->prepare("
                    INSERT INTO vouchers (pin, package_id, price, duration_days, expiry_date, status) 
                    VALUES (?, ?, ?, ?, ?, 'unused')
                ");
                $stmt->execute([
                    $pin,
                    $package['id'],
                    $package['price'],
                    $package['duration_days'],
                    $expiry_date
                ]);
                
                $generated_vouchers[] = $pin;
                $generated++;
            }
            
            $success = "Successfully generated $generated voucher(s)!";
        }
    }
}

// Function to generate unique PIN
function generateUniquePin($pdo, $prefix) {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $pin = '';
    
    do {
        $pin = $prefix . '-';
        for ($i = 0; $i < 3; $i++) {
            for ($j = 0; $j < 4; $j++) {
                $pin .= $characters[rand(0, strlen($characters) - 1)];
            }
            if ($i < 2) $pin .= '-';
        }
        
        // Check if pin exists
        $check = $pdo->prepare("SELECT id FROM vouchers WHERE pin = ?");
        $check->execute([$pin]);
    } while ($check->fetch());
    
    return $pin;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Vouchers - Ultimate Networks Ltd</title>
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
        .voucher-list {
            background: #0f172a;
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
            max-height: 300px;
            overflow-y: auto;
        }
        .voucher-list .pin-item {
            font-family: monospace;
            color: #38bdf8;
            font-weight: 700;
            font-size: 18px;
            padding: 8px 12px;
            border-bottom: 1px solid #1e293b;
            letter-spacing: 1px;
        }
        .voucher-list .pin-item:last-child {
            border-bottom: none;
        }
        .btn-copy {
            background: #1e293b;
            color: #38bdf8;
            border: 1px solid #38bdf8;
            padding: 8px 20px;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 10px;
        }
        .btn-copy:hover {
            background: #38bdf8;
            color: #0f172a;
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
                    <a href="/ultimate_wifi/modules/packages/index.php" class="nav-link">
                        <i class="fas fa-box"></i> Packages
                    </a>
                    <a href="/ultimate_wifi/modules/payments/index.php" class="nav-link">
                        <i class="fas fa-credit-card"></i> Payments
                    </a>
                    <a href="/ultimate_wifi/modules/vouchers/index.php" class="nav-link active">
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
                    <h2><i class="fas fa-plus-circle" style="color: #38bdf8;"></i> Generate Vouchers</h2>
                    <p style="color: #94a3b8;">Create voucher PIN codes for your customers</p>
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
                            <div class="col-md-6 mb-3">
                                <label>Quantity <span class="required">*</span></label>
                                <input type="number" name="quantity" class="form-control" value="1" min="1" max="100" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label>PIN Prefix</label>
                            <input type="text" name="prefix" class="form-control" value="WIFI" placeholder="e.g. WIFI">
                            <small style="color: #64748b;">Example: WIFI-XXXX-XXXX-XXXX</small>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn-save">
                                <i class="fas fa-ticket-alt"></i> Generate Vouchers
                            </button>
                            <a href="index.php" class="btn-cancel">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>

                    <?php if (!empty($generated_vouchers)): ?>
                        <div class="mt-4">
                            <h5 style="color: #e2e8f0;">Generated Vouchers:</h5>
                            <div class="voucher-list">
                                <?php foreach ($generated_vouchers as $pin): ?>
                                    <div class="pin-item"><?php echo $pin; ?></div>
                                <?php endforeach; ?>
                            </div>
                            <button class="btn-copy" onclick="copyVouchers()">
                                <i class="fas fa-copy"></i> Copy All
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function copyVouchers() {
            const pins = document.querySelectorAll('.pin-item');
            let text = '';
            pins.forEach(pin => text += pin.textContent + '\n');
            
            navigator.clipboard.writeText(text).then(() => {
                alert('Vouchers copied to clipboard!');
            }).catch(() => {
                const textarea = document.createElement('textarea');
                textarea.value = text;
                document.body.appendChild(textarea);
                textarea.select();
                document.execCommand('copy');
                document.body.removeChild(textarea);
                alert('Vouchers copied to clipboard!');
            });
        }
    </script>
</body>
</html>