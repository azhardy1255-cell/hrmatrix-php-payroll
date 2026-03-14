<?php
require_once '../../includes/config.php';
noCache(); requireLogin(); requireRole(['admin']);

$month  = (int)($_GET['month'] ?? date('n'));
$year   = (int)($_GET['year']  ?? date('Y'));
$emp_filter = (int)($_GET['emp'] ?? 0);
$page = max(1,(int)($_GET['page']??1));
$per_page = 20;

$where = ['MONTH(a.date)=?','YEAR(a.date)=?'];
$params = [$month,$year];
if ($emp_filter) { $where[] = 'a.employee_id=?'; $params[] = $emp_filter; }
$w = implode(' AND ', $where);

$total = $pdo->prepare("SELECT COUNT(*) FROM attendance a WHERE $w");
$total->execute($params); $total = $total->fetchColumn();
$pg = paginate($total, $per_page, $page);

$records = $pdo->prepare("
    SELECT a.*, CONCAT(e.first_name,' ',e.last_name) as emp_name,
           e.emp_code, d.name as dept_name
    FROM attendance a
    JOIN employees e ON a.employee_id=e.id
    LEFT JOIN departments d ON e.department_id=d.id
    WHERE $w ORDER BY a.date DESC, e.first_name ASC
    LIMIT $per_page OFFSET {$pg['offset']}
");
$records->execute($params); $records = $records->fetchAll();

// Summary for the month
$summary = $pdo->prepare("
    SELECT COUNT(CASE WHEN status='present'  THEN 1 END) as present,
           COUNT(CASE WHEN status='absent'   THEN 1 END) as absent,
           COUNT(CASE WHEN status='half_day' THEN 1 END) as half_day,
           COUNT(CASE WHEN late=1            THEN 1 END) as late,
           ROUND(AVG(total_hours),1)                      as avg_hours
    FROM attendance a WHERE $w
");
$summary->execute($params); $summary = $summary->fetch();

$employees = $pdo->query("SELECT id,CONCAT(first_name,' ',last_name) as name,emp_code FROM employees WHERE status='active' ORDER BY first_name")->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Attendance — HRMatrix</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
</head><body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <a href="../../admin/dashboard.php" class="nav-item"><span class="icon">📊</span> Dashboard</a>
    <a href="../employees/index.php"    class="nav-item"><span class="icon">👥</span> Employees</a>
    <a href="../departments/index.php"  class="nav-item"><span class="icon">🏗️</span> Departments</a>
    <div class="nav-section-label">Payroll</div>
    <a href="../payroll/index.php"      class="nav-item"><span class="icon">💰</span> Payroll</a>
    <div class="nav-section-label">HR</div>
    <a href="index.php"                 class="nav-item active"><span class="icon">🕐</span> Attendance</a>
    <a href="../leave/index.php"        class="nav-item"><span class="icon">📅</span> Leaves</a>
    <a href="../reports/index.php"      class="nav-item"><span class="icon">📈</span> Reports</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar">🛡️</div>
      <div class="user-info"><div class="user-name"><?= sanitize($_SESSION['name']) ?></div><div class="user-role">ADMIN</div></div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-btn" onclick="return confirm('Logout?')">🚪</a>
    </div>
  </div>
</aside>

<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <button class="menu-btn" onclick="toggleSidebar()">☰</button>
      <div><div class="topbar-title">Attendance</div><div class="topbar-sub"><?= monthName($month).' '.$year ?></div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">🚪 Logout</a>
    </div>
  </div>

  <div class="content">
    <!-- Stats -->
    <div class="stats-grid mb-4">
      <div class="stat-card green"><div class="stat-top"><div class="stat-label">Present</div><div class="stat-icon">✅</div></div><div class="stat-value"><?= $summary['present']??0 ?></div><div class="stat-sub"><?= monthName($month) ?></div></div>
      <div class="stat-card red"><div class="stat-top"><div class="stat-label">Absent</div><div class="stat-icon">❌</div></div><div class="stat-value"><?= $summary['absent']??0 ?></div><div class="stat-sub"><?= monthName($month) ?></div></div>
      <div class="stat-card gold"><div class="stat-top"><div class="stat-label">Late</div><div class="stat-icon">⏰</div></div><div class="stat-value"><?= $summary['late']??0 ?></div><div class="stat-sub"><?= monthName($month) ?></div></div>
      <div class="stat-card blue"><div class="stat-top"><div class="stat-label">Avg Hours</div><div class="stat-icon">🕐</div></div><div class="stat-value" style="font-size:22px;"><?= $summary['avg_hours']??'—' ?></div><div class="stat-sub">Per record</div></div>
    </div>

    <!-- Filters -->
    <div class="card mb-4 animate-fadeUp">
      <div class="card-body" style="padding:12px 16px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
          <div><label class="form-label">Employee</label>
            <select name="emp" class="form-control">
              <option value="">All Employees</option>
              <?php foreach($employees as $e): ?>
              <option value="<?= $e['id'] ?>" <?= $emp_filter==$e['id']?'selected':'' ?>><?= sanitize($e['name']) ?> (<?= $e['emp_code'] ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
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
          <button type="submit" class="btn btn-primary">🔍 Filter</button>
          <a href="index.php" class="btn btn-secondary">✕ Clear</a>
        </form>
      </div>
    </div>

    <!-- Table -->
    <div class="card animate-fadeUp">
      <div class="card-header">
        <div class="card-title">📋 Attendance Records — <?= monthName($month).' '.$year ?></div>
        <span class="text-mono text-sm text-muted"><?= $total ?> records</span>
      </div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Date</th><th>Day</th><th>Employee</th><th>Department</th><th>Check In</th><th>Check Out</th><th>Hours</th><th>Status</th></tr></thead>
          <tbody>
            <?php if(empty($records)): ?>
            <tr><td colspan="8"><div class="empty-state"><div class="empty-icon">🕐</div><p>No attendance records for this period.</p></div></td></tr>
            <?php else: foreach($records as $r): ?>
            <tr>
              <td style="font-weight:600;"><?= formatDate($r['date'],'d M Y') ?></td>
              <td class="text-mono text-sm text-muted"><?= date('D',strtotime($r['date'])) ?></td>
              <td>
                <div style="font-weight:600;font-size:13px;"><?= sanitize($r['emp_name']) ?></div>
                <div class="text-mono text-sm text-muted"><?= sanitize($r['emp_code']) ?></div>
              </td>
              <td class="text-sm text-muted"><?= sanitize($r['dept_name']??'—') ?></td>
              <td class="text-mono text-sm <?= $r['late']?'text-gold':'' ?>"><?= $r['check_in']?date('h:i A',strtotime($r['check_in'])):'—' ?></td>
              <td class="text-mono text-sm"><?= $r['check_out']?date('h:i A',strtotime($r['check_out'])):'—' ?></td>
              <td class="text-mono"><?= $r['total_hours']??'—' ?></td>
              <td>
                <span class="badge badge-<?= $r['status'] ?>"><?= ucfirst(str_replace('_',' ',$r['status'])) ?></span>
                <?= $r['late']?' <span class="badge badge-pending">Late</span>':'' ?>
              </td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
      <?php if($pg['total_pages']>1): ?>
      <div class="card-footer">
        <div class="pagination">
          <?php if($pg['has_prev']): ?><a href="?page=<?= $page-1 ?>&month=<?= $month ?>&year=<?= $year ?>&emp=<?= $emp_filter ?>" class="page-btn">← Prev</a><?php endif; ?>
          <?php for($i=max(1,$page-2);$i<=min($pg['total_pages'],$page+2);$i++): ?>
          <a href="?page=<?= $i ?>&month=<?= $month ?>&year=<?= $year ?>&emp=<?= $emp_filter ?>" class="page-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
          <?php endfor; ?>
          <?php if($pg['has_next']): ?><a href="?page=<?= $page+1 ?>&month=<?= $month ?>&year=<?= $year ?>&emp=<?= $emp_filter ?>" class="page-btn">Next →</a><?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body></html>
