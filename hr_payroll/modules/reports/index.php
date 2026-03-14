<?php
require_once '../../includes/config.php';
noCache(); requireLogin(); requireRole(['admin']);

$month = (int)($_GET['month'] ?? date('n'));
$year  = (int)($_GET['year']  ?? date('Y'));

// Payroll summary
$payroll_sum = $pdo->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(gross),0) as gross, COALESCE(SUM(net_pay),0) as net, COALESCE(SUM(total_deduction),0) as ded, COALESCE(SUM(pf_deduction),0) as pf, COALESCE(SUM(esi_deduction),0) as esi FROM payroll WHERE month=? AND year=?");
$payroll_sum->execute([$month,$year]); $payroll_sum=$payroll_sum->fetch();

// Attendance summary
$att_sum = $pdo->prepare("SELECT COUNT(CASE WHEN status='present' THEN 1 END) as present, COUNT(CASE WHEN status='absent' THEN 1 END) as absent, COUNT(CASE WHEN late=1 THEN 1 END) as late, ROUND(AVG(total_hours),1) as avg_hrs FROM attendance WHERE MONTH(date)=? AND YEAR(date)=?");
$att_sum->execute([$month,$year]); $att_sum=$att_sum->fetch();

// Leave summary
$leave_sum = $pdo->prepare("SELECT COUNT(*) as total, COUNT(CASE WHEN status='approved' THEN 1 END) as approved, COUNT(CASE WHEN status='pending' THEN 1 END) as pending, COUNT(CASE WHEN status='rejected' THEN 1 END) as rejected FROM leaves WHERE MONTH(from_date)=? AND YEAR(from_date)=?");
$leave_sum->execute([$month,$year]); $leave_sum=$leave_sum->fetch();

// Dept wise payroll
$dept_payroll = $pdo->prepare("SELECT d.name, COUNT(p.id) as cnt, COALESCE(SUM(p.net_pay),0) as total FROM payroll p JOIN employees e ON p.employee_id=e.id JOIN departments d ON e.department_id=d.id WHERE p.month=? AND p.year=? GROUP BY d.id,d.name ORDER BY total DESC");
$dept_payroll->execute([$month,$year]); $dept_payroll=$dept_payroll->fetchAll();

// Monthly trend (last 6 months)
$trend = $pdo->query("SELECT month,year,COALESCE(SUM(net_pay),0) as total FROM payroll GROUP BY year,month ORDER BY year DESC,month DESC LIMIT 6")->fetchAll();
$trend = array_reverse($trend);

// Top earners
$top_earners = $pdo->prepare("SELECT CONCAT(e.first_name,' ',e.last_name) as name,e.emp_code,d.name as dept,p.net_pay FROM payroll p JOIN employees e ON p.employee_id=e.id LEFT JOIN departments d ON e.department_id=d.id WHERE p.month=? AND p.year=? ORDER BY p.net_pay DESC LIMIT 5");
$top_earners->execute([$month,$year]); $top_earners=$top_earners->fetchAll();

