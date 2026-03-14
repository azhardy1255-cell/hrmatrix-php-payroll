<?php
require_once 'includes/config.php';

// No cache — back button pe logout ho jayega
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

requireLogin();

$user = getUser();
$role = $_SESSION['role'];

// ── Fetch Stats from DB ──────────────────────────────────
$total_employees = $pdo->query("SELECT COUNT(*) FROM employees WHERE status='active'")->fetchColumn();
$total_depts     = $pdo->query("SELECT COUNT(*) FROM departments WHERE status='active'")->fetchColumn();
$pending_leaves  = $pdo->query("SELECT COUNT(*) FROM leaves WHERE status='pending'")->fetchColumn();

// Current month payroll total
$month = date('n'); $year = date('Y');
$payroll_total = $pdo->prepare("SELECT COALESCE(SUM(net_pay),0) FROM payroll WHERE month=? AND year=?");
$payroll_total->execute([$month, $year]);
$payroll_total = $payroll_total->fetchColumn();

// Today's attendance
$today = date('Y-m-d');
$present_today = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE date=? AND status='present'");
$present_today->execute([$today]);
$present_today = $present_today->fetchColumn();

// Recent employees
$recent_emps = $pdo->query("
    SELECT e.*, d.name as dept_name, des.title as designation
    FROM employees e
    LEFT JOIN departments d ON e.department_id = d.id
    LEFT JOIN designations des ON e.designation_id = des.id
    ORDER BY e.created_at DESC LIMIT 5
")->fetchAll();

// Announcements
$announcements = $pdo->query("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 3")->fetchAll();

// Dept-wise employee count for chart
$dept_data = $pdo->query("
    SELECT d.name, COUNT(e.id) as cnt
    FROM departments d
    LEFT JOIN employees e ON e.department_id = d.id AND e.status='active'
    GROUP BY d.id, d.name
")->fetchAll();

// Monthly payroll for chart (last 6 months)
$payroll_chart = $pdo->query("
    SELECT month, year, SUM(net_pay) as total
    FROM payroll
    GROUP BY year, month
    ORDER BY year DESC, month DESC
    LIMIT 6
")->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Dashboard — HRMatrix</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
  <style>
    :root {
      --bg:      #0D1117;
      --surface: #161B22;
      --surface2:#1C2333;
      --border:  #30363D;
      --ink:     #E6EDF3;
      --ink2:    #8B949E;
      --accent:  #C84B2F;
      --green:   #2EA043;
      --blue:    #388BFD;
      --gold:    #D29922;
      --sidebar: 240px;
    }
    *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
    html, body { height:100%; background:var(--bg); color:var(--ink); font-family:'Instrument Sans',sans-serif; overflow-x:hidden; }

    /* ── SIDEBAR ── */
    .sidebar {
      position: fixed; left:0; top:0; bottom:0;
      width: var(--sidebar);
      background: var(--surface);
      border-right: 1px solid var(--border);
      display: flex; flex-direction: column;
      z-index: 100; transition: transform .3s;
    }
    .sidebar-logo {
      padding: 24px 20px;
      border-bottom: 1px solid var(--border);
      display: flex; align-items: center; gap: 10px;
    }
    .logo-icon { width:34px; height:34px; background:var(--accent); border-radius:7px; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0; }
    .logo-text { font-family:'Clash Display',sans-serif; font-size:18px; font-weight:700; color:var(--ink); }
    .logo-text span { color:var(--accent); }

    .sidebar-nav { flex:1; padding:16px 12px; overflow-y:auto; }
    .nav-section-label { font-family:'DM Mono',monospace; font-size:10px; color:var(--ink2); letter-spacing:2px; text-transform:uppercase; padding:0 8px; margin:16px 0 6px; }

    .nav-item {
      display: flex; align-items: center; gap: 10px;
      padding: 9px 12px; border-radius: 8px;
      color: var(--ink2); text-decoration: none;
      font-size: 14px; font-weight: 500;
      transition: all .15s; margin-bottom: 2px;
      cursor: pointer; border: none; background: none; width: 100%; text-align: left;
    }
    .nav-item:hover { background: var(--surface2); color: var(--ink); }
    .nav-item.active { background: rgba(200,75,47,0.12); color: var(--accent); }
    .nav-item .icon { font-size: 16px; width: 20px; text-align: center; flex-shrink:0; }
    .nav-badge { margin-left:auto; background:var(--accent); color:#fff; font-size:10px; font-weight:700; padding:2px 7px; border-radius:99px; }

    .sidebar-footer {
      padding: 16px 12px;
      border-top: 1px solid var(--border);
    }
    .user-card {
      display: flex; align-items: center; gap: 10px;
      padding: 10px 12px; border-radius: 8px;
      background: var(--surface2);
    }
    .user-avatar { width:32px; height:32px; border-radius:8px; background:var(--accent); display:flex; align-items:center; justify-content:center; font-size:14px; flex-shrink:0; }
    .user-info { flex:1; min-width:0; }
    .user-name { font-size:13px; font-weight:600; color:var(--ink); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .user-role { font-family:'DM Mono',monospace; font-size:10px; color:var(--ink2); text-transform:uppercase; letter-spacing:.5px; }
    .logout-btn { color:var(--ink2); text-decoration:none; font-size:16px; transition:color .2s; }
    .logout-btn:hover { color:var(--accent); }

    /* ── MAIN ── */
    .main { margin-left:var(--sidebar); min-height:100vh; display:flex; flex-direction:column; }

    .topbar {
      position: sticky; top:0; z-index:50;
      background: rgba(13,17,23,0.85);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--border);
      padding: 14px 32px;
      display: flex; align-items: center; justify-content: space-between;
    }
    .topbar-title { font-family:'Clash Display',sans-serif; font-size:20px; font-weight:700; color:var(--ink); }
    .topbar-right { display:flex; align-items:center; gap:16px; }
    .topbar-date { font-family:'DM Mono',monospace; font-size:11px; color:var(--ink2); }
    .topbar-btn { padding:7px 16px; border-radius:7px; border:1px solid var(--border); background:var(--surface); color:var(--ink); font-size:13px; cursor:pointer; transition:all .2s; text-decoration:none; display:flex; align-items:center; gap:6px; }
    .topbar-btn:hover { border-color:var(--accent); color:var(--accent); }

    .content { padding: 28px 32px; flex:1; }

    /* Flash */
    .flash { padding:12px 16px; border-radius:8px; margin-bottom:20px; font-size:14px; display:flex; align-items:center; gap:8px; }
    .flash.success { background:rgba(46,160,67,.15); border:1px solid rgba(46,160,67,.3); color:#3fb950; }
    .flash.error   { background:rgba(200,75,47,.15);  border:1px solid rgba(200,75,47,.3);  color:#f85149; }

    /* ── STATS GRID ── */
    .stats-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:16px; margin-bottom:28px; }
    .stat-card {
      background:var(--surface); border:1px solid var(--border);
      border-radius:12px; padding:20px 22px;
      position:relative; overflow:hidden;
      animation: fadeUp .5s ease both;
    }
    .stat-card::before { content:''; position:absolute; top:0; left:0; right:0; height:3px; }
    .stat-card.c1::before { background:linear-gradient(90deg,#388BFD,#6699FF); }
    .stat-card.c2::before { background:linear-gradient(90deg,#2EA043,#56D364); }
    .stat-card.c3::before { background:linear-gradient(90deg,#D29922,#F0B429); }
    .stat-card.c4::before { background:linear-gradient(90deg,#C84B2F,#F85149); }
    .stat-card.c5::before { background:linear-gradient(90deg,#8B5CF6,#A78BFA); }

    .stat-top { display:flex; align-items:center; justify-content:space-between; margin-bottom:12px; }
    .stat-icon { font-size:22px; }
    .stat-label { font-family:'DM Mono',monospace; font-size:10px; color:var(--ink2); letter-spacing:1px; text-transform:uppercase; }
    .stat-value { font-family:'Clash Display',sans-serif; font-size:32px; font-weight:700; color:var(--ink); line-height:1; margin-bottom:4px; }
    .stat-sub { font-size:12px; color:var(--ink2); }

    /* ── GRID LAYOUT ── */
    .grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px; }
    .grid-3 { display:grid; grid-template-columns:2fr 1fr; gap:20px; margin-bottom:20px; }

    /* ── CARDS ── */
    .card { background:var(--surface); border:1px solid var(--border); border-radius:12px; overflow:hidden; animation:fadeUp .5s .1s ease both; }
    .card-header { padding:16px 20px; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; }
    .card-title { font-family:'Clash Display',sans-serif; font-size:15px; font-weight:700; color:var(--ink); }
    .card-action { font-size:12px; color:var(--blue); text-decoration:none; }
    .card-action:hover { text-decoration:underline; }
    .card-body { padding:20px; }

    /* ── TABLE ── */
    .table { width:100%; border-collapse:collapse; }
    .table th { font-family:'DM Mono',monospace; font-size:10px; color:var(--ink2); letter-spacing:1px; text-transform:uppercase; padding:0 0 12px; text-align:left; border-bottom:1px solid var(--border); }
    .table td { padding:12px 0; border-bottom:1px solid rgba(48,54,61,.5); font-size:13px; color:var(--ink); vertical-align:middle; }
    .table tr:last-child td { border-bottom:none; }

    .emp-avatar { width:30px; height:30px; border-radius:7px; background:var(--surface2); display:inline-flex; align-items:center; justify-content:center; font-size:13px; margin-right:8px; vertical-align:middle; }
    .badge { display:inline-block; padding:3px 8px; border-radius:4px; font-size:11px; font-weight:600; font-family:'DM Mono',monospace; }
    .badge.active   { background:rgba(46,160,67,.15); color:#3fb950; }
    .badge.admin    { background:rgba(200,75,47,.15);  color:#f85149; }
    .badge.hr       { background:rgba(56,139,253,.15); color:#79c0ff; }
    .badge.employee { background:rgba(210,153,34,.15); color:#e3b341; }

    /* ── ANNOUNCEMENTS ── */
    .announce-item { padding:14px 0; border-bottom:1px solid rgba(48,54,61,.5); }
    .announce-item:last-child { border-bottom:none; }
    .announce-title { font-size:13px; font-weight:600; color:var(--ink); margin-bottom:4px; }
    .announce-meta  { font-family:'DM Mono',monospace; font-size:10px; color:var(--ink2); }

    /* ── QUICK ACTIONS ── */
    .quick-actions { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
    .qa-btn { padding:12px; border-radius:8px; border:1px solid var(--border); background:var(--surface2); color:var(--ink); font-size:13px; cursor:pointer; transition:all .2s; text-align:center; text-decoration:none; display:block; }
    .qa-btn:hover { border-color:var(--accent); color:var(--accent); transform:translateY(-1px); }
    .qa-btn .qa-icon { font-size:20px; display:block; margin-bottom:4px; }

    /* ── CHART ── */
    .chart-wrap { position:relative; height:200px; }

    @keyframes fadeUp { from{opacity:0;transform:translateY(12px)} to{opacity:1;transform:translateY(0)} }

    /* ── RESPONSIVE ── */
    @media(max-width:900px) {
      .sidebar { transform:translateX(-100%); }
      .sidebar.open { transform:translateX(0); }
      .main { margin-left:0; }
      .grid-2, .grid-3 { grid-template-columns:1fr; }
      .stats-grid { grid-template-columns:repeat(2,1fr); }
      .content { padding:20px 16px; }
      .topbar { padding:14px 16px; }
    }
  </style>
</head>
<body>

<!-- ══ SIDEBAR ══ -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">🏢</div>
    <div class="logo-text">HR<span>Matrix</span></div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <a href="dashboard.php" class="nav-item active"><span class="icon">📊</span> Dashboard</a>
    <a href="modules/employees/index.php" class="nav-item"><span class="icon">👥</span> Employees</a>
    <a href="modules/departments/index.php" class="nav-item"><span class="icon">🏗️</span> Departments</a>

    <div class="nav-section-label">Payroll</div>
    <a href="modules/payroll/index.php" class="nav-item"><span class="icon">💰</span> Payroll</a>
    <a href="modules/payroll/payslip.php" class="nav-item"><span class="icon">📄</span> Payslips</a>

    <div class="nav-section-label">HR</div>
    <a href="modules/attendance/index.php" class="nav-item"><span class="icon">🕐</span> Attendance</a>
    <a href="modules/leave/index.php" class="nav-item"><span class="icon">📅</span> Leaves
      <?php if($pending_leaves > 0): ?>
        <span class="nav-badge"><?= $pending_leaves ?></span>
      <?php endif; ?>
    </a>
    <a href="modules/reports/index.php" class="nav-item"><span class="icon">📈</span> Reports</a>

    <div class="nav-section-label">AI</div>
    <a href="ai/chatbot.php" class="nav-item"><span class="icon">🤖</span> AI Chatbot</a>
    <a href="ai/analytics.php" class="nav-item"><span class="icon">🧠</span> AI Analytics</a>
    <a href="ai/idcard.php" class="nav-item"><span class="icon">🪪</span> ID Card Gen</a>
  </nav>

  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar">
        <?= $role === 'admin' ? '🛡️' : ($role === 'hr' ? '👔' : '👤') ?>
      </div>
      <div class="user-info">
        <div class="user-name"><?= htmlspecialchars($_SESSION['name']) ?></div>
        <div class="user-role"><?= strtoupper($role) ?></div>
      </div>
      <a href="auth/logout.php" class="logout-btn" title="Logout" onclick="return confirm('Logout karna chahte hain?')">🚪</a>
    </div>
  </div>
</aside>

<!-- ══ MAIN ══ -->
<div class="main">

  <!-- Topbar -->
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:12px;">
      <button onclick="document.getElementById('sidebar').classList.toggle('open')" style="display:none;background:none;border:none;color:var(--ink);font-size:20px;cursor:pointer;" id="menuBtn">☰</button>
      <div class="topbar-title">Dashboard</div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="modules/employees/add.php" class="topbar-btn">➕ Add Employee</a>
      <a href="auth/logout.php" class="topbar-btn" style="border-color:#C84B2F;color:#C84B2F;" onclick="return confirm('Logout karna chahte hain?')">🚪 Logout</a>
    </div>
  </div>

  <!-- Content -->
  <div class="content">

    <?php if ($flash): ?>
    <div class="flash <?= $flash['type'] ?>">
      <?= $flash['type'] === 'success' ? '✅' : '⚠️' ?> <?= htmlspecialchars($flash['message']) ?>
    </div>
    <?php endif; ?>

    <!-- Welcome -->
    <div style="margin-bottom:24px;">
      <div style="font-family:'Clash Display',sans-serif;font-size:26px;font-weight:700;color:var(--ink);">
        Welcome back, <?= htmlspecialchars(explode(' ', $_SESSION['name'])[0]) ?>! 👋
      </div>
      <div style="font-size:14px;color:var(--ink2);margin-top:4px;">
        <?= date('l, d F Y') ?> — Here's your HR overview
      </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
      <div class="stat-card c1" style="animation-delay:.05s">
        <div class="stat-top"><div class="stat-label">Total Employees</div><div class="stat-icon">👥</div></div>
        <div class="stat-value"><?= $total_employees ?></div>
        <div class="stat-sub">Active staff members</div>
      </div>
      <div class="stat-card c2" style="animation-delay:.1s">
        <div class="stat-top"><div class="stat-label">Present Today</div><div class="stat-icon">✅</div></div>
        <div class="stat-value"><?= $present_today ?></div>
        <div class="stat-sub"><?= date('d M Y') ?></div>
      </div>
      <div class="stat-card c3" style="animation-delay:.15s">
        <div class="stat-top"><div class="stat-label">Pending Leaves</div><div class="stat-icon">📅</div></div>
        <div class="stat-value"><?= $pending_leaves ?></div>
        <div class="stat-sub">Awaiting approval</div>
      </div>
      <div class="stat-card c4" style="animation-delay:.2s">
        <div class="stat-top"><div class="stat-label">Monthly Payroll</div><div class="stat-icon">💰</div></div>
        <div class="stat-value">₹<?= number_format($payroll_total/1000, 1) ?>K</div>
        <div class="stat-sub"><?= date('F Y') ?></div>
      </div>
      <div class="stat-card c5" style="animation-delay:.25s">
        <div class="stat-top"><div class="stat-label">Departments</div><div class="stat-icon">🏗️</div></div>
        <div class="stat-value"><?= $total_depts ?></div>
        <div class="stat-sub">Active departments</div>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="grid-2" style="margin-bottom:20px;">
      <div class="card">
        <div class="card-header">
          <div class="card-title">👥 Employees by Department</div>
        </div>
        <div class="card-body">
          <div class="chart-wrap">
            <canvas id="deptChart"></canvas>
          </div>
        </div>
      </div>
      <div class="card">
        <div class="card-header">
          <div class="card-title">💰 Payroll Trend</div>
        </div>
        <div class="card-body">
          <div class="chart-wrap">
            <canvas id="payrollChart"></canvas>
          </div>
        </div>
      </div>
    </div>

    <!-- Bottom Row -->
    <div class="grid-3">

      <!-- Recent Employees -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">🆕 Recent Employees</div>
          <a href="modules/employees/index.php" class="card-action">View all →</a>
        </div>
        <div class="card-body" style="padding-top:8px;">
          <table class="table">
            <thead>
              <tr>
                <th>Employee</th>
                <th>Department</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($recent_emps)): ?>
              <tr><td colspan="3" style="color:var(--ink2);text-align:center;padding:20px 0;">No employees yet</td></tr>
              <?php else: ?>
              <?php foreach ($recent_emps as $emp): ?>
              <tr>
                <td>
                  <span class="emp-avatar">
                    <?= strtoupper(substr($emp['first_name'],0,1)) ?>
                  </span>
                  <?= htmlspecialchars($emp['first_name'].' '.$emp['last_name']) ?>
                  <div style="font-size:11px;color:var(--ink2);margin-left:38px;margin-top:-2px;"><?= htmlspecialchars($emp['designation'] ?? '') ?></div>
                </td>
                <td style="color:var(--ink2);font-size:12px;"><?= htmlspecialchars($emp['dept_name'] ?? '—') ?></td>
                <td><span class="badge active"><?= $emp['status'] ?></span></td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Right Column -->
      <div style="display:flex;flex-direction:column;gap:20px;">

        <!-- Quick Actions -->
        <div class="card">
          <div class="card-header"><div class="card-title">⚡ Quick Actions</div></div>
          <div class="card-body">
            <div class="quick-actions">
              <a href="modules/employees/add.php" class="qa-btn"><span class="qa-icon">➕</span>Add Employee</a>
              <a href="modules/payroll/generate.php" class="qa-btn"><span class="qa-icon">💸</span>Run Payroll</a>
              <a href="modules/attendance/mark.php" class="qa-btn"><span class="qa-icon">🕐</span>Attendance</a>
              <a href="ai/chatbot.php" class="qa-btn"><span class="qa-icon">🤖</span>AI Chat</a>
            </div>
          </div>
        </div>

        <!-- Announcements -->
        <div class="card">
          <div class="card-header"><div class="card-title">📢 Announcements</div></div>
          <div class="card-body" style="padding-top:8px;">
            <?php if (empty($announcements)): ?>
              <div style="color:var(--ink2);font-size:13px;">No announcements.</div>
            <?php else: ?>
            <?php foreach ($announcements as $a): ?>
            <div class="announce-item">
              <div class="announce-title"><?= htmlspecialchars($a['title']) ?></div>
              <div class="announce-meta"><?= date('d M Y', strtotime($a['created_at'])) ?></div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

      </div>
    </div>

  </div><!-- /content -->
</div><!-- /main -->

<script>
// Clock
function updateClock() {
  const now = new Date();
  document.getElementById('clock').textContent =
    now.toLocaleTimeString('en-IN', {hour:'2-digit',minute:'2-digit',second:'2-digit'});
}
updateClock(); setInterval(updateClock, 1000);

// Mobile menu
if (window.innerWidth <= 900) {
  document.getElementById('menuBtn').style.display = 'block';
}

// Chart defaults
Chart.defaults.color = '#8B949E';
Chart.defaults.borderColor = '#30363D';
Chart.defaults.font.family = 'DM Mono, monospace';

// Dept Chart
const deptLabels = <?= json_encode(array_column($dept_data, 'name')) ?>;
const deptValues = <?= json_encode(array_map('intval', array_column($dept_data, 'cnt'))) ?>;

new Chart(document.getElementById('deptChart'), {
  type: 'bar',
  data: {
    labels: deptLabels,
    datasets: [{
      data: deptValues,
      backgroundColor: ['#388BFD','#2EA043','#D29922','#C84B2F','#8B5CF6','#06B6D4'],
      borderRadius: 6, borderSkipped: false,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { grid: { color: '#21262D' }, ticks: { stepSize: 1 } },
      x: { grid: { display: false } }
    }
  }
});

// Payroll Chart
const payrollData = <?= json_encode(array_reverse($payroll_chart)) ?>;
const monthNames = ['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
const pLabels = payrollData.length
  ? payrollData.map(r => monthNames[r.month] + ' ' + r.year)
  : ['Jan','Feb','Mar','Apr','May','Jun'];
const pValues = payrollData.length
  ? payrollData.map(r => parseFloat(r.total))
  : [0,0,0,0,0,0];

new Chart(document.getElementById('payrollChart'), {
  type: 'line',
  data: {
    labels: pLabels,
    datasets: [{
      data: pValues,
      borderColor: '#C84B2F',
      backgroundColor: 'rgba(200,75,47,0.1)',
      borderWidth: 2, fill: true,
      tension: 0.4, pointRadius: 4,
      pointBackgroundColor: '#C84B2F',
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { grid: { color: '#21262D' }, ticks: { callback: v => '₹'+Math.round(v/1000)+'K' } },
      x: { grid: { display: false } }
    }
  }
});
</script>
</body>
</html>
