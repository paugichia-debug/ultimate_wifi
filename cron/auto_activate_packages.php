<?php
require_once '../config/database.php';

// Get today's date
$today = date('Y-m-d');

// Activate seasonal packages that start today
$stmt = $pdo->prepare("
    UPDATE packages 
    SET status = 'active' 
    WHERE is_seasonal = 1 
    AND auto_activate = 1 
    AND active_from <= ? 
    AND active_until >= ?
    AND status = 'inactive'
");
$stmt->execute([$today, $today]);
$activated = $stmt->rowCount();

// Deactivate seasonal packages that have ended
$stmt = $pdo->prepare("
    UPDATE packages 
    SET status = 'inactive' 
    WHERE is_seasonal = 1 
    AND auto_activate = 1 
    AND active_until < ?
    AND status = 'active'
");
$stmt->execute([$today]);
$deactivated = $stmt->rowCount();

echo "✅ Auto-activation complete!<br>";
echo "📌 Activated: $activated packages<br>";
echo "📌 Deactivated: $deactivated packages<br>";
echo "📅 Date: $today";
?>