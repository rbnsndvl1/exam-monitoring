
<?php
session_start();

require_once "../config/database.php";

// Make sure only logged-in teachers can access this page
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "teacher") {
    header("Location: ../login.php");
    exit();
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $teacher_id = $_SESSION["user_id"];

    $exam_title = trim($_POST["exam_title"]);
    $google_form_url = trim($_POST["google_form_url"]);
    $duration_minutes = 0;
    $start_time = null;
    $end_time = null;

    // Validate required fields
    if (
        empty($exam_title) ||
        empty($google_form_url)
    ) {
        $error = "Please complete all required fields.";
    } elseif (!filter_var($google_form_url, FILTER_VALIDATE_URL)) {
        $error = "Please enter a valid Google Forms URL.";
    } elseif (
        ($start_time !== null && $end_time !== null) &&
        strtotime($end_time) <= strtotime($start_time)
    ) {
        $error = "The end time must be later than the start time.";
    } else {

        $exam_code = "EX" . strtoupper(bin2hex(random_bytes(4)));

        $stmt = $conn->prepare(
            "INSERT INTO examinations
            (teacher_id, exam_title, google_form_url,
            duration_minutes, start_time, end_time, exam_code)
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "ississs",
            $teacher_id,
            $exam_title,
            $google_form_url,
            $duration_minutes,
            $start_time,
            $end_time,
            $exam_code
        );

        if ($stmt->execute()) {
            $success = "Examination created successfully! Exam Code: " . $exam_code;
        } else {
            $error = "Unable to create examination. Please try again.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Examination</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="auth-container">
    <h2>Create Examination</h2>

    <?php if (!empty($error)): ?>
        <p class="error"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <p class="success">
            <?php echo htmlspecialchars($success); ?>
        </p>
        <p>
            <a href="dashboard.php" class="secondary-button form-back-button">
    Return to Dashboard
</a>
        </p>
    <?php else: ?>

        <form method="POST">

    <label>Exam Title</label>
    <input
        type="text"
        name="exam_title"
        placeholder="e.g. Web Development Final Exam"
        required
    >

    <label>Google Forms URL</label>
    <input
        type="url"
        name="google_form_url"
        placeholder="https://docs.google.com/forms/..."
        required
    >

    <button type="submit">Create Examination</button>

</form>

        <a href="dashboard.php" class="secondary-button form-back-button">
    Back to Dashboard
</a>

    <?php endif; ?>
</div>

</body>
</html>
