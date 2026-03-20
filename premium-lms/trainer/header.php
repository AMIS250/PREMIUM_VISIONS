<?php
ob_start();

requireTrainer();
$db = getDB();
$trainer_id  = $_SESSION['trainer_id'];
$course_id   = $_SESSION['trainer_course'];
$trainer     = $db->query("SELECT t.*, c.name as course_name FROM trainers t LEFT JOIN courses c ON t.course_id=c.id WHERE t.id=$trainer_id")->fetch_assoc();
$unread_notifs = $db->query("SELECT COUNT(*) as c FROM notifications WHERE user_type='trainer' AND user_id=$trainer_id AND is_read=0")->fetch_assoc()['c'];
$unread_msgs   = $db->query("SELECT COUNT(*) as c FROM messages WHERE receiver_type='trainer' AND receiver_id=$trainer_id AND is_read=0")->fetch_assoc()['c'];
$current_page  = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= ucfirst($current_page) ?> — Aspire Visions Trainer Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/mobile.css">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<style>
:root{--navy:#0a1628;--navy-mid:#0f2040;--navy-light:#1a3a5c;--gold:#c9a96e;--gold-light:#e8c87a;--white:#ffffff;--text:#1e293b;--text-muted:#64748b;--border:rgba(201,169,110,0.15);--card-bg:#ffffff;--sidebar-w:260px;}
*{margin:0;padding:0;box-sizing:border-box;}
body{background:#f0f4f8;font-family:'Montserrat',sans-serif;color:var(--text);min-height:100vh;display:flex;flex-direction:column;}
.sidebar{position:fixed;left:0;top:0;bottom:0;width:var(--sidebar-w);background:linear-gradient(180deg,#1a0a28 0%,#2d0f40 100%);z-index:100;display:flex;flex-direction:column;box-shadow:4px 0 20px rgba(0,0,0,0.3);}
.sidebar-logo{padding:28px 24px;border-bottom:1px solid rgba(201,169,110,0.15);display:flex;align-items:center;gap:12px;}
.logo-em{width:42px;height:42px;background:linear-gradient(135deg,var(--gold),var(--gold-light));border-radius:10px;display:flex;align-items:center;justify-content:center;font-family:'Cormorant Garamond',serif;font-size:18px;font-weight:700;color:var(--navy);flex-shrink:0;}
.logo-text h1{font-family:'Cormorant Garamond',serif;font-size:16px;color:var(--white);letter-spacing:1px;}
.logo-text p{font-size:9px;color:var(--gold);letter-spacing:2px;text-transform:uppercase;}
.sidebar-user{padding:20px 24px;border-bottom:1px solid rgba(201,169,110,0.15);}
.user-avatar{width:48px;height:48px;border-radius:50%;background:linear-gradient(135deg,#7c3aed,#a855f7);display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:18px;margin-bottom:10px;}
.user-name{font-size:14px;font-weight:600;color:var(--white);}
.user-role{font-size:10px;color:var(--gold);letter-spacing:1px;text-transform:uppercase;}
.user-course{font-size:11px;color:rgba(148,163,184,0.7);margin-top:3px;}
.sidebar-nav{flex:1;padding:16px 0;overflow-y:auto;}
.nav-section-label{font-size:9px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:rgba(148,163,184,0.4);padding:16px 24px 8px;}
.nav-item{display:flex;align-items:center;gap:12px;padding:12px 24px;color:rgba(148,163,184,0.7);text-decoration:none;font-size:13px;font-weight:500;transition:all 0.2s;border-left:3px solid transparent;}
.nav-item:hover{color:var(--white);background:rgba(255,255,255,0.05);border-left-color:rgba(201,169,110,0.4);}
.nav-item.active{color:var(--white);background:rgba(201,169,110,0.1);border-left-color:var(--gold);}
.nav-item .icon{font-size:18px;width:24px;text-align:center;}
.nav-badge{margin-left:auto;background:var(--gold);color:var(--navy);font-size:10px;font-weight:700;padding:2px 7px;border-radius:10px;}
.sidebar-footer{padding:20px 24px;border-top:1px solid rgba(201,169,110,0.15);}
.logout-btn{display:flex;align-items:center;gap:10px;color:rgba(148,163,184,0.7);font-size:13px;text-decoration:none;transition:color 0.2s;}
.logout-btn:hover{color:#ef4444;}
.topbar{position:fixed;top:0;left:var(--sidebar-w);right:0;height:70px;background:rgba(255,255,255,0.95);backdrop-filter:blur(12px);border-bottom:1px solid rgba(0,0,0,0.06);z-index:90;display:flex;align-items:center;justify-content:space-between;padding:0 32px;}
.topbar-left h2{font-family:'Cormorant Garamond',serif;font-size:22px;color:var(--navy);}
.topbar-right{display:flex;align-items:center;gap:16px;}
.icon-btn{position:relative;width:40px;height:40px;border-radius:50%;background:#f1f5f9;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all 0.2s;text-decoration:none;font-size:18px;border:none;}
.icon-btn:hover{background:rgba(201,169,110,0.15);}
.icon-btn .badge{position:absolute;top:-3px;right:-3px;width:18px;height:18px;background:var(--gold);color:var(--navy);border-radius:50%;font-size:9px;font-weight:700;display:flex;align-items:center;justify-content:center;}
.main{margin-left:var(--sidebar-w);padding-top:70px;flex:1;}
.content{padding:32px;}
.card{background:var(--card-bg);border-radius:16px;padding:24px;box-shadow:0 2px 8px rgba(0,0,0,0.06);border:1px solid rgba(0,0,0,0.04);}
.card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;}
.card-title{font-family:'Cormorant Garamond',serif;font-size:20px;color:var(--navy);font-weight:600;}
.section-title{font-family:'Cormorant Garamond',serif;font-size:26px;color:var(--navy);margin-bottom:6px;}
.section-sub{font-size:13px;color:var(--text-muted);margin-bottom:24px;}
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:20px;margin-bottom:28px;}
.stat-card{background:var(--card-bg);border-radius:16px;padding:24px;box-shadow:0 2px 8px rgba(0,0,0,0.06);position:relative;overflow:hidden;}
.stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,var(--gold),var(--gold-light));}
.stat-icon{font-size:32px;margin-bottom:12px;}
.stat-value{font-family:'Cormorant Garamond',serif;font-size:36px;font-weight:700;color:var(--navy);}
.stat-label{font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;margin-top:4px;}
.btn-gold{display:inline-flex;align-items:center;gap:8px;padding:10px 24px;background:linear-gradient(135deg,var(--gold),var(--gold-light));color:var(--navy);font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;border:none;border-radius:8px;cursor:pointer;text-decoration:none;transition:all 0.3s;font-family:'Montserrat',sans-serif;}
.btn-gold:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(201,169,110,0.3);}
.btn-outline{display:inline-flex;align-items:center;gap:8px;padding:10px 24px;background:transparent;color:var(--navy);font-size:12px;font-weight:600;letter-spacing:1px;text-transform:uppercase;border:2px solid var(--navy);border-radius:8px;cursor:pointer;text-decoration:none;transition:all 0.3s;font-family:'Montserrat',sans-serif;}
.btn-outline:hover{background:var(--navy);color:var(--white);}
.btn-danger{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;background:rgba(239,68,68,0.1);color:#dc2626;font-size:12px;font-weight:600;border:1px solid rgba(239,68,68,0.2);border-radius:6px;cursor:pointer;text-decoration:none;transition:all 0.2s;font-family:'Montserrat',sans-serif;}
.btn-danger:hover{background:#dc2626;color:#fff;}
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
.form-group input,.form-group select,.form-group textarea{width:100%;padding:12px 16px;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;font-family:'Montserrat',sans-serif;color:var(--text);outline:none;transition:border-color 0.2s;background:#fff;}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--gold);}
.dropdown{position:relative;}
.dropdown-menu{display:none;position:absolute;top:calc(100%+8px);right:0;background:#fff;border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 10px 40px rgba(0,0,0,0.15);min-width:280px;z-index:200;}
.dropdown-menu.show{display:block;}
.dropdown-header{padding:14px 20px;background:#f8fafc;border-bottom:1px solid #f1f5f9;font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:var(--text-muted);}
.dropdown-item{display:flex;align-items:flex-start;gap:12px;padding:12px 20px;font-size:13px;color:var(--text);text-decoration:none;border-bottom:1px solid #f8fafc;transition:background 0.2s;}
.dropdown-item:hover{background:#f8fafc;}
.dropdown-item:last-child{border-bottom:none;}
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:300;align-items:center;justify-content:center;backdrop-filter:blur(4px);}
.modal-overlay.show{display:flex;}
.modal{background:#fff;border-radius:20px;padding:36px;max-width:560px;width:90%;max-height:85vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,0.3);}
.modal h3{font-family:'Cormorant Garamond',serif;font-size:24px;color:var(--navy);margin-bottom:20px;}
.progress-wrap{background:#f1f5f9;border-radius:50px;height:8px;overflow:hidden;}
.progress-fill{height:100%;background:linear-gradient(90deg,var(--gold),var(--gold-light));border-radius:50px;}
/* Mobile handled by assets/css/mobile.css */
</style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-em">AV</div>
        <div class="logo-text">
            <h1>ASPIRE VISIONS</h1>
            <p>Trainer Portal</p>
        </div>
    </div>
    <div class="sidebar-user">
        <div class="user-avatar"><?= strtoupper(substr($trainer['first_name'],0,1)) ?></div>
        <div class="user-name"><?= htmlspecialchars($trainer['first_name'].' '.$trainer['last_name']) ?></div>
        <div class="user-role">Trainer</div>
        <div class="user-course">📚 <?= htmlspecialchars($trainer['course_name'] ?? '') ?></div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-label">Main</div>
        <a href="dashboard.php" class="nav-item <?= $current_page==='dashboard'?'active':'' ?>"><span class="icon">🏠</span> Dashboard</a>
        <a href="students.php" class="nav-item <?= $current_page==='students'?'active':'' ?>"><span class="icon">👥</span> My Students</a>
        <a href="content.php" class="nav-item <?= $current_page==='content'?'active':'' ?>"><span class="icon">📖</span> Course Content</a>
        <a href="assignments.php" class="nav-item <?= $current_page==='assignments'?'active':'' ?>"><span class="icon">📝</span> Assignments</a>
        <a href="exams.php" class="nav-item <?= $current_page==='exams'?'active':'' ?>"><span class="icon">🎯</span> Exams</a>
        <div class="nav-section-label">Resources</div>
        <a href="library.php" class="nav-item <?= $current_page==='library'?'active':'' ?>"><span class="icon">📚</span> Library</a>
        <a href="meetings.php" class="nav-item <?= $current_page==='meetings'?'active':'' ?>"><span class="icon">🎥</span> Meetings</a>
        <div class="nav-section-label">Communication</div>
        <a href="messages.php" class="nav-item <?= $current_page==='messages'?'active':'' ?>">
            <span class="icon">💬</span> Messages
            <?php if ($unread_msgs > 0): ?><span class="nav-badge"><?= $unread_msgs ?></span><?php endif; ?>
        </a>
        <a href="notifications.php" class="nav-item <?= $current_page==='notifications'?'active':'' ?>">
            <span class="icon">🔔</span> Notifications
            <?php if ($unread_notifs > 0): ?><span class="nav-badge"><?= $unread_notifs ?></span><?php endif; ?>
        </a>
    </nav>
    <div class="sidebar-footer">
        <a href="../auth/logout.php" class="logout-btn"><span>🚪</span> Sign Out</a>
    </div>
</aside>

<header class="topbar">
    <button class="hamburger" id="hamburger-btn" onclick="toggleSidebar()" aria-label="Menu">
        <span></span><span></span><span></span>
    </button>
    <div class="topbar-left">
        <h2 id="page-title">Trainer Portal</h2>
        <p style="font-size:12px;color:var(--text-muted);"><?= date('l, F j, Y') ?></p>
    </div>
    <div class="topbar-right">
        <div class="dropdown">
            <button class="icon-btn" onclick="toggleDropdown('t-notif')">🔔<?php if($unread_notifs>0):?><span class="badge"><?=$unread_notifs?></span><?php endif;?></button>
            <div class="dropdown-menu" id="t-notif">
                <div class="dropdown-header">Notifications</div>
                <?php $notifs=$db->query("SELECT * FROM notifications WHERE user_type='trainer' AND user_id=$trainer_id ORDER BY created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC); ?>
                <?php foreach($notifs as $n):?><a href="<?=htmlspecialchars($n['link']??'notifications.php')?>" class="dropdown-item"><span>🔔</span><div><div style="font-size:12px;font-weight:600;"><?=htmlspecialchars(substr($n['message'],0,55))?></div><div style="font-size:10px;color:var(--text-muted);"><?=date('M j, g:i A',strtotime($n['created_at']))?></div></div></a><?php endforeach;?>
                <?php if(empty($notifs)):?><div class="dropdown-item">No notifications</div><?php endif;?>
            </div>
        </div>
        <div class="dropdown">
            <button class="icon-btn" onclick="toggleDropdown('t-msg')">💬<?php if($unread_msgs>0):?><span class="badge"><?=$unread_msgs?></span><?php endif;?></button>
            <div class="dropdown-menu" id="t-msg">
                <div class="dropdown-header">Messages</div>
                <?php $msgs=$db->query("SELECT m.* FROM messages m WHERE m.receiver_type='trainer' AND m.receiver_id=$trainer_id ORDER BY m.sent_at DESC LIMIT 4")->fetch_all(MYSQLI_ASSOC);?>
                <?php foreach($msgs as $msg):?><a href="messages.php" class="dropdown-item"><span>✉️</span><div style="font-size:12px;"><?=htmlspecialchars(substr($msg['body'],0,45))?></div></a><?php endforeach;?>
                <?php if(empty($msgs)):?><div class="dropdown-item">No messages</div><?php endif;?>
            </div>
        </div>
    </div>
</header>

<main class="main"><div class="content">
<script>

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
function toggleDropdown(id){document.querySelectorAll('.dropdown-menu').forEach(m=>{if(m.id!==id)m.classList.remove('show')});document.getElementById(id).classList.toggle('show');}
document.addEventListener('click',e=>{if(!e.target.closest('.dropdown'))document.querySelectorAll('.dropdown-menu').forEach(m=>m.classList.remove('show'));});
const titles={dashboard:'Dashboard',students:'My Students',content:'Course Content',assignments:'Assignments',exams:'Exam Management',library:'Library',meetings:'Meetings',messages:'Messages',notifications:'Notifications'};
const page=window.location.pathname.split('/').pop().replace('.php','');
document.getElementById('page-title').textContent=titles[page]||'Trainer Portal';
</script>
