<?php
require_once '../includes/config.php';
noCache(); requireLogin(); requireRole(['admin']);

$total_employees = $pdo->query("SELECT COUNT(*) FROM employees WHERE status='active'")->fetchColumn();
$total_depts     = $pdo->query("SELECT COUNT(*) FROM departments WHERE status='active'")->fetchColumn();
$pending_leaves  = $pdo->query("SELECT COUNT(*) FROM leaves WHERE status='pending'")->fetchColumn();
$month = date('n'); $year = date('Y');
$payroll_total = $pdo->prepare("SELECT COALESCE(SUM(net_pay),0) FROM payroll WHERE month=? AND year=?");
$payroll_total->execute([$month,$year]); $payroll_total = $payroll_total->fetchColumn();
$today = date('Y-m-d');
$present_today = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE date=? AND status='present'");
$present_today->execute([$today]); $present_today = $present_today->fetchColumn();
$recent_emps = $pdo->query("SELECT e.*,d.name as dept_name,des.title as designation FROM employees e LEFT JOIN departments d ON e.department_id=d.id LEFT JOIN designations des ON e.designation_id=des.id ORDER BY e.created_at DESC LIMIT 6")->fetchAll();
$announcements = $pdo->query("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 3")->fetchAll();
$dept_data = $pdo->query("SELECT d.name,COUNT(e.id) as cnt FROM departments d LEFT JOIN employees e ON e.department_id=d.id AND e.status='active' GROUP BY d.id,d.name")->fetchAll();
$payroll_chart = $pdo->query("SELECT month,year,SUM(net_pay) as total FROM payroll GROUP BY year,month ORDER BY year DESC,month DESC LIMIT 6")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Admin Dashboard — HRMatrix</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
</head>
<body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <a href="dashboard.php" class="nav-item active"><span class="icon">📊</span> Dashboard</a>
    <a href="../modules/employees/index.php" class="nav-item"><span class="icon">👥</span> Employees</a>
    <a href="../modules/departments/index.php" class="nav-item"><span class="icon">🏗️</span> Departments</a>
    <div class="nav-section-label">Payroll</div>
    <a href="../modules/payroll/index.php" class="nav-item"><span class="icon">💰</span> Payroll</a>
    <a href="../modules/payroll/payslip.php" class="nav-item"><span class="icon">📄</span> Payslips</a>
    <div class="nav-section-label">HR</div>
    <a href="../modules/attendance/index.php" class="nav-item"><span class="icon">🕐</span> Attendance</a>
    <a href="../modules/leave/index.php" class="nav-item"><span class="icon">📅</span> Leaves <?php if($pending_leaves>0): ?><span class="nav-badge"><?= $pending_leaves ?></span><?php endif; ?></a>
    <a href="../modules/reports/index.php" class="nav-item"><span class="icon">📈</span> Reports</a>
    <div class="nav-section-label">AI Tools</div>
    <a href="../ai/chatbot.php" class="nav-item"><span class="icon">🤖</span> AI Chatbot</a>
    <a href="../ai/analytics.php" class="nav-item"><span class="icon">🧠</span> AI Analytics</a>
    <a href="../ai/idcard.php" class="nav-item"><span class="icon">🪪</span> ID Card Gen</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar">🛡️</div>
      <div class="user-info">
        <div class="user-name"><?= sanitize($_SESSION['name']) ?></div>
        <div class="user-role">ADMIN</div>
      </div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-btn" onclick="return confirm('Logout?')">🚪</a>
    </div>
  </div>
