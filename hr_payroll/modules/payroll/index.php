<?php
require_once '../../includes/config.php';
noCache(); requireLogin(); requireRole(['admin']);

if (isset($_GET['approve'])) {
    $pdo->prepare("UPDATE payroll SET status='approved' WHERE id=?")->execute([(int)$_GET['approve']]);
    setFlash('success','Payroll approved!');
    header('Location: index.php?month='.($_GET['month']??date('n')).'&year='.($_GET['year']??date('Y'))); exit;
}
if (isset($_GET['markpaid'])) {
    $pdo->prepare("UPDATE payroll SET status='paid',paid_on=? WHERE id=?")->execute([date('Y-m-d'),(int)$_GET['markpaid']]);
    setFlash('success','Marked as Paid!');
    header('Location: index.php?month='.($_GET['month']??date('n')).'&year='.($_GET['year']??date('Y'))); exit;
}
if (isset($_GET['approveall'])) {
    $m=(int)$_GET['approveall']; $y=(int)($_GET['year']??date('Y'));
    $pdo->prepare("UPDATE payroll SET status='approved' WHERE month=? AND year=? AND status='draft'")->execute([$m,$y]);
    setFlash('success','All draft payrolls approved!');
    header("Location: index.php?month=$m&year=$y"); exit;
}

$month  = (int)($_GET['month'] ?? date('n'));
$year   = (int)($_GET['year']  ?? date('Y'));
$status = $_GET['status'] ?? '';
$page=max(1,(int)($_GET['page']??1)); $per=15;

$where=['p.month=?','p.year=?']; $params=[$month,$year];
if($status){$where[]='p.status=?';$params[]=$status;}
$w=implode(' AND ',$where);

$total=$pdo->prepare("SELECT COUNT(*) FROM payroll p WHERE $w"); $total->execute($params); $total=$total->fetchColumn();
$pg=paginate($total,$per,$page);

$records=$pdo->prepare("SELECT p.*,CONCAT(e.first_name,' ',e.last_name) as emp_name,e.emp_code,d.name as dept_name FROM payroll p JOIN employees e ON p.employee_id=e.id LEFT JOIN departments d ON e.department_id=d.id WHERE $w ORDER BY e.first_name LIMIT $per OFFSET {$pg['offset']}");
$records->execute($params); $records=$records->fetchAll();

