<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Aspire Visions — Premium Learning Platform</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
    --navy: #0a1628;
    --navy-mid: #0f2040;
    --navy-light: #1a3a5c;
    --gold: #c9a96e;
    --gold-light: #e8c87a;
    --gold-pale: #f5e6c8;
    --white: #ffffff;
    --cream: #faf8f5;
    --text-muted: #94a3b8;
    --border: rgba(201,169,110,0.2);
}

* { margin:0; padding:0; box-sizing:border-box; }

body {
    background: var(--navy);
    color: var(--white);
    font-family: 'Montserrat', sans-serif;
    min-height: 100vh;
    overflow-x: hidden;
}

/* ── Animated background ── */
.bg-canvas {
    position: fixed;
    inset: 0;
    z-index: 0;
    background: radial-gradient(ellipse at 20% 20%, #1a3a5c 0%, transparent 50%),
                radial-gradient(ellipse at 80% 80%, #0d2035 0%, transparent 50%),
                var(--navy);
}

.particles {
    position: fixed;
    inset: 0;
    z-index: 1;
    overflow: hidden;
}

.particle {
    position: absolute;
    width: 2px;
    height: 2px;
    background: var(--gold);
    border-radius: 50%;
    opacity: 0;
    animation: float-up var(--dur) ease-in-out infinite;
    animation-delay: var(--delay);
    left: var(--x);
}

@keyframes float-up {
    0% { opacity:0; transform: translateY(100vh) scale(0); }
    10% { opacity:0.8; }
    90% { opacity:0.4; }
    100% { opacity:0; transform: translateY(-10vh) scale(1.5); }
}

/* ── Grid lines ── */
.grid-overlay {
    position: fixed;
    inset: 0;
    z-index: 1;
    background-image:
        linear-gradient(rgba(201,169,110,0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(201,169,110,0.04) 1px, transparent 1px);
    background-size: 60px 60px;
}

/* ── Main layout ── */
.wrapper {
    position: relative;
    z-index: 10;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

/* ── Header ── */
header {
    padding: 28px 60px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid var(--border);
    backdrop-filter: blur(10px);
}

.logo {
    display: flex;
    align-items: center;
    gap: 16px;
}

.logo-emblem {
    width: 52px;
    height: 52px;
    background: linear-gradient(135deg, var(--gold), var(--gold-light));
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Cormorant Garamond', serif;
    font-size: 24px;
    font-weight: 700;
    color: var(--navy);
    box-shadow: 0 4px 20px rgba(201,169,110,0.4);
}

.logo-text h1 {
    font-family: 'Cormorant Garamond', serif;
    font-size: 22px;
    font-weight: 700;
    color: var(--white);
    letter-spacing: 2px;
}

.logo-text p {
    font-size: 10px;
    color: var(--gold);
    letter-spacing: 3px;
    text-transform: uppercase;
}

.header-nav a {
    color: var(--text-muted);
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-left: 32px;
    transition: color 0.3s;
}
.header-nav a:hover { color: var(--gold); }

/* ── Hero ── */
.hero {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 80px 40px;
}

.hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 24px;
    border: 1px solid var(--border);
    border-radius: 50px;
    font-size: 11px;
    letter-spacing: 3px;
    text-transform: uppercase;
    color: var(--gold);
    margin-bottom: 40px;
    animation: fade-in 1s ease forwards;
}

.hero-badge span { width:6px; height:6px; background:var(--gold); border-radius:50%; animation: pulse 2s infinite; }

@keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:0.5;transform:scale(1.5)} }

.hero h2 {
    font-family: 'Cormorant Garamond', serif;
    font-size: clamp(48px, 7vw, 90px);
    font-weight: 300;
    line-height: 1.1;
    margin-bottom: 24px;
    animation: slide-up 1s 0.2s ease both;
}

.hero h2 em {
    font-style: normal;
    background: linear-gradient(135deg, var(--gold), var(--gold-light));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.hero p {
    max-width: 560px;
    color: var(--text-muted);
    font-size: 16px;
    line-height: 1.8;
    margin-bottom: 64px;
    animation: slide-up 1s 0.4s ease both;
}

@keyframes slide-up {
    from { opacity:0; transform:translateY(30px); }
    to { opacity:1; transform:translateY(0); }
}

@keyframes fade-in {
    from { opacity:0; }
    to { opacity:1; }
}

/* ── Portal Cards ── */
.portal-cards {
    display: flex;
    gap: 24px;
    justify-content: center;
    flex-wrap: wrap;
    animation: slide-up 1s 0.6s ease both;
}

.portal-card {
    width: 280px;
    background: rgba(255,255,255,0.03);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 40px 32px;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.4,0,0.2,1);
    text-decoration: none;
    color: inherit;
    display: block;
    position: relative;
    overflow: hidden;
}

.portal-card::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(201,169,110,0.08), transparent);
    opacity: 0;
    transition: opacity 0.4s;
}

