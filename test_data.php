<?php
require_once 'config/database.php';

echo "🚀 STARTING TEST DATA CREATION...<br><br>";

// ============================================
// 1. Get existing package IDs
// ============================================
$packages = $pdo->query("SELECT id FROM packages")->fetchAll();
$package_ids = array_column($packages, 'id');

if (empty($package_ids)) {
    die("❌ No packages found! Please add packages first.");
}

echo "📦 Found " . count($package_ids) . " packages<br><br>";

// ============================================
// 2. Add 100 Test Customers
// ============================================
$customers_added = 0;
for ($i = 1; $i <= 100; $i++) {
    $customer_id = 'CUS-' . str_pad($i, 4, '0', STR_PAD_LEFT);
    
    // Check if customer already exists
    $check = $pdo->prepare("SELECT id FROM customers WHERE customer_id = ?");
    $check->execute([$customer_id]);
    if (!$check->fetch()) {
        $stmt = $pdo->prepare("
            INSERT INTO customers (customer_id, full_name, phone, email, address, status, created_at) 
            VALUES (?, ?, ?, ?, ?, 'active', NOW())
        ");
        $stmt->execute([
            $customer_id,
            "Test Customer $i",
            "0710000$i",
            "test$i@gmail.com",
            "House $i, Test Estate"
        ]);
        $customers_added++;
    }
}
echo "✅ $customers_added customers added<br>";

// ============================================
// 3. Get customer IDs for payments
// ============================================
$customer_ids = $pdo->query("SELECT id FROM customers")->fetchAll();
$customer_ids = array_column($customer_ids, 'id');

// ============================================
// 4. Add 200 Test Payments
// ============================================
$payments_added = 0;
for ($i = 1; $i <= 200; $i++) {
    $customer_id = $customer_ids[array_rand($customer_ids)];
    $amount = rand(50, 3000);
    $methods = ['mpesa', 'cash', 'bank'];
    $method = $methods[array_rand($methods)];
    $statuses = ['completed', 'pending', 'failed'];
    $status = $statuses[array_rand($statuses)];
    $date = date('Y-m-d H:i:s', strtotime("-" . rand(0, 30) . " days"));
    
    $stmt = $pdo->prepare("
        INSERT INTO payments (customer_id, amount, payment_method, status, payment_date) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$customer_id, $amount, $method, $status, $date]);
    $payments_added++;
}
echo "✅ $payments_added payments added<br>";

// ============================================
// 5. Add 100 Test Vouchers
// ============================================
$vouchers_added = 0;
for ($i = 1; $i <= 100; $i++) {
    $pin = 'WIFI-' . strtoupper(substr(md5(rand()), 0, 12));
    $package_id = $package_ids[array_rand($package_ids)];
    $price = rand(50, 1500);
    $duration = rand(1, 30);
    
    $stmt = $pdo->prepare("
        INSERT INTO vouchers (pin, package_id, price, duration_days, status, created_at) 
        VALUES (?, ?, ?, ?, 'unused', NOW())
    ");
    $stmt->execute([$pin, $package_id, $price, $duration]);
    $vouchers_added++;
}
echo "✅ $vouchers_added vouchers added<br>";

// ============================================
// 6. Summary
// ============================================
$total_customers = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$total_payments = $pdo->query("SELECT COUNT(*) FROM payments")->fetchColumn();
$total_vouchers = $pdo->query("SELECT COUNT(*) FROM vouchers")->fetchColumn();

echo "<br><br>📊 <strong>DATABASE SUMMARY</strong><br>";
echo "Total Customers: $total_customers<br>";
echo "Total Payments: $total_payments<br>";
echo "Total Vouchers: $total_vouchers<br><br>";

echo "✅ TEST DATA COMPLETE!<br>";
echo "<a href='dashboard.php'>Go to Dashboard</a>";
?>