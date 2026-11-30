
<?php
session_start();

require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "teacher") {
    header("Location: ../login.php");
    exit();
}

$teacher_id = $_SESSION["user_id"];

// Count all examinations
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM examinations
     WHERE teacher_id = ?"
);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$total_exams = $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// Count active examinations
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM examinations
     WHERE teacher_id = ? AND status = 'active'"
);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$active_exams = $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

// Count monitored students
$stmt = $conn->prepare(
    "SELECT COUNT(DISTINCT es.student_id) AS total
     FROM exam_sessions es
     INNER JOIN examinations e ON es.exam_id = e.exam_id
     WHERE e.teacher_id = ?"
);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$total_students = $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="dashboard-layout">

    <!-- Sidebar -->
    <aside class="sidebar">

        <h2 class="sidebar-logo">Exam Monitor</h2>

        <nav>
            <a href="dashboard.php" class="nav-link active">
                Dashboard
            </a>

            <a href="create-exam.php" class="nav-link">
                Create Examination
            </a>

            <a href="examinations.php" class="nav-link">
                My Examinations
            </a>

            <a href="monitor-exam.php" class="nav-link">
                Monitor Examinations
            </a>

            <a href="../logout.php" class="nav-link logout-link">
                Logout
            </a>
        </nav>

    </aside>

    <!-- Main Content -->
    <main class="main-content">

        <header class="dashboard-header">
            <div>
                <h1>Teacher Dashboard</h1>
                <p>
                    Welcome back,
                    <strong>
                        <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
                    </strong>!
                </p>
            </div>
        </header>

        <!-- Overview -->
        <section>
            <div class="section-header">
                <h2>Overview</h2>
            </div>

            <div class="dashboard-stats">

                <div class="stat-card">
                    <h3>Total Examinations</h3>
                    <p><?php echo $total_exams; ?></p>
                </div>

                <div class="stat-card">
                    <h3>Active Examinations</h3>
                    <p><?php echo $active_exams; ?></p>
                </div>

                <div class="stat-card">
                    <h3>Monitored Students</h3>
                    <p><?php echo $total_students; ?></p>
                </div>

            </div>
        </section>

        <!-- Examination Management -->
        <section class="content-card">

            <div class="section-header">
                <h2>Examination Management</h2>
            </div>

            <p>
                Create and manage your examinations or monitor
                your students' examination activity.
            </p>

            <a href="create-exam.php" class="primary-button">
                + Create Examination
            </a>

        </section>

    </main>

</div>

</body>
</html>