.portal-card:hover {
    border-color: var(--gold);
    transform: translateY(-8px);
    box-shadow: 0 20px 60px rgba(201,169,110,0.2);
}

.portal-card:hover::before { opacity: 1; }

.card-icon {
    width: 64px;
    height: 64px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    margin-bottom: 24px;
    transition: transform 0.4s;
}

.portal-card:hover .card-icon { transform: scale(1.1) rotate(5deg); }

.student-icon { background: linear-gradient(135deg, #1e3a5f, #2d5a8e); border: 1px solid rgba(45,90,142,0.5); }
.trainer-icon { background: linear-gradient(135deg, #3d2b1f, #7a5230); border: 1px solid rgba(122,82,48,0.5); }
.admin-icon { background: linear-gradient(135deg, #1a2e1a, #2d5a2d); border: 1px solid rgba(45,90,45,0.5); }

.portal-card h3 {
    font-family: 'Cormorant Garamond', serif;
    font-size: 24px;
    font-weight: 600;
    color: var(--white);
    margin-bottom: 10px;
    letter-spacing: 1px;
}

.portal-card p {
    font-size: 13px;
    color: var(--text-muted);
    line-height: 1.6;
    margin-bottom: 28px;
}

.card-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: var(--gold);
    transition: gap 0.3s;
}

.portal-card:hover .card-btn { gap: 14px; }

/* ── Stats bar ── */
.stats-bar {
    display: flex;
    justify-content: center;
    gap: 60px;
    padding: 32px;
    border-top: 1px solid var(--border);
    margin-top: 40px;
    animation: fade-in 1s 1s ease both;
}

.stat { text-align: center; }
.stat-num {
    font-family: 'Cormorant Garamond', serif;
    font-size: 32px;
    font-weight: 700;
    color: var(--gold);
    display: block;
}
.stat-label {
    font-size: 11px;
    color: var(--text-muted);
    letter-spacing: 2px;
    text-transform: uppercase;
}

/* ── Footer ── */
footer {
    text-align: center;
    padding: 24px;
    border-top: 1px solid var(--border);
    color: var(--text-muted);
    font-size: 12px;
    letter-spacing: 1px;
}

@media (max-width: 768px) {
    header { padding: 20px; }
    .header-nav { display: none; }
    .portal-cards { flex-direction: column; align-items: center; }
    .stats-bar { gap: 30px; flex-wrap: wrap; }
}

@media(max-width:768px){
    header{padding:16px 20px !important;}
    .header-nav{display:none !important;}
    .hero{padding:48px 20px !important;}
    .hero h2{font-size:42px !important;}
    .portal-cards{flex-direction:column !important;align-items:center !important;}
    .portal-card{width:100% !important;max-width:340px !important;}
    .stats-bar{gap:24px !important;padding:24px 16px !important;flex-wrap:wrap !important;}
}
@media(max-width:480px){
    .hero h2{font-size:34px !important;}
    .hero p{font-size:14px !important;}
    .hero-badge{font-size:10px !important;padding:6px 16px !important;}
}
</style>
</head>
<body>

<div class="bg-canvas"></div>
<div class="grid-overlay"></div>
<div class="particles" id="particles"></div>

<div class="wrapper">
    <header>
        <div class="logo">
            <div class="logo-emblem">AV</div>
            <div class="logo-text">
                <h1>ASPIRE VISIONS</h1>
                <p>Training Center</p>
            </div>
        </div>
        <nav class="header-nav">
            <a href="#">About</a>
            <a href="#">Courses</a>
            <a href="#">Contact</a>
        </nav>
    </header>

    <main class="hero">
        <div class="hero-badge">
            <span></span>
            Premium Learning Experience
            <span></span>
        </div>

        <h2>
            Elevate Your<br>
            <em>Knowledge &amp; Skills</em>
        </h2>

        <p>A world-class learning management system designed for excellence. Join thousands of learners transforming their careers through structured, expert-led education.</p>

        <div class="portal-cards">
            <a href="auth/login.php?role=student" class="portal-card">
                <div class="card-icon student-icon">🎓</div>
                <h3>Student Portal</h3>
                <p>Access your courses, assignments, library and live sessions in one seamless experience.</p>
                <div class="card-btn">Enter Portal <span>→</span></div>
            </a>

            <a href="auth/login.php?role=trainer" class="portal-card">
                <div class="card-icon trainer-icon">📚</div>
                <h3>Trainer Portal</h3>
                <p>Manage your course content, students, assignments and track progress with powerful tools.</p>
                <div class="card-btn">Enter Portal <span>→</span></div>
            </a>

            <a href="auth/login.php?role=admin" class="portal-card">
                <div class="card-icon admin-icon">⚙️</div>
                <h3>Admin Portal</h3>
                <p>Full platform control — manage users, courses, trainer codes and system configuration.</p>
                <div class="card-btn">Enter Portal <span>→</span></div>
            </a>
        </div>

        <div class="stats-bar">
            <div class="stat">
                <span class="stat-num" id="s1">0</span>
                <span class="stat-label">Students</span>
            </div>
            <div class="stat">
                <span class="stat-num" id="s2">0</span>
                <span class="stat-label">Trainers</span>
            </div>
            <div class="stat">
                <span class="stat-num" id="s3">0</span>
                <span class="stat-label">Courses</span>
            </div>
            <div class="stat">
                <span class="stat-num" id="s4">0</span>
                <span class="stat-label">Lessons</span>
            </div>
        </div>
    </main>

    <footer>
        <p>© <?= date('Y') ?> Aspire Visions Training Center — aspirevisionstrainingcenter@gmail.com</p>
    </footer>
</div>

<script>
// Particles
const container = document.getElementById('particles');
for (let i = 0; i < 40; i++) {
    const p = document.createElement('div');
    p.className = 'particle';
    p.style.cssText = `--x:${Math.random()*100}%; --dur:${6+Math.random()*10}s; --delay:${Math.random()*8}s;`;
    container.appendChild(p);
}

// Animated counters
fetch('api/stats.php')
    .then(r => r.json())
    .then(data => {
        animateCount('s1', data.students || 0);
        animateCount('s2', data.trainers || 0);
        animateCount('s3', data.courses || 0);
        animateCount('s4', data.lessons || 0);
    }).catch(() => {
        animateCount('s1', 0);
        animateCount('s2', 0);
        animateCount('s3', 5);
        animateCount('s4', 0);
    });

function animateCount(id, target) {
    const el = document.getElementById(id);
    let cur = 0;
    const step = Math.max(1, Math.ceil(target / 60));
    const timer = setInterval(() => {
        cur = Math.min(cur + step, target);
        el.textContent = cur;
        if (cur >= target) clearInterval(timer);
    }, 30);
}
</script>
</body>
</html>
