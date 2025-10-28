<?php
session_start();
include 'db.php';
include 'nav.php';

// check if logged in as teacher
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'teacher') {
    header("Location: login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];

/* ======================
   FETCH SCORES FOR TEACHER'S GAMES
====================== */
$scores = $conn->query("SELECT s.id, g.title, s.score, u.username 
                        FROM scores s
                        JOIN games g ON s.game_id = g.id
                        JOIN users u ON s.user_id = u.id
                        WHERE g.creator_id = $teacher_id
                        ORDER BY s.id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Teacher Scores - EduPlay</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        h2 { color: #2c3e50; }
        table { border-collapse: collapse; width: 80%; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: left; }
        th { background: #8e44ad; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
    </style>
</head>
<body>
    <h2>Scores for Your Games</h2>

    <table>
        <tr>
            <th>Student</th>
            <th>Game</th>
            <th>Score</th>
        </tr>
        <?php if ($scores->num_rows > 0) { ?>
            <?php while ($s = $scores->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($s['username']); ?></td>
                    <td><?php echo htmlspecialchars($s['title']); ?></td>
                    <td><?php echo $s['score']; ?></td>
                </tr>
            <?php } ?>
        <?php } else { ?>
            <tr><td colspan="3"><em>No scores found for your games yet.</em></td></tr>
        <?php } ?>
    </table>
</body>
</html>
