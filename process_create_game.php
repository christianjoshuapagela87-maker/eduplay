<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}

$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$subject_id = !empty($_POST['subject_id']) ? intval($_POST['subject_id']) : null;
$game_type = $_POST['game_type'] ?? '';
$max_questions = intval($_POST['max_questions'] ?? 10);
$created_by = $_SESSION['user_id'];

if ($title === '' || $game_type === '') {
    die("Missing required fields.");
}

$thumbnail_path = null;
if (!empty($_FILES['thumbnail']['name'])) {
    $uploadDir = __DIR__ . "/uploads/games/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $file = $_FILES['thumbnail'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','gif','webp'];

    if (in_array($ext, $allowed) && $file['size'] <= 2*1024*1024) {
        $newName = uniqid() . ".$ext";
        move_uploaded_file($file['tmp_name'], $uploadDir . $newName);
        $thumbnail_path = "uploads/games/$newName";
    }
}

$stmt = $conn->prepare("INSERT INTO games (title, description, subject_id, game_type, max_questions, thumbnail, created_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("ssisssi", $title, $description, $subject_id, $game_type, $max_questions, $thumbnail_path, $created_by);
$stmt->execute();
$game_id = $stmt->insert_id;

header("Location: create_question.php?game_id=$game_id&type=$game_type");
exit();