$totals=$pdo->prepare("SELECT COUNT(*) as cnt,COALESCE(SUM(gross),0) as gross,COALESCE(SUM(net_pay),0) as net,COALESCE(SUM(total_deduction),0) as ded FROM payroll p WHERE p.month=? AND p.year=?");
$totals->execute([$month,$year]); $totals=$totals->fetch();
$emp_count=$pdo->query("SELECT COUNT(*) FROM employees WHERE status='active'")->fetchColumn();
$draft_count=$pdo->prepare("SELECT COUNT(*) FROM payroll WHERE month=? AND year=? AND status='draft'"); $draft_count->execute([$month,$year]); $draft_count=$draft_count->fetchColumn();
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Payroll — HRMatrix</title>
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
    <a href="index.php"    class="nav-item active"><span class="icon">💰</span> Payroll</a>
    <a href="generate.php" class="nav-item"><span class="icon">💸</span> Generate</a>
    <a href="payslip.php"  class="nav-item"><span class="icon">📄</span> All Payslips</a>
    <div class="nav-section-label">HR</div>
    <a href="../attendance/index.php" class="nav-item"><span class="icon">🕐</span> Attendance</a>
    <a href="../leave/index.php"      class="nav-item"><span class="icon">📅</span> Leaves</a>
    <a href="../reports/index.php"    class="nav-item"><span class="icon">📈</span> Reports</a>
    <div class="nav-section-label">AI Tools</div>
    <a href="../../ai/chatbot.php"    class="nav-item"><span class="icon">🤖</span> AI Chat</a>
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
    <div class="topbar-left"><button class="menu-btn" onclick="toggleSidebar()">☰</button>
      <div><div class="topbar-title">Payroll</div><div class="topbar-sub"><?= monthName($month).' '.$year ?></div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="generate.php?month=<?= $month ?>&year=<?= $year ?>" class="btn btn-primary btn-sm">💸 Generate</a>
      <?php if($draft_count>0): ?><a href="?approveall=<?= $month ?>&year=<?= $year ?>" class="btn btn-success btn-sm" onclick="return confirm('Approve all <?= $draft_count ?> drafts?')">✅ Approve All</a><?php endif; ?>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">🚪 Logout</a>
    </div>
  </div>
  <div class="content">
    <?= showFlash() ?>
    <div class="stats-grid mb-4">
      <div class="stat-card blue"><div class="stat-top"><div class="stat-label">Total Employees</div><div class="stat-icon">👥</div></div><div class="stat-value"><?= $emp_count ?></div></div>
      <div class="stat-card gold"><div class="stat-top"><div class="stat-label">Generated</div><div class="stat-icon">📄</div></div><div class="stat-value"><?= $totals['cnt'] ?></div><div class="stat-sub">of <?= $emp_count ?></div></div>
      <div class="stat-card green"><div class="stat-top"><div class="stat-label">Gross Total</div><div class="stat-icon">💰</div></div><div class="stat-value" style="font-size:16px;"><?= formatCurrency($totals['gross']) ?></div></div>
      <div class="stat-card red"><div class="stat-top"><div class="stat-label">Deductions</div><div class="stat-icon">➖</div></div><div class="stat-value" style="font-size:16px;"><?= formatCurrency($totals['ded']) ?></div></div>
      <div class="stat-card purple"><div class="stat-top"><div class="stat-label">Net Payable</div><div class="stat-icon">🏦</div></div><div class="stat-value" style="font-size:16px;"><?= formatCurrency($totals['net']) ?></div></div>
    </div>
    <div class="card mb-3 animate-fadeUp">
      <div class="card-body" style="padding:12px 16px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
          <div><label class="form-label">Month</label><select name="month" class="form-control"><?php for($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $m==$month?'selected':'' ?>><?= monthName($m) ?></option><?php endfor; ?></select></div>
          <div><label class="form-label">Year</label><select name="year" class="form-control"><?php for($y=date('Y');$y>=date('Y')-3;$y--): ?><option value="<?= $y ?>" <?= $y==$year?'selected':'' ?>><?= $y ?></option><?php endfor; ?></select></div>
          <div><label class="form-label">Status</label><select name="status" class="form-control"><option value="">All</option><option value="draft" <?= $status==='draft'?'selected':'' ?>>Draft</option><option value="approved" <?= $status==='approved'?'selected':'' ?>>Approved</option><option value="paid" <?= $status==='paid'?'selected':'' ?>>Paid</option></select></div>
          <button type="submit" class="btn btn-primary">Filter</button>
          <a href="index.php" class="btn btn-secondary">Clear</a>
        </form>
      </div>
    </div>
    <?php if($totals['cnt']<$emp_count): ?>
    <div class="flash flash-warning">⚠️ <?= $emp_count-$totals['cnt'] ?> employees not generated. <a href="generate.php?month=<?= $month ?>&year=<?= $year ?>" style="color:var(--gold);font-weight:700;">Generate Now →</a></div>
    <?php endif; ?>
    <div class="card animate-fadeUp">
      <div class="card-header"><div class="card-title">💰 Payroll Records</div><span class="text-mono text-sm text-muted"><?= $total ?> records</span></div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Employee</th><th>Days</th><th>Present</th><th>Gross</th><th>Deductions</th><th>Net Pay</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
            <?php if(empty($records)): ?>
            <tr><td colspan="8"><div class="empty-state"><div class="empty-icon">💰</div><p>No payroll yet. <a href="generate.php?month=<?= $month ?>&year=<?= $year ?>" style="color:var(--accent)">Generate →</a></p></div></td></tr>
            <?php else: foreach($records as $r): ?>
            <tr>
              <td><div style="font-weight:600;font-size:13px;"><?= sanitize($r['emp_name']) ?></div><div class="text-mono text-sm text-muted"><?= $r['emp_code'] ?> · <?= sanitize($r['dept_name']??'') ?></div></td>
              <td class="text-mono text-sm"><?= $r['working_days'] ?></td>
              <td class="text-mono text-sm"><?= $r['present_days'] ?></td>
              <td class="text-mono"><?= formatCurrency($r['gross']) ?></td>
              <td class="text-mono" style="color:var(--accent);"><?= formatCurrency($r['total_deduction']) ?></td>
              <td class="text-mono fw-bold" style="color:var(--green);"><?= formatCurrency($r['net_pay']) ?></td>
              <td><span class="badge badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
              <td><div style="display:flex;gap:5px;">
                <a href="payslip.php?id=<?= $r['id'] ?>" class="btn btn-secondary btn-sm" title="View Slip">📄</a>
                <?php if($r['status']==='draft'): ?>
                <a href="?approve=<?= $r['id'] ?>&month=<?= $month ?>&year=<?= $year ?>" class="btn btn-success btn-sm" title="Approve" onclick="return confirm('Approve?')">✅</a>
                <?php elseif($r['status']==='approved'): ?>
                <a href="?markpaid=<?= $r['id'] ?>&month=<?= $month ?>&year=<?= $year ?>" class="btn btn-primary btn-sm" title="Mark Paid" onclick="return confirm('Mark as Paid?')">💸</a>
                <?php endif; ?>
              </div></td>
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
