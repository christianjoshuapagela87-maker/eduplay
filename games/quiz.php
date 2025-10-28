<?php
session_start();
include '../db.php'; // Go up one directory to include db.php


// ✅ Ensure only teachers can access
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];

// ✅ Fetch subjects owned by this teacher
$stmt = $conn->prepare("SELECT id, name FROM subjects WHERE teacher_id = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
$subjects = [];
while ($row = $result->fetch_assoc()) {
    $subjects[] = $row;
}

// ✅ Handle quiz submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject_id = $_POST['subject_id'];
    $title = trim($_POST['title']);
    $questions = $_POST['question'];
    $option_a = $_POST['option_a'];
    $option_b = $_POST['option_b'];
    $option_c = $_POST['option_c'];
    $option_d = $_POST['option_d'];
    $correct = $_POST['correct'];

    if (!empty($subject_id) && !empty($title) && count($questions) > 0) {
        // Insert quiz main record
        $status = 'pending';
        $stmt = $conn->prepare("INSERT INTO quizzes_new (teacher_id, subject_id, title, status) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $teacher_id, $subject_id, $title, $status);
        $stmt->execute();
        $quiz_id = $stmt->insert_id;

        // Insert quiz questions
        $stmt_q = $conn->prepare("INSERT INTO quiz_questions (quiz_id, question, option_a, option_b, option_c, option_d, correct_answer) VALUES (?, ?, ?, ?, ?, ?, ?)");
        for ($i = 0; $i < count($questions); $i++) {
            $stmt_q->bind_param(
                "issssss",
                $quiz_id,
                $questions[$i],
                $option_a[$i],
                $option_b[$i],
                $option_c[$i],
                $option_d[$i],
                $correct[$i]
            );
            $stmt_q->execute();
        }

        // ✅ Redirect to Manage Games/Quizzes for approval
        header("Location:../manage_games.php?msg=Quiz+submitted+for+approval");

        exit;
    } else {
        echo "<script>alert('Please complete all required fields before saving.');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Create Multiple Choice Game</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap">
<style>
:root {
    --bg: #0f172a;
    --card: #1e293b;
    --text: #e2e8f0;
    --muted: #94a3b8;
    --brand: #22d3ee;
    --accent: #a78bfa;
    --hover: #334155;
    --danger: #ef4444;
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
    min-height: 100vh;
    margin: 0;
    padding: 50px 20px;
}

.container {
    width: 100%;
    max-width: 900px;
    background: var(--card);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding: 40px 50px;
    position: relative;
}

h1 {
    text-align: center;
    font-weight: 600;
    margin-bottom: 10px;
}

p.subtitle {
    text-align: center;
    color: var(--muted);
    margin-bottom: 40px;
}

input, select, textarea {
    width: 97%;
    background: #0f172a;
    border: 1px solid var(--hover);
    color: var(--text);
    border-radius: var(--radius);
    padding: 10px;
    margin-bottom: 15px;
    font-size: 1rem;
}

button {
    background: var(--brand);
    color: #0f172a;
    border: none;
    border-radius: var(--radius);
    padding: 12px 25px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s ease;
    box-shadow: var(--shadow);
}

button:hover {
    background: var(--accent);
    transform: translateY(-2px);
}

.card {
    background: var(--hover);
    padding: 20px;
    border-radius: var(--radius);
    margin-bottom: 20px;
    box-shadow: var(--shadow);
    position: relative;
    transition: 0.3s;
}

.card:hover {
    transform: scale(1.01);
}

label {
    font-weight: 500;
    display: block;
    margin-bottom: 6px;
    color: var(--muted);
}

.question-number {
    font-weight: bold;
    color: var(--brand);
    margin-bottom: 10px;
}

.remove-btn {
    position: absolute;
    top: 10px;
    right: 10px;
    background: var(--danger);
    border: none;
    color: white;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    font-size: 16px;
    line-height: 1;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(0,0,0,0.4);
    transition: 0.2s;
}

.remove-btn:hover {
    background: #b91c1c;
    transform: scale(1.1);
}
</style>
</head>
<body>
<div class="container">
    <h1>🧠 Create Multiple Choice Quiz</h1>
    <p class="subtitle">Add questions with multiple options and mark the correct one.</p>

    <form action="" method="POST">
        <label>Subject:</label>
        <select name="subject_id" required>
            <option value="">Select Subject</option>
            <?php foreach ($subjects as $subject): ?>
                <option value="<?= $subject['id'] ?>"><?= htmlspecialchars($subject['name']) ?></option>
            <?php endforeach; ?>
        </select>

        <input type="text" name="title" placeholder="Enter Quiz Title" required>

        <div id="questions">
            <div class="card">
                <button type="button" class="remove-btn" onclick="removeQuestion(this)">×</button>
                <div class="question-number">Question 1</div>

                <label>Question:</label>
                <input type="text" name="question[]" placeholder="Type your question..." required>

                <label>Option A:</label>
                <input type="text" name="option_a[]" placeholder="Option A" required>

                <label>Option B:</label>
                <input type="text" name="option_b[]" placeholder="Option B" required>

                <label>Option C:</label>
                <input type="text" name="option_c[]" placeholder="Option C" required>

                <label>Option D:</label>
                <input type="text" name="option_d[]" placeholder="Option D" required>

                <label>Correct Answer:</label>
                <select name="correct[]" required>
                    <option value="">Select Correct Option</option>
                    <option value="A">A</option>
                    <option value="B">B</option>
                    <option value="C">C</option>
                    <option value="D">D</option>
                </select>
            </div>
        </div>

        <button type="button" onclick="addQuestion()">➕ Add Question</button>
        <button type="submit">💾 Save Quiz</button>
    </form>
</div>

<script>
function addQuestion() {
    const container = document.getElementById('questions');
    const count = container.children.length + 1;

    const div = document.createElement('div');
    div.classList.add('card');
    div.innerHTML = `
        <button type="button" class="remove-btn" onclick="removeQuestion(this)">×</button>
        <div class="question-number">Question ${count}</div>

        <label>Question:</label>
        <input type="text" name="question[]" placeholder="Type your question..." required>

        <label>Option A:</label>
        <input type="text" name="option_a[]" placeholder="Option A" required>

        <label>Option B:</label>
        <input type="text" name="option_b[]" placeholder="Option B" required>

        <label>Option C:</label>
        <input type="text" name="option_c[]" placeholder="Option C" required>

        <label>Option D:</label>
        <input type="text" name="option_d[]" placeholder="Option D" required>

        <label>Correct Answer:</label>
        <select name="correct[]" required>
            <option value="">Select Correct Option</option>
            <option value="A">A</option>
            <option value="B">B</option>
            <option value="C">C</option>
            <option value="D">D</option>
        </select>
    `;
    container.appendChild(div);
    updateQuestionNumbers();
}

function removeQuestion(button) {
    button.closest('.card').remove();
    updateQuestionNumbers();
}

function updateQuestionNumbers() {
    document.querySelectorAll('.question-number').forEach((el, i) => {
        el.textContent = `Question ${i + 1}`;
    });
}
</script>
</body>
</html>
