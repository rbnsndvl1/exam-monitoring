
<?php

header("Content-Type: application/json");

require_once "../config/database.php";

// Only accept POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);

    exit();
}

// Read JSON request
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data["session_id"])) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Session ID is required."
    ]);

    exit();
}

$session_id = intval($data["session_id"]);

if ($session_id <= 0) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid examination session."
    ]);

    exit();
}

// Mark the examination session as submitted
$stmt = $conn->prepare(
    "UPDATE exam_sessions
     SET status = 'submitted',
         ended_at = NOW()
     WHERE session_id = ?
       AND status = 'ongoing'"
);

$stmt->bind_param("i", $session_id);
$stmt->execute();

if ($stmt->affected_rows > 0) {

    echo json_encode([
        "success" => true,
        "message" => "Examination completed successfully."
    ]);

} else {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Session not found or examination is not ongoing."
    ]);
}

$stmt->close();
$conn->close();

?>
