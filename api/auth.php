<?php
// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set proper headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database config
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/email.php';

// Auto-setup database on first API call (if not already done)
if (!isset($_SESSION['db_setup_done'])) {
    try {
        $testConn = @new mysqli(DB_HOST, DB_USER, DB_PASS);
        if (!$testConn->connect_error) {
            setupDatabase();
            $_SESSION['db_setup_done'] = true;
        }
        if (isset($testConn)) @$testConn->close();
    } catch (Exception $e) {
        // Setup failed, will show error when trying to use database
    }
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// If no action specified, return helpful error
if (empty($action)) {
    http_response_code(400);
    echo json_encode([
        'error' => true, 
        'message' => 'Authentication API endpoint',
        'usage' => 'This API endpoint should be called from the frontend application, not accessed directly in browser.',
        'available_actions' => [
            'register' => 'POST - Register new user',
            'login' => 'POST - Login user',
            'logout' => 'POST - Logout user'
        ],
        'example' => 'Use: ?action=login, ?action=register, etc.'
    ]);
    exit;
}

if ($method === 'POST' && $action === 'register') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Fallback to POST data if JSON not available
    if (!$data) {
        $data = $_POST;
    }
    
    $firstName = trim($data['firstName'] ?? '');
    $lastName = trim($data['lastName'] ?? '');
    $email = strtolower(trim($data['email'] ?? ''));
    $password = $data['password'] ?? '';
    $phone = trim($data['phone'] ?? '');
    $accountType = $data['accountType'] ?? 'checking';
    
    // Validation
    if (empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
        http_response_code(400);
        echo json_encode(['error' => true, 'message' => 'All required fields must be filled']);
        exit;
    }
    
    if (strlen($password) < 6) {
        http_response_code(400);
        echo json_encode(['error' => true, 'message' => 'Password must be at least 6 characters']);
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['error' => true, 'message' => 'Invalid email address']);
        exit;
    }
    
    try {
        $conn = getDBConnection();
        
        // Check if user exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            http_response_code(400);
            echo json_encode(['error' => true, 'message' => 'User already exists']);
            $conn->close();
            exit;
        }
        $stmt->close();
        
        // Generate account number
        $accountNumber = 'PULSE' . rand(1000000000, 9999999999);
        
        // Check if account number exists (very unlikely, but check anyway)
        $stmt = $conn->prepare("SELECT id FROM users WHERE accountNumber = ?");
        $stmt->bind_param("s", $accountNumber);
        $stmt->execute();
        while ($stmt->get_result()->num_rows > 0) {
            $accountNumber = 'PULSE' . rand(1000000000, 9999999999);
            $stmt->bind_param("s", $accountNumber);
            $stmt->execute();
        }
        $stmt->close();
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert user
        $stmt = $conn->prepare("INSERT INTO users (firstName, lastName, email, password, phone, accountNumber, accountType) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $firstName, $lastName, $email, $hashedPassword, $phone, $accountNumber, $accountType);
        
        if ($stmt->execute()) {
            $userId = $conn->insert_id;
            
            // Set session
            $_SESSION['userId'] = $userId;
            $_SESSION['userEmail'] = $email;
            $_SESSION['userRole'] = 'user';
            
            // Get user data
            $stmt = $conn->prepare("SELECT id, firstName, lastName, email, accountNumber, role FROM users WHERE id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            // Send welcome email (async - don't block registration)
            try {
                // Send email in background
                sendWelcomeEmail($user);
                $emailSent = true;
            } catch (Exception $e) {
                // Email sending failed, but registration is successful
                error_log("Email sending failed: " . $e->getMessage());
                $emailSent = false;
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Registration successful',
                'user' => $user,
                'emailSent' => $emailSent,
                'accountNumber' => $user['accountNumber']
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => true, 'message' => 'Registration failed: ' . $conn->error]);
        }
        
        $conn->close();
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => true, 'message' => 'Server error: ' . $e->getMessage()]);
    }
    exit;
}

if ($method === 'POST' && $action === 'login') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Fallback to POST data if JSON not available
    if (!$data) {
        $data = $_POST;
    }
    
    $email = strtolower(trim($data['email'] ?? ''));
    $accountNumber = trim($data['accountNumber'] ?? '');
    $password = $data['password'] ?? '';
    
    if (empty($password)) {
        http_response_code(400);
        echo json_encode(['error' => true, 'message' => 'Password is required']);
        exit;
    }
    
    if (empty($email) && empty($accountNumber)) {
        http_response_code(400);
        echo json_encode(['error' => true, 'message' => 'Email or Account Number is required']);
        exit;
    }
    
    try {
        $conn = getDBConnection();
        
        // Login with email OR account number
        if (!empty($accountNumber)) {
            $stmt = $conn->prepare("SELECT id, firstName, lastName, email, password, accountNumber, role FROM users WHERE accountNumber = ?");
            $stmt->bind_param("s", $accountNumber);
        } else {
            $stmt = $conn->prepare("SELECT id, firstName, lastName, email, password, accountNumber, role FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        
        if (!$user || !password_verify($password, $user['password'])) {
            http_response_code(400);
            echo json_encode(['error' => true, 'message' => 'Invalid credentials']);
            $conn->close();
            exit;
        }
        
        // Set session
        $_SESSION['userId'] = $user['id'];
        $_SESSION['userEmail'] = $user['email'];
        $_SESSION['userRole'] = $user['role'];
        $_SESSION['userFirstName'] = $user['firstName'];
        $_SESSION['userLastName'] = $user['lastName'];
        
        unset($user['password']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'user' => $user
        ]);
        
        $conn->close();
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => true, 'message' => 'Server error: ' . $e->getMessage()]);
    }
    exit;
}

if ($method === 'POST' && $action === 'logout') {
    session_destroy();
    echo json_encode(['success' => true, 'message' => 'Logged out successfully']);
    exit;
}

if ($method === 'GET' && $action === 'me') {
    if (!isset($_SESSION['userId'])) {
        http_response_code(401);
        echo json_encode(['error' => true, 'message' => 'Not authenticated']);
        exit;
    }
    
    try {
        $conn = getDBConnection();
        $userId = $_SESSION['userId'];
        
        $stmt = $conn->prepare("SELECT id, firstName, lastName, email, accountNumber, balance, savingsBalance, role FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($user) {
            echo json_encode(['success' => true, 'user' => $user]);
        } else {
            http_response_code(401);
            echo json_encode(['error' => true, 'message' => 'User not found']);
        }
        
        $conn->close();
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => true, 'message' => 'Server error: ' . $e->getMessage()]);
    }
    exit;
}

http_response_code(404);
echo json_encode(['error' => true, 'message' => 'Endpoint not found']);
