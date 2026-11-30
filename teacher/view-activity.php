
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

// Get the selected session ID
if (!isset($_GET["session_id"])) {
    die("No student session selected.");
}

$session_id = intval($_GET["session_id"]);

// Verify that the session belongs to an examination created by this teacher
$stmt = $conn->prepare(
    "SELECT
        es.session_id,
        es.status,
        es.started_at,
        es.ended_at,
        u.full_name,
        u.email,
        e.exam_title
     FROM exam_sessions es
     INNER JOIN users u
        ON es.student_id = u.user_id
     INNER JOIN examinations e
        ON es.exam_id = e.exam_id
     WHERE es.session_id = ?
       AND e.teacher_id = ?"
);

$stmt->bind_param("ii", $session_id, $teacher_id);
$stmt->execute();

$student = $stmt->get_result()->fetch_assoc();
$stmt->close();


if (!$student) {
    die("Student session not found.");
}

// Retrieve the student's activity logs
$stmt = $conn->prepare(
    "SELECT
        event_type,
        event_details,
        event_timestamp
     FROM activity_logs
     WHERE session_id = ?
     ORDER BY event_timestamp DESC"
);

$stmt->bind_param("i", $session_id);
$stmt->execute();

$activities = $stmt->get_result();


$stmt = $conn->prepare(
    "SELECT
        COUNT(CASE WHEN event_type = 'TAB_SWITCH' THEN 1 END) AS tab_switches,
        COUNT(CASE WHEN event_type = 'FOCUS_LOST' THEN 1 END) AS focus_lost,
        COUNT(CASE WHEN event_type = 'FOCUS_REGAINED' THEN 1 END) AS focus_regained,
        COUNT(CASE WHEN event_type = 'NEW_TAB' THEN 1 END) AS new_tabs,
        COUNT(CASE WHEN event_type = 'WINDOW_BLUR' THEN 1 END) AS window_blur,
        COUNT(CASE WHEN event_type = 'WINDOW_FOCUS' THEN 1 END) AS window_focus
     FROM activity_logs
     WHERE session_id = ?"
);

$stmt->bind_param("i", $session_id);
$stmt->execute();

$activity_counts = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Determine the student's overall monitoring status
if (
    $activity_counts["focus_lost"] > 0 ||
    $activity_counts["window_blur"] > 0
) {
    $monitoring_status = "Attention";
    $monitoring_class = "activity-attention";

} elseif (
    $activity_counts["tab_switches"] > 0 ||
    $activity_counts["new_tabs"] > 0
) {
    $monitoring_status = "Needs Review";
    $monitoring_class = "activity-review";

} else {
    $monitoring_status = "Normal";
    $monitoring_class = "activity-normal";
}


?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="5">
    <title>Student Activity Monitoring</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <div class="dashboard-container">

        <h1>Student Activity Monitoring</h1>

        <h2>
            <?php echo htmlspecialchars($student["full_name"]); ?>
        </h2>


    <div class="student-monitoring-status">

        <h3>Overall Monitoring Status</h3>

        <span class="activity-badge <?php echo $monitoring_class; ?>">
            <?php echo htmlspecialchars($monitoring_status); ?>
        </span>

    </div>

        <p>
            Email:
            <?php echo htmlspecialchars($student["email"]); ?>
        </p>

        <p>
            Examination:
            <?php echo htmlspecialchars($student["exam_title"]); ?>
        </p>

        <p>
            Session Status:
            <strong>
                <?php echo htmlspecialchars($student["status"]); ?>
            </strong>
        </p>

        <p>
            Started At:
            <?php echo htmlspecialchars($student["started_at"] ?? "Not started"); ?>
        </p>

        <p>
            Ended At:
            <?php echo htmlspecialchars($student["ended_at"] ?? "—"); ?>
        </p>

        <a href="monitor-exam.php" class="exam-form-button">
            Back to Examinations
        </a>


<h2>Activity Summary</h2>


<div class="dashboard-stats">

    <div class="stat-card">
        <h3>Tab Switches</h3>
        <p><?php echo $activity_counts["tab_switches"]; ?></p>

        <?php if ($activity_counts["tab_switches"] > 0): ?>
            <span class="activity-badge activity-review">Review</span>
        <?php else: ?>
            <span class="activity-badge activity-normal">Normal</span>
        <?php endif; ?>
    </div>

    <div class="stat-card">
        <h3>Focus Lost</h3>
        <p><?php echo $activity_counts["focus_lost"]; ?></p>

        <?php if ($activity_counts["focus_lost"] > 0): ?>
            <span class="activity-badge activity-attention">Attention</span>
        <?php else: ?>
            <span class="activity-badge activity-normal">Normal</span>
        <?php endif; ?>
    </div>

    <div class="stat-card">
        <h3>Focus Regained</h3>
        <p><?php echo $activity_counts["focus_regained"]; ?></p>
        <span class="activity-badge activity-normal">Normal</span>
    </div>

    <div class="stat-card">
        <h3>New Tabs</h3>
        <p><?php echo $activity_counts["new_tabs"]; ?></p>

        <?php if ($activity_counts["new_tabs"] > 0): ?>
            <span class="activity-badge activity-review">Review</span>
        <?php else: ?>
            <span class="activity-badge activity-normal">Normal</span>
        <?php endif; ?>
    </div>

    <div class="stat-card">
        <h3>Window Blur</h3>
        <p><?php echo $activity_counts["window_blur"]; ?></p>

        <?php if ($activity_counts["window_blur"] > 0): ?>
            <span class="activity-badge activity-attention">Attention</span>
        <?php else: ?>
            <span class="activity-badge activity-normal">Normal</span>
        <?php endif; ?>
    </div>

    <div class="stat-card">
        <h3>Window Focus</h3>
        <p><?php echo $activity_counts["window_focus"]; ?></p>
        <span class="activity-badge activity-normal">Normal</span>
    </div>

</div>

    </div>

</body>
</html>
