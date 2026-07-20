<?php
require_once 'config/database.php';

echo "🗑️ CLEANING TEST DATA...<br><br>";

// 1. Count before deleting
$customers_before = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$payments_before = $pdo->query("SELECT COUNT(*) FROM payments")->fetchColumn();
$vouchers_before = $pdo->query("SELECT COUNT(*) FROM vouchers")->fetchColumn();

echo "📊 <strong>Before deletion:</strong><br>";
echo "Customers: $customers_before<br>";
echo "Payments: $payments_before<br>";
echo "Vouchers: $vouchers_before<br><br>";

// 2. Delete test data (force delete using exec)
$pdo->exec("DELETE FROM payments");
$payments_deleted = $pdo->query("SELECT COUNT(*) FROM payments")->fetchColumn();
$pdo->exec("DELETE FROM vouchers");
$vouchers_deleted = $pdo->query("SELECT COUNT(*) FROM vouchers")->fetchColumn();
$pdo->exec("DELETE FROM customers");
$customers_deleted = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();

echo "✅ <strong>Deleted:</strong><br>";
echo "Payments: " . ($payments_before - $payments_deleted) . "<br>";
echo "Vouchers: " . ($vouchers_before - $vouchers_deleted) . "<br>";
echo "Customers: " . ($customers_before - $customers_deleted) . "<br><br>";

// 3. Count after deleting
$customers_after = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$payments_after = $pdo->query("SELECT COUNT(*) FROM payments")->fetchColumn();
$vouchers_after = $pdo->query("SELECT COUNT(*) FROM vouchers")->fetchColumn();

echo "📊 <strong>After deletion:</strong><br>";
echo "Customers: $customers_after<br>";
echo "Payments: $payments_after<br>";
echo "Vouchers: $vouchers_after<br><br>";

echo "✅ <strong>ALL TEST DATA CLEARED!</strong><br><br>";
echo "<a href='dashboard.php'>Go to Dashboard</a>";
?>