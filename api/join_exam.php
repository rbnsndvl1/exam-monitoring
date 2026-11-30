
<?php
session_start();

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

$full_name = trim($data["full_name"] ?? "");
$email = trim($data["email"] ?? "");
$exam_code = strtoupper(trim($data["exam_code"] ?? ""));

if (
    empty($full_name) ||
    empty($email) ||
    empty($exam_code)
) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please complete all fields."
    ]);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid email address."
    ]);
    exit();
}

// Find the examination
$stmt = $conn->prepare(
    "SELECT exam_id, exam_title, google_form_url, status
     FROM examinations
     WHERE exam_code = ?"
);

$stmt->bind_param("s", $exam_code);
$stmt->execute();

$exam = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$exam) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "Invalid examination code."
    ]);
    exit();
}

// Prevent students from joining completed examinations
if ($exam["status"] === "completed") {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "This examination has already been ended by the teacher."
    ]);

    exit();
}

// Find student by email
$stmt = $conn->prepare(
    "SELECT user_id, role
     FROM users
     WHERE email = ?"
);

$stmt->bind_param("s", $email);
$stmt->execute();

$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($student && $student["role"] !== "student") {
    http_response_code(403);
    echo json_encode([
        "success" => false,
        "message" => "This email belongs to a teacher account."
    ]);
    exit();
}

// Create student record if necessary
if (!$student) {

    $random_password = bin2hex(random_bytes(16));
    $hashed_password = password_hash(
        $random_password,
        PASSWORD_DEFAULT
    );

    $role = "student";

    $stmt = $conn->prepare(
        "INSERT INTO users (full_name, email, password, role)
         VALUES (?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "ssss",
        $full_name,
        $email,
        $hashed_password,
        $role
    );

    if (!$stmt->execute()) {
        $stmt->close();

        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Unable to register student."
        ]);
        exit();
    }

    $student_id = $stmt->insert_id;
    $stmt->close();

} else {
    $student_id = $student["user_id"];
}

// Check for an existing exam session
$stmt = $conn->prepare(
    "SELECT session_id, status
     FROM exam_sessions
     WHERE exam_id = ? AND student_id = ?"
);

$stmt->bind_param(
    "ii",
    $exam["exam_id"],
    $student_id
);

$stmt->execute();

$existing_session = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existing_session) {

    if ($existing_session["status"] !== "ongoing") {
        http_response_code(409);
        echo json_encode([
            "success" => false,
            "message" => "You already have a session for this examination."
        ]);
        exit();
    }

    $session_id = $existing_session["session_id"];

} else {

    $stmt = $conn->prepare(
        "INSERT INTO exam_sessions
        (exam_id, student_id, started_at, status)
        VALUES (?, ?, NULL, 'not_started')"
    );

    $stmt->bind_param(
        "ii",
        $exam["exam_id"],
        $student_id
    );

    if (!$stmt->execute()) {
        $stmt->close();

        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Unable to create examination session."
        ]);
        exit();
    }

    $session_id = $stmt->insert_id;
    $stmt->close();
}

// Return session information to the extension
echo json_encode([
    "success" => true,
    "message" => "Successfully joined the examination!",
    "student_id" => $student_id,
    "session_id" => $session_id,
    "exam_id" => $exam["exam_id"],
    "exam_title" => $exam["exam_title"],
    "google_form_url" => $exam["google_form_url"]
]);
