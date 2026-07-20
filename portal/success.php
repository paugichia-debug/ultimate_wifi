<?php
session_start();
require_once '../config/database.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Submitted - UltimateNet WiFi</title>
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
        .success-icon {
            font-size: 80px;
            color: #fcd34d;
            margin-bottom: 20px;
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
        .info-box p {
            margin: 0;
            color: #e2e8f0;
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
    </style>
</head>
<body>
    <div class="portal-container">
        <div class="portal-card">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2>✅ Payment Submitted!</h2>
            <p>Your payment is being processed.</p>

            <div class="info-box">
                <p>
                    <i class="fas fa-clock" style="color: #fcd34d;"></i>
                    <strong>What happens next?</strong>
                </p>
                <p style="color: #94a3b8; font-size: 14px; margin-top: 8px;">
                    1. Admin will confirm your payment in the bank<br>
                    2. Your internet will be activated<br>
                    3. You will receive a confirmation SMS
                </p>
                <p style="color: #64748b; font-size: 13px; margin-top: 8px;">
                    This usually takes 1-2 hours during business hours.
                </p>
            </div>

            <div style="color: #64748b; font-size: 13px; margin: 15px 0;">
                <i class="fas fa-wifi" style="color: #38bdf8;"></i>
                Thank you for choosing UltimateNet
            </div>

            <a href="index.php" class="btn-home">
                <i class="fas fa-home"></i> Back to Home
            </a>
        </div>
        <div class="portal-footer">
            &copy; <?php echo date('Y'); ?> Ultimate Networks Ltd
        </div>
    </div>
</body>
</html>