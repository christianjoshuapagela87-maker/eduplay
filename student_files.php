<?php
session_start();
include 'db.php';

// --- 1. Ensure student is logged in ---
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['user']['id'];

// --- 2. Fetch enrolled subjects ---
$stmt = $conn->prepare("
    SELECT s.id, s.name 
    FROM student_subjects ss
    JOIN subjects s ON ss.subject_id = s.id
    WHERE ss.student_id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$subjects_result = $stmt->get_result();
$subjects = [];
while ($row = $subjects_result->fetch_assoc()) {
    $subjects[] = $row;
}

// --- 3. Fetch files uploaded by teachers for these subjects ---
$file_stmt = $conn->prepare("
    SELECT sf.id, sf.subject_id, sf.file_name, sf.file_path, sf.upload_date, s.name AS subject_name
    FROM subject_files sf
    JOIN subjects s ON sf.subject_id = s.id
    WHERE sf.subject_id IN (
        SELECT subject_id FROM student_subjects WHERE student_id = ?
    )
    ORDER BY sf.upload_date DESC
");
$file_stmt->bind_param("i", $student_id);
$file_stmt->execute();
$file_result = $file_stmt->get_result();

$files_by_subject = [];
while ($row = $file_result->fetch_assoc()) {
    $files_by_subject[$row['subject_name']][] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Files</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
:root {
    --bg: #0f172a;
    --card: #1e293b;
    --text: #e2e8f0;
    --muted: #94a3b8;
    --brand: #22d3ee;
    --accent: #a78bfa;
    --hover: #334155;
    --radius: 14px;
    --shadow: 0 10px 25px rgba(0,0,0,.35);
}
body {
    background: var(--bg);
    color: var(--text);
    font-family: "Poppins", sans-serif;
    display: flex;
    flex-direction: column;
    align-items: center;
    min-height: 100vh;
    margin: 0;
    padding: 50px 20px;
}
.container {
    width: 100%;
    max-width: 1000px;
    background: var(--card);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding: 40px 50px;
}
h1 {
    text-align: center;
    font-weight: 600;
    margin-bottom: 20px;
}
.subject-block {
    margin-bottom: 40px;
}
.subject-block h2 {
    color: var(--brand);
    border-bottom: 1px solid var(--hover);
    padding-bottom: 8px;
    margin-bottom: 15px;
}
.file-card {
    background: var(--hover);
    border-radius: var(--radius);
    padding: 15px 20px;
    margin-bottom: 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: 0.3s ease;
}
.file-card:hover {
    transform: translateY(-2px);
}
.file-info {
    display: flex;
    flex-direction: column;
}
.file-info span {
    font-size: 0.9rem;
    color: var(--muted);
}
.download-btn {
    background: var(--brand);
    color: #0f172a;
    border: none;
    padding: 10px 18px;
    border-radius: var(--radius);
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s ease;
}
.download-btn:hover {
    background: var(--accent);
    transform: translateY(-2px);
}
.back-btn {
    display: inline-block;
    margin-top: 30px;
    text-decoration: none;
    background: var(--accent);
    color: #fff;
    padding: 12px 24px;
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    transition: 0.3s;
}
.back-btn:hover {
    background: var(--brand);
}
.no-files {
    text-align: center;
    color: var(--muted);
    font-style: italic;
    margin-top: 40px;
}
</style>
</head>
<body>
<div class="container">
    <h1>📂 Student Files</h1>
    <?php if (!empty($files_by_subject)): ?>
        <?php foreach ($files_by_subject as $subject_name => $files): ?>
            <div class="subject-block">
                <h2><?= htmlspecialchars($subject_name) ?></h2>
                <?php foreach ($files as $file): ?>
                    <div class="file-card">
                        <div class="file-info">
                            <strong><?= htmlspecialchars($file['file_name']) ?></strong>
                            <span>Uploaded: <?= htmlspecialchars(date("F j, Y", strtotime($file['upload_date']))) ?></span>
                        </div>
                        <a href="<?= htmlspecialchars($file['file_path']) ?>" download class="download-btn">⬇ Download</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p class="no-files">No files available for your subjects yet.</p>
    <?php endif; ?>

    <a href="student.php" class="back-btn">⬅ Back to Dashboard</a>
</div>
</body>
</html>
