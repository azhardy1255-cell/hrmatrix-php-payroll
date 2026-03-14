<?php
require_once '../includes/config.php';
noCache(); requireLogin(); requireRole(['employee','hr']);
$emp_id = $_SESSION['user']['employee_id'];
$emp = $pdo->prepare("SELECT e.*,d.name as dept_name,des.title as designation FROM employees e LEFT JOIN departments d ON e.department_id=d.id LEFT JOIN designations des ON e.designation_id=des.id WHERE e.id=?");
$emp->execute([$emp_id]); $emp=$emp->fetch();
$role=currentRole();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>My Profile — HRMatrix</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/></head>
<body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">My Portal</div>
    <a href="dashboard.php" class="nav-item"><span class="icon">📊</span> Dashboard</a>
    <a href="attendance.php" class="nav-item"><span class="icon">📸</span> Mark Attendance</a>
    <a href="my_attendance.php" class="nav-item"><span class="icon">📅</span> My Attendance</a>
    <a href="payslip.php" class="nav-item"><span class="icon">💰</span> My Payslips</a>
    <a href="leave.php" class="nav-item"><span class="icon">🏖️</span> Apply Leave</a>
    <a href="profile.php" class="nav-item active"><span class="icon">👤</span> My Profile</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar"><?= $role==='hr'?'👔':'👤' ?></div>
      <div class="user-info"><div class="user-name"><?= sanitize($_SESSION['name']) ?></div><div class="user-role"><?= strtoupper($role) ?></div></div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-btn" onclick="return confirm('Logout?')">🚪</a>
    </div>
  </div>
</aside>
<div class="main">
  <div class="topbar">
    <div class="topbar-left"><button class="menu-btn" onclick="toggleSidebar()">☰</button>
      <div><div class="topbar-title">My Profile</div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">🚪 Logout</a>
    </div>
  </div>
  <div class="content">
    <div class="grid-main-side">
      <div class="card animate-fadeUp">
        <div class="card-header"><div class="card-title">👤 Personal Details</div></div>
        <div class="card-body">
          <div style="display:flex;align-items:center;gap:20px;margin-bottom:24px;padding-bottom:20px;border-bottom:1px solid var(--border);">
            <div class="avatar avatar-xl" style="background:var(--accent);color:#fff;">
              <?php if($emp['photo']): ?><img src="<?= UPLOAD_URL.sanitize($emp['photo']) ?>" alt=""/>
              <?php else: ?><?= getInitials($emp['first_name'].' '.$emp['last_name']) ?><?php endif; ?>
            </div>
            <div>
              <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;"><?= sanitize($emp['first_name'].' '.$emp['last_name']) ?></div>
              <div class="text-muted mt-1"><?= sanitize($emp['designation']??'') ?></div>
              <div class="text-mono text-sm text-muted mt-1"><?= sanitize($emp['emp_code']) ?></div>
              <span class="badge badge-<?= $emp['status'] ?> mt-2"><?= ucfirst($emp['status']) ?></span>
            </div>
          </div>
          <?php
          $fields=[
            ['Email',$emp['email']],['Phone',$emp['phone']??'—'],
            ['Gender',ucfirst($emp['gender']??'—')],['Date of Birth',formatDate($emp['dob']??'')],
            ['Department',$emp['dept_name']??'—'],['Designation',$emp['designation']??'—'],
            ['Join Date',formatDate($emp['join_date']??'')],['Employment Type',str_replace('_',' ',ucfirst($emp['employment_type']??'—'))],
            ['Aadhar',$emp['aadhar']??'—'],['PAN',$emp['pan']??'—'],
            ['Bank Name',$emp['bank_name']??'—'],['Account No',$emp['bank_account']??'—'],['IFSC',$emp['ifsc']??'—'],
          ];
          foreach($fields as $f): ?>
          <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid rgba(48,54,61,.3);">
            <span class="text-sm text-muted"><?= $f[0] ?></span>
            <span style="font-size:13px;font-weight:600;"><?= sanitize($f[1]) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div style="display:flex;flex-direction:column;gap:18px;">
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">⚡ Quick Links</div></div>
          <div class="card-body" style="display:flex;flex-direction:column;gap:8px;">
            <a href="attendance.php"    class="btn btn-primary  btn-block">📸 Mark Attendance</a>
            <a href="payslip.php"       class="btn btn-secondary btn-block">💰 My Payslips</a>
            <a href="leave.php"         class="btn btn-secondary btn-block">🏖️ Apply Leave</a>
            <a href="my_attendance.php" class="btn btn-secondary btn-block">📅 My Attendance</a>
          </div>
        </div>
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">🕐 Work Info</div></div>
          <div class="card-body">
            <?php foreach([['Office Hours','09:00 AM — 06:00 PM'],['Working Days','Mon — Sat'],['Week Off','Sunday'],['Lunch','01:00 — 02:00 PM']] as $s): ?>
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid rgba(48,54,61,.3);">
              <span class="text-sm text-muted"><?= $s[0] ?></span>
              <span class="text-mono" style="font-size:12px;font-weight:600;"><?= $s[1] ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body></html>
