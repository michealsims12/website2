<?php
// get_sessions.php
// Accepts GET: user_id
// Reads from timetable_blocks (shared with mobile app)
// Returns JSON array of sessions with web-friendly field names

header('Content-Type: application/json');
require_once 'db.php';

file_put_contents("debug.txt", "API HIT: get_sessions\n", FILE_APPEND);

$user_id = intval($_GET['user_id'] ?? 0);

if (!$user_id) {
    echo json_encode([]);
    exit;
}

// Return columns mapped back to what the web JS expects:
//   id          → s.id
//   subject     → title
//   day         → day_of_week
//   time        → start_time
//   completed   → is_completed
$stmt = $conn->prepare(
    'SELECT id,
            title       AS subject,
            day_of_week AS day,
            start_time  AS time,
            is_completed AS completed
     FROM timetable_blocks
     WHERE user_id = ?
     ORDER BY day_of_week, start_time'
);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();

$sessions = [];
while ($row = $result->fetch_assoc()) {
    // Cast types so JS receives proper values, not strings
    $sessions[] = [
        'id'        => (int)$row['id'],
        'subject'   => $row['subject'],
        'day'       => $row['day'],
        'time'      => $row['time'],
        'completed' => (bool)$row['completed']
    ];
}

echo json_encode($sessions);

$stmt->close();
$conn->close();
?>