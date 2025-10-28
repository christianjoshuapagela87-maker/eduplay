<?php
session_start();
// Assuming db.php handles the connection and $conn variable is available
include __DIR__ . '/db.php'; 

// --- 1. Authentication and Initialization ---
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];
$role = $_SESSION['user']['role']; // For displaying in the header

$message = ''; // For displaying success/error messages
$message_type = ''; 

// --- 2. Handle Subject Joining (via POST) ---
// This handles joining by a subject code entered in the form on the dashboard
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subject_code'])) {
    $subject_code = trim($_POST['subject_code']);

    // a. Fetch subject ID by code
    $subject_stmt = $conn->prepare("SELECT id FROM subjects WHERE code = ?");
    $subject_stmt->bind_param("s", $subject_code);
    $subject_stmt->execute();
    $subject_result = $subject_stmt->get_result();
    
    if ($subject_result->num_rows === 0) {
        $message = "Error: Subject code not found.";
        $message_type = "error";
    } else {
        $subject_row = $subject_result->fetch_assoc();
        $subject_id = $subject_row['id'];

        // b. Check if student is already in the subject
        $check_stmt = $conn->prepare("SELECT * FROM student_subjects WHERE student_id = ? AND subject_id = ?");
        $check_stmt->bind_param("ii", $student_id, $subject_id);
        $check_stmt->execute();
        $exists = $check_stmt->get_result()->num_rows > 0;
        $check_stmt->close();

        if ($exists) {
            $message = "Warning: You are already enrolled in this subject!";
            $message_type = "error"; // Using error style for warning/already joined
        } else {
            // c. Join the subject
            $insert_stmt = $conn->prepare("INSERT INTO student_subjects (student_id, subject_id) VALUES (?, ?)");
            $insert_stmt->bind_param("ii", $student_id, $subject_id);
            if ($insert_stmt->execute()) {
                $message = "Success: You have joined the subject!";
                $message_type = "success";
            } else {
                $message = "Error: Failed to join the subject. " . $conn->error;
                $message_type = "error";
            }
            $insert_stmt->close();
        }
    }
    $subject_stmt->close();
}


