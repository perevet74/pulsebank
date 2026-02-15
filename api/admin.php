<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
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
        'message' => 'Admin API endpoint - action parameter required',
        'usage' => 'This API endpoint should be called from the admin dashboard, not accessed directly in browser.',
        'example' => 'Use: ?action=dashboard, ?action=users, etc.'
    ]);
    exit;
}

// Check authentication and admin role
if (!isset($_SESSION['userId'])) {
    http_response_code(401);
    echo json_encode([
        'error' => true,
        'message' => 'Authentication required',
        'details' => 'Please login as admin to access this endpoint',
        'status' => 'unauthorized'
    ]);
    exit;
}

if ($_SESSION['userRole'] !== 'admin') {
    http_response_code(403);
    echo json_encode([
        'error' => true,
        'message' => 'Access denied',
        'details' => 'Admin privileges required',
        'status' => 'forbidden'
    ]);
    exit;
}

$conn = getDBConnection();

if ($method === 'GET' && $action === 'users') {
    $result = $conn->query("SELECT id, firstName, lastName, email, accountNumber, balance, savingsBalance, accountType, role, createdAt FROM users ORDER BY createdAt DESC");
    $users = $result->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode(['users' => $users]);
    $conn->close();
    exit;
}

if ($method === 'GET' && $action === 'dashboard') {
    // Get stats
    $totalUsers = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
    $totalBalance = $conn->query("SELECT SUM(balance) as total FROM users")->fetch_assoc()['total'] ?? 0;
    $totalSavings = $conn->query("SELECT SUM(savingsBalance) as total FROM users")->fetch_assoc()['total'] ?? 0;
    
    // Get recent users
    $result = $conn->query("SELECT id, firstName, lastName, email, accountNumber, balance, savingsBalance, createdAt FROM users ORDER BY createdAt DESC LIMIT 10");
    $recentUsers = $result->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode([
        'stats' => [
            'totalUsers' => (int)$totalUsers,
            'totalBalance' => floatval($totalBalance),
            'totalSavings' => floatval($totalSavings),
            'totalAssets' => floatval($totalBalance) + floatval($totalSavings)
        ],
        'recentUsers' => $recentUsers
    ]);
    
    $conn->close();
    exit;
}

if ($method === 'GET' && $action === 'user') {
    $userId = $_GET['id'] ?? 0;
    $stmt = $conn->prepare("SELECT id, firstName, lastName, email, accountNumber, balance, savingsBalance, accountType, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['message' => 'User not found']);
        $conn->close();
        exit;
    }
    
    echo json_encode(['user' => $user]);
    $conn->close();
    exit;
}

