<?php
session_start();
include 'db.php';

// Allow only teachers
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];

// Fetch all scores for games owned by this teacher
$stmt = $conn->prepare("
    SELECT 
        u.username AS student_name,
        g.title AS game_title,
        s.score,
        s.status,
        s.date_played
    FROM game_scores s
    JOIN users u ON s.student_id = u.id
    JOIN games g ON s.game_id = g.id
    WHERE g.teacher_id = ?
    ORDER BY s.date_played DESC
");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

// Prepare data for chart
$gameNames = [];
$avgScores = [];

$chartStmt = $conn->prepare("
    SELECT g.title, AVG(s.score) AS avg_score
    FROM game_scores s
    JOIN games g ON s.game_id = g.id
    WHERE g.teacher_id = ?
    GROUP BY g.id
");
$chartStmt->bind_param("i", $teacher_id);
$chartStmt->execute();
$chartRes = $chartStmt->get_result();

while ($row = $chartRes->fetch_assoc()) {
    $gameNames[] = $row['title'];
    $avgScores[] = $row['avg_score'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Game Scores | EduPlay</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');

body {
    font-family: 'Poppins', sans-serif;
    background: radial-gradient(circle at top, #1e1b4b, #0f172a);
    color: #e2e8f0;
    margin: 0;
    padding: 40px;
    min-height: 100vh;
}

.container {
    max-width: 1000px;
    margin: auto;
    background: rgba(30, 41, 59, 0.9);
    padding: 40px;
    border-radius: 20px;
    box-shadow: 0 0 40px rgba(138, 92, 246, 0.3);
    backdrop-filter: blur(12px);
}

h1 {
    text-align: center;
    font-size: 2.2em;
    background: linear-gradient(90deg, #a78bfa, #34d399);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 30px;
}

canvas {
    margin: 30px 0;
    width: 100% !important;
    height: 300px !important;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 30px;
    border-radius: 10px;
    overflow: hidden;
}
th {
    background-color: #4338ca;
    color: #fff;
    padding: 14px;
    text-align: left;
    letter-spacing: 0.5px;
}
td {
    padding: 12px;
    border-bottom: 1px solid #334155;
}
tr:hover {
    background-color: rgba(67, 56, 202, 0.3);
    transition: 0.3s;
}
.status {
    color: #34d399;
    font-weight: 600;
}
.failed {
    color: #f87171;
    font-weight: 600;
}
</style>
</head>
<body>
<div class="container">
<h1>🎮 Game Performance Overview</h1>

<canvas id="gameChart"></canvas>

<table>
<tr>
    <th>Student Name</th>
    <th>Game Title</th>
    <th>Score</th>
    <th>Status</th>
    <th>Date Played</th>
</tr>

<?php if ($result->num_rows > 0): ?>
    <?php while($row = $result->fetch_assoc()): ?>
    <tr>
        <td><?= htmlspecialchars($row['student_name']); ?></td>
        <td><?= htmlspecialchars($row['game_title']); ?></td>
        <td><?= htmlspecialchars($row['score']); ?>%</td>
        <td class="<?= $row['status'] === 'passed' ? 'status' : 'failed'; ?>">
            <?= htmlspecialchars($row['status']); ?>
        </td>
        <td><?= htmlspecialchars($row['date_played']); ?></td>
    </tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr><td colspan="5" style="text-align:center;">No game scores yet.</td></tr>
<?php endif; ?>
</table>
</div>

<script>
const ctx = document.getElementById('gameChart');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($gameNames); ?>,
        datasets: [{
            label: 'Average Score (%)',
            data: <?= json_encode($avgScores); ?>,
            backgroundColor: [
                'rgba(167,139,250,0.6)',
                'rgba(52,211,153,0.6)',
                'rgba(244,114,182,0.6)',
                'rgba(96,165,250,0.6)',
            ],
            borderColor: '#fff',
            borderWidth: 1.5,
            borderRadius: 10
        }]
    },
    options: {
        plugins: {
            legend: { display: false },
        },
        scales: {
            y: { beginAtZero: true, ticks: { color: '#fff' } },
            x: { ticks: { color: '#fff' } }
        }
    }
});
</script>
</body>
</html>
