<?php
session_start();
require_once '../config/database.php';

// Check if customer has selected a package
if (!isset($_SESSION['selected_package']) || !isset($_SESSION['customer_phone'])) {
    header('Location: index.php');
    exit();
}

$package = $_SESSION['selected_package'];
$phone = $_SESSION['customer_phone'];
$full_name = $_SESSION['customer_name'] ?? 'Guest';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['initiate_payment'])) {
    $account_reference = trim($_POST['account_reference'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    
    if (empty($account_reference)) {
        $error = 'Please enter your account number/reference.';
    } elseif (empty($phone_number)) {
        $error = 'Please enter your M-Pesa phone number.';
    } else {
        // Format phone number
        $phone_clean = preg_replace('/[^0-9]/', '', $phone_number);
        if (substr($phone_clean, 0, 1) === '0') {
            $phone_clean = '254' . substr($phone_clean, 1);
        }
        if (substr($phone_clean, 0, 3) !== '254') {
            $phone_clean = '254' . $phone_clean;
        }
        
        // Check if customer already exists
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE phone = ?");
        $stmt->execute([$phone_clean]);
        $existing_customer = $stmt->fetch();
        
        if ($existing_customer) {
            $customer = $existing_customer;
        } else {
            $count = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
            $customer_id = 'CUS-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
            $expiry_date = date('Y-m-d', strtotime("+{$package['duration_days']} days"));
            
            $stmt = $pdo->prepare("
                INSERT INTO customers (customer_id, full_name, phone, package_id, expiry_date, status, customer_type) 
                VALUES (?, ?, ?, ?, ?, 'pending', 'hotspot')
            ");
            $stmt->execute([$customer_id, $full_name, $phone_clean, $package['id'], $expiry_date]);
            
            $customer_id_db = $pdo->lastInsertId();
            $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
            $stmt->execute([$customer_id_db]);
            $customer = $stmt->fetch();
        }
        
        // Record payment as pending
        $stmt = $pdo->prepare("
            INSERT INTO payments (customer_id, amount, payment_method, package_id, status, notes, payment_date) 
            VALUES (?, ?, 'mpesa', ?, 'pending', ?, NOW())
        ");
        $stmt->execute([
            $customer['id'], 
            $package['price'], 
            $package['id'], 
            "Reference: $account_reference | Phone: $phone_clean"
        ]);
        $payment_id = $pdo->lastInsertId();
        
        // Store in session for callback
        $_SESSION['pending_payment'] = [
            'payment_id' => $payment_id,
            'customer_id' => $customer['id'],
            'package_id' => $package['id'],
            'amount' => $package['price'],
            'phone' => $phone_clean,
            'account_reference' => $account_reference
        ];
        
        // Redirect to STK Push page
        header('Location: stk_push.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - UltimateNet WiFi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #0f172a;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .portal-container {
            max-width: 500px;
            width: 100%;
            padding: 20px;
        }
        .portal-card {
            background: #1e293b;
            border-radius: 24px;
            padding: 35px;
            border: 1px solid #334155;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
        }
        .portal-card .logo {
            text-align: center;
            margin-bottom: 25px;
        }
        .portal-card .logo h2 {
            color: #ffffff;
            font-weight: 700;
            font-size: 24px;
        }
        .portal-card .logo h2 span {
            color: #38bdf8;
        }
        .portal-card .logo p {
            color: #94a3b8;
            font-size: 14px;
        }
        .order-summary {
            background: #0f172a;
            border-radius: 12px;
            padding: 15px 20px;
            margin: 15px 0;
        }
        .order-summary .row {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
        }
        .order-summary .label {
            color: #94a3b8;
            font-size: 14px;
        }
        .order-summary .value {
            color: #ffffff;
            font-weight: 600;
        }
        .order-summary .value.amount {
            color: #38bdf8;
            font-size: 20px;
        }
        .form-control {
            background: #0f172a;
            border: 1px solid #334155;
            color: #ffffff;
            padding: 12px 15px;
            border-radius: 10px;
        }
        .form-control:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 0 0.2rem rgba(56, 189, 248, 0.25);
            color: #ffffff;
            background: #0f172a;
        }
        .form-control::placeholder {
            color: #64748b;
        }
        label {
            color: #e2e8f0;
            font-weight: 500;
            font-size: 14px;
        }
        .btn-initiate {
            background: #38bdf8;
            color: #0f172a;
            font-weight: 600;
            padding: 14px;
            border-radius: 10px;
            border: none;
            width: 100%;
            transition: all 0.3s;
            font-size: 16px;
        }
        .btn-initiate:hover {
            background: #7dd3fc;
        }
        .btn-back {
            background: transparent;
            color: #94a3b8;
            border: 1px solid #334155;
            padding: 12px;
            border-radius: 10px;
            width: 100%;
            text-decoration: none;
            display: block;
            text-align: center;
            font-weight: 500;
            margin-top: 10px;
        }
        .btn-back:hover {
            background: #334155;
            color: #ffffff;
        }
        .error-message {
            background: #7f1d1d;
            color: #fca5a5;
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        .portal-footer {
            text-align: center;
            color: #64748b;
            font-size: 12px;
            margin-top: 20px;
        }
        .step-indicator {
            color: #94a3b8;
            font-size: 13px;
            margin-bottom: 20px;
        }
        .step-indicator span {
            color: #38bdf8;
            font-weight: 600;
        }
        .info-box {
            background: #1e293b;
            color: #94a3b8;
            padding: 12px 15px;
            border-radius: 10px;
            font-size: 13px;
            margin: 15px 0;
            border: 1px solid #334155;
        }
        .info-box i {
            color: #38bdf8;
            margin-right: 8px;
        }
        .required {
            color: #f87171;
        }
    </style>
</head>
<body>
    <div class="portal-container">
        <div class="portal-card">
            <div class="logo">
                <i class="fas fa-wifi" style="font-size: 45px; color: #38bdf8;"></i>
                <h2>Ultimate<span>Net</span></h2>
                <p>Complete Your Payment</p>
            </div>

            <div class="step-indicator">
                <span>Step 2:</span> Confirm Payment
            </div>

            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Order Summary -->
            <div class="order-summary">
                <div class="row">
                    <span class="label">Package</span>
                    <span class="value"><?php echo htmlspecialchars($package['name']); ?></span>
                </div>
                <div class="row">
                    <span class="label">Duration</span>
                    <span class="value"><?php echo $package['duration_days']; ?> days</span>
                </div>
                <div class="row">
                    <span class="label">Amount</span>
                    <span class="value amount">KES <?php echo number_format($package['price'], 2); ?></span>
                </div>
            </div>

            <form method="POST">
                <!-- M-Pesa Phone Number -->
                <div class="mb-3">
                    <label>M-Pesa Phone Number <span class="required">*</span></label>
                    <input type="tel" name="phone_number" id="phone_number" class="form-control" placeholder="e.g. 0712345678" value="<?php echo htmlspecialchars($phone); ?>" required>
                    <small style="color: #64748b; font-size: 12px;">You will receive an STK Push on this number</small>
                </div>

                <!-- Account Reference -->
                <div class="mb-3">
                    <label>Account Number / Reference <span class="required">*</span></label>
                    <input type="text" name="account_reference" id="account_reference" class="form-control" placeholder="e.g. 0712345678 or your name" required>
                    <small style="color: #64748b; font-size: 12px;">This helps the owner identify your payment</small>
                </div>

                <div class="info-box">
                    <i class="fas fa-mobile-alt"></i>
                    You will receive an M-Pesa STK Push on your phone. Enter your PIN to complete payment.
                </div>

                <button type="submit" name="initiate_payment" class="btn-initiate" onclick="return validateForm()">
                    <i class="fas fa-paper-plane"></i> Initiate Payment
                </button>
            </form>

            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Go Back
            </a>

            <div class="portal-footer">
                &copy; <?php echo date('Y'); ?> Ultimate Networks Ltd
            </div>
        </div>
    </div>

    <script>
        function validateForm() {
            var phone = document.getElementById('phone_number').value.trim();
            var account = document.getElementById('account_reference').value.trim();
            
            if (phone === '') {
                alert('Please enter your M-Pesa phone number.');
                return false;
            }
            if (account === '') {
                alert('Please enter your account number/reference.');
                return false;
            }
            return true;
        }
    </script>
</body>
</html>