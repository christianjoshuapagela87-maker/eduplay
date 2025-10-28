<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role'])) {
    die("Unauthorized - please login first.");
}

if ($_SESSION['role'] !== 'teacher') {
    die("Unauthorized - only teachers can create subjects.");
}

$message = "";

// ✅ Create Subject — only when the "create_subject" button is clicked
if (isset($_POST['create_subject'])) {
    $name = trim($_POST['subject_name']);
    $teacher_id = $_SESSION['user_id'];
    $code = strtoupper(substr(md5(time() . rand()), 0, 6));

    if (!empty($name)) {
        $stmt = $conn->prepare("INSERT INTO subjects (name, code, teacher_id) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $name, $code, $teacher_id);

        if ($stmt->execute()) {
            $message = "✅ Subject created successfully! Code: <b>$code</b>";
        } else {
            $message = "❌ Error: " . $conn->error;
        }
        $stmt->close();
    } else {
        $message = "⚠️ Please enter a subject name.";
    }
}

// ✅ Delete Subject — only when the "delete_subject" button is clicked
if (isset($_POST['delete_subject'])) {
    $subject_id = $_POST['subject_id'];

    // First, delete dependent rows in student_subjects
    $stmt1 = $conn->prepare("DELETE FROM student_subjects WHERE subject_id = ?");
    $stmt1->bind_param("i", $subject_id);
    $stmt1->execute();

    // Now delete the subject itself
    $stmt2 = $conn->prepare("DELETE FROM subjects WHERE id = ?");
    $stmt2->bind_param("i", $subject_id);
    $stmt2->execute();

    echo "<script>alert('Subject removed successfully'); window.location='create_subject.php';</script>";
}



// ✅ Fetch subjects created by this teacher
$teacher_id = $_SESSION['user_id'];
$result = $conn->query("SELECT * FROM subjects WHERE teacher_id = $teacher_id ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Create Subject</title>
<style>
  :root {
    --bg: #0f172a;
    --card: #1e293b;
    --text: #e2e8f0;
    --muted: #94a3b8;
    --brand: #22d3ee;
    --accent: #a78bfa;
    --hover: #334155;
    --radius: 14px;
    --shadow: 0 10px 25px rgba(0, 0, 0, .35);
  }

  body {
    background: var(--bg);
    color: var(--text);
    font-family: "Poppins", sans-serif;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    margin: 0;
    padding: 20px;
  }

  .container {
    background: var(--card);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding: 30px 40px;
    width: 400px;
    text-align: center;
    animation: fadeIn 0.6s ease-in-out;
    margin-bottom: 30px;
  }

  h2 {
    margin-bottom: 20px;
    color: var(--brand);
  }

  input[type="text"] {
    width: 100%;
    padding: 10px;
    margin-bottom: 15px;
    border: 2px solid var(--hover);
    border-radius: var(--radius);
    background: #1e293b;
    color: var(--text);
    font-size: 16px;
  }

  input[type="text"]::placeholder {
    color: var(--muted);
  }

  button {
    background: var(--brand);
    border: none;
    padding: 12px 20px;
    border-radius: var(--radius);
    font-size: 16px;
    color: #0f172a;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
  }

  button:hover {
    background: var(--accent);
    transform: scale(1.05);
  }

  .message {
    margin-top: 15px;
    padding: 10px;
    background: rgba(255,255,255,0.1);
    border-radius: 6px;
    font-size: 14px;
  }

  .subject-list {
    background: var(--card);
    border-radius: var(--radius);
    padding: 20px;
    box-shadow: var(--shadow);
    width: 500px;
    text-align: left;
  }

  .subject-item {
    background: var(--hover);
    border-radius: var(--radius);
    padding: 15px;
    margin-bottom: 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .subject-item:hover {
    background: #475569;
  }

  .subject-info {
    display: flex;
    flex-direction: column;
  }

  .subject-name {
    font-weight: bold;
  }

  .subject-code {
    color: var(--brand);
    font-family: monospace;
  }

  .action-buttons {
    display: flex;
    gap: 8px;
  }

  .copy-btn, .delete-btn {
    background: none;
    border: 1px solid var(--brand);
    color: var(--brand);
    border-radius: var(--radius);
    padding: 6px 10px;
    font-size: 12px;
    cursor: pointer;
    transition: 0.3s;
  }

  .copy-btn:hover {
    background: var(--brand);
    color: #0f172a;
  }

  .delete-btn {
    border-color: #f87171;
    color: #f87171;
  }

  .delete-btn:hover {
    background: #f87171;
    color: #0f172a;
  }

  @keyframes fadeIn {
    from {opacity: 0; transform: translateY(-20px);}
    to {opacity: 1; transform: translateY(0);}
  }
</style>
</head>
<body>

  <div class="container">
    <h2>Create a New Subject</h2>
    <form method="post">
      <input type="text" name="subject_name" placeholder="e.g., Science 101" required>
      <button type="submit" name="create_subject">Create Subject</button>
    </form>
    <?php if ($message): ?>
      <div class="message"><?= $message ?></div>
    <?php endif; ?>
  </div>

  <div class="subject-list">
    <h3>📚 Your Subjects</h3>
    <?php if ($result->num_rows > 0): ?>
      <?php while($row = $result->fetch_assoc()): ?>
        <div class="subject-item">
          <div class="subject-info">
            <span class="subject-name"><?= htmlspecialchars($row['name']) ?></span>
            <span class="subject-code"><?= htmlspecialchars($row['code']) ?></span>
          </div>
          <div class="action-buttons">
            <button class="copy-btn" onclick="copyCode('<?= $row['code'] ?>')">Copy Code</button>
            <form method="post" style="display:inline;">
              <input type="hidden" name="subject_id" value="<?= $row['id'] ?>">
              <button type="submit" name="delete_subject" class="delete-btn">Remove</button>
            </form>
          </div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p style="color: var(--muted);">No subjects created yet.</p>
    <?php endif; ?>
  </div>

<script>
function copyCode(code) {
  navigator.clipboard.writeText(code);
  alert("Copied: " + code);
}
</script>

</body>
</html>
