<?php
session_start();
require 'db.php';

// auth check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: teacher.php');
    exit;
}

$teacher_id = $_SESSION['user_id'];
$errors = [];
$success = null;

// fetch subjects (optional)
$subjects = [];
try {
    $stmt = $pdo->query("SELECT id, name FROM subjects ORDER BY name");
    $subjects = $stmt->fetchAll();
} catch (Exception $e) {
    // ignore if subjects table not present
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $subject_id = $_POST['subject_id'] ?? null;
    $description = trim($_POST['description'] ?? '');
    $date = $_POST['date'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $location = trim($_POST['location'] ?? '');

    // validation
    if ($title === '') $errors[] = "Title is required.";
    if ($date === '') $errors[] = "Date is required.";
    if ($start_time === '' || $end_time === '') $errors[] = "Start and end times are required.";
    if ($end_time <= $start_time) $errors[] = "End time must be after start time.";

    if (empty($errors)) {
        $sql = "INSERT INTO schedules
                (teacher_id, subject_id, title, description, date, start_time, end_time, location)
                VALUES (:teacher_id, :subject_id, :title, :description, :date, :start_time, :end_time, :location)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':teacher_id' => $teacher_id,
            ':subject_id' => $subject_id ?: null,
            ':title' => $title,
            ':description' => $description ?: null,
            ':date' => $date,
            ':start_time' => $start_time,
            ':end_time' => $end_time,
            ':location' => $location ?: null,
        ]);
        $success = "Schedule created successfully.";
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Create Schedule</title>
<link rel="stylesheet" href="schedule.css">
</head>
<body class="page-dark">
<div class="card center-card">
  <h2>Create Class Schedule</h2>

  <?php if ($success): ?>
    <div class="notice success"><?=htmlspecialchars($success)?></div>
  <?php endif; ?>

  <?php if ($errors): ?>
    <div class="notice error"><ul><?php foreach($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
  <?php endif; ?>

  <form method="post" class="form-grid">
    <label>Title
      <input name="title" required value="<?=htmlspecialchars($_POST['title'] ?? '')?>">
    </label>

    <label>Subject
      <select name="subject_id">
        <option value="">-- None --</option>
        <?php foreach($subjects as $s): ?>
          <option value="<?= $s['id'] ?>" <?= (isset($_POST['subject_id']) && $_POST['subject_id'] == $s['id']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($s['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>

    <label>Date
      <input type="date" name="date" required value="<?=htmlspecialchars($_POST['date'] ?? '')?>">
    </label>

    <label>Start time
      <input type="time" name="start_time" required value="<?=htmlspecialchars($_POST['start_time'] ?? '')?>">
    </label>

    <label>End time
      <input type="time" name="end_time" required value="<?=htmlspecialchars($_POST['end_time'] ?? '')?>">
    </label>

    <label>Location
      <input name="location" value="<?=htmlspecialchars($_POST['location'] ?? '')?>">
    </label>

    <label style="grid-column: 1 / -1">
      Description
      <textarea name="description"><?=htmlspecialchars($_POST['description'] ?? '')?></textarea>
    </label>

    <div style="grid-column: 1 / -1; text-align:right">
      <button type="submit" class="btn">Create Schedule</button>
      <a class="btn ghost" href="teacher_manage_schedules.php">Manage</a>
    </div>
  </form>
</div>
</body>
</html>
