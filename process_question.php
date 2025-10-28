<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}

$game_id = intval($_POST['game_id']);
$type = $_POST['type'];
$points = intval($_POST['points'] ?? 1);

if ($type === 'quiz') {
    $sql = "INSERT INTO game_questions (game_id, question_text, option_a, option_b, option_c, option_d, correct_option, points)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssssi",
        $game_id,
        $_POST['question_text'],
        $_POST['option_a'],
        $_POST['option_b'],
        $_POST['option_c'],
        $_POST['option_d'],
        $_POST['correct_option'],
        $points
    );
}

elseif ($type === 'flipcard') {
    $sql = "INSERT INTO game_questions (game_id, front_text, back_text, points)
            VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issi",
        $game_id,
        $_POST['front_text'],
        $_POST['back_text'],
        $points
    );
}

elseif ($type === 'match') {
    $sql = "INSERT INTO game_questions (game_id, match_pair_key, match_pair_value, points)
            VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issi",
        $game_id,
        $_POST['match_pair_key'],
        $_POST['match_pair_value'],
        $points
    );
}

if ($stmt->execute()) {
    header("Location: create_question.php?game_id=$game_id&type=$type");
} else {
    echo "Error: " . $stmt->error;
}
$stmt->close();
