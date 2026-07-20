<?php
session_start();
require_once '../config/database.php';

// Check if there's a pending payment
if (!isset($_SESSION['pending_payment'])) {
    header('Location: index.php');
    exit();
}

$pending = $_SESSION['pending_payment'];
$phone = $pending['phone'];
$amount = $pending['amount'];
$account_reference = $pending['account_reference'] ?? '';

// In production, this is where you'd send the STK Push
// For now, we're in simulation mode
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Processing Payment - UltimateNet WiFi</title>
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
            max-width: 450px;
            width: 100%;
            padding: 20px;
        }
        .portal-card {
            background: #1e293b;
            border-radius: 24px;
            padding: 35px;
            border: 1px solid #334155;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
            text-align: center;
        }
        .spinner-icon {
            font-size: 60px;
            color: #38bdf8;
            margin-bottom: 20px;
            animation: spin 2s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .portal-card h2 {
            color: #ffffff;
            font-weight: 700;
        }
        .portal-card p {
            color: #94a3b8;
        }
        .info-box {
            background: #0f172a;
            border-radius: 12px;
            padding: 15px;
            margin: 15px 0;
        }
        .info-box .detail {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            color: #e2e8f0;
        }
        .info-box .detail .label {
            color: #94a3b8;
        }
        .btn-home {
            background: #38bdf8;
            color: #0f172a;
            font-weight: 600;
            padding: 12px;
            border-radius: 10px;
            border: none;
            width: 100%;
            text-decoration: none;
            display: block;
            text-align: center;
        }
        .btn-home:hover {
            background: #7dd3fc;
            color: #0f172a;
        }
        .portal-footer {
            text-align: center;
            color: #64748b;
            font-size: 12px;
            margin-top: 20px;
        }
        .status-waiting {
            color: #fcd34d;
            font-weight: 600;
        }
        .status-success {
            color: #6ee7b7;
            font-weight: 600;
        }
        .status-failed {
            color: #f87171;
            font-weight: 600;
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
    </style>
</head>
<body>
    <div class="portal-container">
        <div class="portal-card">
            <div class="step-indicator">
                <span>Step 3:</span> Processing Payment
            </div>

            <div class="spinner-icon">
                <i class="fas fa-spinner"></i>
            </div>

            <h2>Processing Your Payment</h2>
            <p>Please wait while we confirm your payment...</p>

            <div class="info-box">
                <div class="detail">
                    <span class="label">Amount</span>
                    <span style="color: #38bdf8; font-weight: 700;">KES <?php echo number_format($amount, 2); ?></span>
                </div>
                <div class="detail">
                    <span class="label">Phone</span>
                    <span><?php echo htmlspecialchars($phone); ?></span>
                </div>
                <div class="detail">
                    <span class="label">Reference</span>
                    <span><?php echo htmlspecialchars($account_reference); ?></span>
                </div>
                <div class="detail" style="border-top: 1px solid #334155; padding-top: 10px; margin-top: 5px;">
                    <span class="label">Status</span>
                    <span class="status-waiting"><i class="fas fa-clock"></i> Waiting for confirmation...</span>
                </div>
            </div>

            <div style="color: #64748b; font-size: 13px; margin: 10px 0;">
                <i class="fas fa-mobile-alt" style="color: #38bdf8;"></i>
                Please check your phone and enter your M-Pesa PIN
            </div>

            <!-- This will auto-refresh to check payment status -->
            <meta http-equiv="refresh" content="5;url=payment_status.php">

            <a href="index.php" class="btn-home">
                <i class="fas fa-home"></i> Back to Home
            </a>

            <div class="portal-footer">
                &copy; <?php echo date('Y'); ?> Ultimate Networks Ltd
            </div>
        </div>
    </div>
</body>
</html>