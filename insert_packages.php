<?php
require_once 'config/database.php';

// Clear existing packages first
$pdo->exec("DELETE FROM packages");

$packages = [
    // ===== HOTSPOT PACKAGES =====
    ['1 Hrs Unlimited Internet', '5 Mbps', 10, 0.04, 'hotspot', 0, NULL, NULL],
    ['Easter Festive 3hrs', '3 Mbps', 15, 0.08, 'hotspot', 1, '2026-04-03', '2026-04-06'],
    ['4 Hrs Unlimited Internet', '5 Mbps', 25, 0.17, 'hotspot', 0, NULL, NULL],
    ['Easter Festive 6hrs', '3 Mbps', 30, 0.25, 'hotspot', 1, '2026-04-03', '2026-04-06'],
    ['Easter Festive 8hrs', '3 Mbps', 40, 0.33, 'hotspot', 1, '2026-04-03', '2026-04-06'],
    ['8 Hrs Unlimited Internet', '5 Mbps', 46, 0.33, 'hotspot', 0, NULL, NULL],
    ['Easter Festive 12hrs', '3 Mbps', 50, 0.50, 'hotspot', 1, '2026-04-03', '2026-04-06'],
    ['Labour Day Offer - 24 HOURS', '3 Mbps', 50, 1, 'hotspot', 1, '2026-05-01', '2026-05-01'],
    ['Saba Saba Holiday Offer - 24Hrs', '3 Mbps', 50, 1, 'hotspot', 1, '2026-07-07', '2026-07-07'],
    ['Mazingira Day Offer - 24Hrs', '3 Mbps', 50, 1, 'hotspot', 1, '2026-10-10', '2026-10-10'],
    ['Happy New Year 2026', '3 Mbps', 50, 1, 'hotspot', 1, '2026-01-01', '2026-01-01'],
    ['12 Hrs Unlimited Internet', '5 Mbps', 70, 0.50, 'hotspot', 0, NULL, NULL],
    ['Easter Festive 3days', '3 Mbps', 100, 3, 'hotspot', 1, '2026-04-03', '2026-04-06'],
    ['7 days Unlimited Internet', '5 Mbps', 200, 7, 'hotspot', 0, NULL, NULL],
    ['1 month Unlimited Internet - 1 Device', '5 Mbps', 700, 30, 'hotspot', 0, NULL, NULL],
    
    // ===== PPPOE PACKAGES =====
    ['1 Month Unlimited - 3M (Recommended)', '3 Mbps', 1000, 30, 'pppoe', 0, NULL, NULL],
    ['1 Month Unlimited - 5M', '5 Mbps', 1300, 30, 'pppoe', 0, NULL, NULL],
    ['1 Month Unlimited - 8M', '8 Mbps', 1500, 30, 'pppoe', 0, NULL, NULL],
    ['1 Month Unlimited - 10M', '10 Mbps', 2100, 30, 'pppoe', 0, NULL, NULL],
    ['1 Month Unlimited - 15M', '15 Mbps', 2600, 30, 'pppoe', 0, NULL, NULL],
    ['1 Month Unlimited - 20M', '20 Mbps', 3000, 30, 'pppoe', 0, NULL, NULL],
];

foreach ($packages as $pkg) {
    $stmt = $pdo->prepare("
        INSERT INTO packages (name, speed, price, duration_days, description, is_seasonal, active_from, active_until, auto_activate, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 'inactive')
    ");
    
    $description = "Type: " . $pkg[4];
    if ($pkg[5] == 1) {
        $description .= " | Seasonal: " . $pkg[6] . " to " . $pkg[7];
    }
    
    $stmt->execute([
        $pkg[0], 
        $pkg[1], 
        $pkg[2], 
        $pkg[3], 
        $description,
        $pkg[5], 
        $pkg[6], 
        $pkg[7]
    ]);
}

echo "✅ All " . count($packages) . " packages inserted successfully!<br>";
echo "<br>";
echo "<strong>Regular packages:</strong> Always active<br>";
echo "<strong>Seasonal packages:</strong> Auto-activate on specific dates<br>";
echo "<br>";
echo "<a href='dashboard.php'>Go to Dashboard</a>";
?>