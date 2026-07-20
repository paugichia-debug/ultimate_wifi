<?php
require_once 'config/database.php';

$stmt = $pdo->query("SELECT id, username, password FROM admin");
$admin = $stmt->fetch();

echo "<pre>";
print_r($admin);
echo "</pre>";
?>