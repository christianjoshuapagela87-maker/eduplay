<?php
session_start();
include 'db.php';

// --- Access Control (only admin) ---
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// --- Handle Enrollment Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_id'], $_POST['subject_id'])) {
    $student_id = intval($_POST['student_id']);
    $subject_id = intval($_POST['subject_id']);

    // Check if already enrolled
    $check = $conn->prepare("SELECT * FROM enrollments WHERE student_id=? AND subject_id=?");
    $check->bind_param("ii", $student_id, $subject_id);
    $check->execute();
    $exists = $check->get_result();

    if ($exists->num_rows > 0) {
        $message = "⚠️ Student is already enrolled in this subject.";
    } else {
        $stmt = $conn->prepare("INSERT INTO enrollments (student_id, subject_id) VALUES (?, ?)");
        if ($stmt->execute([$student_id, $subject_id])) {
            $message = "✅ Enrollment successful!";
        } else {
            $message = "❌ Failed to enroll student.";
        }
    }
}

// --- Fetch students and subjects ---
$students = $conn->query("SELECT id, username FROM users WHERE role='student' ORDER BY username ASC");
$subjects = $conn->query("SELECT id, name FROM subjects ORDER BY name ASC");

// --- Fetch current enrollments ---
$enrollments = $conn->query("
    SELECT e.id, u.username AS student_name, s.name AS subject_name
    FROM enrollments e
    JOIN users u ON e.student_id = u.id
    JOIN subjects s ON e.subject_id = s.id
    ORDER BY e.id DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin | Enroll Students</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
body {
  background: #0f172a;
  color: #e2e8f0;
  font-family: 'Poppins', sans-serif;
  margin: 0;
  padding: 0;
}
.container {
  max-width: 800px;
  margin: 80px auto;
  background: #1e293b;
  padding: 30px;
  border-radius: 12px;
  box-shadow: 0 0 15px rgba(0,0,0,0.4);
}
h1 {
  text-align: center;
  color: #38bdf8;
  margin-bottom: 20px;
}
form {
  display: flex;
  gap: 10px;
  justify-content: center;
  margin-bottom: 25px;
  flex-wrap: wrap;
}
select, button {
  padding: 10px;
  border-radius: 8px;
  border: none;
  font-size: 15px;
}
select {
  background: #334155;
  color: white;
}
button {
  background: #3b82f6;
  color: white;
  font-weight: 600;
  cursor: pointer;
}
button:hover { background: #2563eb; }
.message {
  text-align: center;
  margin-bottom: 15px;
  font-weight: 600;
}
table {
  width: 100%;
  border-collapse: collapse;
}
th, td {
  border-bottom: 1px solid #334155;
  padding: 10px;
  text-align: center;
}
th {
  color: #93c5fd;
  background: #1e293b;
}
tr:hover { background: #334155; }
.back {
  display: inline-block;
  margin-top: 20px;
  text-decoration: none;
  background: #64748b;
  color: white;
  padding: 8px 14px;
  border-radius: 8px;
}
.back:hover { background: #475569; }
</style>
</head>
<body>

<div class="container">
  <h1>🎓 Enroll Student to Subject</h1>

  <?php if (!empty($message)): ?>
    <div class="message"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

  <form method="POST">
    <select name="student_id" required>
      <option value="">Select Student</option>
      <?php while($s = $students->fetch_assoc()): ?>
        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['username']) ?></option>
      <?php endwhile; ?>
    </select>

    <select name="subject_id" required>
      <option value="">Select Subject</option>
      <?php while($sub = $subjects->fetch_assoc()): ?>
        <option value="<?= $sub['id'] ?>"><?= htmlspecialchars($sub['name']) ?></option>
      <?php endwhile; ?>
    </select>

    <button type="submit">Enroll</button>
  </form>

  <h2 style="text-align:center; color:#38bdf8;">📋 Current Enrollments</h2>
  <table>
    <tr><th>#</th><th>Student</th><th>Subject</th></tr>
    <?php if ($enrollments->num_rows > 0): ?>
      <?php while($row = $enrollments->fetch_assoc()): ?>
        <tr>
          <td><?= $row['id'] ?></td>
          <td><?= htmlspecialchars($row['student_name']) ?></td>
          <td><?= htmlspecialchars($row['subject_name']) ?></td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="3">No students enrolled yet.</td></tr>
    <?php endif; ?>
  </table>

  <div style="text-align:center;">
    <a href="admin.php" class="back">⬅ Back to Dashboard</a>
  </div>
</div>

</body>
</html>
