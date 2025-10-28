<?php
session_start();
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        // ✅ Store important session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['user'] = $user; // optional full data

        // ✅ Redirect user based on their role
        if ($user['role'] === 'admin') {
            header("Location: admin.php");
        } elseif ($user['role'] === 'teacher') {
            header("Location: teacher.php");
        } else {
            header("Location: student.php");
        }
        exit;
    } else {
        $error = "Invalid username or password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>EduPlay Login</title>
  <style>
   body {
      margin: 0;
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      font-family: "Segoe UI", Tahoma, sans-serif;
      background: url('1.png') no-repeat center center fixed;
      background-size: cover;
      color: #f0f0f0;
    }

    .login-box {
      width: 380px;
      padding: 40px;
      border-radius: 18px;
      opacity: 97%;
      background: #1e1e2e;
      box-shadow: 
        10px 10px 25px rgba(0,0,0,0.8),
        -10px -10px 25px rgba(38, 38, 60, 0.5);
      text-align: center;
      transition: 0.3s ease;
    }

    .login-box:hover {
      transform: translateY(-3px);
      box-shadow: 
        12px 12px 30px rgba(0,0,0,0.9),
        -12px -12px 30px rgba(38, 38, 60, 0.6);
    }

    .login-box h2 {
      font-size: 22px;
      font-weight: bold;
      margin-bottom: 20px;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }

    .login-box input {
      width: 100%;
      padding: 12px;
      margin: 10px 0;
      border: none;
      border-radius: 10px;
      font-size: 14px;
      background: #2a2a3d;
      color: #eee;
      box-shadow: 
        inset 4px 4px 8px rgba(0,0,0,0.7),
        inset -3px -3px 6px rgba(255,255,255,0.05);
      transition: all 0.2s ease-in-out;
      box-sizing: border-box;
    }

    .password-container {
      position: relative;
      width: 100%;
    }

    .toggle-password {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
      color: #4da3ff;
      font-size: 14px;
      user-select: none;
    }

    .login-box input:focus {
      outline: none;
      background: #32324a;
      box-shadow: 
        inset 3px 3px 6px rgba(0,0,0,0.8),
        inset -2px -2px 5px rgba(255,255,255,0.08),
        0 0 6px rgba(0, 153, 255, 0.6);
    }

    .login-box button {
      width: 100%;
      padding: 12px;
      margin-top: 15px;
      border: none;
      border-radius: 10px;
      font-size: 16px;
      font-weight: bold;
      color: white;
      cursor: pointer;
      background: linear-gradient(135deg, #007bff, #6a11cb);
      box-shadow: 4px 4px 10px rgba(0,0,0,0.6),
                  -3px -3px 8px rgba(255,255,255,0.05);
      transition: transform 0.2s, box-shadow 0.2s;
    }

    .login-box button:hover {
      transform: translateY(-2px);
      box-shadow: 6px 6px 14px rgba(0,0,0,0.8),
                  -4px -4px 10px rgba(255,255,255,0.06);
    }

    .login-box .link {
      margin-top: 15px;
      font-size: 14px;
      color: #aaa;
    }

    .login-box .link a {
      color: #4da3ff;
      font-weight: 600;
      text-decoration: none;
      transition: color 0.2s;
    }

    .login-box .link a:hover {
      color: #6a11cb;
      text-decoration: underline;
    }

    .error {
      color: #d93025;
      font-size: 14px;
      margin-bottom: 15px;
    }
  </style>
</head>
<body>
  <div class="login-box">
    <h2>🔑 EduPlay Login</h2>

    <?php if (isset($error)): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <input type="text" name="username" placeholder="Username" autocomplete="username" required>

      <div class="password-container">
        <input type="password" id="password" name="password" placeholder="Password" autocomplete="current-password" required>
        <span class="toggle-password" onclick="togglePassword()">🙈</span>
      </div>

      <button type="submit">Login</button>
    </form>

    <div class="link">
      No account yet? <a href="register.php">Register here</a>
    </div>
  </div>

  <script>
  function togglePassword() {
      const passwordField = document.getElementById("password");
      const toggleBtn = document.querySelector(".toggle-password");

      if (passwordField.type === "password") {
          passwordField.type = "text";
          toggleBtn.textContent = "🙉";
      } else {
          passwordField.type = "password";
          toggleBtn.textContent = "🙈";
      }
  }
  </script>
</body>
</html>
