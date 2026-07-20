<?php
session_start();
require_once '../config/database.php';

$packages = $pdo->query("SELECT * FROM packages WHERE status = 'active' ORDER BY price ASC")->fetchAll();
$error = '';
$selected_package = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['select_package'])) {
    $package_id = $_POST['package_id'] ?? 0;
    $phone = trim($_POST['phone'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    
    if (empty($package_id)) {
        $error = 'Please select a package.';
    } elseif (empty($phone)) {
        $error = 'Please enter your phone number.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
        $stmt->execute([$package_id]);
        $selected_package = $stmt->fetch();
        
        if ($selected_package) {
            $_SESSION['selected_package'] = $selected_package;
            $_SESSION['customer_phone'] = $phone;
            $_SESSION['customer_name'] = $full_name ?: 'Guest';
            header('Location: payment.php');
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UltimateNet WiFi - Buy Internet</title>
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
            margin-bottom: 30px;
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
        .package-card {
            background: #0f172a;
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 10px;
            border: 1px solid #334155;
            transition: all 0.3s;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .package-card:hover {
            border-color: #38bdf8;
        }
        .package-card.selected {
            border-color: #38bdf8;
            background: rgba(56, 189, 248, 0.1);
        }
        .package-card .name {
            color: #ffffff;
            font-weight: 600;
        }
        .package-card .price {
            color: #38bdf8;
            font-weight: 700;
            font-size: 18px;
        }
        .package-card .duration {
            color: #94a3b8;
            font-size: 13px;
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
        .btn-buy {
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
        .btn-buy:hover {
            background: #7dd3fc;
        }
        .btn-buy:disabled {
            opacity: 0.5;
            cursor: not-allowed;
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

        /* Selected Package Display - Below Phone Number */
        .selected-package-display {
            background: #0f172a;
            border-radius: 12px;
            padding: 15px 20px;
            margin: 15px 0;
            border: 2px solid #334155;
            display: none;
        }
        .selected-package-display.show {
            display: block;
            border-color: #38bdf8;
        }
        .selected-package-display .pkg-name {
            color: #ffffff;
            font-weight: 600;
            font-size: 16px;
        }
        .selected-package-display .pkg-price {
            color: #38bdf8;
            font-weight: 700;
            font-size: 20px;
        }
        .selected-package-display .pkg-duration {
            color: #94a3b8;
            font-size: 13px;
        }
        .selected-package-display .row {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .required {
            color: #f87171;
        }
        .empty-text {
            color: #64748b;
            font-size: 14px;
            text-align: center;
            padding: 5px 0;
        }
    </style>
</head>
<body>
    <div class="portal-container">
        <div class="portal-card">
            <div class="logo">
                <i class="fas fa-wifi" style="font-size: 45px; color: #38bdf8;"></i>
                <h2>Ultimate<span>Net</span></h2>
                <p>Buy Internet in Seconds</p>
            </div>

            <div class="step-indicator">
                <span>Step 1:</span> Select Package & Enter Phone
            </div>

            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <!-- Package Selection -->
                <div class="mb-3">
                    <label>Select Package <span class="required">*</span></label>
                    <?php foreach ($packages as $pkg): ?>
                    <div class="package-card" onclick="selectPackage(<?php echo $pkg['id']; ?>, '<?php echo htmlspecialchars($pkg['name']); ?>', <?php echo $pkg['price']; ?>, <?php echo $pkg['duration_days']; ?>)">
                        <div>
                            <div class="name"><?php echo htmlspecialchars($pkg['name']); ?></div>
                            <div class="duration"><?php echo $pkg['duration_days']; ?> days</div>
                        </div>
                        <div class="price">KES <?php echo number_format($pkg['price'], 2); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <input type="hidden" name="package_id" id="package_id" value="">

                <!-- Phone Number -->
                <div class="mb-3">
                    <label>Phone Number <span class="required">*</span></label>
                    <input type="tel" name="phone" id="phone" class="form-control" placeholder="e.g. 0712345678" style="color: #ffffff; background: #0f172a;" required>
                    <small style="color: #64748b; font-size: 12px;">We'll use this to identify your payment</small>
                </div>

                <!-- Selected Package Display (Below Phone Number) -->
                <div class="selected-package-display" id="selectedPackageDisplay">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div class="pkg-name" id="selectedPkgName">No package selected</div>
                            <div class="pkg-duration" id="selectedPkgDuration">—</div>
                        </div>
                        <div class="pkg-price" id="selectedPkgPrice">KES 0.00</div>
                    </div>
                </div>

                <!-- Name (Optional) -->
                <div class="mb-3">
                    <label>Full Name (Optional)</label>
                    <input type="text" name="full_name" id="full_name" class="form-control" placeholder="e.g. John Mwangi" style="color: #ffffff; background: #0f172a;">
                </div>

                <button type="submit" name="select_package" class="btn-buy" id="btnBuy" disabled>
                    <i class="fas fa-arrow-right"></i> Select a Package First
                </button>
            </form>

            <div class="portal-footer">
                &copy; <?php echo date('Y'); ?> Ultimate Networks Ltd
            </div>
        </div>
    </div>

    <script>
        function selectPackage(id, name, price, duration) {
            // Update hidden field
            document.getElementById('package_id').value = id;
            
            // Update selected package display
            document.getElementById('selectedPkgName').textContent = name;
            document.getElementById('selectedPkgPrice').textContent = 'KES ' + price.toFixed(2);
            document.getElementById('selectedPkgDuration').textContent = duration + ' days';
            document.getElementById('selectedPackageDisplay').classList.add('show');
            
            // Enable button
            var btn = document.getElementById('btnBuy');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-arrow-right"></i> Continue to Payment';
            
            // Highlight selected package
            var cards = document.querySelectorAll('.package-card');
            cards.forEach(function(card) {
                card.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
        }
    </script>
</body>
</html>