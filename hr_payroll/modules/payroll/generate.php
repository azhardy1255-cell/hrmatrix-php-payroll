<?php
require_once '../../includes/config.php';
noCache(); requireLogin(); requireRole(['admin']);

$month = (int)($_GET['month'] ?? date('n'));
$year  = (int)($_GET['year']  ?? date('Y'));
$msg   = '';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verifyCSRF($_POST['csrf_token']??'')) { setFlash('error','Invalid request.'); header('Location: generate.php'); exit; }
    $month = (int)$_POST['month'];
    $year  = (int)$_POST['year'];
    $generated = 0; $skipped = 0;

    $employees = $pdo->query("SELECT e.*, ss.basic,ss.hra,ss.da,ss.ta,ss.medical,ss.other_allow,ss.pf_employee,ss.esi,ss.tds,ss.gross_salary,ss.net_salary FROM employees e LEFT JOIN salary_structures ss ON ss.employee_id=e.id AND ss.id=(SELECT id FROM salary_structures WHERE employee_id=e.id ORDER BY effective_date DESC LIMIT 1) WHERE e.status='active'")->fetchAll();

    $days_in_month = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    $working_days  = WORKING_DAYS;

    foreach ($employees as $emp) {
        // Skip if already generated
        $exists = $pdo->prepare("SELECT id FROM payroll WHERE employee_id=? AND month=? AND year=?");
        $exists->execute([$emp['id'], $month, $year]);
        if ($exists->fetch()) { $skipped++; continue; }

        // Count present days
        $present = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE employee_id=? AND MONTH(date)=? AND YEAR(date)=? AND status='present'");
        $present->execute([$emp['id'], $month, $year]);
        $present_days = (int)$present->fetchColumn();
        if ($present_days === 0) $present_days = $working_days; // default full month

        $basic       = (float)($emp['basic'] ?? 0);
        $hra         = (float)($emp['hra']   ?? 0);
        $da          = (float)($emp['da']    ?? 0);
        $ta          = (float)($emp['ta']    ?? 0);
        $med         = (float)($emp['medical']    ?? 0);
        $other       = (float)($emp['other_allow'] ?? 0);

        // Pro-rate if partial month
        $ratio = $working_days > 0 ? $present_days / $working_days : 1;
        $gross = round(($basic+$hra+$da+$ta+$med+$other) * $ratio, 2);
        $pf    = round($basic * PF_RATE * $ratio, 2);
        $esi   = ($gross <= ESI_LIMIT) ? round($gross * ESI_RATE, 2) : 0;
        $tds   = round((float)($emp['tds'] ?? 0) * $ratio, 2);
        $total_ded = $pf + $esi + $tds;
        $net   = round($gross - $total_ded, 2);

        $pdo->prepare("INSERT INTO payroll (employee_id,month,year,basic,hra,da,ta,medical,other_allow,gross,pf_deduction,esi_deduction,tds_deduction,other_deduction,total_deduction,net_pay,working_days,present_days,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,0,?,?,?,?,'draft')")
            ->execute([$emp['id'],$month,$year,$basic,$hra,$da,$ta,$med,$other,$gross,$pf,$esi,$tds,$total_ded,$net,$working_days,$present_days]);
        $generated++;
    }
    logActivity('Generate Payroll','Payroll',"$month/$year — $generated generated, $skipped skipped");
    setFlash('success', "✅ $generated payslips generated! $skipped already existed.");
    header("Location: index.php?month=$month&year=$year"); exit;
}

