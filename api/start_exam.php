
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
        "message" => "Invalid examination session."
    ]);

    exit();
}

// Find the examination session and its examination status
$stmt = $conn->prepare(
    "SELECT
        es.status AS session_status,
        e.status AS exam_status
     FROM exam_sessions es
     INNER JOIN examinations e
        ON es.exam_id = e.exam_id
     WHERE es.session_id = ?"
);

$stmt->bind_param("i", $session_id);
$stmt->execute();

$session = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$session) {
    http_response_code(404);

    echo json_encode([
        "success" => false,
        "message" => "Examination session not found."
    ]);

    exit();
}

// Prevent starting an examination that has already ended
if ($session["exam_status"] === "completed") {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "This examination has already been ended by the teacher."
    ]);

    exit();
}

// Only allow sessions that have not started
if ($session["session_status"] !== "not_started") {
    http_response_code(409);

    echo json_encode([
        "success" => false,
        "message" => "This examination session has already started or ended."
    ]);

    exit();
}

// Update the existing session
$stmt = $conn->prepare(
    "UPDATE exam_sessions es
     INNER JOIN examinations e
        ON es.exam_id = e.exam_id
     SET es.started_at = NOW(),
         es.status = 'ongoing'
     WHERE es.session_id = ?
       AND es.status = 'not_started'
       AND e.status IN ('upcoming', 'active')"
);

$stmt->bind_param("i", $session_id);

if (!$stmt->execute() || $stmt->affected_rows !== 1) {
    $stmt->close();

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to start examination."
    ]);

    exit();
}

$stmt->close();

echo json_encode([
    "success" => true,
    "message" => "Examination started successfully."
]);

