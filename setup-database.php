<?php
// Manual Database Setup Script
// Run this ONCE after configuring database credentials

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Database Setup</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        h1 { color: #333; }
    </style>
</head>
<body>
    <h1>Database Setup</h1>";

try {
    echo "<p>Testing connection...</p>";
    $conn = getDBConnection();
    echo "<div class='success'>✅ Connection successful!</div>";
    
    echo "<p>Setting up database and tables...</p>";
    setupDatabase();
    echo "<div class='success'>✅ Database setup complete!</div>";
    echo "<div class='success'><strong>✅ Your website is ready to use!</strong></div>";
    echo "<p><a href='index.html'>Go to Homepage</a></p>";
    
} catch (Exception $e) {
    echo "<div class='error'>";
    echo "<h2>❌ Setup Failed</h2>";
    echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Please check your database credentials in <code>config/database.php</code></p>";
    echo "</div>";
}

echo "</body></html>";
?>

