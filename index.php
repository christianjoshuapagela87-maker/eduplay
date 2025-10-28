<?php
session_start();

// If user already logged in, send to their dashboard
if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'];
    if ($role == 'admin') {
        header("Location: admin.php");
        exit;
    } elseif ($role == 'teacher') {
        header("Location: teacher.php");
        exit;
    } elseif ($role == 'student') {
        header("Location: login.php"); // redirect to student home
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>EduPlay - Welcome</title>
  <style>
    :root {
      --primary: #4c6ef5;
      --secondary: #7048e8;
      --accent: #9775fa;
      --bg: #f5f7fa;
      --dark: #1a1a2e;
    }
    body {
      margin: 0;
      font-family: 'Segoe UI', Arial, sans-serif;
      background: var(--bg);
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }
    .container {
      width: 400px;
      text-align: center;
    }
    .hero {
      background: linear-gradient(135deg, var(--primary), var(--secondary));
      padding: 40px 20px;
      border-radius: 20px;
      color: white;
      box-shadow: 0 10px 20px rgba(0,0,0,0.2);
      margin-bottom: 40px;
    }
    .hero h1 {
      font-size: 2rem;
      margin: 0;
    }
    .hero p {
      margin-top: 10px;
      font-size: 1rem;
      opacity: 0.9;
    }
    .card-grid {
      display: grid;
      gap: 20px;
    }
    .card {
      background: linear-gradient(135deg, var(--primary), var(--accent));
      padding: 20px;
      border-radius: 16px;
      color: white;
      text-align: left;
      box-shadow: 0 6px 16px rgba(0,0,0,0.2);
      transition: transform 0.2s;
    }
    .card:hover {
      transform: translateY(-5px);
    }
    .card h3 {
      margin: 0 0 10px;
    }
    .card a {
      display: inline-block;
      margin-top: 10px;
      padding: 10px 18px;
      background: rgba(255,255,255,0.2);
      border-radius: 8px;
      color: #fff;
      text-decoration: none;
      font-weight: bold;
      transition: background 0.2s;
    }
    .card a:hover {
      background: rgba(255,255,255,0.4);
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="hero">
      <h1>Welcome to EduPlay 🎮</h1>
      <p>Fun learning meets exciting games!</p>
    </div>

    <div class="card-grid">
      <div class="card" style="background: linear-gradient(135deg, #4c6ef5, #5f3dc4);">
        <h3>Login</h3>
        <p>Already have an account? Continue to your dashboard.</p>
        <a href="login.php">Go to Login</a>
      </div>

      <div class="card" style="background: linear-gradient(135deg, #d6336c, #ae3ec9);">
        <h3>Register</h3>
        <p>New here? Join EduPlay as a Student, Teacher, or Admin.</p>
        <a href="register.php">Sign Up</a>
      </div>
    </div>
  </div>
</body>
</html>
