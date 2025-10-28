<?php
session_start();
include 'db.php';

// ✅ Allow only admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Handle Add Schedule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_schedule'])) {
    $subject = trim($_POST['subject']);
    $teacher_id = $_POST['teacher_id'];
    $section = trim($_POST['section']);
    $day = $_POST['day'];
    $time = $_POST['time'];
    $room = trim($_POST['room']);

    $stmt = $conn->prepare("INSERT INTO schedules (subject, teacher_id, section, day, time, room) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sissss", $subject, $teacher_id, $section, $day, $time, $room);
    $stmt->execute();
    $stmt->close();
    header("Location: admin_schedule.php");
    exit;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM schedules WHERE id = $id");
    header("Location: admin_schedule.php");
    exit;
}

// Fetch all schedules
$schedules = $conn->query("
    SELECT s.*, u.username AS teacher_name 
    FROM schedules s
    LEFT JOIN users u ON s.teacher_id = u.id
    ORDER BY FIELD(day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), time
");

// Fetch teachers for dropdown
$teachers = $conn->query("SELECT id, username FROM users WHERE role = 'teacher'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>📅 Admin Schedule | EduPlay</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;500;700&display=swap');

body {
  font-family: 'Poppins', sans-serif;
  background: radial-gradient(circle at top left, #0f172a, #1e293b 70%);
  color: #f8fafc;
  margin: 0;
  padding: 40px;
}

.container {
  max-width: 1200px;
  margin: auto;
  background: rgba(15, 23, 42, 0.9);
  border-radius: 24px;
  padding: 40px;
  box-shadow: 0 0 30px rgba(56,189,248,0.3);
}

h1 {
  text-align: center;
  color: #38bdf8;
  font-size: 2.3em;
  margin-bottom: 30px;
  text-shadow: 0 0 15px rgba(56,189,248,0.4);
}

.back-btn {
  display: inline-block;
  margin-bottom: 20px;
  padding: 10px 20px;
  background: linear-gradient(90deg, #38bdf8, #0ea5e9);
  color: #0f172a;
  font-weight: bold;
  text-decoration: none;
  border-radius: 10px;
  transition: 0.3s;
}
.back-btn:hover {
  background: linear-gradient(90deg, #0ea5e9, #38bdf8);
  transform: scale(1.05);
}

table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 25px;
  border-radius: 12px;
  overflow: hidden;
}

th, td {
  padding: 14px 12px;
  text-align: left;
}
th {
  background: #334155;
  color: #f1f5f9;
  font-weight: 600;
}
tr:nth-child(even) { background: #1e293b; }
tr:nth-child(odd) { background: #0f172a; }
tr:hover {
  background: rgba(56,189,248,0.1);
  transition: 0.2s;
}

.action-btn {
  padding: 7px 12px;
  border: none;
  border-radius: 6px;
  font-weight: bold;
  cursor: pointer;
  transition: 0.3s;
  text-decoration: none;
  font-size: 0.9rem;
}
.edit { background: #10b981; color: #fff; }
.edit:hover { background: #059669; }
.delete { background: #ef4444; color: #fff; }
.delete:hover { background: #b91c1c; }

.schedule-card {
  background: linear-gradient(145deg, #0f172a, #1e293b);
  border-radius: 20px;
  padding: 30px;
  margin-top: 50px;
  box-shadow: 0 8px 25px rgba(0,0,0,0.4);
  transition: all 0.3s ease-in-out;
}
.schedule-card:hover {
  box-shadow: 0 0 25px rgba(56,189,248,0.5);
}
.schedule-card h2 {
  color: #38bdf8;
  font-size: 1.6rem;
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 25px;
  font-weight: 600;
  text-shadow: 0 0 10px rgba(56,189,248,0.3);
}
.schedule-form {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
}
.schedule-form input,
.schedule-form select {
  background: #0f172a;
  border: 1px solid #38bdf8;
  border-radius: 10px;
  padding: 12px;
  color: #e2e8f0;
  font-size: 0.95rem;
  transition: 0.3s;
}
.schedule-form input:focus,
.schedule-form select:focus {
  border-color: #0ea5e9;
  box-shadow: 0 0 8px rgba(14,165,233,0.5);
  outline: none;
}
.add-btn {
  grid-column: span 2;
  background: linear-gradient(90deg, #0ea5e9, #38bdf8);
  border: none;
  border-radius: 10px;
  color: #0f172a;
  font-weight: 700;
  padding: 14px;
  font-size: 1rem;
  transition: all 0.3s;
  cursor: pointer;
}
.add-btn:hover {
  background: linear-gradient(90deg, #38bdf8, #0ea5e9);
  transform: scale(1.05);
}

/* Responsive */
@media (max-width: 768px) {
  .schedule-form {
    grid-template-columns: 1fr;
  }
  .container {
    padding: 25px;
  }
  h1 {
    font-size: 1.8em;
  }
}
</style>
</head>
<body>

<div class="container">
  <a href="admin.php" class="back-btn">← Back to Dashboard</a>
  <h1>📅 Manage Class Schedules</h1>

  <table>
    <tr>
      <th>Subject</th>
      <th>Teacher</th>
      <th>Section</th>
      <th>Day</th>
      <th>Time</th>
      <th>Room</th>
      <th>Action</th>
    </tr>
    <?php if ($schedules->num_rows > 0): ?>
      <?php while($row = $schedules->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['subject']); ?></td>
          <td><?= htmlspecialchars($row['teacher_name'] ?? 'Unassigned'); ?></td>
          <td><?= htmlspecialchars($row['section']); ?></td>
          <td><?= htmlspecialchars($row['day']); ?></td>
          <td><?= htmlspecialchars($row['time']); ?></td>
          <td><?= htmlspecialchars($row['room']); ?></td>
          <td>
            <a href="admin_schedule_edit.php?id=<?= $row['id']; ?>" class="action-btn edit">Edit</a>
            <a href="admin_schedule.php?delete=<?= $row['id']; ?>" class="action-btn delete" onclick="return confirm('Delete this schedule?');">Delete</a>
          </td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="7" style="text-align:center;">No schedules yet.</td></tr>
    <?php endif; ?>
  </table>

  <div class="schedule-card">
    <h2>➕ Add New Schedule</h2>
    <form method="POST" class="schedule-form">
      <input type="text" name="subject" placeholder="🧠 Subject Name" required>
      <select name="teacher_id" required>
        <option value="">👩‍🏫 Select Teacher</option>
        <?php while($t = $teachers->fetch_assoc()): ?>
          <option value="<?= $t['id']; ?>"><?= htmlspecialchars($t['username']); ?></option>
        <?php endwhile; ?>
      </select>
      <input type="text" name="section" placeholder="🏫 Section (e.g. A, B, C)" required>
      <select name="day" required>
        <option value="">📆 Select Day</option>
        <option>Monday</option><option>Tuesday</option>
        <option>Wednesday</option><option>Thursday</option>
        <option>Friday</option><option>Saturday</option><option>Sunday</option>
      </select>
      <input type="text" name="time" placeholder="⏰ Time (e.g. 9:00 AM - 10:30 AM)" required>
      <input type="text" name="room" placeholder="🏠 Room (e.g. 101)" required>
      <button type="submit" name="add_schedule" class="add-btn">+ Add Schedule</button>
    </form>
  </div>
</div>
</body>
</html>
