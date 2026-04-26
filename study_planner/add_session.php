<?php
// add_session.php
// Accepts POST: user_id, subject, day, time
// Inserts into timetable_blocks — the same table the mobile app uses
// Returns JSON with status and new session id

header('Content-Type: application/json');
require_once 'db.php';

file_put_contents("debug.txt", "API HIT: add_session\n", FILE_APPEND);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$user_id = intval($_POST['user_id'] ?? 0);
$subject = trim($_POST['subject']  ?? '');
$day     = trim($_POST['day']      ?? '');
$time    = trim($_POST['time']     ?? '');

if (!$user_id || !$subject || !$day || !$time) {
    echo json_encode(['status' => 'error', 'message' => 'Missing fields']);
    exit;
}

// Map web fields into timetable_blocks columns:
//   subject  → title
//   day      → day_of_week
//   time     → start_time
// The mobile app uses these same columns — sessions created on web appear in mobile and vice versa.

$created_at = date('Y-m-d H:i:s');

$stmt = $conn->prepare(
    'INSERT INTO timetable_blocks (user_id, title, day_of_week, start_time, end_time, created_at)
     VALUES (?, ?, ?, ?, ?, ?)'
);
// end_time defaults to same as start_time; mobile can edit it later
$stmt->bind_param('isssss', $user_id, $subject, $day, $time, $time, $created_at);

if ($stmt->execute()) {
    echo json_encode([
        'status' => 'success',
        'id'     => $stmt->insert_id
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to add session']);
}

$stmt->close();
$conn->close();
?>