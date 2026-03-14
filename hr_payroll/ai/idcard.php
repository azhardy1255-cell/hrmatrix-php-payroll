<?php
require_once '../includes/config.php';
noCache(); requireLogin(); requireRole(['admin','hr']);
$role = currentRole();
$backUrl = $role==='admin'?'../admin/dashboard.php':'../hr/dashboard.php';
$employees = $pdo->query("SELECT e.*,d.name as dept_name,des.title as designation FROM employees e LEFT JOIN departments d ON e.department_id=d.id LEFT JOIN designations des ON e.designation_id=des.id WHERE e.status='active' ORDER BY e.first_name")->fetchAll();
$sel_id = (int)($_GET['emp_id']??0);
$sel_emp = null;
if ($sel_id) { foreach($employees as $e) { if($e['id']==$sel_id) { $sel_emp=$e; break; } } }
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>ID Card Generator — HRMatrix</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
<style>
@media print{.sidebar,.topbar,.no-print{display:none!important}.main{margin-left:0!important}.content{padding:0!important;display:flex;justify-content:center;}}
.id-card{width:340px;height:200px;background:linear-gradient(135deg,#1A1612 0%,#2C1810 100%);border-radius:16px;overflow:hidden;position:relative;color:#fff;box-shadow:0 8px 32px rgba(0,0,0,.5);}
.id-card-strip{position:absolute;top:0;left:0;right:0;height:6px;background:linear-gradient(90deg,#C84B2F,#FF6B4A);}
.id-card-body{padding:20px;}
.id-card-logo{font-family:'Clash Display',sans-serif;font-size:18px;font-weight:700;margin-bottom:14px;}
.id-card-logo span{color:#C84B2F;}
.id-card-main{display:flex;gap:14px;align-items:flex-start;}
.id-card-photo{width:64px;height:64px;border-radius:10px;background:#2C2218;border:2px solid #C84B2F;overflow:hidden;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:#C84B2F;}
.id-card-photo img{width:100%;height:100%;object-fit:cover;}
.id-card-info{flex:1;}
.id-card-name{font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;line-height:1.2;}
.id-card-title{font-size:11px;color:#C84B2F;font-weight:600;margin-top:2px;}
.id-card-dept{font-size:11px;opacity:.6;margin-top:2px;}
.id-card-code{font-family:'DM Mono',monospace;font-size:11px;opacity:.5;margin-top:6px;}
.id-card-foot{position:absolute;bottom:12px;left:20px;right:20px;display:flex;justify-content:space-between;align-items:flex-end;}
.id-card-qr{width:40px;height:40px;background:#fff;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:8px;color:#000;padding:4px;}
.id-card-foot-info{font-size:9px;opacity:.4;font-family:'DM Mono',monospace;}
</style>
</head><body>
<aside class="sidebar no-print" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Navigation</div>
    <a href="<?= $backUrl ?>" class="nav-item"><span class="icon">📊</span> Dashboard</a>
    <div class="nav-section-label">AI Tools</div>
    <a href="chatbot.php"   class="nav-item"><span class="icon">🤖</span> AI Chatbot</a>
    <a href="analytics.php" class="nav-item"><span class="icon">🧠</span> AI Analytics</a>
    <a href="idcard.php"    class="nav-item active"><span class="icon">🪪</span> ID Card Gen</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar"><?= $role==='admin'?'🛡️':'👔' ?></div>
      <div class="user-info"><div class="user-name"><?= sanitize($_SESSION['name']) ?></div><div class="user-role"><?= strtoupper($role) ?></div></div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-btn" onclick="return confirm('Logout?')">🚪</a>
    </div>
  </div>
</aside>
<div class="main">
  <div class="topbar no-print">
    <div class="topbar-left"><button class="menu-btn" onclick="toggleSidebar()">☰</button>
      <div><div class="topbar-title">🪪 ID Card Generator</div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <?php if($sel_emp): ?><button onclick="window.print()" class="btn btn-primary btn-sm">🖨️ Print Card</button><?php endif; ?>
    </div>
  </div>
  <div class="content">
    <div class="grid-main-side">
      <div>
        <!-- Employee select -->
        <div class="card mb-4 animate-fadeUp no-print">
          <div class="card-header"><div class="card-title">Select Employee</div></div>
          <div class="card-body">
            <form method="GET">
              <div class="form-group">
                <label class="form-label">Choose Employee</label>
                <select name="emp_id" class="form-control" onchange="this.form.submit()">
                  <option value="">-- Select --</option>
                  <?php foreach($employees as $e): ?>
                  <option value="<?= $e['id'] ?>" <?= $sel_id==$e['id']?'selected':'' ?>><?= sanitize($e['first_name'].' '.$e['last_name']) ?> — <?= $e['emp_code'] ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </form>
          </div>
        </div>
        <!-- Card preview -->
        <?php if($sel_emp): ?>
        <div class="card animate-fadeUp" style="background:transparent;border:none;box-shadow:none;">
          <div class="card-body" style="display:flex;justify-content:center;padding:20px;">
            <div class="id-card">
              <div class="id-card-strip"></div>
              <div class="id-card-body">
                <div class="id-card-logo">HR<span>Matrix</span></div>
                <div class="id-card-main">
                  <div class="id-card-photo">
                    <?php if($sel_emp['photo']): ?>
                    <img src="<?= UPLOAD_URL.sanitize($sel_emp['photo']) ?>" alt=""/>
                    <?php else: ?><?= getInitials($sel_emp['first_name'].' '.$sel_emp['last_name']) ?><?php endif; ?>
                  </div>
                  <div class="id-card-info">
                    <div class="id-card-name"><?= sanitize($sel_emp['first_name'].' '.$sel_emp['last_name']) ?></div>
                    <div class="id-card-title"><?= sanitize($sel_emp['designation']??'Employee') ?></div>
                    <div class="id-card-dept"><?= sanitize($sel_emp['dept_name']??'—') ?></div>
                    <div class="id-card-code"><?= sanitize($sel_emp['emp_code']) ?></div>
                  </div>
                </div>
              </div>
              <div class="id-card-foot">
                <div class="id-card-foot-info">
                  <div><?= sanitize($sel_emp['email']) ?></div>
                  <div>Valid: <?= date('Y') ?>–<?= date('Y')+2 ?></div>
                </div>
                <div class="id-card-qr">
                  <svg viewBox="0 0 21 21" width="32" height="32" xmlns="http://www.w3.org/2000/svg">
                    <rect width="9" height="9" x="0" y="0" fill="#000"/><rect width="7" height="7" x="1" y="1" fill="#fff"/>
                    <rect width="5" height="5" x="2" y="2" fill="#000"/><rect width="9" height="9" x="12" y="0" fill="#000"/>
                    <rect width="7" height="7" x="13" y="1" fill="#fff"/><rect width="5" height="5" x="14" y="2" fill="#000"/>
                    <rect width="9" height="9" x="0" y="12" fill="#000"/><rect width="7" height="7" x="1" y="13" fill="#fff"/>
                    <rect width="5" height="5" x="2" y="14" fill="#000"/>
                    <rect width="1" height="1" x="10" y="2" fill="#000"/><rect width="1" height="1" x="10" y="4" fill="#000"/>
                    <rect width="2" height="2" x="10" y="10" fill="#000"/><rect width="3" height="3" x="12" y="12" fill="#000"/>
                    <rect width="2" height="2" x="16" y="14" fill="#000"/><rect width="3" height="3" x="12" y="17" fill="#000"/>
                  </svg>
                </div>
              </div>
            </div>
          </div>
        </div>
        <?php else: ?>
        <div class="card animate-fadeUp"><div class="card-body"><div class="empty-state"><div class="empty-icon">🪪</div><p>Select an employee to generate their ID card.</p></div></div></div>
        <?php endif; ?>
      </div>
      <div>
        <div class="card animate-fadeUp no-print">
          <div class="card-header"><div class="card-title">📋 All Employees</div></div>
          <div class="card-body" style="padding:0;">
            <?php foreach($employees as $e): ?>
            <a href="idcard.php?emp_id=<?= $e['id'] ?>" style="display:flex;align-items:center;gap:10px;padding:10px 16px;border-bottom:1px solid var(--border);text-decoration:none;<?= $sel_id==$e['id']?'background:rgba(200,75,47,.08);':'' ?>">
              <div class="avatar avatar-sm" style="background:var(--accent);color:#fff;font-size:11px;"><?= getInitials($e['first_name'].' '.$e['last_name']) ?></div>
              <div>
                <div style="font-weight:600;font-size:13px;color:var(--ink);"><?= sanitize($e['first_name'].' '.$e['last_name']) ?></div>
                <div class="text-mono text-sm text-muted"><?= $e['emp_code'] ?> · <?= sanitize($e['dept_name']??'') ?></div>
              </div>
              <span style="margin-left:auto;font-size:11px;color:var(--accent);">→</span>
            </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body></html>