</aside>
<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <button class="menu-btn" onclick="toggleSidebar()">☰</button>
      <div><div class="topbar-title">Admin Dashboard</div><div class="topbar-sub"><?= date('l, d F Y') ?></div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="../modules/employees/add.php" class="btn btn-primary btn-sm">➕ Add Employee</a>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">🚪 Logout</a>
    </div>
  </div>
  <div class="content">
    <?= showFlash() ?>
    <div style="margin-bottom:20px;">
      <div style="font-family:'Clash Display',sans-serif;font-size:24px;font-weight:700;">Welcome back, <?= sanitize(explode(' ',$_SESSION['name'])[0]) ?>! 👋</div>
      <div style="color:var(--ink2);font-size:13px;margin-top:3px;"><?= date('l, d F Y') ?> — Full system overview</div>
    </div>
    <div class="stats-grid">
      <div class="stat-card blue animate-fadeUp">
        <div class="stat-top"><div class="stat-label">Total Employees</div><div class="stat-icon">👥</div></div>
        <div class="stat-value"><?= $total_employees ?></div><div class="stat-sub">Active staff</div>
      </div>
      <div class="stat-card green animate-fadeUp" style="animation-delay:.05s">
        <div class="stat-top"><div class="stat-label">Present Today</div><div class="stat-icon">✅</div></div>
        <div class="stat-value"><?= $present_today ?></div><div class="stat-sub"><?= $today ?></div>
      </div>
      <div class="stat-card gold animate-fadeUp" style="animation-delay:.1s">
        <div class="stat-top"><div class="stat-label">Pending Leaves</div><div class="stat-icon">📅</div></div>
        <div class="stat-value"><?= $pending_leaves ?></div><div class="stat-sub">Awaiting approval</div>
      </div>
      <div class="stat-card red animate-fadeUp" style="animation-delay:.15s">
        <div class="stat-top"><div class="stat-label">Monthly Payroll</div><div class="stat-icon">💰</div></div>
        <div class="stat-value" style="font-size:20px;"><?= formatCurrency($payroll_total) ?></div><div class="stat-sub"><?= monthName($month).' '.$year ?></div>
      </div>
      <div class="stat-card purple animate-fadeUp" style="animation-delay:.2s">
        <div class="stat-top"><div class="stat-label">Departments</div><div class="stat-icon">🏗️</div></div>
        <div class="stat-value"><?= $total_depts ?></div><div class="stat-sub">Active</div>
      </div>
    </div>
    <div class="grid-2 mb-4">
      <div class="card animate-fadeUp">
        <div class="card-header"><div class="card-title">👥 Employees by Department</div></div>
        <div class="card-body"><div class="chart-wrap chart-wrap-md"><canvas id="deptChart"></canvas></div></div>
      </div>
      <div class="card animate-fadeUp">
        <div class="card-header"><div class="card-title">💰 Payroll Trend</div></div>
        <div class="card-body"><div class="chart-wrap chart-wrap-md"><canvas id="payrollChart"></canvas></div></div>
      </div>
    </div>
    <div class="grid-main-side">
      <div class="card animate-fadeUp">
        <div class="card-header">
          <div class="card-title">🆕 Recent Employees</div>
          <a href="../modules/employees/index.php" class="btn btn-secondary btn-sm">View All →</a>
        </div>
        <div class="card-body" style="padding-top:0;">
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>Employee</th><th>Department</th><th>Join Date</th><th>Status</th></tr></thead>
              <tbody>
                <?php if(empty($recent_emps)): ?>
                <tr><td colspan="4"><div class="empty-state"><div class="empty-icon">👥</div><p>No employees yet. <a href="../modules/employees/add.php" style="color:var(--accent);">Add one →</a></p></div></td></tr>
                <?php else: foreach($recent_emps as $e): ?>
                <tr>
                  <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                      <div class="avatar avatar-sm" style="background:var(--accent);color:#fff;"><?= getInitials($e['first_name'].' '.$e['last_name']) ?></div>
                      <div>
                        <div style="font-weight:600;font-size:13px;"><?= sanitize($e['first_name'].' '.$e['last_name']) ?></div>
                        <div class="text-sm text-muted"><?= sanitize($e['designation']??'') ?></div>
                      </div>
                    </div>
                  </td>
                  <td class="text-muted text-sm"><?= sanitize($e['dept_name']??'—') ?></td>
                  <td class="text-mono text-sm"><?= formatDate($e['join_date']) ?></td>
                  <td><span class="badge badge-<?= $e['status'] ?>"><?= ucfirst($e['status']) ?></span></td>
                </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <div style="display:flex;flex-direction:column;gap:18px;">
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">⚡ Quick Actions</div></div>
          <div class="card-body" style="display:flex;flex-direction:column;gap:8px;">
            <a href="../modules/employees/add.php"    class="btn btn-primary  btn-block">➕ Add Employee</a>
            <a href="../modules/payroll/generate.php" class="btn btn-secondary btn-block">💸 Run Payroll</a>
            <a href="../modules/leave/index.php"      class="btn btn-secondary btn-block">📅 Manage Leaves</a>
            <a href="../modules/attendance/index.php" class="btn btn-secondary btn-block">🕐 Attendance</a>
            <a href="../modules/reports/index.php"    class="btn btn-secondary btn-block">📈 Reports</a>
            <a href="../ai/chatbot.php"               class="btn btn-secondary btn-block">🤖 AI Chat</a>
          </div>
        </div>
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">📢 Announcements</div></div>
          <div class="card-body" style="padding-top:8px;">
            <?php if(empty($announcements)): ?>
            <div class="empty-state"><div class="empty-icon">📭</div><p>No announcements.</p></div>
            <?php else: foreach($announcements as $a): ?>
            <div style="padding:10px 0;border-bottom:1px solid rgba(48,54,61,.3);">
              <div style="font-size:13px;font-weight:600;"><?= sanitize($a['title']) ?></div>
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
<script>
Chart.defaults.color='#8B949E'; Chart.defaults.borderColor='#30363D';
const dL=<?= json_encode(array_column($dept_data,'name')) ?>;
const dV=<?= json_encode(array_map('intval',array_column($dept_data,'cnt'))) ?>;
new Chart(document.getElementById('deptChart'),{type:'bar',data:{labels:dL,datasets:[{data:dV,backgroundColor:['#388BFD','#2EA043','#D29922','#C84B2F','#8B5CF6','#06B6D4'],borderRadius:6,borderSkipped:false}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{grid:{color:'#21262D'},ticks:{stepSize:1}},x:{grid:{display:false}}}}});
const pD=<?= json_encode(array_reverse($payroll_chart)) ?>;
const mN=['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
const pL=pD.length?pD.map(r=>mN[r.month]+' '+r.year):['Jan','Feb','Mar','Apr','May','Jun'];
const pV=pD.length?pD.map(r=>parseFloat(r.total)):[0,0,0,0,0,0];
new Chart(document.getElementById('payrollChart'),{type:'line',data:{labels:pL,datasets:[{data:pV,borderColor:'#C84B2F',backgroundColor:'rgba(200,75,47,0.1)',borderWidth:2,fill:true,tension:.4,pointRadius:4,pointBackgroundColor:'#C84B2F'}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{grid:{color:'#21262D'},ticks:{callback:v=>'₹'+Math.round(v/1000)+'K'}},x:{grid:{display:false}}}}});
</script>
</body></html>
