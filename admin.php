<?php
session_start();
include 'db.php';

// Check if the user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// Check if the user has the 'admin' role
if ($_SESSION['user']['role'] !== 'admin') {
    header("Location: student.php");
    exit;
}

$username = $_SESSION['user']['username'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - EduPlay</title>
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
            overflow: hidden;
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
            transition: color 0.2s ease;
        }

        .header a:hover {
            color: #ff8c6b;
        }

        .dashboard-container {
            background: rgba(30, 30, 47, 0.85);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
            backdrop-filter: blur(10px);
            max-width: 950px;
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
        }

        .card-link {
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .card {
            background: #2a2a3d;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            box-shadow:
                6px 6px 12px rgba(0,0,0,0.6),
                -6px -6px 12px rgba(50, 50, 70, 0.4);
            transition: all 0.3s ease;
        }

        .card:hover {
            transform: translateY(-8px) scale(1.03);
            box-shadow:
                10px 10px 20px rgba(0,0,0,0.8),
                -10px -10px 20px rgba(50, 50, 70, 0.6);
        }

        .icon {
            font-size: 40px;
            margin-bottom: 15px;
            color: #4da3ff;
            transition: color 0.3s ease;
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

        .card:hover .icon {
            color: #8be9fd;
        }
    </style>
</head>
<body>
    <div id="three-container"></div>

    <div class="header">
        <span>Welcome, <?= htmlspecialchars($username) ?>!</span>
        <a href="logout.php">Logout</a>
    </div>

    <div class="dashboard-container">
        <h2>Admin Dashboard</h2>
        <div class="cards-grid">

            <a href="manage_users.php" class="card-link">
                <div class="card">
                    <div class="icon">👥</div>
                    <h3>Manage Users</h3>
                    <p>Add, remove, or edit user accounts.</p>
                </div>
            </a>

            <a href="view_reports.php" class="card-link">
                <div class="card">
                    <div class="icon">📊</div>
                    <h3>View Reports</h3>
                    <p>Analyze student performance data.</p>
                </div>
            </a>

            <a href="manage_content.php" class="card-link">
                <div class="card">
                    <div class="icon">📝</div>
                    <h3>Manage Content</h3>
                    <p>Create and edit lessons, quizzes, and games.</p>
                </div>
            </a>

            <a href="admin_schedule.php" class="card-link">
                <div class="card">
                    <div class="icon">📅</div>
                    <h3>Schedule</h3>
                    <p>Manage class schedules and assignments.</p>
                </div>
            </a>

            <a href="enroll_student.php" class="card-link">
                <div class="card">
                    <div class="icon">🎓</div>
                    <h3>Enroll Students</h3>
                    <p>Assign students to their subjects to access approved content.</p>
                </div>
            </a>

        </div>
    </div>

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
</body>
</html>
