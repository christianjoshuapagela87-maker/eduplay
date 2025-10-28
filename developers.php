<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Meet the Developers | EduPlay</title>

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap');

* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
  font-family: 'Poppins', sans-serif;
}

body {
  background: radial-gradient(circle at top, #05081a, #020410);
  color: #e2e8f0;
  overflow-x: hidden;
  min-height: 100vh;
  position: relative;
}
body {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}
.dev-container {
  flex: 1;
}

/* subtle stars background */
body::before {
  content: "";
  position: fixed;
  top: 0; left: 0;
  width: 200%; height: 200%;
  background: url('https://www.transparenttextures.com/patterns/stardust.png');
  opacity: 0.15;
  animation: moveStars 90s linear infinite;
  z-index: 0;
}
@keyframes moveStars {
  from { transform: translate(0, 0); }
  to { transform: translate(-500px, -500px); }
}

/* navbar */
.navbar {
  position: fixed;
  top: 15px;
  left: 50%;
  transform: translateX(-50%);
  width: 90%;
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: rgba(17, 23, 41, 0.65);
  border: 1px solid rgba(110, 231, 255, 0.2);
  border-radius: 18px;
  padding: 12px 30px;
  backdrop-filter: blur(12px);
  box-shadow: 0 0 25px rgba(110, 231, 255, 0.3);
  z-index: 10;
}
.navbar .logo {
  font-size: 1.4rem;
  font-weight: 700;
  color: #6ee7ff;
}
.navbar a {
  color: #cbd5e1;
  text-decoration: none;
  margin-left: 20px;
  font-weight: 500;
  transition: color 0.3s ease, text-shadow 0.3s ease;
}
.navbar a:hover {
  color: #6ee7ff;
  text-shadow: 0 0 10px #6ee7ff;
}

/* header */
header {
  text-align: center;
  padding: 180px 20px 60px;
  z-index: 2;
  position: relative;
}
header h1 {
  font-size: 3rem;
  background: linear-gradient(90deg, #22d3ee, #a78bfa);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  text-shadow: 0 0 25px rgba(110, 231, 255, 0.4);
}
header p {
  color: #94a3b8;
  font-size: 1.1rem;
  margin-top: 10px;
}

/* container */
.dev-container {
  display: flex;
  justify-content: center;
  flex-wrap: wrap;
  gap: 80px;
  padding: 80px 20px 120px;
  perspective: 1000px;
}

/* 3D cards */
.dev-card {
  width: 340px;
  height: 450px;
  border-radius: 25px;
  background: linear-gradient(145deg, #1e293b, #111827);
  box-shadow: 20px 20px 50px rgba(0,0,0,0.6),
              -10px -10px 20px rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.08);
  overflow: hidden;
  position: relative;
  transition: all 0.6s ease;
  transform-style: preserve-3d;
}
.dev-card:hover {
  transform: translateY(-15px) rotateX(10deg) rotateY(-10deg);
  box-shadow: 0 20px 60px rgba(255, 255, 255, 0.63);
      color: #1e90ff;
  background: rgba(45, 134, 223, 0.63);
  box-shadow: 0 0 10px rgba(30, 144, 255, 0.2);
  border: 10px solid rgba(253, 253, 253, 1);
}


/* content inside */
/* developer image */
.dev-card img {
  position: absolute;
  top: 10px; /* lowered image */
  left: 50%;
  transform: translateX(-50%);
  width: 200px; /* slightly bigger */
  height: 200px;
  border-radius: 50%;
  object-fit: cover;
  border: 3px solid #6ee7ff;
  box-shadow: 0 0 40px rgba(110, 231, 255, 0.4);
  transition: all 0.4s ease;
}
.dev-card:hover img {
  transform: translateX(-50%) scale(1.1);

}

/* developer info */
.dev-content {
  position: relative;
  z-index: 2;
  text-align: center;
  padding-top: 210px; /* push text lower */
}
@keyframes float {
  0%, 100% { transform: translateX(-50%) translateY(0); }
  50% { transform: translateX(-50%) translateY(-8px); }
}
.dev-card:hover img {
  transform: translateX(-50%) scale(1.08);
}

/* text info */
.dev-name {
  font-size: 1.4rem;
  font-weight: 600;
  color: #fff;
  margin-top: 20px;
}
.dev-role {
  font-size: 1rem;
  color: #94a3b8;
  margin-bottom: 10px;
}
.dev-desc {
  font-size: 0.9rem;
  color: #cbd5e1;
  padding: 0 20px;
  line-height: 1.6;
}

/* icon set */
.icon-set {
  margin-top: 20px;
}
.icon-set i {
  font-size: 1.8rem;
  margin: 0 10px;
  color: #a78bfa;
  text-shadow: 0 0 10px rgba(167,139,250,0.7);
  transition: transform 0.3s ease, color 0.3s ease;
}
.icon-set i:hover {
  color: #6ee7ff;
  transform: scale(1.2);
}

/* footer */
footer {
  text-align: center;
  color: #64748b;
  padding: 30px;
  font-size: 0.9rem;
}

/* responsive */
@media (max-width: 768px) {
  .dev-card {
    width: 90%;
  }
  header h1 {
    font-size: 2.3rem;
  }
}
</style>

<script src="https://kit.fontawesome.com/a2e0e6ad4f.js" crossorigin="anonymous"></script>
</head>

<body>

<nav class="navbar">
  <div class="logo">EduPlay Dev Team</div>
  <div class="links">
    <a href="student.php">Home</a>
    <a href="#">Projects</a>
    <a href="#">About</a>
  </div>
</nav>

<header>
  <h1>Meet the Developers</h1>
  <p>The Visionaries Behind EduPlay</p>
</header>

<div class="dev-container">

  <!-- Developer 1 -->
  <div class="dev-card">
    <img src="developer1.jpeg" alt="Christian Joshua Pagela">
    <div class="dev-content">
      <h2 class="dev-name">CHRISTIAN JOSHUA PAGELA</h2>
      <p class="dev-role">Lead Full-Stack Developer</p>
      <p class="dev-desc">
        Expert in PHP, MySQL, and dynamic web design. Christian builds fast, secure, and engaging user interfaces with precision.
      </p>
      <div class="icon-set">
        <i class="fab fa-php"></i>
        <i class="fab fa-html5"></i>
        <i class="fab fa-js"></i>
      </div>
    </div>
  </div>

  <!-- Developer 2 -->
  <div class="dev-card">
    <img src="developer2.jpg" alt="wingelie">
    <div class="dev-content">
      <h2 class="dev-name">WINGELIE CRISOSTOMO</h2>
      <p class="dev-role">Frontend Engineer</p>
      <p class="dev-desc">
        Passionate about motion interfaces and user experience, Alyssa crafts sleek and intuitive front-end designs that inspire users.
      </p>
      <div class="icon-set">
        <i class="fab fa-css3-alt"></i>
        <i class="fab fa-react"></i>
        <i class="fab fa-figma"></i>
      </div>
    </div>
  </div>

  <!-- Developer 3 -->
  <div class="dev-card">
    <img src="developer3.jpg" alt="orata">
    <div class="dev-content">
      <h2 class="dev-name">LAWRENCE ORATA</h2>
      <p class="dev-role">Backend & Database Architect</p>
      <p class="dev-desc">
        Architecting reliable systems and optimizing data flow, Mark ensures EduPlay runs efficiently and scales with confidence.
      </p>
      <div class="icon-set">
        <i class="fas fa-database"></i>
        <i class="fab fa-laravel"></i>
        <i class="fab fa-aws"></i>
      </div>
    </div>
  </div>

</div>

<footer>
  <p>© <?= date('Y') ?> EduPlay. All Rights Reserved.</p>
</footer>

</body>
</html>
