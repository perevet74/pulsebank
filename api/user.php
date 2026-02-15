<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

session_start();
require_once __DIR__ . '/../config/database.php';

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
        // Setup failed
    }
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Handle direct access (no action parameter)
if (empty($action)) {
    http_response_code(400);
    echo json_encode([
        'error' => true, 
        'message' => 'API endpoint - action parameter required',
        'usage' => 'This API endpoint should be called from the frontend application, not accessed directly in browser.',
        'example' => 'Use: ?action=dashboard, ?action=deposit, etc.'
    ]);
    exit;
}

// Check authentication for protected endpoints
if (!isset($_SESSION['userId'])) {
    http_response_code(401);
    echo json_encode([
        'error' => true,
        'message' => 'Authentication required',
        'details' => 'Please login first to access this endpoint',
        'status' => 'unauthorized'
    ]);
    exit;
}

$userId = $_SESSION['userId'];

$conn = getDBConnection();

if ($method === 'GET' && $action === 'dashboard') {
    // Check if user is admin trying to access user dashboard - redirect them
    if (isset($_SESSION['userRole']) && $_SESSION['userRole'] === 'admin') {
        http_response_code(403);
        echo json_encode([
            'error' => true,
            'message' => 'Admins should use admin dashboard',
            'redirect' => 'admin-dashboard.html'
        ]);
        $conn->close();
        exit;
    }
    
    $stmt = $conn->prepare("SELECT id, firstName, lastName, email, accountNumber, balance, savingsBalance, accountType, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['error' => true, 'message' => 'User not found']);
        $conn->close();
        exit;
    }
    
    // Get recent transactions (only for this user)
    $stmt = $conn->prepare("SELECT * FROM transactions WHERE userId = ? ORDER BY date DESC LIMIT 10");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $user['transactions'] = $transactions;
    
    echo json_encode(['user' => $user]);
    $conn->close();
    exit;
}

if ($method === 'POST' && $action === 'deposit') {
    $data = json_decode(file_get_contents('php://input'), true);
    $amount = floatval($data['amount'] ?? 0);
    $accountType = $data['accountType'] ?? 'checking';
    $description = trim($data['description'] ?? 'Deposit request');
    
    if ($amount <= 0) {
        http_response_code(400);
        echo json_encode(['error' => true, 'message' => 'Invalid amount']);
        $conn->close();
        exit;
    }
    
    // Create pending deposit (requires admin approval)
    $stmt = $conn->prepare("INSERT INTO pending_deposits (userId, amount, accountType, description, status) VALUES (?, ?, ?, ?, 'pending')");
    $stmt->bind_param("idss", $userId, $amount, $accountType, $description);
    
    if ($stmt->execute()) {
        $pendingId = $conn->insert_id;
        echo json_encode([
            'success' => true,
            'message' => 'Deposit request submitted successfully. Waiting for admin approval.',
            'pendingId' => $pendingId,
            'status' => 'pending'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => true, 'message' => 'Failed to submit deposit request']);
    }
    
    $stmt->close();
    $conn->close();
    exit;
}

// Get pending deposits for user
if ($method === 'GET' && $action === 'pending-deposits') {
    $stmt = $conn->prepare("SELECT * FROM pending_deposits WHERE userId = ? ORDER BY createdAt DESC");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $pending = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode(['pendingDeposits' => $pending]);
    $conn->close();
    exit;
}

