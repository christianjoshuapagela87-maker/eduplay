<?php
session_start();
include 'db.php';

// --- Access control ---
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$message = "";
$error = "";

// --- Handle user deletion ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['user_id'])) {
    $user_id_to_delete = intval($_POST['user_id']);
    

    // Prevent deletion of the admin account
    $stmt_check_admin = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $stmt_check_admin->bind_param("i", $user_id_to_delete);
    $stmt_check_admin->execute();
    $result_check_admin = $stmt_check_admin->get_result();
    $user_to_delete_role = $result_check_admin->fetch_assoc();
    $stmt_check_admin->close();

    if ($user_to_delete_role && $user_to_delete_role['role'] === 'admin') {
        $error = "The admin account cannot be deleted.";
    } else {
        $conn->begin_transaction();

       try {
    // Delete all questions associated with quizzes created by the user (teacher)
    $stmt_delete_questions = $conn->prepare("
        DELETE q FROM questions q 
        JOIN quizzes_new g ON q.game_id = g.id 
        WHERE g.teacher_id = ?
    ");
    $stmt_delete_questions->bind_param("i", $user_id_to_delete);
    $stmt_delete_questions->execute();
    $stmt_delete_questions->close();

    // Delete any quizzes created by that teacher
    $stmt_delete_quizzes = $conn->prepare("DELETE FROM quizzes_new WHERE teacher_id = ?");
    $stmt_delete_quizzes->bind_param("i", $user_id_to_delete);
    $stmt_delete_quizzes->execute();
    $stmt_delete_quizzes->close();

    // ✅ Delete all daily challenges created by this teacher
    $stmt_delete_challenges = $conn->prepare("DELETE FROM daily_challenge WHERE teacher_id = ?");
    $stmt_delete_challenges->bind_param("i", $user_id_to_delete);
    $stmt_delete_challenges->execute();
    $stmt_delete_challenges->close(); // ← You missed this semicolon earlier!

    // ✅ (Optional) Delete other related data (add more if needed)
    // $stmt_delete_other = $conn->prepare("DELETE FROM another_table WHERE teacher_id = ?");
    // $stmt_delete_other->bind_param("i", $user_id_to_delete);
    // $stmt_delete_other->execute();
    // $stmt_delete_other->close();

    // Finally, delete the user
    $stmt_delete_user = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt_delete_user->bind_param("i", $user_id_to_delete);
    $stmt_delete_user->execute();

    if ($stmt_delete_user->affected_rows > 0) {
        $conn->commit();
        $message = "✅ User and all their associated data deleted successfully.";
    } else {
        $conn->rollback();
        $error = "⚠️ User not found or already deleted.";
    }

    $stmt_delete_user->close();

} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    $error = "❌ Error: " . $e->getMessage();
}


    }
}

// --- Fetch all users ---
$users = [];
$sql = "SELECT id, username, role FROM users ORDER BY username ASC";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
} else {
    $error = "Error fetching users: " . $conn->error;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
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
            transition: color 0.2s;
        }
        .header a:hover {
            color: #ff8c6b;
        }
        .manage-container {
            background: rgba(30, 30, 47, 0.85);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
            backdrop-filter: blur(10px);
            max-width: 900px;
            width: 100%;
            box-sizing: border-box;
            text-align: center;
            z-index: 1;
        }
        .manage-container h2 {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 30px;
            color: #ffffff;
        }
        .message {
            color: #28a745;
            font-size: 14px;
            margin-bottom: 15px;
        }
        .error {
            color: #dc3545;
            font-size: 14px;
            margin-bottom: 15px;
        }
        .users-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            color: #e0e0e0;
        }
        .users-table th, .users-table td {
            padding: 12px;
            border-bottom: 1px solid #3a3a5e;
            text-align: left;
        }
        .users-table th {
            background-color: #2a2a3d;
            font-weight: 600;
        }
        .users-table tr:hover {
            background-color: #32324a;
        }
        .delete-btn {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .delete-btn:hover {
            background-color: #c82333;
        }
     .back-link {
    display: inline-block;
    margin-top: 25px;
    padding: 10px 20px;
    background-color: #4da3ff;
    color: white;
    border-radius: 8px;
    text-decoration: none;
    font-weight: bold;
    transition: 0.2s;
}
.back-link:hover {
    background-color: #1f6feb;
}

    </style>
</head>
<body>
    <div id="three-container"></div>
    <div class="header">
        <span>Welcome, Admin!</span>
        <a href="logout.php">Logout</a>
    </div>
    <div class="manage-container">
        <h2>Manage Users</h2>
        <?php if ($message): ?>
            <p class="message"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <table class="users-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= htmlspecialchars($user['id']) ?></td>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                        <td><?= htmlspecialchars($user['role']) ?></td>
                        <td>
                            <?php if ($user['role'] !== 'admin'): ?>
                               <form method="POST" action="manage_users.php" style="display:inline;" onsubmit="return confirmDelete(this);">
                               <input type="hidden" name="user_id" value="<?= htmlspecialchars($user['id']) ?>">
                               <button type="submit" class="delete-btn">Delete</button>
                               </form>

                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <a href="admin.php" class="back-link">Back to Dashboard</a>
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
    <script>
function confirmDelete(form) {
    return confirm("⚠️ Are you sure you want to permanently delete this user and all related data?");
}
</script>

</body>
</html>
