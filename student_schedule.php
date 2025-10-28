<?php
session_start();
include 'db.php';

// ✅ Access Control: Only students can view this page
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['user']['id'];

// ✅ Fetch schedules for subjects the student is enrolled in
$query = "
    SELECT ss.id, ss.title, ss.description, ss.schedule_type, ss.date, ss.time_start, ss.time_end,
           sub.name AS subject_name
    FROM student_schedules ss
    JOIN subjects sub ON ss.subject_id = sub.id
    JOIN enrollments e ON e.subject_id = ss.subject_id
    WHERE e.student_id = ?
    ORDER BY ss.date ASC, ss.time_start ASC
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
<title>📅 Student Schedule | EDUPlay</title>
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
  max-width: 1100px;
  margin: 80px auto;
  background: #1e293b;
  padding: 30px;
  border-radius: 14px;
  box-shadow: 0 0 15px rgba(0,0,0,0.4);
}

h1 {
  text-align: center;
  color: #38bdf8;
  margin-bottom: 25px;
}

.table {
  width: 100%;
  border-collapse: collapse;
}

.table th, .table td {
  padding: 12px;
  border-bottom: 1px solid #334155;
  text-align: center;
}

.table th {
  background: #1e293b;
  color: #94a3b8;
  text-transform: uppercase;
  font-size: 13px;
}

tr:hover {
  background: #334155;
}

.schedule-type {
  padding: 6px 10px;
  border-radius: 8px;
  color: #fff;
  font-weight: 600;
  text-transform: capitalize;
}

.schedule-type.class { background: #3b82f6; }
.schedule-type.quiz { background: #f59e0b; }
.schedule-type.exam { background: #ef4444; }
.schedule-type.activity { background: #10b981; }

.back-btn {
  display: inline-block;
  background: #64748b;
  padding: 8px 14px;
  color: white;
  text-decoration: none;
  border-radius: 6px;
  margin-bottom: 15px;
}
.back-btn:hover {
  background: #475569;
}
</style>
</head>
<body>

<div class="container">
  <a href="student.php" class="back-btn">⬅ Back to Dashboard</a>
  <h1>📅 Your Class & Activity Schedule</h1>

  <table class="table">
    <thead>
      <tr>
        <th>Subject</th>
        <th>Title</th>
        <th>Description</th>
        <th>Type</th>
        <th>Date</th>
        <th>Time</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['subject_name']) ?></td>
            <td><?= htmlspecialchars($row['title']) ?></td>
            <td><?= htmlspecialchars($row['description']) ?></td>
            <td><span class="schedule-type <?= strtolower($row['schedule_type']) ?>"><?= ucfirst($row['schedule_type']) ?></span></td>
            <td><?= date("F d, Y", strtotime($row['date'])) ?></td>
            <td><?= date("h:i A", strtotime($row['time_start'])) ?> - <?= date("h:i A", strtotime($row['time_end'])) ?></td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="6" style="text-align:center;">No schedules available yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

</body>
</html>
