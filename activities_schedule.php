<?php
session_start();
include 'db.php';

// Redirect if not logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// Only teachers can access
if ($_SESSION['user']['role'] !== 'teacher') {
    header("Location: student.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];

// Fetch subjects owned by this teacher
$subjects_query = $conn->prepare("SELECT id, name, code FROM subjects WHERE teacher_id = ?");
$subjects_query->bind_param("i", $teacher_id);
$subjects_query->execute();
$subjects_result = $subjects_query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activities & Schedule</title>
    <style>
        body {
            font-family: "Segoe UI", sans-serif;
            background: linear-gradient(135deg, #100f2e, #1a1a3e);
            color: #f0f0f0;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .container {
            background: rgba(30,30,47,0.9);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
            width: 90%;
            max-width: 1000px;
            margin-top: 60px;
            padding: 30px 40px;
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #4da3ff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th, td {
            padding: 12px;
            text-align: left;
        }

        th {
            background: #2f2f4a;
            color: #4da3ff;
        }

        tr:nth-child(even) {
            background: rgba(255,255,255,0.05);
        }

        tr:hover {
            background: rgba(255,255,255,0.1);
        }

        .btn {
            background: #4da3ff;
            color: white;
            padding: 8px 12px;
            border-radius: 8px;
            text-decoration: none;
            transition: 0.3s;
        }

        .btn:hover {
            background: #6bb5ff;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>📅 Activities & Schedule</h2>

        <?php if ($subjects_result->num_rows > 0): ?>
            <?php while ($subject = $subjects_result->fetch_assoc()): ?>
                <div style="margin-bottom: 40px;">
                    <h3><?= htmlspecialchars($subject['name']) ?> <span style="color:#888;">(<?= htmlspecialchars($subject['code']) ?>)</span></h3>

                    <!-- Fetch students enrolled in this subject -->
                   <!-- Fetch students enrolled in this subject -->
<?php
$students_stmt = $conn->prepare("
    SELECT u.id, u.username AS full_name
    FROM student_subjects ss
    JOIN users u ON u.id = ss.student_id
    WHERE ss.subject_id = ? AND u.role = 'student'
");
$students_stmt->bind_param("i", $subject['id']);
$students_stmt->execute();
$students_result = $students_stmt->get_result();
?>


                    <table>
                        <tr>
                            <th>Student Name</th>
                            <th>Actions</th>
                        </tr>

                        <?php if ($students_result->num_rows > 0): ?>
                            <?php while ($student = $students_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($student['full_name']); ?></td>
                                    <td>
                                        <a href="schedule_details.php?subject_id=<?= $subject['id']; ?>&student_id=<?= $student['id']; ?>" class="btn">View Schedule</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="2">No students enrolled in this subject yet.</td></tr>
                        <?php endif; ?>
                    </table>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No subjects found for your account.</p>
        <?php endif; ?>
    </div>
</body>
</html>
