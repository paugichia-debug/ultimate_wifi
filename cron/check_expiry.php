<?php
require_once '../config/database.php';

// Get today's date
$today = date('Y-m-d');

// Update customers whose expiry date has passed
$stmt = $pdo->prepare("
    UPDATE customers 
    SET status = 'expired' 
    WHERE expiry_date < ? 
    AND status = 'active'
");
$stmt->execute([$today]);
$expired = $stmt->rowCount();

echo "✅ Expiry check complete!<br>";
echo "📌 Customers expired today: $expired<br>";
echo "📅 Date: $today";
?>