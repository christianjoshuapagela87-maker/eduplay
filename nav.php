<?php
if (!isset($_SESSION)) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$role = $user['role'];
?>
<style>
    .navbar {
        background: #2c3e50;
        padding: 10px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .navbar a {
        color: white;
        text-decoration: none;
        margin: 0 10px;
        font-weight: bold;
    }
    .navbar a:hover {
        color: #f1c40f;
    }
</style>

<div class="navbar">
    <div>
        <?php if ($role == 'admin') { ?>
            <a href="admin.php">Admin Dashboard</a>
        <?php } ?>
        <?php if ($role == 'teacher') { ?>
            <a href="teacher.php">Teacher Dashboard</a>
             <a href="teacher_scores.php">Scores</a>
        <?php } ?>
        <?php if ($role == 'student') { ?>
        <?php } ?>
      
    </div>
</div>
