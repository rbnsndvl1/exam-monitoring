
<?php

session_start();

require_once "../config/database.php";

// Ensure only logged-in teachers can access this page
if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "teacher"
) {
    header("Location: ../login.php");
    exit();
}

$teacher_id = $_SESSION["user_id"];


$selected_exam = null;
$students = null;

if (isset($_GET["exam_id"])) {

    $exam_id = intval($_GET["exam_id"]);

    // Verify that this examination belongs to the teacher
    $stmt = $conn->prepare(
        "SELECT exam_id, exam_title, exam_code, status
         FROM examinations
         WHERE exam_id = ? AND teacher_id = ?"
    );

    $stmt->bind_param("ii", $exam_id, $teacher_id);
    $stmt->execute();

    $selected_exam = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($selected_exam) {

        // Retrieve students who joined this examination
        
        $stmt = $conn->prepare(
            "SELECT
                es.session_id,
                es.started_at,
                es.ended_at,
                es.status,
                u.full_name,
                u.email,

                CASE
                    WHEN EXISTS (
                        SELECT 1
                        FROM activity_logs al
                        WHERE al.session_id = es.session_id
                        AND al.event_type IN ('FOCUS_LOST', 'WINDOW_BLUR')
                    )
                    THEN 'Attention'

                    WHEN EXISTS (
                        SELECT 1
                        FROM activity_logs al
                        WHERE al.session_id = es.session_id
                        AND al.event_type IN ('TAB_SWITCH', 'NEW_TAB')
                    )
                    THEN 'Needs Review'

                    ELSE 'Normal'
                END AS monitoring_status

            FROM exam_sessions es
            INNER JOIN users u
                ON es.student_id = u.user_id
            WHERE es.exam_id = ?
            ORDER BY u.full_name ASC"
        );

        $stmt->bind_param("i", $exam_id);
        $stmt->execute();

        $students = $stmt->get_result();
    }

} else {

    // Get all examinations created by this teacher
    $stmt = $conn->prepare(
        "SELECT
            exam_id,
            exam_title,
            exam_code,
            status
         FROM examinations
         WHERE teacher_id = ?
         ORDER BY created_at DESC"
    );

    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();

    $examinations = $stmt->get_result();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitor Examinations</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <div class="dashboard-container">

<?php if (isset($_GET["exam_id"])): ?>

    <?php if ($selected_exam): ?>

        <h1>
            <?php echo htmlspecialchars($selected_exam["exam_title"]); ?>
        </h1>

        <p>
            Examination Code:
            <strong>
                <?php echo htmlspecialchars($selected_exam["exam_code"]); ?>
            </strong>
        </p>

        <p>
            Status:
            <?php echo htmlspecialchars($selected_exam["status"]); ?>
        </p>

        <?php if (
            $selected_exam["status"] === "active" ||
            $selected_exam["status"] === "upcoming"
        ): ?>

    <form method="POST" action="end-exam.php"
          onsubmit="return confirm('Are you sure you want to end this examination?');">

        <input
            type="hidden"
            name="exam_id"
            value="<?php echo (int) $selected_exam["exam_id"]; ?>"
        >

        <button type="submit">
            End Examination
        </button>

    </form>

<?php endif; ?>

        <a href="monitor-exam.php" class="secondary-button form-back-button">Back to Examinations</a>

        <h2>Joined Students</h2>

        <?php if ($students && $students->num_rows > 0): ?>

            <table>
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Email</th>
                        <th>Session Status</th>
                        <th>Monitoring Status</th>
                        <th>Started At</th>
                        <th>Ended At</th>
                        <th>Activities</th>
                    </tr>
                </thead>

                <tbody>
                    <?php while ($student = $students->fetch_assoc()): ?>

                        <tr>
                            <td>
                                <?php echo htmlspecialchars($student["full_name"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($student["email"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($student["status"]); ?>
                            </td>

                            <td>
                                <?php
                                    $monitoring_class = "activity-normal";

                                    if ($student["monitoring_status"] === "Needs Review") {
                                        $monitoring_class = "activity-review";
                                    } elseif ($student["monitoring_status"] === "Attention") {
                                        $monitoring_class = "activity-attention";
                                    }
                                ?>

                                <span class="activity-badge <?php echo $monitoring_class; ?>">
                                    <?php echo htmlspecialchars($student["monitoring_status"]); ?>
                                </span>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($student["started_at"] ?? "Not started"); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($student["ended_at"] ?? "-"); ?>
                            </td>
                            <td>
                            <a href="view-activity.php?session_id=<?php echo $student["session_id"]; ?>" class="exam-form-button">
                                View Activities
                            </a>
                            </td>
                        </tr>

                    <?php endwhile; ?>
                </tbody>
            </table>

        <?php else: ?>

            <p>No students have joined this examination yet.</p>

        <?php endif; ?>

    <?php else: ?>

        <h2>Examination not found.</h2>
        <a href="monitor-exam.php" >Back to Examinations</a>

    <?php endif; ?>

    <?php else: ?>

        <h1>Examination Monitoring</h1>
        
        <p>
            <a href="dashboard.php" class="secondary-button form-back-button">Back to dashboard</a>
        </p>

        <p>Select an examination to monitor its students and activities.</p>

        <div class="exam-grid">

            <?php if (isset($examinations) && $examinations->num_rows > 0): ?>

                <?php while ($exam = $examinations->fetch_assoc()): ?>

                    <div class="exam-card">

                        <h3>
                            <?php echo htmlspecialchars($exam["exam_title"]); ?>
                        </h3>

                        <p>
                            Examination Code:
                            <strong>
                                <?php echo htmlspecialchars($exam["exam_code"]); ?>
                            </strong>
                        </p>

                        <p>
                            Status:
                            <?php echo htmlspecialchars($exam["status"]); ?>
                        </p>

                        <a href="monitor-exam.php?exam_id=<?php echo $exam["exam_id"]; ?>" class="exam-form-button">
                            Monitor Students
                        </a>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p>No examinations found.</p>

            <?php endif; ?>

        </div>

    </div>
    <script>
    // Refresh the monitoring page every 5 seconds
    setInterval(function() {
        window.location.reload();
    }, 5000);
</script>
</body>
</html>
<?php endif; ?>