// Active/inactive emp
$emp_stats = $pdo->query("SELECT status,COUNT(*) as cnt FROM employees GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Reports — HRMatrix</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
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
    <a href="../payroll/index.php"    class="nav-item"><span class="icon">💰</span> Payroll</a>
    <a href="../payroll/generate.php" class="nav-item"><span class="icon">💸</span> Generate</a>
    <div class="nav-section-label">HR</div>
    <a href="../attendance/index.php" class="nav-item"><span class="icon">🕐</span> Attendance</a>
    <a href="../leave/index.php"      class="nav-item"><span class="icon">📅</span> Leaves</a>
    <a href="index.php"               class="nav-item active"><span class="icon">📈</span> Reports</a>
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
      <div><div class="topbar-title">Reports</div><div class="topbar-sub"><?= monthName($month).' '.$year ?></div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <button onclick="window.print()" class="btn btn-secondary btn-sm">🖨️ Print</button>
    </div>
  </div>
  <div class="content">
    <!-- Filter -->
    <div class="card mb-4 animate-fadeUp">
      <div class="card-body" style="padding:12px 16px;">
        <form method="GET" style="display:flex;gap:10px;align-items:flex-end;">
          <div><label class="form-label">Month</label><select name="month" class="form-control"><?php for($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $m==$month?'selected':'' ?>><?= monthName($m) ?></option><?php endfor; ?></select></div>
          <div><label class="form-label">Year</label><select name="year" class="form-control"><?php for($y=date('Y');$y>=date('Y')-3;$y--): ?><option value="<?= $y ?>" <?= $y==$year?'selected':'' ?>><?= $y ?></option><?php endfor; ?></select></div>
          <button type="submit" class="btn btn-primary">📈 Generate Report</button>
        </form>
      </div>
    </div>

    <!-- Payroll Summary -->
    <div style="font-family:'Clash Display',sans-serif;font-size:16px;font-weight:700;margin-bottom:12px;color:var(--ink2);">💰 PAYROLL SUMMARY — <?= strtoupper(monthName($month).' '.$year) ?></div>
    <div class="stats-grid mb-4">
      <div class="stat-card blue"><div class="stat-top"><div class="stat-label">Employees Paid</div><div class="stat-icon">👥</div></div><div class="stat-value"><?= $payroll_sum['cnt'] ?></div></div>
      <div class="stat-card green"><div class="stat-top"><div class="stat-label">Total Gross</div><div class="stat-icon">💰</div></div><div class="stat-value" style="font-size:16px;"><?= formatCurrency($payroll_sum['gross']) ?></div></div>
      <div class="stat-card red"><div class="stat-top"><div class="stat-label">Deductions</div><div class="stat-icon">➖</div></div><div class="stat-value" style="font-size:16px;"><?= formatCurrency($payroll_sum['ded']) ?></div></div>
      <div class="stat-card purple"><div class="stat-top"><div class="stat-label">Net Payable</div><div class="stat-icon">🏦</div></div><div class="stat-value" style="font-size:16px;"><?= formatCurrency($payroll_sum['net']) ?></div></div>
      <div class="stat-card gold"><div class="stat-top"><div class="stat-label">PF (Employer)</div><div class="stat-icon">🏛️</div></div><div class="stat-value" style="font-size:16px;"><?= formatCurrency($payroll_sum['pf']) ?></div></div>
    </div>

    <!-- Attendance + Leave -->
    <div class="grid-2 mb-4">
      <div>
        <div style="font-family:'Clash Display',sans-serif;font-size:15px;font-weight:700;margin-bottom:10px;color:var(--ink2);">🕐 ATTENDANCE</div>
        <div class="card animate-fadeUp">
          <div class="card-body" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;padding:16px;">
            <?php foreach([['Present',$att_sum['present'],'green'],['Absent',$att_sum['absent'],'red'],['Late',$att_sum['late'],'gold'],['Avg Hours',$att_sum['avg_hrs'].'h','blue']] as $s): ?>
            <div style="text-align:center;padding:12px;background:rgba(48,54,61,.3);border-radius:8px;">
              <div class="text-sm text-muted"><?= $s[0] ?></div>
              <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;" class="text-<?= $s[2] ?>"><?= $s[1] ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div>
        <div style="font-family:'Clash Display',sans-serif;font-size:15px;font-weight:700;margin-bottom:10px;color:var(--ink2);">📅 LEAVES</div>
        <div class="card animate-fadeUp">
          <div class="card-body" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;padding:16px;">
            <?php foreach([['Total',$leave_sum['total'],'blue'],['Approved',$leave_sum['approved'],'green'],['Pending',$leave_sum['pending'],'gold'],['Rejected',$leave_sum['rejected'],'red']] as $s): ?>
            <div style="text-align:center;padding:12px;background:rgba(48,54,61,.3);border-radius:8px;">
              <div class="text-sm text-muted"><?= $s[0] ?></div>
              <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;" class="text-<?= $s[2] ?>"><?= $s[1] ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- Charts -->
    <div class="grid-2 mb-4">
      <div class="card animate-fadeUp">
        <div class="card-header"><div class="card-title">📈 6-Month Payroll Trend</div></div>
        <div class="card-body"><div class="chart-wrap chart-wrap-md"><canvas id="trendChart"></canvas></div></div>
      </div>
      <div class="card animate-fadeUp">
        <div class="card-header"><div class="card-title">🏗️ Payroll by Department</div></div>
        <div class="card-body"><div class="chart-wrap chart-wrap-md"><canvas id="deptChart"></canvas></div></div>
      </div>
    </div>

    <!-- Top Earners + Dept breakdown -->
    <div class="grid-2">
      <div class="card animate-fadeUp">
        <div class="card-header"><div class="card-title">🏆 Top Earners</div></div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>#</th><th>Employee</th><th>Dept</th><th>Net Pay</th></tr></thead>
            <tbody>
              <?php if(empty($top_earners)): ?>
              <tr><td colspan="4"><div class="empty-state" style="padding:20px;"><p>No payroll this month.</p></div></td></tr>
              <?php else: foreach($top_earners as $i=>$e): ?>
              <tr>
                <td style="font-weight:700;color:var(--gold);"><?= $i+1 ?></td>
                <td><div style="font-weight:600;font-size:13px;"><?= sanitize($e['name']) ?></div><div class="text-mono text-sm text-muted"><?= $e['emp_code'] ?></div></td>
                <td class="text-sm text-muted"><?= sanitize($e['dept']??'—') ?></td>
                <td class="text-mono" style="color:var(--green);font-weight:700;"><?= formatCurrency($e['net_pay']) ?></td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="card animate-fadeUp">
        <div class="card-header"><div class="card-title">🏗️ Dept Payroll Breakdown</div></div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Department</th><th>Employees</th><th>Total</th></tr></thead>
            <tbody>
              <?php if(empty($dept_payroll)): ?>
              <tr><td colspan="3"><div class="empty-state" style="padding:20px;"><p>No payroll this month.</p></div></td></tr>
              <?php else: foreach($dept_payroll as $d): ?>
              <tr>
                <td style="font-weight:600;font-size:13px;"><?= sanitize($d['name']) ?></td>
                <td class="text-mono text-sm"><?= $d['cnt'] ?></td>
                <td class="text-mono" style="color:var(--green);font-weight:600;"><?= formatCurrency($d['total']) ?></td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
Chart.defaults.color='#8B949E'; Chart.defaults.borderColor='#30363D';
const mN=['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
const tD=<?= json_encode($trend) ?>;
new Chart(document.getElementById('trendChart'),{type:'line',data:{labels:tD.map(r=>mN[r.month]+' '+r.year),datasets:[{data:tD.map(r=>parseFloat(r.total)),borderColor:'#C84B2F',backgroundColor:'rgba(200,75,47,0.1)',borderWidth:2,fill:true,tension:.4,pointRadius:4,pointBackgroundColor:'#C84B2F'}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{grid:{color:'#21262D'},ticks:{callback:v=>'₹'+Math.round(v/1000)+'K'}},x:{grid:{display:false}}}}});
const dD=<?= json_encode($dept_payroll) ?>;
new Chart(document.getElementById('deptChart'),{type:'doughnut',data:{labels:dD.map(d=>d.name),datasets:[{data:dD.map(d=>parseFloat(d.total)),backgroundColor:['#388BFD','#2EA043','#D29922','#C84B2F','#8B5CF6','#06B6D4'],borderWidth:0}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{padding:12,font:{size:11}}}}}});
</script>
</body></html>
