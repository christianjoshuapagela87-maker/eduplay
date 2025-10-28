<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}

$game_id = intval($_GET['game_id']);
$game_type = $_GET['type'] ?? 'quiz';

$stmt = $conn->prepare("SELECT title, max_questions FROM games WHERE id=?");
$stmt->bind_param("i", $game_id);
$stmt->execute();
$game = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Add Questions - <?= htmlspecialchars($game['title']) ?></title>
<link rel="stylesheet" href="style.css">
<style>
body {
  background: #0f172a;
  color: #e2e8f0;
  font-family: Poppins, sans-serif;
  display: flex; justify-content: center; align-items: center;
  height: 100vh;
}
.form-box {
  background: rgba(30, 41, 59, 0.9);
  padding: 30px;
  border-radius: 12px;
  width: 450px;
}
input, textarea {
  width: 100%;
  padding: 10px;
  margin: 8px 0;
  background: rgba(255,255,255,0.1);
  border: none;
  color: white;
  border-radius: 8px;
}
button {
  width: 100%;
  padding: 10px;
  background: linear-gradient(90deg,#6366f1,#22d3ee);
  border: none;
  color: white;
  font-weight: bold;
  border-radius: 8px;
  cursor: pointer;
}
</style>
</head>
<body>

<div class="form-box">
<h2>Add to <?= ucfirst($game_type) ?> Game</h2>
<form method="post" action="process_question.php">
  <input type="hidden" name="game_id" value="<?= $game_id ?>">
  <input type="hidden" name="type" value="<?= $game_type ?>">

<?php if ($game_type === 'quiz'): ?>
  <textarea name="question_text" placeholder="Question" required></textarea>
  <input type="text" name="option_a" placeholder="Option A" required>
  <input type="text" name="option_b" placeholder="Option B" required>
  <input type="text" name="option_c" placeholder="Option C">
  <input type="text" name="option_d" placeholder="Option D">
  <select name="correct_option" required>
    <option value="">-- Correct Option --</option>
    <option value="a">A</option>
    <option value="b">B</option>
    <option value="c">C</option>
    <option value="d">D</option>
  </select>

<?php elseif ($game_type === 'flipcard'): ?>
  <input type="text" name="front_text" placeholder="Front text" required>
  <input type="text" name="back_text" placeholder="Back text" required>

<?php elseif ($game_type === 'match'): ?>
  <input type="text" name="match_pair_key" placeholder="Left side (e.g. Term)" required>
  <input type="text" name="match_pair_value" placeholder="Right side (e.g. Definition)" required>
<?php endif; ?>

  <input type="number" name="points" value="1" min="1" max="10">
  <button type="submit">Add Question</button>
  
</form>
</div>
</body>
</html>
