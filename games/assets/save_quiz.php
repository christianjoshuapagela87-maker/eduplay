<?php
// --- DB connection ---
$host = "localhost";   
$user = "root";        
$pass = "";            
$db   = "eduplay";     

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// --- Process form data ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Get quiz info
    $title      = trim($_POST['quiz_title'] ?? '');
    $subject_id = intval($_POST['subject_id'] ?? 0);
    $teacher_id = intval($_POST['teacher_id'] ?? 0);

    if (empty($title) || !$subject_id || !$teacher_id) {
        die("Quiz title, subject, and teacher are required.");
    }

    // Collect questions
    $questions = [];
    foreach ($_POST as $key => $value) {
        $value = trim($value);
        if (strpos($key, 'question_') === 0) {
            $index = str_replace('question_', '', $key);
            $questions[$index]['question'] = $value;
        }
        if (strpos($key, 'optionA_') === 0) {
            $index = str_replace('optionA_', '', $key);
            $questions[$index]['optionA'] = $value;
        }
        if (strpos($key, 'optionB_') === 0) {
            $index = str_replace('optionB_', '', $key);
            $questions[$index]['optionB'] = $value;
        }
        if (strpos($key, 'optionC_') === 0) {
            $index = str_replace('optionC_', '', $key);
            $questions[$index]['optionC'] = $value;
        }
        if (strpos($key, 'optionD_') === 0) {
            $index = str_replace('optionD_', '', $key);
            $questions[$index]['optionD'] = $value;
        }
        if (strpos($key, 'answer_') === 0) {
            $index = str_replace('answer_', '', $key);
            $questions[$index]['answer'] = strtoupper($value); // Ensure A/B/C/D
        }
    }

    // --- Begin transaction ---
    $conn->begin_transaction();
    try {
        // Insert quiz
        $stmtQuiz = $conn->prepare("INSERT INTO quizzes (title, subject_id, teacher_id) VALUES (?, ?, ?)");
        $stmtQuiz->bind_param("sii", $title, $subject_id, $teacher_id);
        $stmtQuiz->execute();
        $quiz_id = $conn->insert_id; // get inserted quiz ID
        $stmtQuiz->close();

        // Insert questions
        $stmtQ = $conn->prepare("INSERT INTO quiz_questions 
            (quiz_id, question, option_a, option_b, option_c, option_d, correct_answer) 
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        if (!$stmtQ) throw new Exception("Prepare failed: " . $conn->error);

        foreach ($questions as $q) {
            if (!isset($q['question'], $q['optionA'], $q['optionB'], $q['optionC'], $q['optionD'], $q['answer'])) continue;
            if (!in_array($q['answer'], ['A','B','C','D'])) throw new Exception("Invalid answer for question: {$q['question']}");

            $stmtQ->bind_param("issssss",
                $quiz_id,
                $q['question'],
                $q['optionA'],
                $q['optionB'],
                $q['optionC'],
                $q['optionD'],
                $q['answer']
            );
            $stmtQ->execute();
        }

        $stmtQ->close();
        $conn->commit();

        echo "<h2>✅ Quiz Saved Successfully!</h2>";
        echo "<a href='create_quiz.php'>➕ Create Another Quiz</a>";

    } catch (Exception $e) {
        $conn->rollback();
        echo "<h2>❌ Error:</h2> " . $e->getMessage();
    }

    $conn->close();

} else {
    echo "Invalid Request.";
}
?>
