<?php
// --- Session & DB connection ---
session_start();
include __DIR__ . '/db.php';

// --- Access Control ---
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['user']['id'];

// ✅ FETCH ONLY APPROVED GAMES FROM SUBJECTS THE STUDENT IS ENROLLED IN
$student_id = $_SESSION['user']['id']; // logged-in student

$sql = "
    SELECT g.id, g.title, g.status, s.name AS subject_name, u.username AS teacher_name
    FROM games g
    LEFT JOIN subjects s ON g.subject_id = s.id
    LEFT JOIN users u ON g.teacher_id = u.id
    INNER JOIN enrollments e ON e.subject_id = g.subject_id
    WHERE g.status = 'Approved'
      AND e.student_id = ?
    ORDER BY g.id DESC
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param('i', $student_id);
$stmt->execute();
$result = $stmt->get_result();

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Games | EDUPlay</title>
<link rel="stylesheet" href="styles.css">
<style>
body {
  font-family: 'Poppins', sans-serif;
  background: #0f172a;
  color: #e2e8f0;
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
.table {
  width: 100%;
  border-collapse: collapse;
}
.table th, .table td {
  border-bottom: 1px solid #334155;
  padding: 12px;
  text-align: left;
}
.table th {
  color: #94a3b8;
  font-weight: 600;
  background-color: #1e293b;
}
.table tr:hover {
  background: #334155;
  transition: 0.2s;
}
.btn {
  background: #38bdf8;
  color: #0f172a;
  padding: 8px 14px;
  text-decoration: none;
  border-radius: 6px;
  font-weight: 600;
}
.btn:hover { background: #0ea5e9; }
.topbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 25px;
}
.back-btn {
  background: #64748b;
  padding: 8px 14px;
  color: white;
  text-decoration: none;
  border-radius: 6px;
}
.back-btn:hover { background: #475569; }
</style>
</head>
<body>

<div class="container">
  <div class="topbar">
    <h1>Available Games</h1>
    <a href="student.php" class="back-btn">⬅ Back to Dashboard</a>
  </div>

  <table class="table">
    <thead>
      <tr>
        <th>Title</th>
        <th>Subject</th>
        <th>Teacher</th>
        <th>Status</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($result && $result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['title']) ?></td>
            <td><?= htmlspecialchars($row['subject_name'] ?? 'N/A') ?></td>
            <td><?= htmlspecialchars($row['teacher_name'] ?? 'Unknown') ?></td>
            <td><?= htmlspecialchars($row['status']) ?></td>
            <td><a href="games/quiz.php?game_id=<?= $row['id'] ?>" class="btn">Play Game</a></td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="5" style="text-align:center;">No approved games available for your subjects.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

</body>
</html>
