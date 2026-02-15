<?php
// ============================================
// DATABASE CONFIGURATION
// ============================================
// INSTRUCTIONS:
// 1. Find your MySQL credentials from your hosting provider (cPanel, etc.)
// 2. Replace the values below with YOUR database information
// ============================================

// Database Host (usually 'localhost' for most hosting)
define('DB_HOST', 'localhost');

// MySQL Username (from your hosting control panel)
define('DB_USER', 'u538558927_pulseuser');  // CHANGE THIS to your MySQL username

// MySQL Password (from your hosting control panel)
define('DB_PASS', 'Perevettep2#');  // CHANGE THIS to your MySQL password

// Database Name (create one in cPanel if needed, or use existing)
define('DB_NAME', 'u538558927_pulsebank');  // CHANGE THIS to your actual MySQL database name

// ============================================
// DO NOT EDIT BELOW THIS LINE
// ============================================

// Create database connection
function getDBConnection() {
    // Set connection timeout
    ini_set('default_socket_timeout', 5);
    
    // Try to connect
    @$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        $error = $conn->connect_error;
        $errno = $conn->connect_errno;
        
        // Show detailed error message
        $errorMessage = "
            <!DOCTYPE html>
            <html>
            <head>
                <title>Database Connection Error</title>
                <style>
                    body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
                    .error-box { background: #f8d7da; border: 2px solid #f5c6cb; border-radius: 8px; padding: 20px; margin: 20px 0; }
                    h2 { color: #721c24; margin-top: 0; }
                    p, li { color: #721c24; }
                    code { background: #fff; padding: 2px 6px; border-radius: 3px; }
                    .solution { background: #fff3cd; border: 1px solid #ffc107; border-radius: 5px; padding: 15px; margin: 15px 0; }
                </style>
            </head>
            <body>
                <div class='error-box'>
                    <h2>❌ Database Connection Error</h2>
                    <p><strong>Error Code:</strong> $errno</p>
                    <p><strong>Error Message:</strong> $error</p>
                    <p><strong>Configuration Used:</strong></p>
                    <ul>
                        <li>Host: " . htmlspecialchars(DB_HOST) . "</li>
                        <li>User: " . htmlspecialchars(DB_USER) . "</li>
                        <li>Database: " . htmlspecialchars(DB_NAME) . "</li>
                        <li>Password: " . (empty(DB_PASS) ? '(empty)' : '***') . "</li>
                    </ul>";
        
        // Provide specific solutions based on error
        if ($errno == 1045) {
            $errorMessage .= "
                    <div class='solution'>
                        <h3>🔐 Access Denied (Error 1045)</h3>
                        <p><strong>This means your username or password is wrong.</strong></p>
                        <p><strong>Solutions:</strong></p>
                        <ol>
                            <li>Double-check your MySQL username in cPanel</li>
                            <li>Double-check your MySQL password (watch for typos)</li>
                            <li>Make sure the user has permission to access the database</li>
                            <li>In cPanel, go to MySQL Databases → Add User to Database → Check ALL PRIVILEGES</li>
                        </ol>
                    </div>";
        } elseif ($errno == 1049) {
            $errorMessage .= "
                    <div class='solution'>
                        <h3>📊 Unknown Database (Error 1049)</h3>
                        <p><strong>This means the database name is wrong or doesn't exist.</strong></p>
                        <p><strong>Solutions:</strong></p>
                        <ol>
                            <li>Go to cPanel → MySQL Databases</li>
                            <li>Check the exact database name (including prefix)</li>
                            <li>Create the database if it doesn't exist</li>
                            <li>Update <code>config/database.php</code> with the correct name</li>
                        </ol>
                    </div>";
        } elseif ($errno == 2002 || $errno == 2003) {
            $errorMessage .= "
                    <div class='solution'>
                        <h3>🌐 Cannot Connect to Server (Error $errno)</h3>
                        <p><strong>This means PHP cannot reach the MySQL server.</strong></p>
                        <p><strong>Solutions:</strong></p>
                        <ol>
                            <li>Check if host is correct (usually 'localhost')</li>
                            <li>Some hosts use different host names - check with your hosting support</li>
                            <li>MySQL service might not be running - contact hosting support</li>
                        </ol>
                    </div>";
        }
        
        $errorMessage .= "
                    <p><strong>📝 Next Steps:</strong></p>
                    <ol>
                        <li>Open <code>config/database.php</code> in a text editor</li>
                        <li>Verify all credentials match what's in cPanel</li>
                        <li>Upload <code>test-connection.php</code> to your server for detailed testing</li>
                        <li>Contact your hosting support if credentials are correct but still not working</li>
                    </ol>
                </div>
            </body>
            </html>";
        
        die($errorMessage);
    }
    
    // Set charset to UTF-8
    $conn->set_charset("utf8mb4");
    
    return $conn;
}

// Create database and tables if they don't exist
function setupDatabase() {
    // First, try to connect without database name
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
    
    if ($conn->connect_error) {
        return false; // Can't connect at all
    }
    
    // Create database if it doesn't exist
    $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    $conn->query($sql);
    $conn->close();
    
    // Now connect to the database
    $conn = getDBConnection();
    
    // Create users table
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        firstName VARCHAR(100) NOT NULL,
        lastName VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        phone VARCHAR(20),
        accountNumber VARCHAR(20) UNIQUE,
        accountType ENUM('checking', 'savings', 'business') DEFAULT 'checking',
        balance DECIMAL(15,2) DEFAULT 0.00,
        savingsBalance DECIMAL(15,2) DEFAULT 0.00,
        role ENUM('user', 'admin') DEFAULT 'user',
        createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_email (email),
        INDEX idx_accountNumber (accountNumber)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $conn->query($sql);
    
    // Create transactions table
    $sql = "CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        userId INT NOT NULL,
        type ENUM('deposit', 'withdrawal', 'transfer', 'payment') NOT NULL,
        amount DECIMAL(15,2) NOT NULL,
        description TEXT,
        balance DECIMAL(15,2) NOT NULL,
        date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (userId) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_userId (userId),
        INDEX idx_date (date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $conn->query($sql);
    
    // Create pending_deposits table for admin approval
    $sql = "CREATE TABLE IF NOT EXISTS pending_deposits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        userId INT NOT NULL,
        amount DECIMAL(15,2) NOT NULL,
        accountType ENUM('checking', 'savings') DEFAULT 'checking',
        description TEXT,
        status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
        createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        approvedAt TIMESTAMP NULL,
        approvedBy INT NULL,
        FOREIGN KEY (userId) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_userId (userId),
        INDEX idx_status (status),
        INDEX idx_createdAt (createdAt)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $conn->query($sql);
    
    // Create default admin user if doesn't exist
    $checkAdmin = $conn->query("SELECT id FROM users WHERE email = 'admin@pulsebank.com'");
    if ($checkAdmin->num_rows == 0) {
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $accountNumber = 'PULSE' . rand(1000000000, 9999999999);
        $sql = "INSERT INTO users (firstName, lastName, email, password, accountNumber, role) 
                VALUES ('Admin', 'User', 'admin@pulsebank.com', ?, ?, 'admin')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $hashedPassword, $accountNumber);
        $stmt->execute();
        $stmt->close();
    }
    
    $conn->close();
    return true;
}

// Auto-setup will happen when API files are accessed
// Or run setup-database.php manually for setup
