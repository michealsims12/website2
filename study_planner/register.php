<?php
// register.php
// Accepts POST: full_name, email, password
// Hashes password with SHA-256 and inserts into users table
// Prevents duplicate emails
// Returns JSON with status and user info
// Shared between web and mobile — do not change field names

header('Content-Type: application/json');
require_once 'db.php';

// Debug log (remove in production)
file_put_contents("debug.txt", "API HIT: register\n", FILE_APPEND);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$full_name = trim($_POST['full_name'] ?? '');
$email     = trim($_POST['email']     ?? '');
$password  = trim($_POST['password']  ?? '');

if (!$full_name || !$email || !$password) {
    echo json_encode(['status' => 'error', 'message' => 'Missing fields']);
    exit;
}

$hashed_password = hash('sha256', $password);

// Check for duplicate email
$stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    echo json_encode(['status' => 'error', 'message' => 'Email already exists']);
    $stmt->close();
    $conn->close();
    exit;
}
$stmt->close();

// Insert new user
$stmt = $conn->prepare('INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)');
$stmt->bind_param('sss', $full_name, $email, $hashed_password);

if ($stmt->execute()) {
    $new_id = $stmt->insert_id;
    echo json_encode([
        'status'    => 'success',
        'user_id'   => $new_id,       // 'user_id' key for web + mobile consistency
        'full_name' => $full_name
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Registration failed']);
}

$stmt->close();
$conn->close();
?>