// Preview: employees without payroll this month
$employees = $pdo->prepare("
    SELECT e.id, e.emp_code, CONCAT(e.first_name,' ',e.last_name) as name,
           d.name as dept_name, ss.gross_salary, ss.net_salary,
           (SELECT id FROM payroll WHERE employee_id=e.id AND month=? AND year=?) as payroll_id
    FROM employees e
    LEFT JOIN departments d ON e.department_id=d.id
    LEFT JOIN salary_structures ss ON ss.employee_id=e.id AND ss.id=(SELECT id FROM salary_structures WHERE employee_id=e.id ORDER BY effective_date DESC LIMIT 1)
    WHERE e.status='active' ORDER BY e.first_name
");
$employees->execute([$month,$year]); $employees=$employees->fetchAll();
$pending = array_filter($employees, fn($e) => !$e['payroll_id']);
$done    = array_filter($employees, fn($e) =>  $e['payroll_id']);
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Generate Payroll — HRMatrix</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
</head><body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <a href="../../admin/dashboard.php" class="nav-item"><span class="icon">📊</span> Dashboard</a>
    <a href="../employees/index.php"    class="nav-item"><span class="icon">👥</span> Employees</a>
    <div class="nav-section-label">Payroll</div>
    <a href="index.php"    class="nav-item"><span class="icon">💰</span> Payroll</a>
    <a href="generate.php" class="nav-item active"><span class="icon">💸</span> Generate</a>
    <a href="payslip.php"  class="nav-item"><span class="icon">📄</span> All Payslips</a>
    <div class="nav-section-label">HR</div>
    <a href="../attendance/index.php" class="nav-item"><span class="icon">🕐</span> Attendance</a>
    <a href="../leave/index.php"      class="nav-item"><span class="icon">📅</span> Leaves</a>
    <a href="../reports/index.php"    class="nav-item"><span class="icon">📈</span> Reports</a>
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
      <div><div class="topbar-title">Generate Payroll</div><div class="topbar-sub"><?= monthName($month).' '.$year ?></div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="index.php" class="btn btn-secondary btn-sm">← Payroll List</a>
    </div>
  </div>
  <div class="content">
    <?= showFlash() ?>
    <div class="grid-main-side">
      <div>
        <!-- Month selector -->
        <div class="card mb-4 animate-fadeUp">
          <div class="card-header"><div class="card-title">📅 Select Period</div></div>
          <div class="card-body">
            <form method="GET" style="display:flex;gap:12px;align-items:flex-end;">
              <div><label class="form-label">Month</label>
                <select name="month" class="form-control"><?php for($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $m==$month?'selected':'' ?>><?= monthName($m) ?></option><?php endfor; ?></select>
              </div>
              <div><label class="form-label">Year</label>
                <select name="year" class="form-control"><?php for($y=date('Y');$y>=date('Y')-2;$y--): ?><option value="<?= $y ?>" <?= $y==$year?'selected':'' ?>><?= $y ?></option><?php endfor; ?></select>
              </div>
              <button type="submit" class="btn btn-secondary">Preview</button>
            </form>
          </div>
        </div>
        <!-- Pending -->
        <?php if(!empty($pending)): ?>
        <div class="card mb-4 animate-fadeUp">
          <div class="card-header"><div class="card-title">⏳ Pending — <?= count($pending) ?> employees</div></div>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>Employee</th><th>Dept</th><th>Gross</th><th>Net</th></tr></thead>
              <tbody>
                <?php foreach($pending as $e): ?>
                <tr>
                  <td><div style="font-weight:600;font-size:13px;"><?= sanitize($e['name']) ?></div><div class="text-mono text-sm text-muted"><?= $e['emp_code'] ?></div></td>
                  <td class="text-sm text-muted"><?= sanitize($e['dept_name']??'—') ?></td>
                  <td class="text-mono"><?= $e['gross_salary'] ? formatCurrency($e['gross_salary']) : '<span class="text-muted text-sm">No salary set</span>' ?></td>
                  <td class="text-mono" style="color:var(--green);"><?= $e['net_salary'] ? formatCurrency($e['net_salary']) : '—' ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div class="card-body" style="padding-top:0;">
            <form method="POST" style="margin-top:12px;">
              <?= csrfField() ?>
              <input type="hidden" name="month" value="<?= $month ?>"/>
              <input type="hidden" name="year"  value="<?= $year ?>"/>
              <button type="submit" class="btn btn-primary btn-lg btn-block" onclick="return confirm('Generate payroll for <?= monthName($month).' '.$year ?>?')">
                💸 Generate Payroll for <?= count($pending) ?> Employees
              </button>
            </form>
          </div>
        </div>
        <?php else: ?>
        <div class="flash flash-success">✅ All employees payroll generated for <?= monthName($month).' '.$year ?>!</div>
        <?php endif; ?>
        <!-- Already done -->
        <?php if(!empty($done)): ?>
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">✅ Already Generated — <?= count($done) ?></div></div>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>Employee</th><th>Dept</th><th>Net Pay</th><th></th></tr></thead>
              <tbody>
                <?php foreach($done as $e): ?>
                <tr>
                  <td><div style="font-weight:600;font-size:13px;"><?= sanitize($e['name']) ?></div><div class="text-mono text-sm text-muted"><?= $e['emp_code'] ?></div></td>
                  <td class="text-sm text-muted"><?= sanitize($e['dept_name']??'—') ?></td>
                  <td class="text-mono" style="color:var(--green);"><?= formatCurrency($e['net_salary']??0) ?></td>
                  <td><a href="payslip.php?id=<?= $e['payroll_id'] ?>" class="btn btn-secondary btn-sm">📄 Slip</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
        <?php endif; ?>
      </div>
      <div>
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">ℹ️ How it works</div></div>
          <div class="card-body">
            <?php foreach([
              ['1️⃣','Select Month & Year','Choose the payroll period.'],
              ['2️⃣','Preview','See who is pending.'],
              ['3️⃣','Generate','System calculates salary based on attendance & structure.'],
              ['4️⃣','Approve','Admin approves each slip.'],
              ['5️⃣','Mark Paid','After bank transfer, mark as paid.'],
            ] as $s): ?>
            <div style="display:flex;gap:12px;padding:10px 0;border-bottom:1px solid rgba(48,54,61,.3);">
              <div style="font-size:20px;"><?= $s[0] ?></div>
              <div><div style="font-weight:600;font-size:13px;"><?= $s[1] ?></div><div class="text-sm text-muted"><?= $s[2] ?></div></div>
            </div>
            <?php endforeach; ?>
            <div style="margin-top:14px;padding:10px;background:rgba(200,75,47,.08);border-radius:8px;font-size:12px;color:var(--ink2);">
              💡 Salary is pro-rated based on attendance. Employees with no attendance get full salary by default.
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body></html>
