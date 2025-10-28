<?php
session_start();
include 'db.php';

// --- Access control ---
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['user']['id'];
$message = "";
$feedback = "";
$today_challenge = null;
$answered = false;
$answer_data = null;

// --- Get today's challenge (latest challenge for today) ---
$stmt = $conn->prepare("SELECT * FROM daily_challenge WHERE date_created = CURDATE() ORDER BY id DESC LIMIT 1");
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    $today_challenge = $result->fetch_assoc();
    $challenge_id = (int)$today_challenge['id'];

    // --- Check if student already answered ---
    $stmt_check = $conn->prepare("SELECT * FROM daily_challenge_answers WHERE student_id = ? AND challenge_id = ?");
    if (!$stmt_check) {
        die("Prepare failed: " . $conn->error);
    }
    $stmt_check->bind_param("ii", $student_id, $challenge_id);
    $stmt_check->execute();
    $answer_result = $stmt_check->get_result();

    if ($answer_result && $answer_result->num_rows > 0) {
        $answered = true;
        $answer_data = $answer_result->fetch_assoc();
    } else {
        $answered = false;
    }

    $stmt_check->close();

    // --- Handle submission (only if not already answered) ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$answered) {
        // Basic validation
        if (!isset($_POST['answer']) || !in_array($_POST['answer'], ['A','B','C','D'])) {
            $message = "Please choose a valid answer.";
        } else {
            $selected = $_POST['answer'];
            $is_correct = ($selected === $today_challenge['correct_answer']) ? 1 : 0;

            $stmt_insert = $conn->prepare("
                INSERT INTO daily_challenge_answers (student_id, challenge_id, selected_answer, is_correct)
                VALUES (?, ?, ?, ?)
            ");
            if (!$stmt_insert) {
                $message = "Prepare failed: " . $conn->error;
            } else {
                $stmt_insert->bind_param("iisi", $student_id, $challenge_id, $selected, $is_correct);

                if ($stmt_insert->execute()) {
                    // Mark as answered and prepare answer_data for display
                    $answered = true;
                    $answer_data = [
                        'selected_answer' => $selected,
                        'is_correct' => $is_correct
                    ];
                    $feedback = $is_correct ? "✅ Correct! Great job!" : "❌ Incorrect. Better luck next time!";
                } else {
                    // handle unique constraint or other insert error
                    if ($conn->errno === 1062) { // duplicate
                        // Try to fetch the existing answer record and show it
                        $stmt_check2 = $conn->prepare("SELECT * FROM daily_challenge_answers WHERE student_id = ? AND challenge_id = ?");
                        if ($stmt_check2) {
                            $stmt_check2->bind_param("ii", $student_id, $challenge_id);
                            $stmt_check2->execute();
                            $res2 = $stmt_check2->get_result();
                            if ($res2 && $res2->num_rows > 0) {
                                $answered = true;
                                $answer_data = $res2->fetch_assoc();
                                $feedback = $answer_data['is_correct'] ? "✅ Correct!" : "❌ Incorrect!";
                            }
                            $stmt_check2->close();
                        } else {
                            $message = "Error retrieving existing answer: " . $conn->error;
                        }
                    } else {
                        $message = "Error submitting your answer: " . $stmt_insert->error;
                    }
                }
                $stmt_insert->close();
            }
        }
    }
} else {
    $message = "No Daily Challenge has been posted by your teacher today.";
}

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Daily Challenge | EduPlay</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap');
body { font-family: 'Poppins', sans-serif; background: #0a0f2c; color: #fff; margin: 0; padding: 0; }
.container { max-width: 680px; margin: 60px auto; background: #151b3d; padding: 30px; border-radius: 15px; box-shadow: 0 0 20px rgba(0,0,0,0.5); }
h1 { text-align:center; font-weight:600; color:#fff; margin-bottom:10px; }
.meta { text-align:center; color:#bfc6ff; margin-bottom:20px; font-size:14px; }
.question { font-size:18px; margin: 20px 0; }
.choices label { display:block; background:#1e255a; padding:10px; margin-bottom:10px; border-radius:10px; cursor:pointer; transition:0.2s; }
.choices label:hover { background:#283074; }
.choices input { margin-right:10px; }
button { width:100%; padding:12px; border:none; background:#4e6ef2; color:white; font-size:16px; border-radius:10px; cursor:pointer; }
.button-disabled { background: #6b6f9b; cursor: not-allowed; }
.message { text-align:center; margin-top:16px; font-size:15px; color:#ffd3d3; }
.feedback { text-align:center; margin-top:16px; font-size:16px; color:#dff0d8; }
.small { font-size:13px; color:#bfc6ff; margin-top:8px; text-align:center; }
</style>
</head>
<body>
<div class="container">
  <h1>🎯 Daily Challenge</h1>

  <?php if ($message && !$today_challenge): ?>
    <div class="message"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

  <?php if ($today_challenge): ?>
    <div class="meta">Posted today</div>
    <div class="question"><?= htmlspecialchars($today_challenge['question']) ?></div>

    <?php if (!$answered): ?>
      <form method="POST" novalidate>
        <div class="choices">
          <label><input type="radio" name="answer" value="A" required> A. <?= htmlspecialchars($today_challenge['choice_a']) ?></label>
          <label><input type="radio" name="answer" value="B"> B. <?= htmlspecialchars($today_challenge['choice_b']) ?></label>
          <label><input type="radio" name="answer" value="C"> C. <?= htmlspecialchars($today_challenge['choice_c']) ?></label>
          <label><input type="radio" name="answer" value="D"> D. <?= htmlspecialchars($today_challenge['choice_d']) ?></label>
        </div>
        <button type="submit">Submit Answer</button>
      </form>
    <?php else: ?>
      <?php
        // Ensure $answer_data is an array and has required keys
        $selected = isset($answer_data['selected_answer']) ? $answer_data['selected_answer'] : ($answer_data['selected'] ?? null);
        $is_correct = isset($answer_data['is_correct']) ? (int)$answer_data['is_correct'] : (isset($answer_data['isCorrect']) ? (int)$answer_data['isCorrect'] : null);
      ?>
      <div class="feedback">
        <strong>You already answered this challenge.</strong><br>
        Your answer: <b><?= htmlspecialchars($selected ?? 'N/A') ?></b><br>
        <?= ($is_correct === 1) ? "<span>✅ Correct!</span>" : "<span>❌ Incorrect!</span>" ?>
      </div>
      <div class="small">If you think this is a mistake, contact your teacher or admin.</div>
    <?php endif; ?>

    <?php if ($feedback): ?>
      <div class="feedback"><?= htmlspecialchars($feedback) ?></div>
    <?php endif; ?>

    <?php if ($message && $today_challenge): ?>
      <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

  <?php endif; ?>
</div>
</body>
</html>
