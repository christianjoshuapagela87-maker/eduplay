<?php
session_start();
include 'db.php'; // Include database connection

// 1. Authorization Check: Ensure the user is logged in AND is an 'admin'
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    // Redirect non-admin users to the login page
    header("Location: login.php");
    exit;
    // DO NOT filter by teacher_id for the Admin approval dashboard
$sql = "SELECT q.*, u.username AS teacher_name FROM quizzes_new q JOIN users u ON q.teacher_id = u.id ...";
}

// 2. Handle Status Update POST Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quiz_id']) && isset($_POST['new_status'])) {
    $quiz_id = (int)$_POST['quiz_id'];
    $new_status = $_POST['new_status']; // 'Approved' or 'Rejected'

    // Validate the status input
    if (in_array($new_status, ['Approved', 'Rejected'])) {
        // Use a prepared statement to update the quiz status
        $stmt_update = $conn->prepare("UPDATE quizzes_new SET status = ? WHERE id = ?");
        $stmt_update->bind_param("si", $new_status, $quiz_id);


        if ($stmt_update->execute()) {
            // Optional: Add a success message (e.g., using a session variable)
            $_SESSION['message'] = "Quiz ID $quiz_id status updated to $new_status.";
        } else {
            $_SESSION['error'] = "Error updating status: " . $stmt_update->error;
        }
        $stmt_update->close();
        
        // Redirect to clear POST data and show the updated list
        header("Location: manage_content.php");
        exit;
    }
}

// 3. Fetch All Quizzes for the Admin View (Joined with users table to show teacher's name)
$sql = "
    SELECT 
        q.*, 
        u.username AS teacher_name 
    FROM 
        quizzes_new q
    JOIN 
        users u ON q.teacher_id = u.id
    ORDER BY 
        FIELD(q.status, 'Pending', 'Approved', 'Rejected'), q.id DESC
";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin Manage Content</title>
<style>
body { background: #0f172a; color: #e2e8f0; font-family: 'Poppins', sans-serif; }
table { width: 90%; margin: 30px auto; border-collapse: collapse; background: #1e293b; border-radius: 12px; }
th, td { padding: 12px; border-bottom: 1px solid #334155; text-align: left; }
th:nth-child(4), td:nth-child(4), th:last-child, td:last-child { text-align: center; } /* Center Status and Action */
button { border: none; padding: 8px 12px; color: white; border-radius: 6px; cursor: pointer; margin: 2px; transition: background-color 0.3s; }
.approve-btn { background: #10b981; } /* Green */
.approve-btn:hover { background: #059669; }
.reject-btn { background: #ef4444; } /* Red */
.reject-btn:hover { background: #dc2626; }
.status-Approved { color: #10b981; font-weight: bold; }
.status-Pending { color: #facc15; font-weight: bold; }
.status-Rejected { color: #ef4444; font-weight: bold; }
</style>
</head>
<body>
<h1 align="center">👑 Admin Content Approval</h1>

<?php 
// Display session messages (success or error)
if (isset($_SESSION['message'])): ?>
    <p style="color: #10b981; text-align: center; font-weight: bold;"><?= $_SESSION['message'] ?></p>
    <?php unset($_SESSION['message']);
endif;
if (isset($_SESSION['error'])): ?>
    <p style="color: #ef4444; text-align: center; font-weight: bold;"><?= $_SESSION['error'] ?></p>
    <?php unset($_SESSION['error']);
endif;
?>

<table>
<tr>
  <th>ID</th>
  <th>Title</th>
  <th>Subject</th>
  <th>Teacher</th>
  <th style="text-align: center;">Status</th>
  <th style="text-align: center;">Action</th>
</tr>

<?php while ($row = $result->fetch_assoc()): ?>
<tr>
  <td><?= $row['id'] ?></td>
  <td><?= htmlspecialchars($row['title']) ?></td>
  <td><?= htmlspecialchars($row['subject']) ?></td>
  <td><?= htmlspecialchars($row['teacher_name']) ?></td>
  <td class="status-<?= $row['status'] ?>" style="text-align: center;"><?= ucfirst($row['status']) ?></td>
  <td style="text-align: center;">
    <?php if ($row['status'] === 'Pending'): ?>
        <form method="POST" style="display: inline;">
            <input type="hidden" name="quiz_id" value="<?= $row['id'] ?>">
            <input type="hidden" name="new_status" value="Approved">
            <button type="submit" class="approve-btn">Approve</button>
        </form>
        
        <form method="POST" style="display: inline;">
            <input type="hidden" name="quiz_id" value="<?= $row['id'] ?>">
            <input type="hidden" name="new_status" value="Rejected">
            <button type="submit" class="reject-btn">Reject</button>
        </form>
    <?php else: ?>
        <span style="color: #64748b; font-style: italic;">Status Set</span>
    <?php endif; ?>
  </td>
</tr>
<?php endwhile; ?>
</table>
</body>
</html>