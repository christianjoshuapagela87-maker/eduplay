<?php
session_start();
include 'db.php';

// Only teachers can access this page
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];

// Get subject_id from query
if (!isset($_GET['subject_id'])) {
    die("Subject not specified.");
}
$subject_id = intval($_GET['subject_id']);

// Verify subject belongs to the teacher
$check_stmt = $conn->prepare("SELECT * FROM subjects WHERE id = ? AND teacher_id = ?");
$check_stmt->bind_param("ii", $subject_id, $teacher_id);
$check_stmt->execute();
$subject = $check_stmt->get_result()->fetch_assoc();

if (!$subject) {
    die("Unauthorized or invalid subject.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $file_path = '';

    if (!empty($_FILES['file']['name'])) {
        $upload_dir = "uploads/lessons/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $filename = time() . "_" . basename($_FILES['file']['name']);
        $target_file = $upload_dir . $filename;

        $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowed_types = ['pdf', 'docx', 'pptx', 'txt', 'mp4', 'jpg', 'png', 'jpeg'];

        if (in_array($file_type, $allowed_types)) {
            if (move_uploaded_file($_FILES['file']['tmp_name'], $target_file)) {
                $file_path = $target_file;

                // Insert into subject_lessons
                $stmt = $conn->prepare("
                    INSERT INTO subject_lessons (subject_id, title, description, file_path)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->bind_param("isss", $subject_id, $title, $description, $file_path);
                $stmt->execute();

                echo "<script>alert('Lesson uploaded successfully!'); window.location='lessons.php';</script>";
                exit;
            } else {
                $error = "File upload failed.";
            }
        } else {
            $error = "Invalid file type. Allowed: PDF, DOCX, PPTX, TXT, MP4, JPG, PNG.";
        }
    } else {
        $error = "Please select a file to upload.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add Lesson - <?= htmlspecialchars($subject['name']); ?></title>
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: radial-gradient(circle at top left, #0a0a20, #111132, #050515);
      color: #eaeaea;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      margin: 0;
    }

    .form-container {
      background: rgba(20, 20, 40, 0.85);
      backdrop-filter: blur(10px);
      padding: 40px 50px;
      border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.5);
      width: 90%;
      max-width: 600px;
      animation: fadeIn 0.8s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    h2 {
      text-align: center;
      color: #5cb8ff;
      margin-bottom: 25px;
    }

    label {
      font-weight: 500;
      color: #b0cfff;
    }

    input[type="text"],
    textarea,
    input[type="file"] {
      width: 100%;
      padding: 10px;
      margin-top: 6px;
      margin-bottom: 15px;
      border: none;
      border-radius: 8px;
      background: rgba(255,255,255,0.1);
      color: #fff;
    }

    input[type="file"] {
      background: none;
    }

    textarea {
      height: 100px;
      resize: none;
    }

    button {
      width: 100%;
      background: linear-gradient(135deg, #4da3ff, #0078ff);
      color: #fff;
      padding: 12px;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-size: 1rem;
      transition: all 0.3s ease;
    }

    button:hover {
      background: linear-gradient(135deg, #6bb5ff, #00bfff);
      transform: translateY(-2px);
    }

    .back-btn {
      display: inline-block;
      margin-bottom: 15px;
      color: #4da3ff;
      text-decoration: none;
    }

    .error {
      background: rgba(255, 77, 77, 0.1);
      color: #ff7777;
      padding: 10px;
      border-radius: 8px;
      text-align: center;
      margin-bottom: 15px;
    }
  </style>
</head>
<body>
  <div class="form-container">
    <a href="lessons.php" class="back-btn">← Back to Lessons</a>
    <h2>Add Lesson to <?= htmlspecialchars($subject['name']); ?></h2>

    <?php if (!empty($error)): ?>
      <div class="error"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <label>Lesson Title:</label>
      <input type="text" name="title" required>

      <label>Description:</label>
      <textarea name="description" required></textarea>

      <label>Upload File:</label>
      <input type="file" name="file" accept=".pdf,.docx,.pptx,.txt,.mp4,.jpg,.jpeg,.png" required>

      <button type="submit">Upload Lesson</button>
    </form>
  </div>
</body>
</html>
