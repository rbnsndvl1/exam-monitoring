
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

if ($session_id <= 0) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid session ID."
    ]);

    exit();
}

$stmt = $conn->prepare(
    "SELECT status
     FROM exam_sessions
     WHERE session_id = ?"
);

$stmt->bind_param("i", $session_id);
$stmt->execute();

$result = $stmt->get_result();
$session = $result->fetch_assoc();

$stmt->close();
$conn->close();

if (!$session) {
    http_response_code(404);

    echo json_encode([
        "success" => false,
        "message" => "Examination session not found."
    ]);

    exit();
}

echo json_encode([
    "success" => true,
    "status" => $session["status"]
]);

?>
