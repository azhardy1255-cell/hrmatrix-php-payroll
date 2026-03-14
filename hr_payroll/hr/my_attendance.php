<?php
require_once '../includes/config.php';
noCache(); requireLogin(); requireRole(['employee','hr']);
$emp_id = $_SESSION['user']['employee_id'];
$month = (int)($_GET['month'] ?? date('n'));
$year  = (int)($_GET['year']  ?? date('Y'));
$records = $pdo->prepare("SELECT * FROM attendance WHERE employee_id=? AND MONTH(date)=? AND YEAR(date)=? ORDER BY date DESC");
$records->execute([$emp_id,$month,$year]); $records = $records->fetchAll();
$summary = $pdo->prepare("SELECT COUNT(CASE WHEN status='present' THEN 1 END) as present,COUNT(CASE WHEN status='absent' THEN 1 END) as absent,COUNT(CASE WHEN status='half_day' THEN 1 END) as half,COUNT(CASE WHEN late=1 THEN 1 END) as late,COALESCE(SUM(total_hours),0) as total_hrs FROM attendance WHERE employee_id=? AND MONTH(date)=? AND YEAR(date)=?");
$summary->execute([$emp_id,$month,$year]); $summary=$summary->fetch();
$role = currentRole();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>My Attendance — HRMatrix</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/></head>
<body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">My Portal</div>
    <a href="dashboard.php"     class="nav-item"><span class="icon">📊</span> Dashboard</a>
    <a href="attendance.php"    class="nav-item"><span class="icon">📸</span> Mark Attendance</a>
    <a href="my_attendance.php" class="nav-item active"><span class="icon">📅</span> My Attendance</a>
    <a href="payslip.php"       class="nav-item"><span class="icon">💰</span> My Payslips</a>
    <a href="leave.php"         class="nav-item"><span class="icon">🏖️</span> Apply Leave</a>
    <a href="profile.php"       class="nav-item"><span class="icon">👤</span> My Profile</a>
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
      <div><div class="topbar-title">My Attendance</div><div class="topbar-sub"><?= monthName($month).' '.$year ?></div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="attendance.php" class="btn btn-primary btn-sm">📸 Mark Today</a>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">🚪 Logout</a>
    </div>
  </div>
  <div class="content">
    <!-- Month Filter -->
    <div class="card mb-4 animate-fadeUp">
      <div class="card-body" style="padding:12px 16px;">
        <form method="GET" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;">
          <div><label class="form-label">Month</label>
            <select name="month" class="form-control">
              <?php for($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $m==$month?'selected':'' ?>><?= monthName($m) ?></option><?php endfor; ?>
            </select>
          </div>
          <div><label class="form-label">Year</label>
            <select name="year" class="form-control">
              <?php for($y=date('Y');$y>=date('Y')-2;$y--): ?><option value="<?= $y ?>" <?= $y==$year?'selected':'' ?>><?= $y ?></option><?php endfor; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-primary">Filter</button>
        </form>
      </div>
    </div>
    <!-- Summary -->
    <div class="stats-grid mb-4">
      <div class="stat-card green"><div class="stat-top"><div class="stat-label">Present</div><div class="stat-icon">✅</div></div><div class="stat-value"><?= $summary['present'] ?></div></div>
      <div class="stat-card red"><div class="stat-top"><div class="stat-label">Absent</div><div class="stat-icon">❌</div></div><div class="stat-value"><?= $summary['absent'] ?></div></div>
      <div class="stat-card gold"><div class="stat-top"><div class="stat-label">Half Day</div><div class="stat-icon">⚡</div></div><div class="stat-value"><?= $summary['half'] ?></div></div>
      <div class="stat-card blue"><div class="stat-top"><div class="stat-label">Late</div><div class="stat-icon">⏰</div></div><div class="stat-value"><?= $summary['late'] ?></div></div>
      <div class="stat-card purple"><div class="stat-top"><div class="stat-label">Total Hours</div><div class="stat-icon">🕐</div></div><div class="stat-value" style="font-size:20px;"><?= round($summary['total_hrs'],1) ?></div></div>
    </div>
    <!-- Records -->
    <div class="card animate-fadeUp">
      <div class="card-header"><div class="card-title">📅 Attendance Records — <?= monthName($month).' '.$year ?></div></div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Date</th><th>Day</th><th>Check In</th><th>Check Out</th><th>Hours</th><th>Status</th></tr></thead>
          <tbody>
            <?php if(empty($records)): ?>
            <tr><td colspan="6"><div class="empty-state"><div class="empty-icon">📅</div><p>No records for this month.</p></div></td></tr>
            <?php else: foreach($records as $r): ?>
            <tr>
              <td style="font-weight:600;"><?= formatDate($r['date'],'d M Y') ?></td>
              <td class="text-mono text-sm text-muted"><?= date('D',strtotime($r['date'])) ?></td>
              <td class="text-mono"><?= $r['check_in']?date('h:i A',strtotime($r['check_in'])):'—' ?></td>
              <td class="text-mono"><?= $r['check_out']?date('h:i A',strtotime($r['check_out'])):'—' ?></td>
              <td class="text-mono"><?= $r['total_hours']??'—' ?></td>
              <td>
                <span class="badge badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span>
                <?= $r['late']?' <span class="badge badge-pending">Late</span>':'' ?>
              </td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body></html>
