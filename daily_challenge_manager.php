<?php
session_start();
include 'db.php';

// --- Access control (only teachers) ---
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];
$message = "";
$error = "";

// --- Add new daily challenge ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question = trim($_POST['question']);
    $choice_a = trim($_POST['choice_a']);
    $choice_b = trim($_POST['choice_b']);
    $choice_c = trim($_POST['choice_c']);
    $choice_d = trim($_POST['choice_d']);
    $correct_answer = trim($_POST['correct_answer']);
    $today = date('Y-m-d');

    // Check if teacher already added a challenge today
    $check = $conn->prepare("SELECT id FROM daily_challenge WHERE teacher_id=? AND date_created=?");
    $check->bind_param("is", $teacher_id, $today);
    $check->execute();
    $check_result = $check->get_result();

    if ($check_result->num_rows > 0) {
        $error = "You already created a challenge for today.";
    } else {
        $stmt = $conn->prepare("INSERT INTO daily_challenge (teacher_id, question, choice_a, choice_b, choice_c, choice_d, correct_answer, date_created) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssssss", $teacher_id, $question, $choice_a, $choice_b, $choice_c, $choice_d, $correct_answer, $today);

        if ($stmt->execute()) {
            $message = "Daily challenge created successfully!";
        } else {
            $error = "Error: " . $stmt->error;
        }

        $stmt->close();
    }
    $check->close();
}

// --- Fetch today's challenge ---
$today = date('Y-m-d');
$stmt_today = $conn->prepare("SELECT * FROM daily_challenge WHERE teacher_id=? AND date_created=?");
$stmt_today->bind_param("is", $teacher_id, $today);
$stmt_today->execute();
$today_result = $stmt_today->get_result();
$today_challenge = $today_result->fetch_assoc();

// --- Fetch recent challenges ---
$recent = $conn->prepare("SELECT * FROM daily_challenge WHERE teacher_id=? ORDER BY date_created DESC LIMIT 5");
$recent->bind_param("i", $teacher_id);
$recent->execute();
$recent_challenges = $recent->get_result();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daily Challenge | EduPlay</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap');

body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #0e0e2c, #1d1d3a);
    color: #fff;
    margin: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    min-height: 100vh;
}

.container {
    background: rgba(30, 30, 47, 0.85);
    box-shadow: 0 10px 25px rgba(0,0,0,0.4);
    border-radius: 20px;
    padding: 40px;
    width: 90%;
    max-width: 700px;
    margin-top: 80px;
    backdrop-filter: blur(10px);
}

h1 {
    text-align: center;
    color: #fff;
    font-weight: 600;
    margin-bottom: 25px;
}

label {
    font-weight: 500;
    margin-top: 10px;
    display: block;
}

input[type="text"], textarea, select {
    width: 100%;
    padding: 10px;
    margin-top: 5px;
    border-radius: 8px;
    border: none;
    outline: none;
    background: #252545;
    color: #fff;
}

button {
    margin-top: 15px;
    padding: 10px 18px;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    background: #4da3ff;
    color: white;
    font-weight: 600;
    transition: 0.2s;
}

button:hover {
    background: #1e90ff;
}

.message {
    color: #28a745;
    text-align: center;
}

.error {
    color: #dc3545;
    text-align: center;
}

.challenge-card {
    background: rgba(40, 40, 70, 0.9);
    padding: 20px;
    border-radius: 15px;
    margin-top: 15px;
}
</style>
</head>
<body>

<div class="container">
    <h1>Daily Challenge</h1>

    <?php if ($message): ?><p class="message"><?= htmlspecialchars($message) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <?php if ($today_challenge): ?>
        <div class="challenge-card">
            <h3>Today's Challenge (<?= htmlspecialchars($today_challenge['date_created']) ?>)</h3>
            <p><strong>Question:</strong> <?= htmlspecialchars($today_challenge['question']) ?></p>
            <ul>
                <li>A: <?= htmlspecialchars($today_challenge['choice_a']) ?></li>
                <li>B: <?= htmlspecialchars($today_challenge['choice_b']) ?></li>
                <li>C: <?= htmlspecialchars($today_challenge['choice_c']) ?></li>
                <li>D: <?= htmlspecialchars($today_challenge['choice_d']) ?></li>
            </ul>
            <p><strong>Correct Answer:</strong> <?= htmlspecialchars($today_challenge['correct_answer']) ?></p>
        </div>
    <?php else: ?>
        <form method="POST">
            <label>Question:</label>
            <textarea name="question" required></textarea>

            <label>Choice A:</label>
            <input type="text" name="choice_a" required>

            <label>Choice B:</label>
            <input type="text" name="choice_b" required>

            <label>Choice C:</label>
            <input type="text" name="choice_c" required>

            <label>Choice D:</label>
            <input type="text" name="choice_d" required>

            <label>Correct Answer:</label>
            <select name="correct_answer" required>
                <option value="">Select</option>
                <option value="A">A</option>
                <option value="B">B</option>
                <option value="C">C</option>
                <option value="D">D</option>
            </select>

            <button type="submit">Submit Challenge</button>
        </form>
    <?php endif; ?>

    <h3 style="margin-top: 30px;">Recent Challenges</h3>
    <?php while ($row = $recent_challenges->fetch_assoc()): ?>
        <div class="challenge-card">
            <p><strong><?= htmlspecialchars($row['date_created']) ?>:</strong> <?= htmlspecialchars($row['question']) ?></p>
        </div>
    <?php endwhile; ?>
</div>

</body>
</html>
