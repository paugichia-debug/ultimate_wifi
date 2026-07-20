<?php
require_once 'config/database.php';

// New password: Admin@123
$new_password = password_hash('Admin@123', PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE username = 'admin'");
$stmt->execute([$new_password]);

echo "✅ Password has been reset to: Admin@123";
echo "<br><br>";
echo "<a href='auth/login.php'>Go to Login</a>";
?>