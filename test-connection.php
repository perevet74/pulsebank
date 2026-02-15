<?php
// Test Database Connection - Shows detailed error messages
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Connection Test</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
        pre { background: #fff; padding: 10px; border-radius: 5px; overflow-x: auto; }
        h1 { color: #333; }
        h2 { color: #555; margin-top: 20px; }
    </style>
</head>
<body>
    <h1>🔍 Database Connection Test</h1>
    
    <?php
    // Check if config file exists
    if (!file_exists('config/database.php')) {
        echo '<div class="error">';
        echo '<h2>❌ Error: config/database.php not found!</h2>';
        echo '<p>Make sure the file exists in the config/ folder.</p>';
        echo '</div>';
        exit;
    }
    
    echo '<div class="success">✅ Config file found!</div>';
    
    // Load config
    require_once 'config/database.php';
    
    echo '<div class="info">';
    echo '<h2>Current Configuration:</h2>';
    echo '<pre>';
    echo 'Host: ' . DB_HOST . "\n";
    echo 'User: ' . DB_USER . "\n";
    echo 'Password: ' . (empty(DB_PASS) ? '(empty)' : str_repeat('*', strlen(DB_PASS))) . "\n";
    echo 'Database: ' . DB_NAME . "\n";
    echo '</pre>';
    echo '</div>';
    
    // Test 1: Connect to MySQL server (without database)
    echo '<h2>Test 1: MySQL Server Connection</h2>';
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
        
        if ($conn->connect_error) {
            echo '<div class="error">';
            echo '<h3>❌ Cannot connect to MySQL server</h3>';
            echo '<p><strong>Error:</strong> ' . $conn->connect_error . '</p>';
            echo '<h4>Possible causes:</h4>';
            echo '<ul>';
            echo '<li>Wrong username or password</li>';
            echo '<li>Wrong host (try "localhost" or check with your hosting)</li>';
            echo '<li>MySQL service not running</li>';
            echo '<li>User doesn\'t have permission to connect</li>';
            echo '</ul>';
            echo '</div>';
        } else {
            echo '<div class="success">';
            echo '<h3>✅ Successfully connected to MySQL server!</h3>';
            echo '<p>MySQL Version: ' . $conn->server_info . '</p>';
            echo '</div>';
            $conn->close();
        }
    } catch (Exception $e) {
        echo '<div class="error">';
        echo '<h3>❌ Connection Error</h3>';
        echo '<p><strong>Error:</strong> ' . $e->getMessage() . '</p>';
        echo '</div>';
    }
    
    // Test 2: Check if database exists
    echo '<h2>Test 2: Database Existence</h2>';
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
        
        if ($conn->connect_error) {
            echo '<div class="error">❌ Cannot test - server connection failed</div>';
        } else {
            $result = $conn->query("SHOW DATABASES LIKE '" . DB_NAME . "'");
            
            if ($result && $result->num_rows > 0) {
                echo '<div class="success">✅ Database "' . DB_NAME . '" exists!</div>';
            } else {
                echo '<div class="error">';
                echo '<h3>❌ Database "' . DB_NAME . '" does not exist!</h3>';
                echo '<p><strong>Solution:</strong></p>';
                echo '<ol>';
                echo '<li>Go to cPanel → MySQL Databases</li>';
                echo '<li>Create a new database named: <strong>' . DB_NAME . '</strong></li>';
                echo '<li>Note: On shared hosting, the actual name will include your cPanel username prefix</li>';
                echo '<li>Update config/database.php with the FULL database name</li>';
                echo '</ol>';
                echo '</div>';
            }
            $conn->close();
        }
    } catch (Exception $e) {
        echo '<div class="error">❌ Error: ' . $e->getMessage() . '</div>';
    }
    
    // Test 3: Connect to specific database
    echo '<h2>Test 3: Connect to Database</h2>';
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            echo '<div class="error">';
            echo '<h3>❌ Cannot connect to database "' . DB_NAME . '"</h3>';
            echo '<p><strong>Error:</strong> ' . $conn->connect_error . '</p>';
            
            if (strpos($conn->connect_error, 'Access denied') !== false) {
                echo '<h4>🔐 Access Denied - This means:</h4>';
                echo '<ul>';
                echo '<li>Username or password is incorrect</li>';
                echo '<li>User doesn\'t have permission to access this database</li>';
                echo '<li>On shared hosting, make sure user was added to database in cPanel</li>';
                echo '</ul>';
            } elseif (strpos($conn->connect_error, 'Unknown database') !== false) {
                echo '<h4>📊 Unknown Database - This means:</h4>';
                echo '<ul>';
                echo '<li>Database name is incorrect</li>';
                echo '<li>Database doesn\'t exist yet</li>';
                echo '<li>On shared hosting, database name usually includes cPanel username prefix</li>';
                echo '</ul>';
                echo '<p><strong>Example:</strong> If your cPanel username is "john", database name should be "john_pulse_bank" not just "pulse_bank"</p>';
            }
            
            echo '</div>';
        } else {
            echo '<div class="success">';
            echo '<h3>✅ Successfully connected to database!</h3>';
            
            // Test 4: Check tables
            echo '<h2>Test 4: Database Tables</h2>';
            $tables = $conn->query("SHOW TABLES");
            
            if ($tables) {
                $tableCount = $tables->num_rows;
                echo '<div class="success">';
                echo '<p>✅ Found ' . $tableCount . ' table(s):</p>';
                echo '<ul>';
                while ($row = $tables->fetch_array()) {
                    echo '<li>' . $row[0] . '</li>';
                }
                echo '</ul>';
                echo '</div>';
                
                if ($tableCount == 0) {
                    echo '<div class="info">';
                    echo '<p>ℹ️ Tables will be created automatically on first access to the website.</p>';
                    echo '</div>';
                }
            }
            
            echo '</div>';
            $conn->close();
        }
    } catch (Exception $e) {
        echo '<div class="error">';
        echo '<h3>❌ Connection Error</h3>';
        echo '<p><strong>Error:</strong> ' . $e->getMessage() . '</p>';
        echo '</div>';
    }
    
    // PHP Info
    echo '<h2>PHP Information</h2>';
    echo '<div class="info">';
    echo '<p><strong>PHP Version:</strong> ' . phpversion() . '</p>';
    echo '<p><strong>mysqli extension:</strong> ' . (extension_loaded('mysqli') ? '✅ Loaded' : '❌ Not loaded') . '</p>';
    echo '</div>';
    ?>
    
    <h2>📝 Next Steps</h2>
    <div class="info">
        <p>If you see any errors above:</p>
        <ol>
            <li><strong>Check your credentials</strong> in <code>config/database.php</code></li>
            <li><strong>Verify in cPanel:</strong> Go to MySQL Databases and check your database/user names</li>
            <li><strong>Shared hosting note:</strong> Database and user names usually include your cPanel username prefix</li>
            <li><strong>Contact hosting support</strong> if you can't find MySQL credentials</li>
        </ol>
    </div>
</body>
</html>

