<?php
session_start();
include 'db.php';

// ✅ Only Admin Can Access
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// ✅ Get Schedule ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid Schedule ID");
}
$id = intval($_GET['id']);

// ✅ Fetch schedule details
$stmt = $conn->prepare("SELECT * FROM schedules WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$schedule = $result->fetch_assoc();
$stmt->close();

if (!$schedule) {
    die("Schedule not found.");
}

// ✅ Fetch teachers for dropdown
$teachers = $conn->query("SELECT id, username FROM users WHERE role = 'teacher'");

// ✅ Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_schedule'])) {
    $subject = trim($_POST['subject']);
    $teacher_id = $_POST['teacher_id'];
    $section = trim($_POST['section']);
    $day = $_POST['day'];
    $time = $_POST['time'];
    $room = trim($_POST['room']);

    $stmt = $conn->prepare("UPDATE schedules SET subject=?, teacher_id=?, section=?, day=?, time=?, room=? WHERE id=?");
    $stmt->bind_param("sissssi", $subject, $teacher_id, $section, $day, $time, $room, $id);
    $stmt->execute();
    $stmt->close();

    $success = "✅ Schedule updated successfully!";
    $result = $conn->query("SELECT * FROM schedules WHERE id = $id");
    $schedule = $result->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>✏️ Edit Schedule | EduPlay Admin</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;500;700&display=swap');
body {
  font-family: 'Poppins', sans-serif;
  background: linear-gradient(135deg, #0f172a, #1e293b, #0f172a);
  min-height: 100vh;
  margin: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #f8fafc;
}
.container {
  width: 420px;
  background: rgba(15, 23, 42, 0.8);
  border: 1px solid rgba(56, 189, 248, 0.4);
  border-radius: 20px;
  padding: 35px;
  box-shadow: 0 0 30px rgba(56, 189, 248, 0.4);
  backdrop-filter: blur(20px);
  animation: fadeInUp 0.6s ease;
}
@keyframes fadeInUp {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}
h1 {
  text-align: center;
  color: #38bdf8;
  font-weight: 600;
  font-size: 1.8rem;
  text-shadow: 0 0 10px rgba(56,189,248,0.6);
  margin-bottom: 20px;
}
form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}
input, select {
  background: rgba(30,41,59,0.6);
  border: 1px solid rgba(56,189,248,0.4);
  border-radius: 10px;
  color: #f8fafc;
  font-size: 15px;
  padding: 12px;
  outline: none;
  transition: all 0.3s ease;
}
input:focus, select:focus {
  border-color: #38bdf8;
  box-shadow: 0 0 8px rgba(56,189,248,0.6);
}
button {
  background: linear-gradient(90deg, #38bdf8, #0ea5e9);
  color: #0f172a;
  border: none;
  border-radius: 12px;
  padding: 12px;
  font-weight: bold;
  font-size: 15px;
  cursor: pointer;
  transition: 0.3s;
  box-shadow: 0 0 10px rgba(56,189,248,0.5);
}
button:hover {
  transform: scale(1.05);
  box-shadow: 0 0 20px rgba(56,189,248,0.7);
}
.success {
  background: rgba(16,185,129,0.2);
  color: #34d399;
  border: 1px solid #10b981;
  padding: 10px;
  border-radius: 10px;
  text-align: center;
  margin-bottom: 15px;
}
.back-btn {
  display: block;
  text-align: center;
  margin-bottom: 20px;
  text-decoration: none;
  background: rgba(56,189,248,0.2);
  border: 1px solid rgba(56,189,248,0.5);
  color: #38bdf8;
  font-weight: 600;
  border-radius: 10px;
  padding: 10px;
  transition: 0.3s;
}
.back-btn:hover {
  background: rgba(56,189,248,0.4);
  transform: scale(1.05);
}
</style>
</head>
<body>
<div class="container">
  <a href="admin_schedule.php" class="back-btn">← Back to Schedule</a>
  <h1>✏️ Edit Schedule</h1>

  <?php if (isset($success)): ?>
    <div class="success"><?= $success ?></div>
  <?php endif; ?>

  <form method="POST">
    <input type="text" name="subject" value="<?= htmlspecialchars($schedule['subject']) ?>" placeholder="Subject" required>

    <select name="teacher_id" required>
      <option value="">Select Teacher</option>
      <?php while ($t = $teachers->fetch_assoc()): ?>
        <option value="<?= $t['id'] ?>" <?= ($t['id'] == $schedule['teacher_id']) ? 'selected' : '' ?>>
          <?= htmlspecialchars($t['username']) ?>
        </option>
      <?php endwhile; ?>
    </select>

    <input type="text" name="section" value="<?= htmlspecialchars($schedule['section']) ?>" placeholder="Section" required>

    <select name="day" required>
      <?php
      $days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
      foreach ($days as $day) {
          $sel = ($schedule['day'] === $day) ? 'selected' : '';
          echo "<option $sel>$day</option>";
      }
      ?>
    </select>

    <input type="text" name="time" value="<?= htmlspecialchars($schedule['time']) ?>" placeholder="Time (e.g. 9:00 AM - 10:30 AM)" required>
    <input type="text" name="room" value="<?= htmlspecialchars($schedule['room']) ?>" placeholder="Room" required>

    <button type="submit" name="update_schedule">💾 Save Changes</button>
  </form>
</div>
</body>
</html>
