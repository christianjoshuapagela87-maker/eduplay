<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['user']['role'] !== 'teacher') {
    header("Location: student.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];
$subject_id = $_GET['subject_id'] ?? null;
$student_id = $_GET['student_id'] ?? null;

// Verify subject belongs to the teacher
$check_subject = $conn->prepare("SELECT * FROM subjects WHERE id = ? AND teacher_id = ?");
$check_subject->bind_param("ii", $subject_id, $teacher_id);
$check_subject->execute();
$subject = $check_subject->get_result()->fetch_assoc();

if (!$subject) {
    die("Invalid subject access.");
}

// Handle new schedule submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $schedule_type = $_POST['schedule_type'];
    $date = $_POST['date'];
    $time_start = $_POST['time_start'];
    $time_end = $_POST['time_end'];

    $insert = $conn->prepare("INSERT INTO student_schedules (subject_id, title, description, schedule_type, date, time_start, time_end)
                              VALUES (?, ?, ?, ?, ?, ?, ?)");
    $insert->bind_param("issssss", $subject_id, $title, $description, $schedule_type, $date, $time_start, $time_end);
    $insert->execute();
    header("Location: schedule_details.php?subject_id=$subject_id&student_id=$student_id");
    exit;
}

// Fetch schedules for this subject
$schedules = $conn->prepare("SELECT * FROM student_schedules WHERE subject_id = ? ORDER BY date ASC, time_start ASC");
$schedules->bind_param("i", $subject_id);
$schedules->execute();
$schedules_result = $schedules->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($subject['name']); ?> | Schedule Management</title>
  <style>
    /* ===== Base ===== */
    * {
      box-sizing: border-box;
    }

    body {
      font-family: 'Poppins', sans-serif;
      background: radial-gradient(circle at top left, #0a0a20, #111132, #050515);
      color: #eaeaea;
      margin: 0;
      padding: 0;
      display: flex;
      justify-content: center;
      align-items: flex-start;
      min-height: 100vh;
      overflow-x: hidden;
    }

    /* ===== Container ===== */
    .container {
      background: rgba(20, 20, 40, 0.75);
      backdrop-filter: blur(18px);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 20px;
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
      width: 90%;
      max-width: 1100px;
      margin: 60px 0;
      padding: 40px 50px;
      animation: fadeIn 1s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(30px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* ===== Header ===== */
    .header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
    }

    h2 {
      color: #5cb8ff;
      font-weight: 600;
      letter-spacing: 1px;
    }

    .back-btn {
      background: linear-gradient(135deg, #4da3ff, #1e90ff);
      color: white;
      padding: 10px 18px;
      border-radius: 8px;
      text-decoration: none;
      transition: all 0.3s ease;
      box-shadow: 0 3px 10px rgba(77,163,255,0.4);
    }

    .back-btn:hover {
      background: linear-gradient(135deg, #6bb5ff, #00bfff);
      transform: translateY(-2px);
    }

    /* ===== Form ===== */
    form {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 20px;
      margin-top: 25px;
      background: rgba(255, 255, 255, 0.05);
      padding: 25px;
      border-radius: 15px;
      animation: fadeIn 0.8s ease;
    }

    input, select, textarea {
      padding: 12px;
      border-radius: 10px;
      border: none;
      background: rgba(255,255,255,0.08);
      color: #fff;
      font-size: 0.95rem;
      outline: none;
      transition: all 0.3s ease;
    }

    input:focus, select:focus, textarea:focus {
      background: rgba(255,255,255,0.15);
      box-shadow: 0 0 8px #4da3ff;
    }

    textarea {
      grid-column: span 2;
      resize: none;
      height: 80px;
    }

    button {
      grid-column: span 2;
      background: linear-gradient(135deg, #4da3ff, #0078ff);
      border: none;
      color: #fff;
      font-weight: 600;
      padding: 12px 18px;
      border-radius: 12px;
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: 0 4px 15px rgba(0, 120, 255, 0.4);
    }

    button:hover {
      transform: translateY(-2px);
      background: linear-gradient(135deg, #6bb5ff, #00bfff);
    }

    /* ===== Table ===== */
    .table-container {
      margin-top: 40px;
      overflow-x: auto;
      border-radius: 12px;
      background: rgba(255,255,255,0.05);
      padding: 10px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      color: #ddd;
    }

    th, td {
      padding: 14px 12px;
      text-align: left;
    }

    th {
      background: rgba(255,255,255,0.08);
      color: #5cb8ff;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    tr {
      transition: all 0.3s ease;
    }

    tr:nth-child(even) {
      background: rgba(255,255,255,0.04);
    }

    tr:hover {
      background: rgba(77,163,255,0.08);
      transform: scale(1.01);
    }

    .actions a {
      color: #4da3ff;
      margin-right: 12px;
      text-decoration: none;
      font-weight: 500;
      transition: 0.3s;
    }

    .actions a:hover {
      color: #00bfff;
      text-decoration: underline;
    }

    /* ===== Empty state ===== */
    .empty {
      text-align: center;
      padding: 20px;
      color: #aaa;
    }

    /* ===== Scrollbar ===== */
    ::-webkit-scrollbar {
      height: 6px;
    }
    ::-webkit-scrollbar-thumb {
      background: #4da3ff;
      border-radius: 10px;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h2>📅 <?= htmlspecialchars($subject['name']); ?> — Schedule Management</h2>
      <a href="activities_schedule.php" class="back-btn">← Back</a>
    </div>

    <form method="POST">
      <input type="text" name="title" placeholder="Title" required>
      <select name="schedule_type" required>
        <option value="class">Class</option>
        <option value="quiz">Quiz</option>
        <option value="exam">Exam</option>
        <option value="activity">Activity</option>
      </select>
      <input type="date" name="date" required>
      <input type="time" name="time_start" required>
      <input type="time" name="time_end" required>
      <textarea name="description" placeholder="Description" required></textarea>
      <button type="submit">➕ Add Schedule</button>
    </form>

    <div class="table-container">
      <table>
        <tr>
          <th>Type</th>
          <th>Title</th>
          <th>Date</th>
          <th>Time</th>
          <th>Description</th>
          <th>Actions</th>
        </tr>

        <?php if ($schedules_result->num_rows > 0): ?>
          <?php while ($row = $schedules_result->fetch_assoc()): ?>
            <tr>
              <td><?= ucfirst($row['schedule_type']); ?></td>
              <td><?= htmlspecialchars($row['title']); ?></td>
              <td><?= htmlspecialchars($row['date']); ?></td>
              <td><?= htmlspecialchars($row['time_start']) . ' - ' . htmlspecialchars($row['time_end']); ?></td>
              <td><?= htmlspecialchars($row['description']); ?></td>
              <td class="actions">
                <a href="edit_schedule.php?id=<?= $row['id']; ?>&subject_id=<?= $subject_id; ?>">Edit</a>
                <a href="delete_schedule.php?id=<?= $row['id']; ?>&subject_id=<?= $subject_id; ?>" onclick="return confirm('Delete this schedule?');">Delete</a>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="6" class="empty">No schedules yet. Add one above!</td></tr>
        <?php endif; ?>
      </table>
    </div>
  </div>
</body>
</html>

