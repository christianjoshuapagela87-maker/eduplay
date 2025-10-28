<?php
// --- Prevent session and header errors ---
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'db.php';

// --- Access control ---
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['user']['role'] !== 'teacher') {
    header("Location: student.php");
    exit;
}
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Create a New Game - EduPlay</title>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>

    <style>
        :root {
            --bg1: #0d0e22;
            --bg2: #13122b;
            --accent: #4da3ff;
            --accent2: #6a11cb;
            --muted: #9aa0b2;
            --card: rgba(42,42,61,0.9);
        }

        html, body {
            height: 100%;
            margin: 0;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(180deg, var(--bg1), var(--bg2));
            color: #f0f0f0;
            overflow: hidden;
        }

        #three-container {
            position: absolute;
            inset: 0;
            z-index: -2;
        }
        #bg-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(6,8,18,0.25), rgba(6,8,18,0.55));
            z-index: -1;
        }

        .header {
            position: absolute;
            top: 18px;
            right: 22px;
            display: flex;
            gap: 12px;
            z-index: 3;
        }
        .header a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 700;
            padding: 8px 12px;
            border-radius: 10px;
            background: rgba(255,255,255,0.03);
            box-shadow: 0 4px 12px rgba(11,12,20,0.3);
            transition: all .2s ease;
        }
        .header a:hover {
            color: white;
            background: linear-gradient(90deg, rgba(77,163,255,0.14), rgba(106,17,203,0.08));
            transform: translateY(-2px);
        }

        .container {
            position: relative;
            z-index: 2;
            max-width: 1000px;
            margin: 100px auto;
            background: rgba(17,18,30,0.55);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 8px 30px rgba(3,6,20,0.65);
            text-align: center;
        }

        h1 {
            font-size: 1.8rem;
            margin-bottom: 0.4rem;
            color: #60a5fa;
        }
        p.subtitle {
            color: var(--muted);
            margin-bottom: 40px;
        }

        .game-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .game-card {
    background: linear-gradient(145deg, #1e293b, #0f172a);
    border: 1px solid #334155;
    border-radius: 16px;
    padding: 24px;
    color: #e2e8f0;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 8px 20px rgba(0,0,0,0.4);
    display: block;
    text-decoration: none; /* remove blue underline */

        }
        .game-card:hover {
            transform: translateY(-5px);
            border-color: var(--accent);
        }
        .game-card.selected {
            border-color: var(--accent);
            box-shadow: 0 0 20px var(--accent);
        }
        .game-card span.icon {
            font-size: 2.5rem;
            display: block;
            margin-bottom: 10px;
        }
        .game-card h3 {
            margin: 0;
            font-size: 16px;
            color: #fff;
        }
        .game-card p {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
        }

        button {
            background: linear-gradient(90deg, var(--accent), var(--accent2));
            border: none;
            color: white;
            font-weight: bold;
            padding: 12px 30px;
            border-radius: 10px;
            font-size: 1rem;
            cursor: pointer;
            transition: 0.3s;
            box-shadow: 0 8px 22px rgba(12,12,30,0.45);
        }
        button:hover {
            transform: scale(1.05);
            box-shadow: 0 0 15px var(--accent);
        }

        @media (max-width: 768px) {
            .container { padding: 24px; }
        }
    </style>
</head>

<body>
    <div id="three-container"></div>
    <div id="bg-overlay"></div>

    <div class="header">
        <a href="teacher.php">Back to Dashboard</a>
        <a href="logout.php">Logout</a>
    </div>

    <div class="container">
        <h1>Create a New Game</h1>
        <p class="subtitle">Choose a game type below, add questions, and press Save. You can always edit later.</p>

        <form id="gameForm" method="POST" action="create_game_backend.php">
            <input type="hidden" name="game_type" id="selectedType">

            <div class="game-grid">
                <a href='games/quiz.php' class="game-card">
        <span class="icon">❔</span>
        <h3>Multiple Choice</h3>
        <p>Classic quiz format with multiple options.</p>
    </a>

                <div class="game-card" data-type="truefalse">
                    <span class="icon">✅</span>
                    <h3>True / False</h3>
                    <p>Quick binary questions for fast checks.</p>
                </div>

                <div class="game-card" data-type="fillblank">
                    <span class="icon">📝</span>
                    <h3>Fill in the Blank</h3>
                    <p>Students complete sentences with the correct word.</p>
                </div>

                <div class="game-card" data-type="match">
                    <span class="icon">🔗</span>
                    <h3>Matching</h3>
                    <p>Connect terms and definitions or pairs.</p>
                </div>

                <div class="game-card" data-type="ordering">
                    <span class="icon">➡️</span>
                    <h3>Ordering</h3>
                    <p>Arrange items in the correct sequence.</p>
                </div>

                <div class="game-card" data-type="imagequiz">
                    <span class="icon">🖼️</span>
                    <h3>Image Quiz</h3>
                    <p>Use images to craft visual questions.</p>
                </div>
            </div>

        </form>
    </div>

    <script>
        const cards = document.querySelectorAll('.game-card');
        const input = document.getElementById('selectedType');

        cards.forEach(card => {
            card.addEventListener('click', () => {
                cards.forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
                input.value = card.dataset.type;
            });
        });

        document.getElementById('gameForm').addEventListener('submit', e => {
            if (!input.value) {
                e.preventDefault();
                alert('Please select a game type first.');
            }
        });
    </script>

    <script>
        // Simple animated background (3D particles)
        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(75, window.innerWidth/window.innerHeight, 0.1, 1000);
        const renderer = new THREE.WebGLRenderer({ alpha: true });
        renderer.setSize(window.innerWidth, window.innerHeight);
        document.getElementById("three-container").appendChild(renderer.domElement);

        const geometry = new THREE.BufferGeometry();
        const vertices = [];
        for (let i = 0; i < 1500; i++) {
            const x = THREE.MathUtils.randFloatSpread(400);
            const y = THREE.MathUtils.randFloatSpread(400);
            const z = THREE.MathUtils.randFloatSpread(400);
            vertices.push(x, y, z);
        }
        geometry.setAttribute('position', new THREE.Float32BufferAttribute(vertices, 3));

        const material = new THREE.PointsMaterial({ color: 0x4da3ff, size: 1.6 });
        const points = new THREE.Points(geometry, material);
        scene.add(points);
        camera.position.z = 150;

        function animate() {
            requestAnimationFrame(animate);
            points.rotation.x += 0.0008;
            points.rotation.y += 0.0012;
            renderer.render(scene, camera);
        }
        animate();
    </script>
</body>
</html>
