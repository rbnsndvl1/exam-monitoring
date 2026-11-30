
<?php
session_start();

require_once "config/database.php";

$error = "";
$success = false;
$joined_exam = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $exam_code = strtoupper(trim($_POST["exam_code"]));

    // Validate student information
    if (empty($full_name) || empty($email) || empty($exam_code)) {
        $error = "Please complete all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {

        // Find examination using its code
        $stmt = $conn->prepare(
            "SELECT exam_id, exam_title, google_form_url
             FROM examinations
             WHERE exam_code = ?"
        );

        $stmt->bind_param("s", $exam_code);
        $stmt->execute();

        $exam = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$exam) {
            $error = "Invalid examination code.";
        } else {

            // Find existing student using their email
            $stmt = $conn->prepare(
                "SELECT user_id, full_name, role
                 FROM users
                 WHERE email = ?"
            );

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $student = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($student && $student["role"] !== "student") {

                $error = "This email is already registered as a teacher.";

            } else {

                // Create a student record if one does not exist
                if (!$student) {

                    $random_password = bin2hex(random_bytes(16));
                    $hashed_password = password_hash(
                        $random_password,
                        PASSWORD_DEFAULT
                    );

                    $role = "student";

                    $stmt = $conn->prepare(
                        "INSERT INTO users
                         (full_name, email, password, role)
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
                        $error = "Unable to register student. Please try again.";
                    } else {
                        $student_id = $stmt->insert_id;
                    }

                    $stmt->close();

                } else {
                    $student_id = $student["user_id"];
                }

                if (empty($error)) {

                    // Check whether the student already has a session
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
                            $error = "You already have an exam session for this examination.";
                        } else {
                            $session_id = $existing_session["session_id"];
                        }

                    } else {

                        // Create a new examination session
                        $stmt = $conn->prepare(
                            "INSERT INTO exam_sessions
                             (exam_id, student_id, started_at, status)
                             VALUES (?, ?, NOW(), 'ongoing')"
                        );

                        $stmt->bind_param(
                            "ii",
                            $exam["exam_id"],
                            $student_id
                        );

                        if ($stmt->execute()) {
                            $session_id = $stmt->insert_id;
                        } else {
                            $error = "Unable to join examination. Please try again.";
                        }

                        $stmt->close();
                    }

                    if (empty($error)) {

                        // Save student session information
                        $_SESSION["student_id"] = $student_id;
                        $_SESSION["exam_session_id"] = $session_id;
                        $_SESSION["student_name"] = $full_name;
                        $_SESSION["exam_id"] = $exam["exam_id"];

                        $joined_exam = $exam;
                        $success = true;
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Join Examination</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="auth-container">

    <?php if ($success): ?>

        <h2>Successfully Joined!</h2>

        <p>
            Welcome,
            <strong>
                <?php echo htmlspecialchars($_SESSION["student_name"]); ?>
            </strong>!
        </p>

        <p>
            <strong>Examination:</strong>
            <?php echo htmlspecialchars($joined_exam["exam_title"]); ?>
        </p>

        <p>You have successfully joined the examination.</p>

        <p>
            <a
                href="<?php echo htmlspecialchars($joined_exam["google_form_url"]); ?>"
                target="_blank"
                rel="noopener noreferrer"
            >
                Open Examination
            </a>
        </p>

    <?php else: ?>

        <h2>Join Examination</h2>

        <?php if (!empty($error)): ?>
            <p class="error">
                <?php echo htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <label>Full Name</label>
            <input
                type="text"
                name="full_name"
                placeholder="Enter your full name"
                required
            >

            <label>School Email</label>
            <input
                type="email"
                name="email"
                placeholder="Enter your school email"
                required
            >

            <label>Examination Code</label>
            <input
                type="text"
                name="exam_code"
                placeholder="e.g. EXA1B2C3D4"
                required
            >

            <button type="submit">Join Examination</button>

        </form>

    <?php endif; ?>

</div>

</body>
</html>
