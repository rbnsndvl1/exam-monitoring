
<?php
session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "teacher") {
    header("Location: ../login.php");
    exit();
}

$teacher_id = $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT exam_id, exam_title, google_form_url,
       duration_minutes, start_time, end_time, status, exam_code
     FROM examinations
     WHERE teacher_id = ?
     ORDER BY created_at DESC"
);

$stmt->bind_param("i", $teacher_id);
$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Examinations</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="dashboard-container">

    <h2>My Examinations</h2>

    <p>
        <a href="create-exam.php" class="primary-button">
    + Create New Examination
</a>
    </p>

    <p>
        <a href="dashboard.php" class="secondary-button">
    Back to Dashboard
</a>
    </p>

    <?php if ($result->num_rows > 0): ?>

<div class="exam-grid">

<?php while ($exam = $result->fetch_assoc()): ?>

    <div class="exam-card">

            <h3>
                <?php echo htmlspecialchars($exam["exam_title"]); ?>
            </h3>

            <p>
                <strong>Exam Code:</strong>
                <?php echo htmlspecialchars($exam["exam_code"]); ?>
            </p>

            <p>
                <strong>Status:</strong>
                <?php echo htmlspecialchars(ucfirst($exam["status"])); ?>
            </p>

            <p>
                <a
                    href="<?php echo htmlspecialchars($exam["google_form_url"]); ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="exam-form-button"
                >
                    Open Google Form
                </a>
            </p>

        </div>

    <?php endwhile; ?>

</div>

<?php else: ?>

    <p>You haven't created any examinations yet.</p>

<?php endif; ?>

</div>

</body>
</html>

<?php
$stmt->close();
?>
