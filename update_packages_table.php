<?php
require_once 'config/database.php';

try {
    // Add new columns for auto-activation
    $pdo->exec("ALTER TABLE packages ADD COLUMN IF NOT EXISTS is_seasonal BOOLEAN DEFAULT 0");
    $pdo->exec("ALTER TABLE packages ADD COLUMN IF NOT EXISTS active_from DATE NULL");
    $pdo->exec("ALTER TABLE packages ADD COLUMN IF NOT EXISTS active_until DATE NULL");
    $pdo->exec("ALTER TABLE packages ADD COLUMN IF NOT EXISTS auto_activate BOOLEAN DEFAULT 0");
    
    echo "✅ Database updated successfully!<br>";
    echo "New columns added: is_seasonal, active_from, active_until, auto_activate";
    echo "<br><br>";
    echo "<a href='dashboard.php'>Go to Dashboard</a>";
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>