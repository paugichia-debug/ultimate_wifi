<?php
session_start();
require_once '../config/database.php';

// Check if there's a pending payment
if (!isset($_SESSION['pending_payment'])) {
    header('Location: index.php');
    exit();
}

$pending = $_SESSION['pending_payment'];
$payment_id = $pending['payment_id'];

// Check payment status
$stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
$stmt->execute([$payment_id]);
$payment = $stmt->fetch();

$status = $payment['status'] ?? 'pending';
$customer_id = $payment['customer_id'] ?? 0;

// If payment is completed, update customer status
if ($status === 'completed' && $customer_id > 0) {
    $stmt = $pdo->prepare("UPDATE customers SET status = 'active' WHERE id = ?");
    $stmt->execute([$customer_id]);
    
    // Clear session
    unset($_SESSION['pending_payment']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Status - UltimateNet WiFi</title>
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
        .status-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        .status-icon.success {
            color: #6ee7b7;
        }
        .status-icon.failed {
            color: #f87171;
        }
        .status-icon.waiting {
            color: #fcd34d;
        }
        .portal-card h2 {
            color: #ffffff;
            font-weight: 700;
        }
        .portal-card p {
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
        .btn-retry {
            background: transparent;
            color: #fcd34d;
            border: 1px solid #fcd34d;
            padding: 12px;
            border-radius: 10px;
            width: 100%;
            text-decoration: none;
            display: block;
            text-align: center;
            font-weight: 500;
            margin-top: 10px;
        }
        .btn-retry:hover {
            background: #fcd34d;
            color: #0f172a;
        }
        .portal-footer {
            text-align: center;
            color: #64748b;
            font-size: 12px;
            margin-top: 20px;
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
        .step-indicator {
            color: #94a3b8;
            font-size: 13px;
            margin-bottom: 20px;
        }
        .step-indicator span {
            color: #38bdf8;
            font-weight: 600;
        }
        .auto-refresh {
            color: #64748b;
            font-size: 12px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="portal-container">
        <div class="portal-card">
            <div class="step-indicator">
                <span>Step 3:</span> Payment Status
            </div>

            <?php if ($status === 'completed'): ?>
                <!-- SUCCESS -->
                <div class="status-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h2>✅ Payment Successful!</h2>
                <p>Your internet has been activated.</p>

                <div class="info-box">
                    <div class="detail">
                        <span class="label">Amount Paid</span>
                        <span style="color: #38bdf8; font-weight: 700;">KES <?php echo number_format($payment['amount'] ?? 0, 2); ?></span>
                    </div>
                    <div class="detail">
                        <span class="label">Status</span>
                        <span class="status-success"><i class="fas fa-check-circle"></i> Completed</span>
                    </div>
                </div>

                <div style="color: #64748b; font-size: 13px; margin: 10px 0;">
                    <i class="fas fa-wifi" style="color: #38bdf8;"></i>
                    You are now connected to UltimateNet WiFi
                </div>

            <?php elseif ($status === 'failed'): ?>
                <!-- FAILED -->
                <div class="status-icon failed">
                    <i class="fas fa-times-circle"></i>
                </div>
                <h2>❌ Payment Failed</h2>
                <p>There was an issue processing your payment.</p>

                <div class="info-box">
                    <div class="detail">
                        <span class="label">Status</span>
                        <span class="status-failed"><i class="fas fa-times-circle"></i> Failed</span>
                    </div>
                </div>

                <div style="color: #64748b; font-size: 13px; margin: 10px 0;">
                    <i class="fas fa-info-circle" style="color: #f87171;"></i>
                    Please try again or contact support.
                </div>

                <a href="index.php" class="btn-retry">
                    <i class="fas fa-redo"></i> Try Again
                </a>

            <?php else: ?>
                <!-- WAITING / PENDING -->
                <div class="status-icon waiting">
                    <i class="fas fa-clock"></i>
                </div>
                <h2>⏳ Waiting for Payment</h2>
                <p>We're waiting for confirmation from M-Pesa.</p>

                <div class="info-box">
                    <div class="detail">
                        <span class="label">Status</span>
                        <span class="status-waiting"><i class="fas fa-spinner fa-spin"></i> Pending</span>
                    </div>
                </div>

                <div style="color: #64748b; font-size: 13px; margin: 10px 0;">
                    <i class="fas fa-mobile-alt" style="color: #38bdf8;"></i>
                    Please check your phone and enter your M-Pesa PIN
                </div>

                <div class="auto-refresh">
                    <i class="fas fa-sync-alt fa-spin"></i> Refreshing automatically...
                </div>

                <!-- Auto-refresh every 10 seconds -->
                <meta http-equiv="refresh" content="10">

            <?php endif; ?>

            <a href="index.php" class="btn-home" style="margin-top: 15px;">
                <i class="fas fa-home"></i> Back to Home
            </a>

            <div class="portal-footer">
                &copy; <?php echo date('Y'); ?> Ultimate Networks Ltd
            </div>
        </div>
    </div>
</body>
</html>