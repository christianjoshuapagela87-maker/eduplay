<?php
session_start();
include 'db.php';

// --- 1. Ensure only students can access ---
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['user']['id'];

// --- 2. Fetch lessons only for subjects the student is enrolled in ---
$query = "
    SELECT 
        sl.id AS lesson_id,
        sl.title AS lesson_title,
        sl.description,
        sl.file_path,
        s.name AS subject_name
    FROM student_subjects ss
    INNER JOIN subjects s ON ss.subject_id = s.id
    INNER JOIN subject_lessons sl ON sl.subject_id = s.id
    WHERE ss.student_id = ?
    ORDER BY s.name, sl.title
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Lessons | EDUPlay</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap">
<style>
body {
  background: #0f172a;
  color: #e2e8f0;
  font-family: 'Poppins', sans-serif;
  margin: 0;
  padding: 0;
}

.container {
  max-width: 1000px;
  margin: 100px auto;
  background: #1e293b;
  padding: 30px;
  border-radius: 12px;
  box-shadow: 0 0 15px rgba(0,0,0,0.3);
}

h1 {
  text-align: center;
  color: #38bdf8;
  margin-bottom: 30px;
}

.lesson-card {
  background: #334155;
  padding: 20px;
  border-radius: 10px;
  margin-bottom: 20px;
  transition: 0.3s;
}

.lesson-card:hover {
  background: #475569;
  transform: scale(1.01);
}

.lesson-title {
  font-size: 1.2rem;
  font-weight: 600;
  color: #38bdf8;
}

.lesson-subject {
  font-size: 0.95rem;
  color: #94a3b8;
  margin-bottom: 10px;
}

.lesson-desc {
  margin-bottom: 10px;
  color: #cbd5e1;
}

.btn {
  display: inline-block;
  padding: 8px 14px;
  background: #38bdf8;
  color: #0f172a;
  border-radius: 6px;
  text-decoration: none;
  font-weight: 600;
}

.btn:hover {
  background: #0ea5e9;
}

.back-btn {
  display: inline-block;
  margin-bottom: 20px;
  background: #64748b;
  color: white;
  text-decoration: none;
  padding: 8px 14px;
  border-radius: 6px;
}

.back-btn:hover {
  background: #475569;
}
</style>
</head>
<body>

<div class="container">
  <a href="student.php" class="back-btn">⬅ Back to Dashboard</a>
  <h1>📘 Your Lessons</h1>

  <?php if ($result && $result->num_rows > 0): ?>
    <?php while ($row = $result->fetch_assoc()): ?>
      <div class="lesson-card">
        <div class="lesson-title"><?= htmlspecialchars($row['lesson_title']); ?></div>
        <div class="lesson-subject">Subject: <?= htmlspecialchars($row['subject_name']); ?></div>
        <div class="lesson-desc"><?= htmlspecialchars($row['description']); ?></div>
        <a href="<?= htmlspecialchars($row['file_path']); ?>" class="btn" target="_blank">📄 View / Download</a>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <p style="text-align:center; color:#94a3b8;">No lessons available for your subjects yet.</p>
  <?php endif; ?>
</div>

</body>
</html>
