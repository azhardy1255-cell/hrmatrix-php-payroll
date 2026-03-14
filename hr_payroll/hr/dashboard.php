<?php
require_once '../includes/config.php';
noCache(); requireLogin(); requireRole(['hr']);

$emp_id = $_SESSION['user']['employee_id'];
$today  = date('Y-m-d');
$month  = date('n'); $year = date('Y');

// HR's own employee record
$emp = $pdo->prepare("SELECT e.*, d.name as dept_name, des.title as designation FROM employees e LEFT JOIN departments d ON e.department_id=d.id LEFT JOIN designations des ON e.designation_id=des.id WHERE e.id=?");
$emp->execute([$emp_id]); $emp = $emp->fetch();

// HR's own attendance today
$att = $pdo->prepare("SELECT * FROM attendance WHERE employee_id=? AND date=?");
$att->execute([$emp_id,$today]); $att = $att->fetch();

// HR's own this month summary
$att_summary = $pdo->prepare("SELECT COUNT(CASE WHEN status='present' THEN 1 END) as present, COUNT(CASE WHEN status='absent' THEN 1 END) as absent FROM attendance WHERE employee_id=? AND MONTH(date)=? AND YEAR(date)=?");
$att_summary->execute([$emp_id,$month,$year]); $att_summary = $att_summary->fetch();

// HR's latest payslip
$payslip = $pdo->prepare("SELECT * FROM payroll WHERE employee_id=? AND status='paid' ORDER BY year DESC,month DESC LIMIT 1");
$payslip->execute([$emp_id]); $payslip = $payslip->fetch();

// HR's leave balance
$leaves_taken = $pdo->prepare("SELECT COUNT(*) FROM leaves WHERE employee_id=? AND status='approved' AND YEAR(from_date)=?");
$leaves_taken->execute([$emp_id,$year]); $leaves_taken = $leaves_taken->fetchColumn();

// HR's salary
$salary = $pdo->prepare("SELECT * FROM salary_structures WHERE employee_id=? ORDER BY effective_date DESC LIMIT 1");
$salary->execute([$emp_id]); $salary = $salary->fetch();

// HR's own attendance last 10 days
$my_att = $pdo->prepare("SELECT * FROM attendance WHERE employee_id=? ORDER BY date DESC LIMIT 10");
$my_att->execute([$emp_id]); $my_att = $my_att->fetchAll();

// HR's pending leave requests (own only)
$my_leaves = $pdo->prepare("SELECT l.*, lt.name as leave_type FROM leaves l JOIN leave_types lt ON l.leave_type_id=lt.id WHERE l.employee_id=? ORDER BY l.created_at DESC LIMIT 5");
$my_leaves->execute([$emp_id]); $my_leaves = $my_leaves->fetchAll();

$announcements = $pdo->query("SELECT * FROM announcements WHERE target IN ('all','hr') ORDER BY created_at DESC LIMIT 3")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>HR Portal — HRMatrix</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
</head>
<body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">My Portal</div>
    <a href="dashboard.php"     class="nav-item active"><span class="icon">📊</span> My Dashboard</a>
    <a href="attendance.php"    class="nav-item"><span class="icon">📸</span> Mark Attendance</a>
    <a href="my_attendance.php" class="nav-item"><span class="icon">📅</span> My Attendance</a>
    <a href="payslip.php"       class="nav-item"><span class="icon">💰</span> My Payslips</a>
    <a href="leave.php"         class="nav-item"><span class="icon">🏖️</span> Apply Leave</a>
    <a href="profile.php"       class="nav-item"><span class="icon">👤</span> My Profile</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar">👔</div>
      <div class="user-info">
        <div class="user-name"><?= sanitize($_SESSION['name']) ?></div>
        <div class="user-role">HR MANAGER</div>
      </div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-btn" onclick="return confirm('Logout?')">🚪</a>
    </div>
  </div>
</aside>