if ($method === 'POST' && $action === 'withdraw') {
    $data = json_decode(file_get_contents('php://input'), true);
    $amount = floatval($data['amount'] ?? 0);
    $accountType = $data['accountType'] ?? 'checking';
    
    if ($amount <= 0) {
        http_response_code(400);
        echo json_encode(['message' => 'Invalid amount']);
        $conn->close();
        exit;
    }
    
    // Get current balance
    $stmt = $conn->prepare("SELECT balance, savingsBalance FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    $currentBalance = $accountType === 'savings' ? $user['savingsBalance'] : $user['balance'];
    
    if ($currentBalance < $amount) {
        http_response_code(400);
        echo json_encode(['message' => 'Insufficient funds']);
        $conn->close();
        exit;
    }
    
    if ($accountType === 'savings') {
        $newBalance = $user['savingsBalance'] - $amount;
        $stmt = $conn->prepare("UPDATE users SET savingsBalance = ? WHERE id = ?");
        $stmt->bind_param("di", $newBalance, $userId);
        $description = 'Savings Withdrawal';
    } else {
        $newBalance = $user['balance'] - $amount;
        $stmt = $conn->prepare("UPDATE users SET balance = ? WHERE id = ?");
        $stmt->bind_param("di", $newBalance, $userId);
        $description = 'Withdrawal';
    }
    
    $stmt->execute();
    
    // Add transaction
    $stmt = $conn->prepare("INSERT INTO transactions (userId, type, amount, description, balance) VALUES (?, 'withdrawal', ?, ?, ?)");
    $stmt->bind_param("idsd", $userId, $amount, $description, $newBalance);
    $stmt->execute();
    
    echo json_encode([
        'message' => 'Withdrawal successful',
        'balance' => $newBalance
    ]);
    
    $conn->close();
    exit;
}

if ($method === 'POST' && $action === 'transfer') {
    $data = json_decode(file_get_contents('php://input'), true);
    $amount = floatval($data['amount'] ?? 0);
    $toAccountNumber = $data['toAccountNumber'] ?? '';
    $fromAccountType = $data['fromAccountType'] ?? 'checking';
    
    if ($amount <= 0 || empty($toAccountNumber)) {
        http_response_code(400);
        echo json_encode(['message' => 'Invalid amount or account number']);
        $conn->close();
        exit;
    }
    
    // Get sender balance
    $stmt = $conn->prepare("SELECT balance, savingsBalance, accountNumber FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $fromUser = $stmt->get_result()->fetch_assoc();
    
    $currentBalance = $fromAccountType === 'savings' ? $fromUser['savingsBalance'] : $fromUser['balance'];
    
    if ($currentBalance < $amount) {
        http_response_code(400);
        echo json_encode(['message' => 'Insufficient funds']);
        $conn->close();
        exit;
    }
    
    // Get recipient
    $stmt = $conn->prepare("SELECT id, balance FROM users WHERE accountNumber = ?");
    $stmt->bind_param("s", $toAccountNumber);
    $stmt->execute();
    $toUser = $stmt->get_result()->fetch_assoc();
    
    if (!$toUser) {
        http_response_code(404);
        echo json_encode(['message' => 'Recipient account not found']);
        $conn->close();
        exit;
    }
    
    // Update sender balance
    if ($fromAccountType === 'savings') {
        $newFromBalance = $fromUser['savingsBalance'] - $amount;
        $stmt = $conn->prepare("UPDATE users SET savingsBalance = ? WHERE id = ?");
        $stmt->bind_param("di", $newFromBalance, $userId);
    } else {
        $newFromBalance = $fromUser['balance'] - $amount;
        $stmt = $conn->prepare("UPDATE users SET balance = ? WHERE id = ?");
        $stmt->bind_param("di", $newFromBalance, $userId);
    }
    $stmt->execute();
    
    // Update recipient balance
    $newToBalance = $toUser['balance'] + $amount;
    $stmt = $conn->prepare("UPDATE users SET balance = ? WHERE id = ?");
    $stmt->bind_param("di", $newToBalance, $toUser['id']);
    $stmt->execute();
    
    // Add transactions
    $description = "Transfer to $toAccountNumber";
    $stmt = $conn->prepare("INSERT INTO transactions (userId, type, amount, description, balance) VALUES (?, 'transfer', ?, ?, ?)");
    $stmt->bind_param("idsd", $userId, $amount, $description, $newFromBalance);
    $stmt->execute();
    
    $description = "Transfer from {$fromUser['accountNumber']}";
    $stmt = $conn->prepare("INSERT INTO transactions (userId, type, amount, description, balance) VALUES (?, 'deposit', ?, ?, ?)");
    $stmt->bind_param("idsd", $toUser['id'], $amount, $description, $newToBalance);
    $stmt->execute();
    
    echo json_encode([
        'message' => 'Transfer successful',
        'balance' => $newFromBalance
    ]);
    
    $conn->close();
    exit;
}

if ($method === 'GET' && $action === 'transactions') {
    $stmt = $conn->prepare("SELECT * FROM transactions WHERE userId = ? ORDER BY date DESC");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode(['transactions' => $transactions]);
    $conn->close();
    exit;
}

http_response_code(404);
echo json_encode(['message' => 'Endpoint not found']);

