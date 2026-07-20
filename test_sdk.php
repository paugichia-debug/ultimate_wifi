<?php
require_once 'vendor/autoload.php';

echo "Testing SDK...<br>";

if (class_exists('\\Bennito254\\RouterOS\\Client')) {
    echo "✅ SDK is working!";
} else {
    echo "❌ SDK not found.";
}
?>