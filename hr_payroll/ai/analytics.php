<?php
require_once '../includes/config.php';
noCache(); requireLogin();
$role = currentRole();
$backUrl = $role==='admin'?'../admin/dashboard.php':($role==='hr'?'../hr/dashboard.php':'../employee/dashboard.php');

// Gather analytics data
$emp_total   = $pdo->query("SELECT COUNT(*) FROM employees WHERE status='active'")->fetchColumn();
$new_this_month = $pdo->query("SELECT COUNT(*) FROM employees WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetchColumn();
$gender = $pdo->query("SELECT gender,COUNT(*) as cnt FROM employees WHERE status='active' GROUP BY gender")->fetchAll();
$dept_dist = $pdo->query("SELECT d.name,COUNT(e.id) as cnt FROM departments d LEFT JOIN employees e ON e.department_id=d.id AND e.status='active' GROUP BY d.id,d.name ORDER BY cnt DESC")->fetchAll();
$leave_types = $pdo->query("SELECT lt.name,COUNT(l.id) as cnt FROM leave_types lt LEFT JOIN leaves l ON l.leave_type_id=lt.id AND YEAR(l.from_date)=YEAR(NOW()) GROUP BY lt.id,lt.name ORDER BY cnt DESC LIMIT 5")->fetchAll();
$monthly_payroll = $pdo->query("SELECT month,year,COALESCE(SUM(net_pay),0) as net FROM payroll GROUP BY year,month ORDER BY year DESC,month DESC LIMIT 6")->fetchAll();
$monthly_payroll = array_reverse($monthly_payroll);
$att_trend = $pdo->query("SELECT MONTH(date) as m,YEAR(date) as y,COUNT(CASE WHEN status='present' THEN 1 END) as present,COUNT(CASE WHEN status='absent' THEN 1 END) as absent FROM attendance WHERE date >= DATE_SUB(NOW(),INTERVAL 6 MONTH) GROUP BY y,m ORDER BY y,m")->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>AI Analytics — HRMatrix</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
</head><body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Navigation</div>
    <a href="<?= $backUrl ?>" class="nav-item"><span class="icon">📊</span> Dashboard</a>
    <div class="nav-section-label">AI Tools</div>
    <a href="chatbot.php"   class="nav-item"><span class="icon">🤖</span> AI Chatbot</a>
    <a href="analytics.php" class="nav-item active"><span class="icon">🧠</span> AI Analytics</a>
    <a href="idcard.php"    class="nav-item"><span class="icon">🪪</span> ID Card Gen</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar"><?= $role==='admin'?'🛡️':($role==='hr'?'👔':'👤') ?></div>
      <div class="user-info"><div class="user-name"><?= sanitize($_SESSION['name']) ?></div><div class="user-role"><?= strtoupper($role) ?></div></div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-btn" onclick="return confirm('Logout?')">🚪</a>
    </div>
  </div>
</aside>
<div class="main">
  <div class="topbar">
    <div class="topbar-left"><button class="menu-btn" onclick="toggleSidebar()">☰</button>
      <div><div class="topbar-title">🧠 AI Analytics</div><div class="topbar-sub">Smart HR Insights</div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">🚪 Logout</a>
    </div>
  </div>
  <div class="content">
    <div class="stats-grid mb-4">
      <div class="stat-card blue"><div class="stat-top"><div class="stat-label">Active Employees</div><div class="stat-icon">👥</div></div><div class="stat-value"><?= $emp_total ?></div></div>
      <div class="stat-card green"><div class="stat-top"><div class="stat-label">New This Month</div><div class="stat-icon">🆕</div></div><div class="stat-value"><?= $new_this_month ?></div></div>
      <div class="stat-card gold"><div class="stat-top"><div class="stat-label">Departments</div><div class="stat-icon">🏗️</div></div><div class="stat-value"><?= count($dept_dist) ?></div></div>
    </div>
    <div class="grid-2 mb-4">
      <div class="card animate-fadeUp">
        <div class="card-header"><div class="card-title">💰 Payroll Trend (6 months)</div></div>
        <div class="card-body"><div class="chart-wrap chart-wrap-md"><canvas id="payrollChart"></canvas></div></div>
      </div>
      <div class="card animate-fadeUp">
        <div class="card-header"><div class="card-title">👥 Gender Distribution</div></div>
        <div class="card-body"><div class="chart-wrap chart-wrap-md"><canvas id="genderChart"></canvas></div></div>
      </div>
    </div>
    <div class="grid-2 mb-4">
      <div class="card animate-fadeUp">
        <div class="card-header"><div class="card-title">🏗️ Employees by Department</div></div>
        <div class="card-body"><div class="chart-wrap chart-wrap-md"><canvas id="deptChart"></canvas></div></div>
      </div>
      <div class="card animate-fadeUp">
        <div class="card-header"><div class="card-title">📅 Attendance Trend</div></div>
        <div class="card-body"><div class="chart-wrap chart-wrap-md"><canvas id="attChart"></canvas></div></div>
      </div>
    </div>
    <div class="card animate-fadeUp">
      <div class="card-header"><div class="card-title">🏖️ Most Used Leave Types (This Year)</div></div>
      <div class="card-body" style="display:flex;gap:12px;flex-wrap:wrap;">
        <?php foreach($leave_types as $lt): ?>
        <div style="flex:1;min-width:130px;text-align:center;padding:16px;background:rgba(48,54,61,.3);border-radius:10px;">
          <div style="font-family:'Clash Display',sans-serif;font-size:26px;font-weight:700;color:var(--accent);"><?= $lt['cnt'] ?></div>
          <div class="text-sm text-muted mt-1"><?= sanitize($lt['name']) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
Chart.defaults.color='#8B949E'; Chart.defaults.borderColor='#30363D';
const mN=['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
const pD=<?= json_encode($monthly_payroll) ?>;
new Chart(document.getElementById('payrollChart'),{type:'bar',data:{labels:pD.map(r=>mN[r.month]+' '+r.year),datasets:[{data:pD.map(r=>parseFloat(r.net)),backgroundColor:'rgba(200,75,47,0.7)',borderRadius:6}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{grid:{color:'#21262D'},ticks:{callback:v=>'₹'+Math.round(v/1000)+'K'}},x:{grid:{display:false}}}}});
const gD=<?= json_encode($gender) ?>;
new Chart(document.getElementById('genderChart'),{type:'pie',data:{labels:gD.map(g=>g.gender.charAt(0).toUpperCase()+g.gender.slice(1)),datasets:[{data:gD.map(g=>g.cnt),backgroundColor:['#388BFD','#F778BA','#8B5CF6'],borderWidth:0}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom'}}}});
const dD=<?= json_encode($dept_dist) ?>;
new Chart(document.getElementById('deptChart'),{type:'bar',data:{labels:dD.map(d=>d.name),datasets:[{data:dD.map(d=>d.cnt),backgroundColor:'#2EA043',borderRadius:6}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},indexAxis:'y',scales:{x:{grid:{color:'#21262D'}},y:{grid:{display:false}}}}});
const aD=<?= json_encode($att_trend) ?>;
new Chart(document.getElementById('attChart'),{type:'line',data:{labels:aD.map(r=>mN[r.m]),datasets:[{label:'Present',data:aD.map(r=>r.present),borderColor:'#2EA043',backgroundColor:'rgba(46,160,67,0.1)',fill:true,tension:.4},{label:'Absent',data:aD.map(r=>r.absent),borderColor:'#C84B2F',backgroundColor:'rgba(200,75,47,0.1)',fill:true,tension:.4}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'top'}},scales:{y:{grid:{color:'#21262D'}},x:{grid:{display:false}}}}});
</script>
</body></html>
