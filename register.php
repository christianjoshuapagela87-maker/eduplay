<?php
session_start();
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role     = $_POST['role'];

    // prevent duplicate usernames
    $check = $conn->prepare("SELECT id FROM users WHERE username=?");
    $check->bind_param("s", $username);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $error = "Username already taken!";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?,?,?)");
        $stmt->bind_param("sss", $username, $password, $role);
        if ($stmt->execute()) {
            $success = "Account created! You can now log in.";
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - EduPlay</title>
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

        #three-container {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
        }

        .register-container {
            position: relative;
            background: rgba(30, 30, 47, 0.85);
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
            width: 400px;
            text-align: center;
            z-index: 1;
            backdrop-filter: blur(10px);
        }

        .register-container h2 {
            margin-bottom: 25px;
            font-size: 22px;
            font-weight: bold;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .register-container input, 
        .register-container select {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #333;
            border-radius: 8px;
            font-size: 14px;
            background: #2a2a3d;
            color: #fff;
            transition: border 0.2s, background 0.2s, box-shadow 0.2s, transform 0.2s;
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.5), 0 1px 1px rgba(255,255,255,0.1);
            box-sizing: border-box;
        }

        .register-container input:focus,
        .register-container select:focus {
            border: 1px solid #6a11cb;
            outline: none;
            background: #32324a;
            box-shadow: 
                0 0 6px rgba(106, 17, 203, 0.8),
                0 0 15px rgba(106, 17, 203, 0.4),
                inset 0 2px 5px rgba(0,0,0,0.7);
        }

        .register-container input:hover,
        .register-container select:hover {
            transform: translateY(-1px);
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

        .register-container button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(90deg, #1a73e8, #6a11cb);
            border: none;
            border-radius: 8px;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .register-container button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(26,115,232,0.5);
        }

        .error {
            color: #ff6b6b;
            font-size: 14px;
            margin-bottom: 12px;
        }

        .success {
            color: #4caf50;
            font-size: 14px;
            margin-bottom: 12px;
        }

        .register-container p {
            margin-top: 20px;
            font-size: 14px;
            color: #aaa;
        }

        .register-container a {
            color: #4da3ff;
            text-decoration: none;
            font-weight: 600;
        }

        .register-container a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div id="three-container"></div>

    <div class="register-container">
        <h2>📝 EduPlay Register</h2>

        <?php if (isset($error)): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <?php if (isset($success)): ?>
            <p class="success"><?= htmlspecialchars($success) ?></p>
        <?php endif; ?>

        <form action="" method="post">
            <input type="text" name="username" placeholder="Username" autocomplete="off" required>

            <div class="password-container">
                <input type="password" id="password" name="password" placeholder="Password" autocomplete="new-password" required>
                <span class="toggle-password" onclick="togglePassword()">🙈</span>
            </div>

            <select name="role" required>
                <option value="">-- Select Role --</option>
                <option value="admin">Admin</option>
                <option value="teacher">Teacher</option>
                <option value="student">Student</option>
            </select>

            <button type="submit">Register</button>
        </form>

        <p>Already have an account? <a href="login.php">Login here</a></p>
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

    <!-- Three.js library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
</body>
</html>
