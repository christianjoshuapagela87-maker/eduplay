<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: create_game.php");
    exit();
}

// Fetch subjects
$subjects = [];
$res = $conn->query("SELECT id, name FROM subjects ORDER BY name");
if ($res) while ($row = $res->fetch_assoc()) $subjects[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Create Game | EduPlay</title>
<link rel="stylesheet" href="style.css">
<style>
body {
  background: url('background.jpg') center/cover no-repeat fixed;
  display: flex;
  justify-content: center;
  align-items: center;
  height: 100vh;
  color: #e2e8f0;
  font-family: 'Poppins', sans-serif;
}
.container {
  background: rgba(15, 23, 42, 0.9);
  border-radius: 16px;
  padding: 30px 40px;
  box-shadow: 0 0 30px rgba(0,0,0,0.6);
  width: 400px;
  text-align: center;
  backdrop-filter: blur(12px);
}
h2 {
  font-size: 1.6rem;
  color: #60a5fa;
}
input, select, textarea, button {
  width: 100%;
  padding: 10px;
  margin: 8px 0;
  border: none;
  border-radius: 8px;
  background: rgba(255,255,255,0.1);
  color: white;
  font-size: 1rem;
  transition: 0.3s;
}
input:focus, select:focus, textarea:focus {
  outline: 2px solid #22d3ee;
  background: rgba(255,255,255,0.2);
}
button {
  background: linear-gradient(90deg, #3b82f6, #22d3ee);
  border: none;
  cursor: pointer;
  color: white;
  font-weight: 600;
  transition: 0.3s;
}
button:hover {
  transform: scale(1.05);
  box-shadow: 0 0 15px #22d3ee;
}
#dynamic-fields {
  text-align: left;
  margin-top: 10px;
}
</style>
</head>
<body>

<div class="container">
  <h2>🎮 Create Game</h2>
  <form action="process_create_game.php" method="post" enctype="multipart/form-data">
    <input type="text" name="title" placeholder="Game Title" required>
    <textarea name="description" placeholder="Short Description"></textarea>

    <select name="subject_id">
      <option value="">-- Select Subject (optional) --</option>
      <?php foreach ($subjects as $s): ?>
        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
      <?php endforeach; ?>
    </select>

    <select name="game_type" id="game_type" required>
      <option value="">-- Select Game Type --</option>
      <option value="quiz">Multiple Choice Quiz</option>
      <option value="flipcard">Flip Card Game</option>
      <option value="match">Matching Pairs</option>
    </select>

    <div id="dynamic-fields"></div>

    <input type="file" name="thumbnail" accept="image/*">
    <button type="submit">Create Game</button>
  </form>
</div>

<script>
const gameTypeSelect = document.getElementById('game_type');
const dynamicFields = document.getElementById('dynamic-fields');

gameTypeSelect.addEventListener('change', () => {
  const type = gameTypeSelect.value;
  dynamicFields.innerHTML = '';

  if (type === 'quiz') {
    dynamicFields.innerHTML = `
      <label>Max Questions</label>
      <input type="number" name="max_questions" min="1" value="10" required>
      <small>Players will answer multiple-choice questions.</small>
    `;
  }
  else if (type === 'flipcard') {
    dynamicFields.innerHTML = `
      <label>Number of Cards</label>
      <input type="number" name="max_questions" min="2" value="6" required>
      <small>Each card will have a front and back text.</small>
    `;
  }
  else if (type === 'match') {
    dynamicFields.innerHTML = `
      <label>Number of Pairs</label>
      <input type="number" name="max_questions" min="2" value="5" required>
      <small>Create word/definition or question/answer pairs.</small>
    `;
  }
});
</script>

</body>
</html>
