<?php
die("✅ You are editing the correct file.");

<?php
session_start();
include "db.php"; // Your database connection file

// --- Security Check ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

// 1. Get the Quiz ID from the URL
$quiz_id = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : null;
$current_question_index = isset($_GET['q']) ? intval($_GET['q']) : 1; // Start at question 1

if (!$quiz_id) {
    die("Error: Quiz ID is missing.");
}

// 2. Fetch the current question
$sql_question = "SELECT id, question_text FROM questions WHERE quiz_id = ? ORDER BY id LIMIT 1 OFFSET ?";
$stmt_question = $conn->prepare($sql_question);

// Calculate the offset (questions are 0-indexed in SQL)
$offset = $current_question_index - 1;

$stmt_question->bind_param("ii", $quiz_id, $offset);
$stmt_question->execute();
$result_question = $stmt_question->get_result();

if ($result_question->num_rows === 0) {
    // End of quiz or invalid question index
    header("Location: quiz_results.php?quiz_id=" . $quiz_id);
    exit();
}

$question = $result_question->fetch_assoc();
$question_id = $question['id'];

// 3. Fetch the options for the current question
$sql_options = "SELECT id, option_text FROM options WHERE question_id = ? ORDER BY RAND()"; // Randomize options
$stmt_options = $conn->prepare($sql_options);
$stmt_options->bind_param("i", $question_id);
$stmt_options->execute();
$result_options = $stmt_options->get_result();

$options = [];
while ($option = $result_options->fetch_assoc()) {
    $options[] = $option;
}

$stmt_question->close();
$stmt_options->close();
// $conn->close(); // Don't close connection yet if you're using it later

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Quiz: Question <?php echo $current_question_index; ?></title>
    <style>
        .quiz-container { width: 600px; margin: 50px auto; }
        .question-text { font-size: 1.5em; margin-bottom: 20px; }
        .option-label { display: block; margin-bottom: 10px; padding: 15px; border: 1px solid #ccc; cursor: pointer; }
        .option-label:hover { background-color: #f0f0f0; }
        .submit-btn { margin-top: 20px; padding: 10px 20px; }
    </style>
</head>
<body>

    <div class="quiz-container">
        <h2>Question #<?php echo $current_question_index; ?></h2>

        <form action="handle_answer.php" method="POST">
            <input type="hidden" name="quiz_id" value="<?php echo $quiz_id; ?>">
            <input type="hidden" name="question_id" value="<?php echo $question_id; ?>">
            <input type="hidden" name="next_q" value="<?php echo $current_question_index + 1; ?>">

            <p class="question-text"><?php echo htmlspecialchars($question['question_text']); ?></p>

            <?php foreach ($options as $option): ?>
                <label class="option-label">
                    <input type="radio" name="selected_option_id" value="<?php echo $option['id']; ?>" required>
                    <?php echo htmlspecialchars($option['option_text']); ?>
                </label>
            <?php endforeach; ?>

            <button type="submit" class="submit-btn">Next Question &rarr;</button>
        </form>
    </div>

</body>
</html>