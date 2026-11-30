
<?php

header("Content-Type: application/json");

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);

    exit();
}

$data = json_decode(file_get_contents("php://input"), true);

$session_id = intval($data["session_id"] ?? 0);
$event_type = trim($data["event_type"] ?? "");
$event_details = trim($data["event_details"] ?? "");

$allowed_events = [
    "FOCUS_LOST",
    "FOCUS_REGAINED",
    "TAB_SWITCH",
    "NEW_TAB",
    "WINDOW_BLUR",
    "WINDOW_FOCUS"
];

if (
    $session_id <= 0 ||
    !in_array($event_type, $allowed_events, true)
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid activity information."
    ]);

    exit();
}

// Verify that the examination session is ongoing
$stmt = $conn->prepare(
    "SELECT session_id
     FROM exam_sessions
     WHERE session_id = ?
       AND status = 'ongoing'"
);

$stmt->bind_param("i", $session_id);
$stmt->execute();

$session = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$session) {
    http_response_code(404);

    echo json_encode([
        "success" => false,
        "message" => "Active examination session not found."
    ]);

    exit();
}

// Save the activity
$stmt = $conn->prepare(
    "INSERT INTO activity_logs
     (session_id, event_type, event_details, event_timestamp)
     VALUES (?, ?, ?, NOW())"
);

$stmt->bind_param(
    "iss",
    $session_id,
    $event_type,
    $event_details
);

if (!$stmt->execute()) {
    $stmt->close();

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to save activity."
    ]);

    exit();
}

$stmt->close();

echo json_encode([
    "success" => true,
    "message" => "Activity recorded successfully."
]);

