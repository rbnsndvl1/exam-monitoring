
<?php

session_start();

require_once "../config/database.php";

// Only teachers can access this page
if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "teacher"
) {
    header("Location: ../login.php");
    exit();
}

// Only accept POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: monitor-exam.php");
    exit();
}

$teacher_id = $_SESSION["user_id"];
$exam_id = intval($_POST["exam_id"] ?? 0);

if ($exam_id <= 0) {
    die("Invalid examination ID.");
}

// Verify that the examination belongs to this teacher
$stmt = $conn->prepare(
    "SELECT exam_id
FROM examinations
WHERE exam_id = ?
AND teacher_id = ?
AND status IN ('active', 'upcoming')"
);

$stmt->bind_param("ii", $exam_id, $teacher_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Examination not found or already completed.");
}

$stmt->close();

// Start database transaction
$conn->begin_transaction();

try {

    // Mark the examination as completed
    $stmt = $conn->prepare(
        "UPDATE examinations
         SET status = 'completed'
         WHERE exam_id = ?
         AND teacher_id = ?"
    );

    $stmt->bind_param("ii", $exam_id, $teacher_id);
    $stmt->execute();
    $stmt->close();

    // Disconnect students who are still taking the examination
    $stmt = $conn->prepare(
        "UPDATE exam_sessions
         SET status = 'disconnected',
             ended_at = NOW()
         WHERE exam_id = ?
         AND status = 'ongoing'"
    );

    $stmt->bind_param("i", $exam_id);
    $stmt->execute();
    $stmt->close();

    $conn->commit();

    header("Location: monitor-exam.php?exam_id=" . $exam_id);
    exit();

} catch (Exception $e) {

    $conn->rollback();

    die("Failed to end examination. Please try again.");

}

?>
