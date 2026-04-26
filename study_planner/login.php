<?php
// login.php
// Accepts POST: email, password
// Supports BOTH password formats:
//   - bcrypt ($2y$...) used by the mobile app via password_hash()
//   - SHA-256 used by the web version via hash('sha256', ...)
// This means mobile and web accounts both work with this single endpoint.

header('Content-Type: application/json');
require_once 'db.php';

file_put_contents("debug.txt", "API HIT: login\n", FILE_APPEND);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$email    = trim($_POST['email']    ?? '');
$password = trim($_POST['password'] ?? '');

if (!$email || !$password) {
    echo json_encode(['status' => 'error', 'message' => 'Missing fields']);
    exit;
}

// Fetch the stored password hash and user details
$stmt = $conn->prepare('SELECT id, full_name, password FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $stored  = $row['password'];
    $matched = false;

    if (strpos($stored, '$2y$') === 0 || strpos($stored, '$2a$') === 0) {
        // Mobile app: bcrypt (PHP password_hash / PASSWORD_BCRYPT)
        $matched = password_verify($password, $stored);

    } elseif (strlen($stored) === 64 && ctype_xdigit($stored)) {
        // Web version: SHA-256 (64-char hex string)
        $matched = hash_equals($stored, hash('sha256', $password));

    } else {
        // Legacy / plain-text fallback (e.g. old test accounts)
        $matched = ($stored === $password);
    }

    if ($matched) {
        // Auto-upgrade plain-text passwords to SHA-256 on first login
        if (strpos($stored, '$2y$') !== 0 && strpos($stored, '$2a$') !== 0 && strlen($stored) !== 64) {
            $upgraded = hash('sha256', $password);
            $upStmt   = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
            $upStmt->bind_param('si', $upgraded, $row['id']);
            $upStmt->execute();
            $upStmt->close();
        }

        echo json_encode([
            'status'    => 'success',
            'user_id'   => $row['id'],
            'full_name' => $row['full_name']
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid credentials']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'User not found']);
}

$stmt->close();
$conn->close();
?>