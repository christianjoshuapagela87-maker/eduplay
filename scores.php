<?php
session_start();
include 'db.php';
include 'nav.php';

// check if logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$role = $user['role'];
$user_id = $user['id'];

/* ======================
   FETCH SCORES
====================== */
if ($role == 'student') {
    // only see own scores
    $scores = $conn->query("SELECT s.id, g.title, s.score, s.user_id 
                            FROM scores s 
                            JOIN games g ON s.game_id = g.id
                            WHERE s.user_id = $user_id
                            ORDER BY s.id DESC");
} else {
    // teacher/admin can see all scores
    $scores = $conn->query("SELECT s.id, g.title, s.score, u.username 
                            FROM scores s 
                            JOIN games g ON s.game_id = g.id
                            JOIN users u ON s.user_id = u.id
                            ORDER BY s.id DESC");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Scores - EduPlay</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        h2 { color: #2c3e50; }
        table { border-collapse: collapse; width: 80%; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: left; }
        th { background: #3498db; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        a { text-decoration: none; color: #3498db; }
    </style>
</head>
<body>
    <h2>Scores Dashboard</h2>
    <p>
        Logged in as: <strong><?php echo htmlspecialchars($user['username']); ?></strong> (<?php echo $role; ?>) | 
        <a href="logout.php">Logout</a>
    </p>

    <h3>Results</h3>
    <table>
        <tr>
            <?php if ($role == 'student') { ?>
                <th>Game</th>
                <th>Score</th>
            <?php } else { ?>
                <th>Student</th>
                <th>Game</th>
                <th>Score</th>
            <?php } ?>
        </tr>
        <?php if ($scores->num_rows > 0) { ?>
            <?php while ($s = $scores->fetch_assoc()) { ?>
                <tr>
                    <?php if ($role == 'student') { ?>
                        <td><?php echo htmlspecialchars($s['title']); ?></td>
                        <td><?php echo $s['score']; ?></td>
                    <?php } else { ?>
                        <td><?php echo htmlspecialchars($s['username']); ?></td>
                        <td><?php echo htmlspecialchars($s['title']); ?></td>
                        <td><?php echo $s['score']; ?></td>
                    <?php } ?>
                </tr>
            <?php } ?>
        <?php } else { ?>
            <tr><td colspan="3"><em>No scores found.</em></td></tr>
        <?php } ?>
    </table>
</body>
</html>