<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <button class="menu-btn" onclick="toggleSidebar()">☰</button>
      <div><div class="topbar-title">HR Portal</div><div class="topbar-sub"><?= date('l, d F Y') ?></div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="attendance.php" class="btn btn-primary btn-sm">📸 Mark Attendance</a>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">🚪 Logout</a>
    </div>
  </div>

  <div class="content">
    <?= showFlash() ?>

    <!-- Welcome -->
    <div class="card mb-4 animate-fadeUp" style="background:linear-gradient(135deg,var(--surface),rgba(56,139,253,.06));border-color:rgba(56,139,253,.2);">
      <div class="card-body" style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;padding:22px;">
        <div class="avatar avatar-xl" style="background:var(--blue);color:#fff;">
          <?php if($emp && $emp['photo']): ?><img src="<?= UPLOAD_URL.sanitize($emp['photo']) ?>" alt=""/>
          <?php else: ?><?= getInitials($_SESSION['name']) ?><?php endif; ?>
        </div>
        <div style="flex:1;min-width:180px;">
          <div style="font-family:'Clash Display',sans-serif;font-size:20px;font-weight:700;">
            Welcome, <?= sanitize(explode(' ',$_SESSION['name'])[0]) ?>! 👔
          </div>
          <div style="color:var(--ink2);font-size:13px;margin-top:4px;">
            <?= $emp ? sanitize($emp['designation'].'  ·  '.$emp['dept_name']) : 'HR Manager' ?>
          </div>
          <div style="margin-top:8px;padding:6px 10px;background:rgba(56,139,253,.1);border:1px solid rgba(56,139,253,.2);border-radius:6px;display:inline-block;">
            <span style="font-size:11px;color:var(--blue);font-family:'DM Mono',monospace;">🔒 LIMITED ACCESS — MY DATA ONLY</span>
          </div>
        </div>
        <!-- Today status -->
        <div style="text-align:center;padding:14px 20px;background:var(--surface2);border-radius:10px;border:1px solid var(--border);">
          <?php if($att): ?>
            <div style="font-size:24px;"><?= $att['status']==='present'?'✅':'⚠️' ?></div>
            <div class="text-mono text-sm text-muted mt-1">TODAY</div>
            <div style="font-size:12px;font-weight:600;" class="text-green">IN: <?= $att['check_in']?date('h:i A',strtotime($att['check_in'])):'—' ?></div>
            <?php if($att['check_out']): ?><div class="text-sm text-muted">OUT: <?= date('h:i A',strtotime($att['check_out'])) ?></div><?php endif; ?>
          <?php else: ?>
            <div style="font-size:24px;">⏰</div>
            <div class="text-mono text-sm text-muted mt-1">NOT MARKED</div>
            <a href="attendance.php" class="btn btn-primary btn-sm mt-2">Mark Now</a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid mb-4">
      <div class="stat-card green"><div class="stat-top"><div class="stat-label">Present</div><div class="stat-icon">✅</div></div><div class="stat-value"><?= $att_summary['present']??0 ?></div><div class="stat-sub"><?= monthName($month) ?></div></div>
      <div class="stat-card red"><div class="stat-top"><div class="stat-label">Absent</div><div class="stat-icon">❌</div></div><div class="stat-value"><?= $att_summary['absent']??0 ?></div><div class="stat-sub">This month</div></div>
      <div class="stat-card blue"><div class="stat-top"><div class="stat-label">Leaves Taken</div><div class="stat-icon">🏖️</div></div><div class="stat-value"><?= $leaves_taken ?></div><div class="stat-sub"><?= $year ?></div></div>
      <div class="stat-card purple"><div class="stat-top"><div class="stat-label">Net Salary</div><div class="stat-icon">💰</div></div><div class="stat-value" style="font-size:18px;"><?= $salary?formatCurrency($salary['net_salary']):'—' ?></div><div class="stat-sub">Per month</div></div>
    </div>

    <div class="grid-main-side">
      <div style="display:flex;flex-direction:column;gap:18px;">

        <!-- My Attendance -->
        <div class="card animate-fadeUp">
          <div class="card-header">
            <div class="card-title">📅 My Attendance</div>
            <a href="my_attendance.php" class="btn btn-secondary btn-sm">View All</a>
          </div>
          <div class="card-body" style="padding-top:0;">
            <div class="table-wrap">
              <table class="table">
                <thead><tr><th>Date</th><th>Check In</th><th>Check Out</th><th>Hours</th><th>Status</th></tr></thead>
                <tbody>
                  <?php if(empty($my_att)): ?>
                  <tr><td colspan="5"><div class="empty-state"><div class="empty-icon">📅</div><p>No records.</p></div></td></tr>
                  <?php else: foreach($my_att as $r): ?>
                  <tr>
                    <td><div style="font-weight:600;"><?= formatDate($r['date'],'d M') ?></div><div class="text-mono text-sm text-muted"><?= date('D',strtotime($r['date'])) ?></div></td>
                    <td class="text-mono"><?= $r['check_in']?date('h:i A',strtotime($r['check_in'])):'—' ?></td>
                    <td class="text-mono"><?= $r['check_out']?date('h:i A',strtotime($r['check_out'])):'—' ?></td>
                    <td class="text-mono"><?= $r['total_hours']??'—' ?></td>
                    <td><span class="badge badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span><?= $r['late']?' <span class="badge badge-pending">Late</span>':'' ?></td>
                  </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Latest Payslip -->
        <div class="card animate-fadeUp">
          <div class="card-header">
            <div class="card-title">💰 My Latest Payslip</div>
            <a href="payslip.php" class="btn btn-secondary btn-sm">All Slips</a>
          </div>
          <div class="card-body">
            <?php if($payslip): ?>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px;">
              <?php foreach([['Basic',$payslip['basic']],['HRA',$payslip['hra']],['DA',$payslip['da']],['Other',$payslip['other_allow']]] as $r): ?>
              <div style="padding:10px;background:var(--surface2);border-radius:8px;">
                <div class="text-sm text-muted"><?= $r[0] ?></div>
                <div style="font-size:14px;font-weight:600;"><?= formatCurrency($r[1]) ?></div>
              </div>
              <?php endforeach; ?>
            </div>
            <div style="border-top:1px solid var(--border);padding-top:14px;display:flex;justify-content:space-between;align-items:center;">
              <div>
                <div class="text-sm text-muted">Net Pay — <?= monthName($payslip['month']).' '.$payslip['year'] ?></div>
                <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;" class="text-green"><?= formatCurrency($payslip['net_pay']) ?></div>
              </div>
              <a href="payslip.php?id=<?= $payslip['id'] ?>" class="btn btn-primary">⬇️ Download</a>
            </div>
            <?php else: ?><div class="empty-state"><div class="empty-icon">💼</div><p>No payslip yet.</p></div><?php endif; ?>
          </div>
        </div>

      </div>

      <div style="display:flex;flex-direction:column;gap:18px;">
        <!-- Quick Actions -->
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">⚡ Quick Actions</div></div>
          <div class="card-body" style="display:flex;flex-direction:column;gap:8px;">
            <a href="attendance.php"    class="btn btn-primary  btn-block">📸 Mark Attendance</a>
            <a href="payslip.php"       class="btn btn-secondary btn-block">💰 My Payslips</a>
            <a href="leave.php"         class="btn btn-secondary btn-block">🏖️ Apply Leave</a>
            <a href="my_attendance.php" class="btn btn-secondary btn-block">📅 My Attendance</a>
          </div>
        </div>

        <!-- My Leave History -->
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">🏖️ My Leave Requests</div><a href="leave.php" class="btn btn-secondary btn-sm">Apply</a></div>
          <div class="card-body" style="padding-top:8px;">
            <?php if(empty($my_leaves)): ?>
            <div class="empty-state"><div class="empty-icon">🏖️</div><p>No leave requests.</p></div>
            <?php else: foreach($my_leaves as $l): ?>
            <div style="padding:10px 0;border-bottom:1px solid rgba(48,54,61,.3);">
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <div style="font-size:13px;font-weight:600;"><?= sanitize($l['leave_type']) ?></div>
                <span class="badge badge-<?= $l['status'] ?>"><?= ucfirst($l['status']) ?></span>
              </div>
              <div class="text-sm text-muted mt-1"><?= formatDate($l['from_date']) ?> — <?= formatDate($l['to_date']) ?> (<?= $l['days'] ?> day<?= $l['days']>1?'s':'' ?>)</div>
            </div>
            <?php endforeach; endif; ?>
          </div>
        </div>

        <!-- Announcements -->
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">📢 Announcements</div></div>
          <div class="card-body" style="padding-top:8px;">
            <?php if(empty($announcements)): ?><div class="empty-state"><div class="empty-icon">📭</div><p>No announcements.</p></div>
            <?php else: foreach($announcements as $a): ?>
            <div style="padding:10px 0;border-bottom:1px solid rgba(48,54,61,.3);">
              <div style="font-size:13px;font-weight:600;margin-bottom:2px;"><?= sanitize($a['title']) ?></div>
              <div class="text-mono text-sm text-muted"><?= formatDate($a['created_at']) ?></div>
            </div>
            <?php endforeach; endif; ?>
          </div>
        </div>

        <!-- Work Schedule -->
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">🕐 Work Schedule</div></div>
          <div class="card-body">
            <?php foreach([['Office Hours','09:00 AM — 06:00 PM'],['Working Days','Mon — Sat'],['Week Off','Sunday'],['Lunch Break','01:00 PM — 02:00 PM']] as $s): ?>
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid rgba(48,54,61,.3);">
              <span class="text-sm text-muted"><?= $s[0] ?></span>
              <span style="font-size:12px;font-weight:600;font-family:'DM Mono',monospace;"><?= $s[1] ?></span>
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
