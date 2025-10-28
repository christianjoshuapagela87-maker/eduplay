<?php
session_start();
include '../db.php'; // Make sure path is correct

// --- 1. Ensure user is logged in and is a teacher ---
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit;
}

// --- 2. Get POST data ---
$teacher_id = $_SESSION['user']['id'];
$subject_id = $_POST['subject_id'] ?? null;
$title = trim($_POST['title'] ?? '');
$status = 'Pending'; // default status
$questions = $_POST['questions'] ?? []; // array of ['question' => ..., 'answer' => ...]
$success_message = $_GET['msg'] ?? '';
// --- 3. Validate inputs ---
if (!$subject_id || !$title || empty($questions)) {
    die("Subject, title, and at least one question are required.");
}

// --- 4. Insert quiz into quizzes_new ---
$stmt = $conn->prepare("INSERT INTO quizzes_new (subject_id, teacher_id, title, status) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iiss", $subject_id, $teacher_id, $title, $status);

if (!$stmt->execute()) {
    die("Error inserting quiz: " . $stmt->error);
}

// --- 5. Get the new quiz ID ---
$quiz_id = $conn->insert_id;

// --- 6. Insert each question ---
foreach ($questions as $q) {
    $question_text = trim($q['question'] ?? '');
    $answer_text = trim($q['answer'] ?? '');
    
    if (!$question_text || !$answer_text) continue; // skip empty
    
    $stmt2 = $conn->prepare("INSERT INTO quiz_questions (quiz_id, question, answer) VALUES (?, ?, ?)");
    $stmt2->bind_param("iss", $quiz_id, $question_text, $answer_text);
    
    if (!$stmt2->execute()) {
        die("Error inserting question: " . $stmt2->error);
    }
}

// --- 7. Redirect to manage_games.php in the root folder ---
header("Location:../manage_games.php?msg=Quiz+submitted+for+approval");
exit;
?>

<?php if ($success_message): ?>
<div class="alert-success" id="success-alert">
  ✅ <?php echo htmlspecialchars($success_message); ?>
</div>
<?php endif; ?>
<style>
.alert-success {
  position: fixed;
  top: 20px;
  right: 20px;
  background: #28a745;
  color: white;
  padding: 15px 25px;
  border-radius: 8px;
  box-shadow: 0 4px 8px rgba(0,0,0,0.2);
  font-weight: 600;
  z-index: 1000;
  animation: fadeIn 0.4s ease-out;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(-10px); }
  to { opacity: 1; transform: translateY(0); }
}
</style>
<script>
  // Auto-hide the success message after 3 seconds
  const alertBox = document.getElementById('success-alert');
  if (alertBox) {
    setTimeout(() => {
      alertBox.style.transition = 'opacity 0.5s';
      alertBox.style.opacity = '0';
      setTimeout(() => alertBox.remove(), 500);
    }, 3000);
  }
</script>
