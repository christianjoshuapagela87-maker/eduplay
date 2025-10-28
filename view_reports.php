<?php
session_start();
include 'db.php';

// Allow only admin or teacher
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['teacher', 'admin'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$role = $user['role'];
$user_id = $user['id'];

// Fetch reports depending on role
if ($role === 'teacher') {
    $stmt = $conn->prepare("
        SELECT 
            u.username AS student_name,
            q.title AS quiz_title,
            r.score,
            r.status,
            r.date_passed
        FROM reports r
        JOIN users u ON r.student_id = u.id
        JOIN quizzes_new q ON r.quiz_id = q.id
        WHERE q.teacher_id = ?
        ORDER BY r.date_passed DESC
    ");
    $stmt->bind_param("i", $user_id);
} else {
    $stmt = $conn->prepare("
        SELECT 
            u.username AS student_name,
            q.title AS quiz_title,
            r.score,
            r.status,
            r.date_passed
        FROM reports r
        JOIN users u ON r.student_id = u.id
        JOIN quizzes_new q ON r.quiz_id = q.id
        ORDER BY r.date_passed DESC
    ");
}

$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Reports | EduPlay</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap');
body {
    font-family: 'Poppins', sans-serif;
    background-color: #0f172a;
    color: #e2e8f0;
    margin: 0;
    padding: 40px;
}
.container {
    max-width: 950px;
    margin: auto;
    background: #1e293b;
    padding: 35px;
    border-radius: 18px;
    box-shadow: 0 0 20px rgba(0,0,0,0.4);
}
h1 {
    text-align: center;
    color: #38bdf8;
    margin-bottom: 25px;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}
th, td {
    padding: 12px;
    text-align: left;
}
th {
    background-color: #334155;
    color: #f1f5f9;
}
tr:nth-child(even) {
    background-color: #1e293b;
}
tr:nth-child(odd) {
    background-color: #0f172a;
}
.status {
    font-weight: 600;
}
.status.Passed { color: #10b981; }
.status.Failed { color: #ef4444; }
.back-btn {
    display: inline-block;
    margin-bottom: 20px;
    padding: 10px 20px;
    background-color: #38bdf8;
    color: #0f172a;
    font-weight: 600;
    border: none;
    border-radius: 8px;
    text-decoration: none;
    transition: 0.3s;
}
.back-btn:hover {
    background-color: #0ea5e9;
    transform: scale(1.05);
}
</style>
</head>
<body>
<div class="container">
    <a href="<?= ($role === 'admin') ? 'admin.php' : 'teacher.php'; ?>" class="back-btn">← Back to Dashboard</a>
    <h1><?= ($role === 'admin') ? 'All Student Reports' : 'My Student Reports'; ?></h1>

    <table>
        <tr>
            <th>Student Name</th>
            <th>Quiz Title</th>
            <th>Score</th>
            <th>Status</th>
            <th>Date Passed</th>
        </tr>

        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['student_name']); ?></td>
                <td><?= htmlspecialchars($row['quiz_title']); ?></td>
                <td><?= htmlspecialchars($row['score']); ?>%</td>
                <td class="status <?= htmlspecialchars($row['status']); ?>">
                    <?= htmlspecialchars($row['status']); ?>
                </td>
                <td><?= htmlspecialchars($row['date_passed']); ?></td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="5" style="text-align:center;">No reports yet.</td></tr>
        <?php endif; ?>
    </table>
</div>
</body>
</html>
