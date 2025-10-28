<?php
include 'db.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($_SESSION['role'] !== 'student') {
        die("Unauthorized");
    }

    $code = $_POST['subject_code'];
    $student_id = $_SESSION['user_id'];

    // Find subject by code
    $stmt = $conn->prepare("SELECT id FROM subjects WHERE code = ?");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $result = $stmt->get_result();
    $subject = $result->fetch_assoc();
    $stmt->close();

    if ($subject) {
        $subject_id = $subject['id'];

        // Check if already joined
        $check = $conn->prepare("SELECT id FROM students_subjects WHERE student_id=? AND subject_id=?");
        $check->bind_param("ii", $student_id, $subject_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            echo "You already joined this subject.";
        } else {
            $join = $conn->prepare("INSERT INTO students_subjects (student_id, subject_id) VALUES (?, ?)");
            $join->bind_param("ii", $student_id, $subject_id);
            if ($join->execute()) {
                echo "Successfully joined subject!";
            } else {
                echo "Error: " . $conn->error;
            }
        }
        $check->close();
    } else {
        echo "Invalid subject code.";
    }
}
