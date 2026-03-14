<?php
require_once '../includes/config.php';
noCache(); requireLogin(); requireRole(['employee']);

$emp_id = $_SESSION['user']['employee_id'];

$emp = $pdo->prepare("
    SELECT e.*, d.name as dept_name, des.title as designation, u.email, u.last_login
    FROM employees e
    LEFT JOIN departments d    ON e.department_id  = d.id
    LEFT JOIN designations des ON e.designation_id = des.id
    LEFT JOIN users u ON u.employee_id = e.id
    WHERE e.id = ?
");
$emp->execute([$emp_id]); $emp = $emp->fetch();
if (!$emp) { setFlash('error','Profile not found.'); header('Location: ../index.php'); exit; }

$today = date('Y-m-d');
$month = date('n'); $year = date('Y');

$att = $pdo->prepare("SELECT * FROM attendance WHERE employee_id=? AND date=?");
$att->execute([$emp_id, $today]); $att = $att->fetch();

$att_summary = $pdo->prepare("
    SELECT
        COUNT(CASE WHEN status='present'  THEN 1 END) as present,
        COUNT(CASE WHEN status='absent'   THEN 1 END) as absent,
        COUNT(CASE WHEN late=1            THEN 1 END) as late_count
    FROM attendance WHERE employee_id=? AND MONTH(date)=? AND YEAR(date)=?
");
$att_summary->execute([$emp_id,$month,$year]); $att_summary = $att_summary->fetch();

$payslip = $pdo->prepare("SELECT * FROM payroll WHERE employee_id=? AND status='paid' ORDER BY year DESC,month DESC LIMIT 1");
$payslip->execute([$emp_id]); $payslip = $payslip->fetch();

$leaves_taken = $pdo->prepare("SELECT COUNT(*) FROM leaves WHERE employee_id=? AND status='approved' AND YEAR(from_date)=?");
$leaves_taken->execute([$emp_id,$year]); $leaves_taken = $leaves_taken->fetchColumn();

$salary = $pdo->prepare("SELECT * FROM salary_structures WHERE employee_id=? ORDER BY effective_date DESC LIMIT 1");
$salary->execute([$emp_id]); $salary = $salary->fetch();

$announcements = $pdo->query("SELECT * FROM announcements WHERE target IN ('all','employee') ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>My Dashboard — HRMatrix</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
</head>
<body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">My Portal</div>
    <a href="dashboard.php"     class="nav-item active"><span class="icon">📊</span> Dashboard</a>
    <a href="attendance.php"    class="nav-item"><span class="icon">📸</span> Mark Attendance</a>
    <a href="my_attendance.php" class="nav-item"><span class="icon">📅</span> My Attendance</a>
    <a href="payslip.php"       class="nav-item"><span class="icon">💰</span> My Payslips</a>
    <a href="leave.php"         class="nav-item"><span class="icon">🏖️</span> Apply Leave</a>
    <a href="profile.php"       class="nav-item"><span class="icon">👤</span> My Profile</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar">👤</div>
      <div class="user-info">
        <div class="user-name"><?= sanitize($emp['first_name'].' '.$emp['last_name']) ?></div>
        <div class="user-role">EMPLOYEE</div>
      </div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-btn" onclick="return confirm('Logout?')">🚪</a>
    </div>
  </div>
</aside>

<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <button class="menu-btn" onclick="toggleSidebar()">☰</button>
      <div><div class="topbar-title">My Dashboard</div><div class="topbar-sub"><?= date('l, d F Y') ?></div></div>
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
    <div class="card mb-4 animate-fadeUp" style="background:linear-gradient(135deg,var(--surface),rgba(200,75,47,.08));border-color:rgba(200,75,47,.2);">
      <div class="card-body" style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;padding:22px;">
        <div class="avatar avatar-xl" style="background:var(--accent);color:#fff;">
          <?php if($emp['photo']): ?>
            <img src="<?= UPLOAD_URL.sanitize($emp['photo']) ?>" alt=""/>
          <?php else: ?>
            <?= getInitials($emp['first_name'].' '.$emp['last_name']) ?>
          <?php endif; ?>
        </div>
        <div style="flex:1;min-width:200px;">
          <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;">
            Good <?= date('H')<12?'Morning':(date('H')<17?'Afternoon':'Evening') ?>, <?= sanitize($emp['first_name']) ?>! 👋
          </div>
          <div style="color:var(--ink2);font-size:13px;margin-top:4px;">
            <?= sanitize($emp['designation']??'—') ?> &nbsp;·&nbsp; <?= sanitize($emp['dept_name']??'—') ?> &nbsp;·&nbsp; <?= sanitize($emp['emp_code']) ?>
          </div>
        </div>
        <div style="text-align:center;padding:16px 22px;background:var(--surface2);border-radius:10px;border:1px solid var(--border);min-width:140px;">
          <?php if($att): ?>
            <div style="font-size:26px;"><?= $att['status']==='present'?'✅':'⚠️' ?></div>
            <div class="text-mono text-sm text-muted mt-1">TODAY</div>
            <div style="font-size:13px;font-weight:600;" class="text-green mt-1">IN: <?= $att['check_in']?date('h:i A',strtotime($att['check_in'])):'—' ?></div>
            <?php if($att['check_out']): ?><div class="text-sm text-muted">OUT: <?= date('h:i A',strtotime($att['check_out'])) ?></div><?php endif; ?>
          <?php else: ?>
            <div style="font-size:26px;">⏰</div>
            <div class="text-mono text-sm text-muted mt-1">NOT MARKED</div>
            <a href="attendance.php" class="btn btn-primary btn-sm mt-2">Mark Now</a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid mb-4">
      <div class="stat-card green animate-fadeUp" style="animation-delay:.05s">
        <div class="stat-top"><div class="stat-label">Present</div><div class="stat-icon">✅</div></div>
        <div class="stat-value"><?= $att_summary['present']??0 ?></div>
        <div class="stat-sub"><?= monthName($month) ?> <?= $year ?></div>
      </div>
      <div class="stat-card red animate-fadeUp" style="animation-delay:.1s">
        <div class="stat-top"><div class="stat-label">Absent</div><div class="stat-icon">❌</div></div>
        <div class="stat-value"><?= $att_summary['absent']??0 ?></div>
        <div class="stat-sub">This month</div>
      </div>
      <div class="stat-card gold animate-fadeUp" style="animation-delay:.15s">
        <div class="stat-top"><div class="stat-label">Late</div><div class="stat-icon">⏰</div></div>
        <div class="stat-value"><?= $att_summary['late_count']??0 ?></div>
        <div class="stat-sub">This month</div>
      </div>
      <div class="stat-card blue animate-fadeUp" style="animation-delay:.2s">
        <div class="stat-top"><div class="stat-label">Leaves Taken</div><div class="stat-icon">🏖️</div></div>
        <div class="stat-value"><?= $leaves_taken ?></div>
        <div class="stat-sub"><?= $year ?></div>
      </div>
      <div class="stat-card purple animate-fadeUp" style="animation-delay:.25s">
        <div class="stat-top"><div class="stat-label">Net Salary</div><div class="stat-icon">💰</div></div>
        <div class="stat-value" style="font-size:18px;"><?= $salary?formatCurrency($salary['net_salary']):'—' ?></div>
        <div class="stat-sub">Per month</div>
      </div>
    </div>

    <div class="grid-main-side">
      <div style="display:flex;flex-direction:column;gap:18px;">

        <!-- Latest Payslip -->
        <div class="card animate-fadeUp">
          <div class="card-header">
            <div class="card-title">💰 Latest Payslip</div>
            <a href="payslip.php" class="btn btn-secondary btn-sm">View All →</a>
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
                <div style="font-family:'Clash Display',sans-serif;font-size:24px;font-weight:700;" class="text-green"><?= formatCurrency($payslip['net_pay']) ?></div>
              </div>
              <a href="payslip.php?id=<?= $payslip['id'] ?>" class="btn btn-primary">⬇️ Download</a>
            </div>
            <?php else: ?>
            <div class="empty-state"><div class="empty-icon">💼</div><p>No payslip generated yet.</p></div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Salary Structure -->
        <?php if($salary): ?>
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">📊 My Salary Breakdown</div></div>
          <div class="card-body">
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;">
              <?php
              $items=[['Basic',$salary['basic'],'blue'],['HRA',$salary['hra'],'blue'],['DA',$salary['da'],'blue'],
                      ['Transport',$salary['ta'],'gold'],['Medical',$salary['medical'],'gold'],['Other',$salary['other_allow'],'gold'],
                      ['PF (–)',$salary['pf_employee'],'red'],['ESI (–)',$salary['esi'],'red'],['TDS (–)',$salary['tds'],'red']];
              foreach($items as $i): ?>
              <div style="padding:9px;background:var(--surface2);border-radius:7px;border:1px solid var(--border);">
                <div style="font-size:10px;color:var(--ink2);"><?= $i[0] ?></div>
                <div style="font-size:13px;font-weight:600;" class="text-<?= $i[2] ?>"><?= formatCurrency($i[1]) ?></div>
              </div>
              <?php endforeach; ?>
            </div>
            <div style="margin-top:12px;padding:12px;background:rgba(46,160,67,.08);border:1px solid rgba(46,160,67,.2);border-radius:8px;display:flex;justify-content:space-between;align-items:center;">
              <span class="text-muted">Net Take-Home</span>
              <span style="font-family:'Clash Display',sans-serif;font-size:20px;font-weight:700;" class="text-green"><?= formatCurrency($salary['net_salary']) ?></span>
            </div>
          </div>
        </div>
        <?php endif; ?>

      </div>

      <div style="display:flex;flex-direction:column;gap:18px;">
        <!-- Quick Actions -->
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">⚡ Quick Actions</div></div>
          <div class="card-body" style="display:flex;flex-direction:column;gap:8px;">
            <a href="attendance.php"    class="btn btn-primary  btn-block">📸 Mark Attendance</a>
            <a href="payslip.php"       class="btn btn-secondary btn-block">💰 Download Payslip</a>
            <a href="leave.php"         class="btn btn-secondary btn-block">🏖️ Apply for Leave</a>
            <a href="my_attendance.php" class="btn btn-secondary btn-block">📅 My Attendance</a>
          </div>
        </div>

        <!-- Work Schedule -->
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">🕐 Work Schedule</div></div>
          <div class="card-body">
            <?php foreach([['Office Hours','09:00 AM — 06:00 PM'],['Working Days','Mon — Sat'],['Week Off','Sunday'],['Lunch Break','01:00 PM — 02:00 PM'],['Days/Month',WORKING_DAYS.' days']] as $s): ?>
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid rgba(48,54,61,.3);">
              <span class="text-sm text-muted"><?= $s[0] ?></span>
              <span style="font-size:12px;font-weight:600;font-family:'DM Mono',monospace;"><?= $s[1] ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Announcements -->
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">📢 Announcements</div></div>
          <div class="card-body" style="padding-top:8px;">
            <?php if(empty($announcements)): ?>
            <div class="empty-state"><div class="empty-icon">📭</div><p>No announcements.</p></div>
            <?php else: foreach($announcements as $a): ?>
            <div style="padding:10px 0;border-bottom:1px solid rgba(48,54,61,.4);">
              <div style="font-size:13px;font-weight:600;margin-bottom:2px;"><?= sanitize($a['title']) ?></div>
              <div class="text-sm text-muted"><?= sanitize(mb_substr($a['content'],0,80)).'...' ?></div>
              <div class="text-mono text-sm text-muted mt-1"><?= formatDate($a['created_at']) ?></div>
            </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body></html>