$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - EduPlay</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <style>
        /* Base Styles from the second block */
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #18193d, #272a5a);
            color: #f0f0f0;
            overflow: auto;
            flex-direction: column;
            padding: 40px;
            box-sizing: border-box;
            transition: background-color 0.8s, color 0.8s; /* Smooth transition */
        }

        #three-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
        }
        
        /* Header Section */
        .header {
            position: fixed;
            top: 20px;
            left: 20px;
            right: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(45, 48, 80, 0.85);
            padding: 10px 50px;
            border-radius: 20px;
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.4);
            z-index: 10;
        }

        .header .left-section {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .logo {
            height: 45px;
            width: 45px;
            object-fit: cover;
            border-radius: 50%;
            box-shadow: 0 0 10px rgba(0, 200, 255, 0.5);
        }

        .dev-btn {
            color: #6ee7ff;
            font-weight: 600;
            font-size: 1rem;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.07);
            padding: 8px 18px;
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .dev-btn:hover {
            background: rgba(139, 233, 253, 0.25);
            transform: translateY(-1px);
        }

        .header .right-section {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .header .right-section span {
            color: #e2e8f0;
            font-size: 0.95rem;
        }

        .header .right-section a {
            color: #6ee7ff;
            font-weight: bold;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.07);
            padding: 8px 16px;
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .header .right-section a:hover {
            background: rgba(139, 233, 253, 0.25);
            color: #a5f3ff;
        }

        .dashboard-container {
            background: rgba(30, 32, 60, 0.8);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.6);
            backdrop-filter: blur(10px);
            max-width: 1200px;
            width: 90%;
            box-sizing: border-box;
            text-align: center;
            z-index: 1;
            margin-top: 100px; /* Space for fixed header */
        }
        
        .dashboard-container h2 {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 15px;
            color: #ffffff;
            letter-spacing: 1px;
            text-shadow: 0 0 5px rgba(255, 255, 255, 0.2);
        }

        .dashboard-container .subtitle {
            color: #c0c0e0;
            font-size: 16px;
            margin-bottom: 40px;
        }

        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            justify-content: center;
        }

        .card {
            background: linear-gradient(145deg, #2a2c5a, #34366b);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            box-shadow: 8px 8px 16px rgba(0,0,0,0.4), -8px -8px 16px rgba(50, 50, 100, 0.2);
            transition: transform 0.3s, box-shadow 0.3s;
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 12px 12px 24px rgba(0,0,0,0.6), -12px -12px 24px rgba(50, 50, 100, 0.4);
        }

        .card .icon {
            font-size: 45px;
            margin-bottom: 20px;
            color: #8be9fd;
            text-shadow: 0 0 10px rgba(139, 233, 253, 0.5);
        }

        .card h3 {
            font-size: 20px;
            margin: 0 0 10px;
            font-weight: 600;
            color:white;
        }

        .card p {
            font-size: 14px;
            color: #aaa;
            margin: 0;
            line-height: 1.5;
            flex-grow: 1; /* Make paragraphs take up available space */
        }

        .card button {
            padding: 12px;
            margin-top: 20px;
            background: linear-gradient(45deg, #4da3ff, #8be9fd);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: transform 0.2s, box-shadow 0.2s;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }

        .card button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
        }
        
        .form-card {
            grid-column: 1 / -1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            max-width: 450px; 
            margin-left: auto;
            margin-right: auto;
        }
        
        .form-card form {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .form-card input[type="text"] {
            width: 100%;
            max-width: 250px;
            padding: 12px;
            border: none;
            border-radius: 8px;
            background: #4a4d7c;
            color: #fff;
            margin-top: 15px;
            box-shadow: inset 2px 2px 5px rgba(0,0,0,0.4);
            font-size: 16px;
            transition: box-shadow 0.3s;
        }

        .form-card input[type="text"]:focus {
            box-shadow: inset 2px 2px 5px rgba(0,0,0,0.4), 0 0 0 2px #8be9fd;
            outline: none;
        }
        
        .message {
            margin-top: 20px;
            padding: 15px;
            border-radius: 10px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 20px; /* Add space below message */
        }

        .message.success {
            background-color: #4CAF50; /* Green */
            color: white;
        }

        .message.error {
            background-color: #f44336; /* Red */
            color: white;
        }

        /* Dark / Light Mode Toggle */
        .toggle-theme {
            cursor: pointer;
            border: none;
            background: rgba(139, 233, 253, 0.1);
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 20px;
            color: #8be9fd;
            box-shadow: 0 0 10px rgba(139, 233, 253, 0.2);
            transition: all 0.4s ease, box-shadow 0.6s ease;
        }

        .toggle-theme:hover {
            transform: rotate(25deg) scale(1.15);
            color: #a5f3ff;
            box-shadow: 0 0 15px rgba(139, 233, 253, 0.5), 0 0 30px rgba(139, 233, 253, 0.2);
        }

        /* Light Mode Styles */
        body.light-mode {
            background: linear-gradient(135deg, #a5c3ff, #b5c7ff); /* Lighter blue/purple background */
            color: #1e1e2f;
        }

        body.light-mode .dashboard-container {
            background: rgba(255, 255, 255, 0.9);
            color: #1e1e2f;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }

        body.light-mode .header {
             background: rgba(255, 255, 255, 0.9);
             box-shadow: 0 4px 25px rgba(0, 0, 0, 0.1);
        }
        
        body.light-mode .header .right-section span {
            color: #1e1e2f;
        }

        body.light-mode .card {
            background: linear-gradient(145deg, #ffffff, #f0f0f0);
            color: #1e1e2f;
            box-shadow: 8px 8px 16px rgba(0,0,0,0.08), -8px -8px 16px rgba(255, 255, 255, 0.8);
        }

        body.light-mode .card:hover {
            background: rgba(77, 163, 255, 0.1);
            box-shadow: 0 0 25px rgba(77, 163, 255, 0.4), 0 0 50px rgba(77, 163, 255, 0.2);
            transform: translateY(-6px);
        }

        body.light-mode h2,
        body.light-mode h3 {
            color: #1a1a2f;
        }

        body.light-mode .subtitle,
        body.light-mode .card p {
            color: #333;
        }

        body.light-mode .card button {
            background: linear-gradient(45deg, #1e90ff, #70a1ff);
            color: white;
        }

        body.light-mode .card button:hover {
            box-shadow: 0 6px 15px rgba(30, 144, 255, 0.4);
        }
        
        body.light-mode .form-card input[type="text"] {
             background: #f0f0f0;
             color: #1e1e2f;
             box-shadow: inset 2px 2px 5px rgba(0,0,0,0.1);
        }

        body.light-mode .form-card input[type="text"]::placeholder {
             color: #777;
        }
        
        body.light-mode .toggle-theme {
            color: #1e90ff;
            background: rgba(0, 102, 204, 0.1);
            box-shadow: 0 0 10px rgba(30, 144, 255, 0.2);
        }

        body.light-mode .toggle-theme:hover {
            transform: rotate(-25deg) scale(1.15);
            color: #007bff;
            box-shadow: 0 0 20px rgba(30, 144, 255, 0.4), 0 0 35px rgba(30, 144, 255, 0.15);
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 20px;
                width: 95%;
            }
            .cards-grid {
                gap: 20px;
                grid-template-columns: 1fr;
            }
            .header {
                padding: 10px 20px;
            }
            .form-card {
                max-width: 100%;
            }
        }
    </style>
</head>
<body>

    <div id="three-container"></div>

    <div class="header">
        <div class="left-section">
            <img src="logo.png" alt="EduPlay Logo" class="logo">
            <a href="developers.php" class="dev-btn">Developers</a>
        </div>
        
        <div class="right-section">
            <span>Welcome, <?= htmlspecialchars($username) ?>! (<?= htmlspecialchars($role) ?>)</span>
            <button class="toggle-theme" id="themeToggle">🌙</button>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="dashboard-container">
        <h2 style="margin-bottom: 10px;">EduPlay - Student Dashboard</h2>
        <p class="subtitle">Select a section below to start learning and playing 🚀</p>

        <?php if ($message): ?>
            <div class="message <?= $message_type ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>
        
        <div class="cards-grid">
            <div class="card form-card">
                <div class="icon">🧑‍🏫</div>
                <h3>Join a Class</h3>
                <p>Enter your teacher's subject code to join a class and access your assigned lessons and games.</p>
                <form method="post" action="student.php">
                    <input type="text" name="subject_code" placeholder="Subject Code" required>
                    <button type="submit">Join</button>
                </form>
            </div>

            <div class="card">
                <div class="icon">📖</div>
                <h3>Lessons</h3>
                <p>Access learning materials and assignments for your joined subjects.</p>
                <a href="student_lessons.php"><button>Open</button></a>
            </div>
            <div class="card">
                <div class="icon">🎮</div>
                <h3>Games</h3>
                <p>Play educational games to reinforce your knowledge and earn rewards.</p>
                <a href="student_games.php"><button>Play</button></a>
            </div>
            
            <div class="card">
                <div class="icon">📈</div>
                <h3>Progress</h3>
                <p>Check your performance metrics, scores, and track your overall learning progress.</p>
                <a href="student_progress.php"><button>Track</button></a>
            </div>
            
            <div class="card">
                <div class="icon">📅</div>
                <h3>Schedule</h3>
                <p>View your class schedules, assignment deadlines, and important dates.</p>
                <a href="student_schedule.php"><button>View</button></a>
            </div>
            
            <div class="card">
                <div class="icon">📂</div>
                <h3>My Files</h3>
                <p>Access shared files, documents, and download resources from your teachers.</p>
                <a href="student_files.php"><button>Access</button></a>
            </div>
            <div class="card">
                <div class="icon">🎯</div>
                <h3>Daily Challenge</h3>
                <p>Participate in a fun, one-question challenge every day to test your knowledge.</p>
                <a href="student_daily_challenge.php"><button>Start</button></a>
            </div>
        </div>
    </div>

    <script>
        window.onload = function() {
            // Three.js setup for the background (kept as is)
            const container = document.getElementById('three-container');
            let scene, camera, renderer, particles, particleSystem;

            function init() {
                scene = new THREE.Scene();
                camera = new THREE.PerspectiveCamera(75, window.innerWidth / window.innerHeight, 0.1, 1000);
                camera.position.z = 50;

                renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
                renderer.setSize(window.innerWidth, window.innerHeight);
                container.appendChild(renderer.domElement);

                const particleCount = 2000;
                particles = new THREE.BufferGeometry();
                const positions = new Float32Array(particleCount * 3);
                const colors = new Float32Array(particleCount * 3);
                
                const color1 = new THREE.Color(0x8be9fd);
                const color2 = new THREE.Color(0x8be9fd);
                const tempColor = new THREE.Color();

                for (let i = 0; i < particleCount; i++) {
                    positions[i * 3] = (Math.random() - 0.5) * 500;
                    positions[i * 3 + 1] = (Math.random() - 0.5) * 500;
                    positions[i * 3 + 2] = (Math.random() - 0.5) * 500;

                    tempColor.set(Math.random() > 0.5 ? color1 : color2);
                    colors[i * 3] = tempColor.r;
                    colors[i * 3 + 1] = tempColor.g;
                    colors[i * 3 + 2] = tempColor.b;
                }

                particles.setAttribute('position', new THREE.BufferAttribute(positions, 3));
                particles.setAttribute('color', new THREE.BufferAttribute(colors, 3));

                const particleMaterial = new THREE.PointsMaterial({
                    size: 2,
                    vertexColors: true,
                    blending: THREE.AdditiveBlending,
                    transparent: true,
                    sizeAttenuation: true
                });

                particleSystem = new THREE.Points(particles, particleMaterial);
                scene.add(particleSystem);

                window.addEventListener('resize', onWindowResize, false);
            }

            function onWindowResize() {
                camera.aspect = window.innerWidth / window.innerHeight;
                camera.updateProjectionMatrix();
                renderer.setSize(window.innerWidth, window.innerHeight);
            }

            function animate() {
                requestAnimationFrame(animate);

                particleSystem.rotation.y += 0.0005;
                particleSystem.rotation.x += 0.0002;

                renderer.render(scene, camera);
            }

            init();
            animate();
        };
    </script>
    <script>
    // --- DARK / LIGHT MODE TOGGLE ---
    const themeToggle = document.getElementById("themeToggle");
    const body = document.body;

    // Load previously selected mode from localStorage
    const savedTheme = localStorage.getItem("theme");
    if (savedTheme === "light") {
        body.classList.add("light-mode");
        themeToggle.textContent = "☀️";
    } else {
        body.classList.remove("light-mode");
        themeToggle.textContent = "🌙";
    }

    // When user clicks the toggle
    themeToggle.addEventListener("click", () => {
        body.classList.toggle("light-mode");

        if (body.classList.contains("light-mode")) {
            themeToggle.textContent = "☀️";
            localStorage.setItem("theme", "light");
        } else {
            themeToggle.textContent = "🌙";
            localStorage.setItem("theme", "dark");
        }
        
        // Add spin animation
        themeToggle.classList.add("spin");
        setTimeout(() => themeToggle.classList.remove("spin"), 500);
    });
    </script>

</body>
</html>