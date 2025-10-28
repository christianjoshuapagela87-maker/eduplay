
<?php
session_start();
include 'db.php';

// Only allow teachers
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'teacher') {
    header("Location: login.php");
    exit;
}

$teacher_id = $_SESSION['user']['id'];

// Fetch quizzes created by the logged-in teacher
$query = "
    SELECT q.id, q.title, q.status, s.name AS subject_name
    FROM quizzes_new q
    LEFT JOIN subjects s ON q.subject_id = s.id
    WHERE q.teacher_id = ?
    ORDER BY q.id DESC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();


// Assuming your game submission form is on a file named 'submit_game.php'
$submit_game_url = "submit_game.php"; 
// Assuming your game editing file is on a file named 'edit_game.php'
$edit_game_url = "edit_game.php"; 

?>

<!DOCTYPE html>
<html>
<head>
    
<div class="container">
  <a href="teacher.php" class="back-btn">← Back to Dashboard</a>
<title>Manage Submitted Games | Teacher</title>
<style>
/* Basic styles matching the screenshot's dark theme */
body { 
    background: #0f172a; 
    color: #e2e8f0; 
    font-family: 'Poppins', sans-serif; 
}
h1 { 
    text-align: center; 
    color: #38bdf8; 
    margin-top: 30px; 
}
/* Submit New Game button (Green) */
.add-btn { 
    display: block; 
    width: 200px; 
    margin: 20px auto; 
    background: #10b981; /* Green */
    color: white; 
    padding: 10px; 
    text-decoration: none; 
    border-radius: 8px; 
    text-align: center; 
    font-weight: bold;
    transition: background-color 0.3s;
}
.add-btn:hover {
    background: #059669;
}
table { 
    width: 80%; 
    margin: 30px auto; 
    border-collapse: collapse; 
    background: #1e293b; 
    border-radius: 12px; 
    overflow: hidden; /* For rounded corners */
}
th, td { 
    padding: 12px; 
    border-bottom: 1px solid #334155; 
    text-align: left; 
}
th {
    background: #1e293b; /* Darker header background */
    font-size: 1.1em;
}
th:nth-child(3), td:nth-child(3), th:last-child, td:last-child { 
    text-align: center; 
}
/* Edit/Modify Button (Blue) */
.action-btn { 
    background: #3b82f6; /* Blue */
    border: none; 
    padding: 8px 14px; 
    color: white; 
    border-radius: 8px; 
    cursor: pointer; 
    text-decoration: none; 
    display: inline-block;
    transition: background-color 0.3s;
}
.action-btn:hover {
    background: #2563eb;
}
/* Locked Button (Gray) */
.locked-btn { 
    background: #64748b; 
    cursor: not-allowed; 
    opacity: 0.8;
}

/* Status Colors */
.status-Approved { color: #10b981; font-weight: bold; } /* Green */
.status-Pending { color: #facc15; font-weight: bold; } /* Yellow */
.status-Rejected { color: #ef4444; font-weight: bold; } /* Red */
</style>
</head>
<body>
<h1><span role="img" aria-label="gamepad">🎮</span> Manage Your Submitted Games</h1>

<a href="<?= $submit_game_url ?>" class="add-btn">
    <span role="img" aria-label="plus">➕</span> Submit New Game
</a>

<table>
<tr>
  <th>Game Title</th>
  <th>Subject</th>
  <th style="text-align: center;">Status</th>
  <th style="text-align: center;">Action</th>
</tr>

<?php while ($row = $result->fetch_assoc()): ?>
<tr>
  <td><?= htmlspecialchars($row['title']) ?></td>
  <td><?= htmlspecialchars($row['subject']) ?></td>
  <td class="status-<?= ucfirst($row['status']) ?>" style="text-align: center;"><?= ucfirst($row['status']) ?></td>
  <td style="text-align: center;">
    <?php if ($row['status'] === 'Approved'): ?>
      <button class="action-btn locked-btn" disabled>Approved (Locked)</button>
    <?php else: ?>
      <a href="<?= $edit_game_url ?>?id=<?= $row['id'] ?>" class="action-btn">Edit/Modify</a>
    <?php endif; ?>
  </td>
</tr>
<?php endwhile; ?>

<?php if ($result->num_rows === 0): ?>
<tr>
    <td colspan="4" style="text-align: center; font-style: italic; color: #94a3b8; padding: 20px;">
        You haven't submitted any games yet.
    </td>
</tr>
<?php endif; ?>
</table>
<?php if (isset($_GET['msg'])): ?>
<script>
const msg = decodeURIComponent("<?= $_GET['msg'] ?>");
const toast = document.createElement('div');
toast.textContent = msg;
toast.style.position = 'fixed';
toast.style.bottom = '30px';
toast.style.right = '30px';
toast.style.background = '#22c55e';
toast.style.color = 'white';
toast.style.padding = '15px 20px';
toast.style.borderRadius = '10px';
toast.style.boxShadow = '0 4px 10px rgba(0,0,0,0.3)';
toast.style.zIndex = '9999';
toast.style.fontFamily = 'Poppins, sans-serif';
toast.style.transition = 'opacity 0.5s';
document.body.appendChild(toast);
setTimeout(() => { toast.style.opacity = '0'; }, 2500);
setTimeout(() => { toast.remove(); }, 3000);
</script>
<?php endif; ?>

</body>
</html>