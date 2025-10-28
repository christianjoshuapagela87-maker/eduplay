<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'student') {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['user']['id'];

// Get all subjects the student joined
$stmt = $conn->prepare("
    SELECT s.id, s.name, s.code
    FROM subjects s
    JOIN student_subjects ss ON s.id = ss.subject_id
    WHERE ss.student_id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$subjects = $stmt->get_result();

// Get all games in those subjects
$subject_ids = [];
while ($row = $subjects->fetch_assoc()) {
    $subject_ids[] = $row['id'];
}
$games = [];
if ($subject_ids) {
    $in = implode(',', $subject_ids);
    $result = $conn->query("SELECT * FROM games WHERE subject_id IN ($in)");
    while ($g = $result->fetch_assoc()) {
        $games[] = $g;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Games</title>
</head>
<body>
<h2>Available Games</h2>

<?php if (empty($games)): ?>
    <p>No games available yet.</p>
<?php else: ?>
    <?php foreach ($games as $game): ?>
        <div class="card">
            <h3><?= htmlspecialchars($game['title']) ?></h3>
            <p>Subject ID: <?= $game['subject_id'] ?></p>
            <a href="play_game.php?game_id=<?= $game['id'] ?>">Play Game</a>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
