<?php
// delete_session.php
// Accepts POST: session_id
// Deletes from timetable_blocks (shared with mobile app)
// Returns JSON with status

header('Content-Type: application/json');
require_once 'db.php';

file_put_contents("debug.txt", "API HIT: delete_session\n", FILE_APPEND);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$session_id = intval($_POST['session_id'] ?? 0);

if (!$session_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing session_id']);
    exit;
}

$stmt = $conn->prepare('DELETE FROM timetable_blocks WHERE id = ?');
$stmt->bind_param('i', $session_id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Session not found or already deleted']);
}

$stmt->close();
$conn->close();
?>