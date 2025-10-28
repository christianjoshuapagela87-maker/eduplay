<?php
session_start();
include 'db.php';

// --- Access control ---
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// --- Approve / Reject / Delete Quizzes ---
if (isset($_GET['approve_quiz'])) {
    $id = intval($_GET['approve_quiz']);
    $conn->query("UPDATE quizzes_new SET status='Approved' WHERE id=$id");
}
if (isset($_GET['reject_quiz'])) {
    $id = intval($_GET['reject_quiz']);
    $conn->query("UPDATE quizzes_new SET status='Rejected' WHERE id=$id");
}
if (isset($_GET['delete_quiz'])) {
    $id = intval($_GET['delete_quiz']);
    $conn->query("DELETE FROM quizzes_new WHERE id=$id");
}

// --- Approve / Reject / Delete Games ---
if (isset($_GET['approve_game'])) {
    $id = intval($_GET['approve_game']);
    $conn->query("UPDATE games SET status='Approved' WHERE id=$id");
}
if (isset($_GET['reject_game'])) {
    $id = intval($_GET['reject_game']);
    $conn->query("UPDATE games SET status='Rejected' WHERE id=$id");
}
if (isset($_GET['delete_game'])) {
    $id = intval($_GET['delete_game']);
    $conn->query("DELETE FROM games WHERE id=$id");
}

// --- Retrieve quizzes and games ---
$quizzes = $conn->query("
    SELECT q.*, u.username, s.name AS subject
    FROM quizzes_new q
    JOIN users u ON q.teacher_id = u.id
    LEFT JOIN subjects s ON q.subject_id = s.id
    ORDER BY q.id DESC
");

$games = $conn->query("
    SELECT g.*, u.username, s.name AS subject
    FROM games g
    JOIN users u ON g.teacher_id = u.id
    LEFT JOIN subjects s ON g.subject_id = s.id
    ORDER BY g.id DESC
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin | Manage Content</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<style>
body {
    background: #0f172a;
    color: #f1f5f9;
    font-family: 'Poppins', sans-serif;
    margin: 0;
}
h1 {
    text-align: center;
    color: #38bdf8;
    margin-top: 30px;
}
.container {
    width: 90%;
    margin: 30px auto;
    background: #1e293b;
    padding: 20px;
    border-radius: 16px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.4);
}
.tabs {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin-bottom: 20px;
}
.tab-btn {
    background: #334155;
    border: none;
    padding: 10px 20px;
    border-radius: 8px;
    color: white;
    cursor: pointer;
    font-weight: 500;
    transition: background 0.3s ease;
}
.tab-btn:hover { background: #475569; }
.tab-btn.active { background: #3b82f6; }
table {
    width: 100%;
    border-collapse: collapse;
    border-radius: 12px;
    overflow: hidden;
}
th, td {
    padding: 12px;
    border-bottom: 1px solid #334155;
    text-align: center;
}
th {
    color: #93c5fd;
    background: #1e293b;
    text-transform: uppercase;
    font-size: 14px;
}
button {
    border: none;
    padding: 6px 10px;
    border-radius: 8px;
    color: white;
    cursor: pointer;
}
.approve { background: #22c55e; }
.reject { background: #ef4444; }
.delete { background: #6b7280; }
.back {
    display: inline-block;
    background: #3b82f6;
    color: white;
    padding: 10px 18px;
    border-radius: 8px;
    text-decoration: none;
    margin: 20px auto;
    font-weight: 500;
    transition: background 0.3s ease;
}
.back:hover { background: #2563eb; }
.status-approved { color: #10b981; font-weight: bold; }
.status-rejected { color: #ef4444; font-weight: bold; }
.status-pending { color: #facc15; font-weight: bold; }
tr:hover { background: #273449; transition: 0.2s; }
.action-buttons {
    display: flex;
    gap: 5px;
    justify-content: center;
    flex-wrap: wrap;
}
</style>

<script>
function showTab(tab) {
    document.getElementById('quizzes').style.display = tab === 'quizzes' ? 'block' : 'none';
    document.getElementById('games').style.display = tab === 'games' ? 'block' : 'none';
    document.getElementById('quizBtn').classList.toggle('active', tab === 'quizzes');
    document.getElementById('gameBtn').classList.toggle('active', tab === 'games');
}

function confirmDelete(type, id) {
    if (confirm("Are you sure you want to delete this " + type + "? This action cannot be undone.")) {
        window.location.href = "?delete_" + type + "=" + id;
    }
}
</script>
</head>
<body onload="showTab('quizzes')">

<h1>🧩 Admin Content Management</h1>

<div style="text-align:center;">
    <a href="admin.php" class="back">← Back to Dashboard</a>
</div>

<div class="container">
    <div class="tabs">
        <button id="quizBtn" class="tab-btn" onclick="showTab('quizzes')">📚 Quizzes</button>
        <button id="gameBtn" class="tab-btn" onclick="showTab('games')">🎮 Games</button>
    </div>

    <!-- QUIZZES TAB -->
    <div id="quizzes">
        <table>
            <tr><th>Title</th><th>Teacher</th><th>Subject</th><th>Status</th><th>Action</th></tr>
            <?php while($q = $quizzes->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($q['title']) ?></td>
                <td><?= htmlspecialchars($q['username']) ?></td>
                <td><?= htmlspecialchars($q['subject'] ?? 'N/A') ?></td>
                <td class="status-<?= strtolower($q['status']) ?>"><?= ucfirst($q['status']) ?></td>
                <td>
                    <div class="action-buttons">
                        <?php if (strtolower($q['status']) == 'pending'): ?>
                            <a href="?approve_quiz=<?= $q['id'] ?>"><button class="approve">Approve</button></a>
                            <a href="?reject_quiz=<?= $q['id'] ?>"><button class="reject">Reject</button></a>
                        <?php elseif (strtolower($q['status']) == 'approved'): ?>✅ Approved
                        <?php else: ?>❌ Rejected
                        <?php endif; ?>
                        <button class="delete" onclick="confirmDelete('quiz', <?= $q['id'] ?>)">🗑️ Delete</button>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <!-- GAMES TAB -->
    <div id="games" style="display:none;">
        <table>
            <tr><th>Game Title</th><th>Teacher</th><th>Subject</th><th>Status</th><th>Action</th></tr>
            <?php while($g = $games->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($g['title']) ?></td>
                <td><?= htmlspecialchars($g['username']) ?></td>
                <td><?= htmlspecialchars($g['subject'] ?? 'N/A') ?></td>
                <td class="status-<?= strtolower($g['status']) ?>"><?= ucfirst($g['status']) ?></td>
                <td>
                    <div class="action-buttons">
                        <?php if (strtolower($g['status']) == 'pending'): ?>
                            <a href="?approve_game=<?= $g['id'] ?>"><button class="approve">Approve</button></a>
                            <a href="?reject_game=<?= $g['id'] ?>"><button class="reject">Reject</button></a>
                        <?php elseif (strtolower($g['status']) == 'approved'): ?>✅ Approved
                        <?php else: ?>❌ Rejected
                        <?php endif; ?>
                        <button class="delete" onclick="confirmDelete('game', <?= $g['id'] ?>)">🗑️ Delete</button>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>
</body>
</html>
