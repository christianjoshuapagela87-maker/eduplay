<?php
session_start();
include 'db.php';

// Only logged-in teachers can access
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
if ($_SESSION['user']['role'] !== 'teacher') {
    header("Location: student.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];

// Fetch subjects owned by this teacher
$subjects_stmt = $conn->prepare("SELECT id, name, code FROM subjects WHERE teacher_id = ?");
$subjects_stmt->bind_param("i", $teacher_id);
$subjects_stmt->execute();
$subjects_result = $subjects_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>📘 Lessons Management</title>
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: radial-gradient(circle at top left, #0a0a20, #111132, #050515);
      color: #eaeaea;
      margin: 0;
      padding: 0;
      display: flex;
      flex-direction: column;
      align-items: center;
      min-height: 100vh;
      overflow-x: hidden;
    }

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
      animation: fadeIn 0.8s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    h2 {
      color: #5cb8ff;
      text-align: center;
      margin-bottom: 20px;
    }

    .subject-section {
      margin-bottom: 50px;
      background: rgba(255, 255, 255, 0.04);
      border-radius: 15px;
      padding: 25px;
    }

    .subject-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      margin-bottom: 20px;
    }

    .subject-header h3 {
      color: #4da3ff;
    }

    .add-lesson-btn {
      background: linear-gradient(135deg, #4da3ff, #0078ff);
      color: white;
      padding: 10px 18px;
      border-radius: 8px;
      text-decoration: none;
      transition: all 0.3s;
    }

    .add-lesson-btn:hover {
      background: linear-gradient(135deg, #6bb5ff, #00bfff);
      transform: translateY(-2px);
    }

    table {
      width: 100%;
      border-collapse: collapse;
      color: #ddd;
      margin-top: 10px;
    }

    th, td {
      padding: 12px;
      text-align: left;
    }

    th {
      background: rgba(255, 255, 255, 0.08);
      color: #5cb8ff;
      text-transform: uppercase;
      font-size: 0.9rem;
    }

    tr:nth-child(even) {
      background: rgba(255, 255, 255, 0.05);
    }

    tr:hover {
      background: rgba(77, 163, 255, 0.08);
      transform: scale(1.01);
      transition: 0.3s;
    }

    .actions a {
      text-decoration: none;
      color: #4da3ff;
      margin-right: 10px;
      transition: 0.3s;
    }

    .actions a:hover {
      color: #00bfff;
      text-decoration: underline;
    }

    .student-list {
      margin-top: 15px;
      font-size: 0.9rem;
      color: #aaa;
      background: rgba(0, 0, 20, 0.3);
      padding: 10px 15px;
      border-radius: 10px;
    }

    .student-list strong {
      color: #5cb8ff;
    }

    .student-list span {
      background: rgba(77,163,255,0.15);
      color: #5cb8ff;
      padding: 4px 9px;
      border-radius: 6px;
      margin-right: 5px;
      display: inline-block;
      margin-bottom: 5px;
    }

    .empty {
      color: #999;
      text-align: center;
      padding: 15px;
    }

    .back-btn {
      background: linear-gradient(135deg, #4da3ff, #1e90ff);
      color: white;
      padding: 10px 18px;
      border-radius: 8px;
      text-decoration: none;
      margin-bottom: 25px;
      transition: all 0.3s ease;
    }

    .back-btn:hover {
      background: linear-gradient(135deg, #6bb5ff, #00bfff);
      transform: translateY(-2px);
    }
  </style>
</head>
<body>
  <div class="container">
    <a href="teacher.php" class="back-btn">← Back to Dashboard</a>
    <h2>📘 Lessons Management</h2>

    <?php if ($subjects_result->num_rows > 0): ?>
      <?php while ($subject = $subjects_result->fetch_assoc()): ?>
        <div class="subject-section">
          <div class="subject-header">
            <h3><?= htmlspecialchars($subject['name']); ?> <span style="color:#888;">(<?= htmlspecialchars($subject['code']); ?>)</span></h3>
            <a href="add_lesson.php?subject_id=<?= $subject['id']; ?>" class="add-lesson-btn">+ Add Lesson</a>
          </div>

          <!-- Fetch lessons for this subject -->
          <?php
          $lessons_stmt = $conn->prepare("SELECT * FROM subject_lessons WHERE subject_id = ? ORDER BY upload_date DESC");
          $lessons_stmt->bind_param("i", $subject['id']);
          $lessons_stmt->execute();
          $lessons_result = $lessons_stmt->get_result();
          ?>

          <table>
            <tr>
              <th>Title</th>
              <th>Description</th>
              <th>File</th>
              <th>Uploaded</th>
              <th>Actions</th>
            </tr>

            <?php if ($lessons_result->num_rows > 0): ?>
              <?php while ($lesson = $lessons_result->fetch_assoc()): ?>
                <tr>
                  <td><?= htmlspecialchars($lesson['title']); ?></td>
                  <td><?= htmlspecialchars($lesson['description']); ?></td>
                  <td><a href="<?= htmlspecialchars($lesson['file_path']); ?>" target="_blank" style="color:#4da3ff;">View</a></td>
                  <td><?= htmlspecialchars($lesson['upload_date']); ?></td>
                  <td class="actions">
                    <a href="edit_lesson.php?id=<?= $lesson['id']; ?>&subject_id=<?= $subject['id']; ?>">Edit</a>
                    <a href="delete_lesson.php?id=<?= $lesson['id']; ?>&subject_id=<?= $subject['id']; ?>" onclick="return confirm('Delete this lesson?');">Delete</a>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="5" class="empty">No lessons uploaded yet.</td></tr>
            <?php endif; ?>
          </table>

          <!-- ✅ Enrolled students (fixed query) -->
          <?php
          $students_stmt = $conn->prepare("
            SELECT u.full_name 
            FROM student_subjects ss
            JOIN users u ON u.id = ss.student_id
            WHERE ss.subject_id = ? AND u.role = 'student'
          ");
          $students_stmt->bind_param("i", $subject['id']);
          $students_stmt->execute();
          $students_result = $students_stmt->get_result();
          ?>

          <div class="student-list">
            <strong>Enrolled Students:</strong><br>
            <?php if ($students_result->num_rows > 0): ?>
              <?php while ($stud = $students_result->fetch_assoc()): ?>
                <span><?= htmlspecialchars($stud['full_name']); ?></span>
              <?php endwhile; ?>
            <?php else: ?>
              <p>No students enrolled yet.</p>
            <?php endif; ?>
          </div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p>No subjects found for your account.</p>
    <?php endif; ?>
  </div>
</body>
</html>