if ($method === 'PUT' && $action === 'user') {
    $userId = $_GET['id'] ?? 0;
    $data = json_decode(file_get_contents('php://input'), true);
    
    $updates = [];
    $params = [];
    $types = '';
    
    if (isset($data['balance'])) {
        $updates[] = "balance = ?";
        $params[] = floatval($data['balance']);
        $types .= 'd';
    }
    
    if (isset($data['savingsBalance'])) {
        $updates[] = "savingsBalance = ?";
        $params[] = floatval($data['savingsBalance']);
        $types .= 'd';
    }
    
    if (isset($data['role'])) {
        $updates[] = "role = ?";
        $params[] = $data['role'];
        $types .= 's';
    }
    
    if (empty($updates)) {
        http_response_code(400);
        echo json_encode(['message' => 'No fields to update']);
        $conn->close();
        exit;
    }
    
    $params[] = $userId;
    $types .= 'i';
    
    $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    
    // Get updated user
    $stmt = $conn->prepare("SELECT id, firstName, lastName, email, accountNumber, balance, savingsBalance, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    echo json_encode(['message' => 'User updated successfully', 'user' => $user]);
    $conn->close();
    exit;
}

if ($method === 'DELETE' && $action === 'user') {
    $userId = $_GET['id'] ?? 0;
    
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    
    if ($stmt->execute()) {
        echo json_encode(['message' => 'User deleted successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['message' => 'Failed to delete user']);
    }
    
    $conn->close();
    exit;
}

// Get all transactions (activity monitoring)
if ($method === 'GET' && $action === 'transactions') {
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 100;
    $userId = $_GET['userId'] ?? null;
    
    if ($userId) {
        $stmt = $conn->prepare("SELECT t.*, u.firstName, u.lastName, u.email, u.accountNumber FROM transactions t JOIN users u ON t.userId = u.id WHERE t.userId = ? ORDER BY t.date DESC LIMIT ?");
        $stmt->bind_param("ii", $userId, $limit);
    } else {
        $stmt = $conn->prepare("SELECT t.*, u.firstName, u.lastName, u.email, u.accountNumber FROM transactions t JOIN users u ON t.userId = u.id ORDER BY t.date DESC LIMIT ?");
        $stmt->bind_param("i", $limit);
    }
    
    $stmt->execute();
    $transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode(['transactions' => $transactions]);
    $conn->close();
    exit;
}

// Admin balance operations (add/debit funds)
if ($method === 'POST' && $action === 'balance') {
    $data = json_decode(file_get_contents('php://input'), true);
    $userId = intval($data['userId'] ?? 0);
    $amount = floatval($data['amount'] ?? 0);
    $operation = $data['operation'] ?? 'add'; // 'add' or 'debit'
    $accountType = $data['accountType'] ?? 'checking'; // 'checking' or 'savings'
    $description = trim($data['description'] ?? 'Admin adjustment');
    
    if ($userId <= 0 || $amount <= 0) {
        http_response_code(400);
        echo json_encode(['error' => true, 'message' => 'Invalid user ID or amount']);
        $conn->close();
        exit;
    }
    
    // Get current user balance
    $stmt = $conn->prepare("SELECT id, firstName, lastName, accountNumber, balance, savingsBalance FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['error' => true, 'message' => 'User not found']);
        $conn->close();
        exit;
    }
    
    // Calculate new balance
    if ($accountType === 'savings') {
        $currentBalance = floatval($user['savingsBalance']);
        if ($operation === 'add') {
            $newBalance = $currentBalance + $amount;
        } else {
            $newBalance = $currentBalance - $amount;
            if ($newBalance < 0) {
                http_response_code(400);
                echo json_encode(['error' => true, 'message' => 'Insufficient funds for debit operation']);
                $conn->close();
                exit;
            }
        }
        $stmt = $conn->prepare("UPDATE users SET savingsBalance = ? WHERE id = ?");
    } else {
        $currentBalance = floatval($user['balance']);
        if ($operation === 'add') {
            $newBalance = $currentBalance + $amount;
        } else {
            $newBalance = $currentBalance - $amount;
            if ($newBalance < 0) {
                http_response_code(400);
                echo json_encode(['error' => true, 'message' => 'Insufficient funds for debit operation']);
                $conn->close();
                exit;
            }
        }
        $stmt = $conn->prepare("UPDATE users SET balance = ? WHERE id = ?");
    }
    
    $stmt->bind_param("di", $newBalance, $userId);
    $stmt->execute();
    
    // Record transaction
    $transactionType = $operation === 'add' ? 'deposit' : 'withdrawal';
    $adminDescription = "Admin " . ($operation === 'add' ? 'Credit' : 'Debit') . ": " . $description;
    $stmt = $conn->prepare("INSERT INTO transactions (userId, type, amount, description, balance) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("isdsd", $userId, $transactionType, $amount, $adminDescription, $newBalance);
    $stmt->execute();
    
    // Get updated user
    $stmt = $conn->prepare("SELECT id, firstName, lastName, email, accountNumber, balance, savingsBalance FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $updatedUser = $stmt->get_result()->fetch_assoc();
    
    echo json_encode([
        'success' => true,
        'message' => ucfirst($operation) . ' operation successful',
        'user' => $updatedUser,
        'operation' => $operation,
        'amount' => $amount,
        'newBalance' => $newBalance
    ]);
    
    $conn->close();
    exit;
}

// Generate/assign account number
if ($method === 'POST' && $action === 'account-number') {
    $data = json_decode(file_get_contents('php://input'), true);
    $userId = intval($data['userId'] ?? 0);
    $accountNumber = trim($data['accountNumber'] ?? '');
    
    if ($userId <= 0) {
        http_response_code(400);
        echo json_encode(['error' => true, 'message' => 'Invalid user ID']);
        $conn->close();
        exit;
    }
    
    // If no account number provided, generate one
    if (empty($accountNumber)) {
        $accountNumber = 'PULSE' . rand(1000000000, 9999999999);
        
        // Ensure uniqueness
        $stmt = $conn->prepare("SELECT id FROM users WHERE accountNumber = ?");
        $stmt->bind_param("s", $accountNumber);
        $stmt->execute();
        while ($stmt->get_result()->num_rows > 0) {
            $accountNumber = 'PULSE' . rand(1000000000, 9999999999);
            $stmt->bind_param("s", $accountNumber);
            $stmt->execute();
        }
    } else {
        // Check if account number already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE accountNumber = ? AND id != ?");
        $stmt->bind_param("si", $accountNumber, $userId);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            http_response_code(400);
            echo json_encode(['error' => true, 'message' => 'Account number already exists']);
            $conn->close();
            exit;
        }
    }
    
    // Update user account number
    $stmt = $conn->prepare("UPDATE users SET accountNumber = ? WHERE id = ?");
    $stmt->bind_param("si", $accountNumber, $userId);
    $stmt->execute();
    
    // Get updated user
    $stmt = $conn->prepare("SELECT id, firstName, lastName, email, accountNumber, balance, savingsBalance FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    echo json_encode([
        'success' => true,
        'message' => 'Account number assigned successfully',
        'user' => $user,
        'accountNumber' => $accountNumber
    ]);
    
    $conn->close();
    exit;
}

// Get user transactions
if ($method === 'GET' && $action === 'user-transactions') {
    $userId = intval($_GET['userId'] ?? 0);
    
    if ($userId <= 0) {
        http_response_code(400);
        echo json_encode(['error' => true, 'message' => 'Invalid user ID']);
        $conn->close();
        exit;
    }
    
    $stmt = $conn->prepare("SELECT * FROM transactions WHERE userId = ? ORDER BY date DESC LIMIT 50");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode(['transactions' => $transactions]);
    $conn->close();
    exit;
}

// Get pending deposits (for admin approval)
if ($method === 'GET' && $action === 'pending-deposits') {
    $stmt = $conn->prepare("SELECT pd.*, u.firstName, u.lastName, u.email, u.accountNumber 
                            FROM pending_deposits pd 
                            JOIN users u ON pd.userId = u.id 
                            WHERE pd.status = 'pending' 
                            ORDER BY pd.createdAt DESC");
    $stmt->execute();
    $pending = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode(['pendingDeposits' => $pending]);
    $conn->close();
    exit;
}

// Approve deposit
if ($method === 'POST' && $action === 'approve-deposit') {
    $data = json_decode(file_get_contents('php://input'), true);
    $pendingId = intval($data['pendingId'] ?? 0);
    
    if ($pendingId <= 0) {
        http_response_code(400);
        echo json_encode(['error' => true, 'message' => 'Invalid deposit ID']);
        $conn->close();
        exit;
    }
    
    // Get pending deposit
    $stmt = $conn->prepare("SELECT pd.*, u.balance, u.savingsBalance FROM pending_deposits pd JOIN users u ON pd.userId = u.id WHERE pd.id = ? AND pd.status = 'pending'");
    $stmt->bind_param("i", $pendingId);
    $stmt->execute();
    $pending = $stmt->get_result()->fetch_assoc();
    
    if (!$pending) {
        http_response_code(404);
        echo json_encode(['error' => true, 'message' => 'Pending deposit not found']);
        $conn->close();
        exit;
    }
    
    // Update user balance
    if ($pending['accountType'] === 'savings') {
        $newBalance = floatval($pending['savingsBalance']) + floatval($pending['amount']);
        $stmt = $conn->prepare("UPDATE users SET savingsBalance = ? WHERE id = ?");
        $stmt->bind_param("di", $newBalance, $pending['userId']);
        $description = 'Savings Deposit';
    } else {
        $newBalance = floatval($pending['balance']) + floatval($pending['amount']);
        $stmt = $conn->prepare("UPDATE users SET balance = ? WHERE id = ?");
        $stmt->bind_param("di", $newBalance, $pending['userId']);
        $description = 'Deposit';
    }
    $stmt->execute();
    
    // Add transaction
    $stmt = $conn->prepare("INSERT INTO transactions (userId, type, amount, description, balance) VALUES (?, 'deposit', ?, ?, ?)");
    $desc = $pending['description'] ?: $description;
    $stmt->bind_param("idsd", $pending['userId'], $pending['amount'], $desc, $newBalance);
    $stmt->execute();
    
    // Update pending deposit status
    $adminId = $_SESSION['userId'];
    $stmt = $conn->prepare("UPDATE pending_deposits SET status = 'approved', approvedAt = NOW(), approvedBy = ? WHERE id = ?");
    $stmt->bind_param("ii", $adminId, $pendingId);
    $stmt->execute();
    
    echo json_encode([
        'success' => true,
        'message' => 'Deposit approved successfully',
        'newBalance' => $newBalance
    ]);
    
    $conn->close();
    exit;
}

// Reject deposit
if ($method === 'POST' && $action === 'reject-deposit') {
    $data = json_decode(file_get_contents('php://input'), true);
    $pendingId = intval($data['pendingId'] ?? 0);
    $reason = trim($data['reason'] ?? 'Deposit rejected by admin');
    
    if ($pendingId <= 0) {
        http_response_code(400);
        echo json_encode(['error' => true, 'message' => 'Invalid deposit ID']);
        $conn->close();
        exit;
    }
    
    // Update pending deposit status
    $adminId = $_SESSION['userId'];
    $stmt = $conn->prepare("UPDATE pending_deposits SET status = 'rejected', description = CONCAT(description, ' - REJECTED: ', ?), approvedBy = ? WHERE id = ? AND status = 'pending'");
    $stmt->bind_param("sii", $reason, $adminId, $pendingId);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Deposit rejected successfully'
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => true, 'message' => 'Pending deposit not found or already processed']);
    }
    
    $conn->close();
    exit;
}

http_response_code(404);
echo json_encode(['message' => 'Endpoint not found']);

