<?php
session_start();
include 'db.php';

// Check if student is logged in
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['user']['id'];

// Fetch quiz results for this student
$query = "
    SELECT 
        qr.id,
        q.title AS quiz_title,
        s.name AS subject_name,
        qr.score,
        qr.total_items,
        qr.date_taken
    FROM quiz_results qr
    INNER JOIN quizzes_new q ON qr.quiz_id = q.id
    LEFT JOIN subjects s ON q.subject_id = s.id
    WHERE qr.student_id = ?
    ORDER BY qr.date_taken DESC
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
  <title>Student Progress | EduPlay</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <a href="student.php" 
   style="
      display:inline-block;
      margin:20px;
      padding:10px 20px;
      background:#00c6ff;
      color:#fff;
      border-radius:8px;
      text-decoration:none;
      font-weight:600;
      transition:0.3s;
   "
   onmouseover="this.style.background='#0099cc'"
   onmouseout="this.style.background='#00c6ff'">
   ← Back to Dashboard
</a>
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: #061a43ff;
      color: #111827;
      margin: 0;
      padding: 0;
    }
    .container {
      width: 90%;
      max-width: 1000px;
      margin: 50px auto;
      background: #2a426dd3;
      border-radius: 15px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      padding: 25px;
    }
    h1 {
      text-align: center;
      color: #2563eb;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 25px;
    }
    th, td {
      padding: 12px;
      text-align: center;
      border-bottom: 1px solid #e5e7eb;
    }
    th {
      background: #2563eb;
      color: white;
    }
    tr:hover {
      background: #f1f5f9;
    }
    .progress-bar {
      background: #e5e7eb;
      border-radius: 10px;
      overflow: hidden;
      height: 12px;
    }
    .progress-fill {
      height: 100%;
      border-radius: 10px;
    }
    .passed {
      color: #16a34a;
      font-weight: bold;
    }
    .failed {
      color: #dc2626;
      font-weight: bold;
    }
  </style>
</head>
<body>
  <div class="container">
    <h1>📊 Student Progress</h1>

    <table>
      <tr>
        <th>Quiz Title</th>
        <th>Subject</th>
        <th>Score</th>
        <th>Progress</th>
        <th>Status</th>
        <th>Date</th>
      </tr>
      <?php if ($result && $result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()):
          $percentage = ($row['total_items'] > 0) ? ($row['score'] / $row['total_items']) * 100 : 0;
          $status = ($percentage >= 50) ? 'Passed' : 'Failed';
          $barColor = ($percentage >= 50) ? '#16a34a' : '#dc2626';
        ?>
        <tr>
          <td><?= htmlspecialchars($row['quiz_title']); ?></td>
          <td><?= htmlspecialchars($row['subject_name'] ?? 'N/A'); ?></td>
          <td><?= $row['score'] . '/' . $row['total_items']; ?></td>
          <td>
            <div class="progress-bar">
              <div class="progress-fill" style="width: <?= $percentage ?>%; background: <?= $barColor ?>;"></div>
            </div>
          </td>
          <td class="<?= strtolower($status); ?>"><?= $status; ?></td>
          <td><?= date('M d, Y', strtotime($row['date_taken'])); ?></td>
        </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr>
          <td colspan="6" style="text-align:center; color:#6b7280;">No quiz records yet.</td>
        </tr>
      <?php endif; ?>
    </table>
  </div>
</body>
</html>

