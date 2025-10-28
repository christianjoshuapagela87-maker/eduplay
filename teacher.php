<?php
session_start();
include 'db.php';

// Check if the user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// Check if the user has the 'teacher' role
if ($_SESSION['user']['role'] !== 'teacher') {
    // Redirect non-teachers to their respective dashboards
    if ($_SESSION['user']['role'] === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: student.php");
    }
    exit;
}

// Get the logged-in user's username
$username = $_SESSION['user']['username'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - EduPlay</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <style>
        body {
            margin: 0;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #100f2e, #1a1a3e);
            color: #f0f0f0;
            overflow-x: hidden;
            flex-direction: column;
        }

        #three-container {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
        }

        .header {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header a {
            color: #ff6347;
            text-decoration: none;
            font-weight: bold;
            transition: color 0.2s;
        }

        .header a:hover {
            color: #ff8c6b;
        }

        .dashboard-container {
            background: rgba(30, 30, 47, 0.85);
            padding: 20px;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
            backdrop-filter: blur(10px);
            max-width: 1080px;
            width: 100%;
            box-sizing: border-box;
            text-align: center;
            z-index: 1;
        }

        .dashboard-container h2 {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 30px;
            color: #ffffff;
        }

        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .card {
            background: #2a2a3d;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            box-shadow: 
                6px 6px 12px rgba(0,0,0,0.6),
                -6px -6px 12px rgba(50, 50, 70, 0.4);
            transition: transform 0.2s, box-shadow 0.2s;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 
                8px 8px 16px rgba(0,0,0,0.8),
                -8px -8px 16px rgba(50, 50, 70, 0.6);
        }

        .card .icon {
            font-size: 40px;
            margin-bottom: 15px;
            color: #4da3ff;
        }

        .card h3 {
            font-size: 18px;
            margin: 0 0 10px;
            font-weight: 600;
        }

        .card p {
            font-size: 14px;
            color: #aaa;
            margin: 0;
        }

     

   
    </style>
</head>
<body>

    <!-- 3D Background Container -->
    <div id="three-container"></div>

    <!-- Header Section -->
    <div class="header">
        <span>Welcome, <?= htmlspecialchars($username) ?>!</span>
        <a href="logout.php">Logout</a>
    </div>

    <!-- Main Dashboard Content -->
    <div class="dashboard-container scroll-container">
        <h2>Teacher Dashboard 👩‍🏫</h2>

        <!-- FIRST BLOCK -->
        <div class="cards-grid">
            <a href="create_game.php" class="card">
                <div class="icon">➕</div>
                <h3>Create New Game</h3>
                <p>Build engaging educational games for your students.</p>
            </a>
            <a href="manage_games.php" class="card">
                <div class="icon">🎮</div>
                <h3>Manage Games</h3>
                <p>Edit, view, or delete your existing games.</p>
            </a>
            <a href="view_scores.php" class="card">
                <div class="icon">💯</div>
                <h3>View Scores</h3>
                <p>Track and analyze student performance on your games.</p>
            </a>
            <a href="view_reports.php" class="card">
                <div class="icon">📊</div>
                <h3>View Reports</h3>
                <p>Access detailed reports on student progress.</p>
            </a>
            <a href="daily_challenge_manager.php" class="card">
                <div class="icon">📆</div>
                <h3>Daily Challenge</h3>
                <p>Set and manage the daily question for your class.</p>
            </a>
            <a href="create_subject.php" class="card">
                <div class="icon">📘</div>
                <h3>Create Subject</h3>
                <p>Create subjects here.</p>
            </a>
        </div>
        <div class="cards-grid">
            <a href="activities_schedule.php" class="card">
                <div class="icon">📅</div>
                <h3>Activities & Schedule</h3>
                <p>Plan and manage your classes, quizzes, and activities.</p>
            </a>
            <a href="lessons.php" class="card">
                <div class="icon">📖</div>
                <h3>Lessons</h3>
                <p>Upload and manage your lesson materials for students.</p>
            </a>
            <a href="files.php" class="card">
                <div class="icon">📂</div>
                <h3>Files</h3>
                <p>Access, organize, and share your uploaded teaching files.</p>
            </a>
        </div>
    </div>

    <!-- Three.js background animation -->
    <script>
        window.onload = function() {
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
                const sizes = new Float32Array(particleCount);

                const color1 = new THREE.Color(0x8888ff);
                const color2 = new THREE.Color(0x4444aa);
                const tempColor = new THREE.Color();

                for (let i = 0; i < particleCount; i++) {
                    positions[i * 3] = (Math.random() - 0.5) * 500;
                    positions[i * 3 + 1] = (Math.random() - 0.5) * 500;
                    positions[i * 3 + 2] = (Math.random() - 0.5) * 500;

                    tempColor.set(Math.random() > 0.5 ? color1 : color2);
                    colors[i * 3] = tempColor.r;
                    colors[i * 3 + 1] = tempColor.g;
                    colors[i * 3 + 2] = tempColor.b;

                    sizes[i] = Math.random() * 2 + 1;
                }

                particles.setAttribute('position', new THREE.BufferAttribute(positions, 3));
                particles.setAttribute('color', new THREE.BufferAttribute(colors, 3));
                particles.setAttribute('size', new THREE.BufferAttribute(sizes, 1));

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
</body>
</html>
