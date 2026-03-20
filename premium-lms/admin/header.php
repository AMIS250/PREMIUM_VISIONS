<?php
ob_start();

requireAdmin();
$db = getDB();
$admin_id = $_SESSION['admin_id'];
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= ucfirst($current_page) ?> — Admin Panel</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/mobile.css">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<style>
:root{--navy:#0a1628;--gold:#c9a96e;--gold-light:#e8c87a;--white:#fff;--text:#1e293b;--text-muted:#64748b;--border:rgba(201,169,110,0.15);--card-bg:#fff;--sidebar-w:260px;}
*{margin:0;padding:0;box-sizing:border-box;}
body{background:#f0f4f8;font-family:'Montserrat',sans-serif;color:var(--text);min-height:100vh;display:flex;}
.sidebar{position:fixed;left:0;top:0;bottom:0;width:var(--sidebar-w);background:linear-gradient(180deg,#0a0a1a 0%,#1a1a2e 100%);z-index:100;display:flex;flex-direction:column;box-shadow:4px 0 20px rgba(0,0,0,0.4);}
.sidebar-logo{padding:28px 24px;border-bottom:1px solid rgba(201,169,110,0.15);display:flex;align-items:center;gap:12px;}
.logo-em{width:42px;height:42px;background:linear-gradient(135deg,var(--gold),var(--gold-light));border-radius:10px;display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-size:18px;font-weight:700;color:var(--navy);}
.logo-text h1{font-family:'Cormorant Garamond',serif;font-size:15px;color:var(--white);letter-spacing:1px;}
.logo-text p{font-size:9px;color:var(--gold);letter-spacing:2px;text-transform:uppercase;}
.admin-badge{margin:16px 24px;padding:10px 16px;background:rgba(201,169,110,0.1);border:1px solid rgba(201,169,110,0.3);border-radius:10px;font-size:12px;color:var(--gold);text-align:center;letter-spacing:1px;}
.sidebar-nav{flex:1;padding:8px 0;overflow-y:auto;}
.nav-section-label{font-size:9px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:rgba(148,163,184,0.4);padding:14px 24px 6px;}
.nav-item{display:flex;align-items:center;gap:12px;padding:12px 24px;color:rgba(148,163,184,0.7);text-decoration:none;font-size:13px;font-weight:500;transition:all 0.2s;border-left:3px solid transparent;}
.nav-item:hover{color:var(--white);background:rgba(255,255,255,0.04);border-left-color:rgba(201,169,110,0.4);}
.nav-item.active{color:var(--white);background:rgba(201,169,110,0.1);border-left-color:var(--gold);}
.nav-item .icon{font-size:18px;width:24px;text-align:center;}
.sidebar-footer{padding:20px 24px;border-top:1px solid rgba(201,169,110,0.15);}
.logout-btn{display:flex;align-items:center;gap:10px;color:rgba(148,163,184,0.7);font-size:13px;text-decoration:none;transition:color 0.2s;}
.logout-btn:hover{color:#ef4444;}
.topbar{position:fixed;top:0;left:var(--sidebar-w);right:0;height:70px;background:rgba(255,255,255,0.95);backdrop-filter:blur(12px);border-bottom:1px solid rgba(0,0,0,0.06);z-index:90;display:flex;align-items:center;justify-content:space-between;padding:0 32px;}
.topbar h2{font-family:'Cormorant Garamond',serif;font-size:22px;color:var(--navy);}
.main{margin-left:var(--sidebar-w);padding-top:70px;flex:1;}
.content{padding:32px;}
.card{background:var(--card-bg);border-radius:16px;padding:24px;box-shadow:0 2px 8px rgba(0,0,0,0.06);border:1px solid rgba(0,0,0,0.04);}
.card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;}
.card-title{font-family:'Cormorant Garamond',serif;font-size:20px;color:var(--navy);font-weight:600;}
.section-title{font-family:'Cormorant Garamond',serif;font-size:26px;color:var(--navy);margin-bottom:6px;}
.section-sub{font-size:13px;color:var(--text-muted);margin-bottom:24px;}
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin-bottom:28px;}
.stat-card{background:var(--card-bg);border-radius:16px;padding:24px;box-shadow:0 2px 8px rgba(0,0,0,0.06);position:relative;overflow:hidden;}
.stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,var(--gold),var(--gold-light));}
.stat-icon{font-size:32px;margin-bottom:12px;}
.stat-value{font-family:'Cormorant Garamond',serif;font-size:40px;font-weight:700;color:var(--navy);}
.stat-label{font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;margin-top:4px;}
.btn-gold{display:inline-flex;align-items:center;gap:8px;padding:10px 24px;background:linear-gradient(135deg,var(--gold),var(--gold-light));color:var(--navy);font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;border:none;border-radius:8px;cursor:pointer;text-decoration:none;transition:all 0.3s;font-family:'Montserrat',sans-serif;}
.btn-gold:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(201,169,110,0.3);}
.btn-danger{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;background:rgba(239,68,68,0.1);color:#dc2626;font-size:12px;font-weight:600;border:1px solid rgba(239,68,68,0.2);border-radius:6px;cursor:pointer;text-decoration:none;transition:all 0.2s;font-family:'Montserrat',sans-serif;}
.btn-danger:hover{background:#dc2626;color:#fff;}
.btn-outline{display:inline-flex;align-items:center;gap:8px;padding:10px 24px;background:transparent;color:var(--navy);font-size:12px;font-weight:600;letter-spacing:1px;text-transform:uppercase;border:2px solid var(--navy);border-radius:8px;cursor:pointer;text-decoration:none;transition:all 0.3s;font-family:'Montserrat',sans-serif;}
.btn-outline:hover{background:var(--navy);color:var(--white);}
.table-wrap{overflow-x:auto;}
table{width:100%;border-collapse:collapse;}
th{font-size:10px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--text-muted);padding:12px 16px;border-bottom:2px solid #f1f5f9;text-align:left;}
td{padding:14px 16px;border-bottom:1px solid #f8fafc;font-size:13px;color:var(--text);}
tr:last-child td{border-bottom:none;}
tr:hover td{background:#fafbfc;}
.badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:10px;font-weight:600;}
.badge-gold{background:rgba(201,169,110,0.15);color:var(--gold);}
.badge-success{background:rgba(16,185,129,0.15);color:#059669;}
.badge-danger{background:rgba(239,68,68,0.15);color:#dc2626;}
.badge-info{background:rgba(59,130,246,0.15);color:#2563eb;}
.alert{padding:14px 18px;border-radius:10px;margin-bottom:20px;font-size:13px;}
.alert-success{background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.2);color:#059669;}
.alert-error{background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.2);color:#dc2626;}
.form-group{margin-bottom:18px;}
.form-group label{display:block;font-size:11px;font-weight:600;letter-spacing:1.5px;text-transform:uppercase;color:var(--text-muted);margin-bottom:6px;}
.form-group input,.form-group select{width:100%;padding:12px 16px;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;font-family:'Montserrat',sans-serif;color:var(--text);outline:none;transition:border-color 0.2s;}
.form-group input:focus,.form-group select:focus{border-color:var(--gold);}
</style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-em">AV</div>
        <div class="logo-text">
            <h1>ASPIRE VISIONS</h1>
            <p>System Admin</p>
        </div>
    </div>
    <div class="admin-badge">⚙️ ADMINISTRATOR</div>
    <nav class="sidebar-nav">
        <div class="nav-section-label">Overview</div>
        <a href="dashboard.php" class="nav-item <?= $current_page==='dashboard'?'active':'' ?>"><span class="icon">🏠</span> Dashboard</a>
        <div class="nav-section-label">Users</div>
        <a href="trainers.php" class="nav-item <?= $current_page==='trainers'?'active':'' ?>"><span class="icon">📚</span> Trainers</a>
        <a href="students.php" class="nav-item <?= $current_page==='students'?'active':'' ?>"><span class="icon">🎓</span> Students</a>
        <div class="nav-section-label">Management</div>
        <a href="courses.php" class="nav-item <?= $current_page==='courses'?'active':'' ?>"><span class="icon">📖</span> Courses</a>
        <a href="codes.php" class="nav-item <?= $current_page==='codes'?'active':'' ?>"><span class="icon">🔑</span> Trainer Codes</a>
    </nav>
    <div class="sidebar-footer">
        <a href="../auth/logout.php" class="logout-btn"><span>🚪</span> Sign Out</a>
    </div>
</aside>
<header class="topbar">
    <button class="hamburger" id="hamburger-btn" onclick="toggleSidebar()" aria-label="Menu"><span></span><span></span><span></span></button>
    <div>
        <h2 id="page-title">Admin Panel</h2>
        <p style="font-size:12px;color:var(--text-muted);"><?= date('l, F j, Y') ?></p>
    </div>
    <div style="font-size:13px;color:var(--text-muted);">Logged in as <strong style="color:var(--navy);"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></strong></div>
</header>
<main class="main"><div class="content">

<!-- Mobile sidebar overlay -->
<div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

<script>
function toggleSidebar() {
    const sidebar  = document.querySelector('.sidebar');
    const overlay  = document.getElementById('sidebar-overlay');
    const hamburger = document.getElementById('hamburger-btn');
    if (!sidebar) return;
    const isOpen = sidebar.classList.toggle('open');
    overlay.classList.toggle('show', isOpen);
    if (hamburger) hamburger.classList.toggle('open', isOpen);
    document.body.style.overflow = isOpen ? 'hidden' : '';
}

// Close sidebar on nav item click (mobile)
document.addEventListener('DOMContentLoaded', function() {
    if (window.innerWidth <= 768) {
        document.querySelectorAll('.nav-item').forEach(function(item) {
            item.addEventListener('click', function() {
                const sidebar = document.querySelector('.sidebar');
                const overlay = document.getElementById('sidebar-overlay');
                const hamburger = document.getElementById('hamburger-btn');
                if (sidebar) sidebar.classList.remove('open');
                if (overlay) overlay.classList.remove('show');
                if (hamburger) hamburger.classList.remove('open');
                document.body.style.overflow = '';
            });
        });
    }
});

// Close on resize
window.addEventListener('resize', function() {
    if (window.innerWidth > 768) {
        const sidebar  = document.querySelector('.sidebar');
        const overlay  = document.getElementById('sidebar-overlay');
        const hamburger = document.getElementById('hamburger-btn');
        if (sidebar)   sidebar.classList.remove('open');
        if (overlay)   overlay.classList.remove('show');
        if (hamburger) hamburger.classList.remove('open');
        document.body.style.overflow = '';
    }
});
</script>
<script>
const titles={dashboard:'Dashboard',trainers:'Trainer Management',students:'Student Management',courses:'Course Management',codes:'Trainer Signup Codes'};
const p=window.location.pathname.split('/').pop().replace('.php','');
document.getElementById('page-title').textContent=titles[p]||'Admin Panel';
</script>
