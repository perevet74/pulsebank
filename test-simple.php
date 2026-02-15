<?php
// Simple one-line test
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'config/database.php';
try {
    $conn = getDBConnection();
    echo "SUCCESS: Database connection works!";
    $conn->close();
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>

