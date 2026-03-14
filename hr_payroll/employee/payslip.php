<?php
require_once '../includes/config.php';
noCache(); requireLogin(); requireRole(['employee','hr']);

$emp_id = $_SESSION['user']['employee_id'];

// Get all payslips for this employee
$payslips = $pdo->prepare("SELECT * FROM payroll WHERE employee_id=? ORDER BY year DESC, month DESC");
$payslips->execute([$emp_id]); $payslips = $payslips->fetchAll();

// Single payslip view
$view_id = (int)($_GET['id'] ?? 0);
$slip = null;
if ($view_id) {
    $s = $pdo->prepare("SELECT p.*,e.first_name,e.last_name,e.emp_code,e.email,e.phone,e.designation_id,d.name as dept_name,des.title as designation,e.bank_account,e.bank_name FROM payroll p JOIN employees e ON e.id=p.employee_id LEFT JOIN departments d ON e.department_id=d.id LEFT JOIN designations des ON e.designation_id=des.id WHERE p.id=? AND p.employee_id=?");
    $s->execute([$view_id, $emp_id]); $slip = $s->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>My Payslips — HRMatrix</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
  <style>
    @media print {
      .sidebar,.topbar,.no-print { display:none!important; }
      .main { margin-left:0!important; }
      .content { padding:0!important; }
      .payslip-print { border:1px solid #ccc!important; }
    }
    .payslip-print { background:#fff; color:#1a1612; border-radius:12px; overflow:hidden; }
    .slip-header { background:#1A1612; color:#fff; padding:28px 32px; display:flex; justify-content:space-between; align-items:center; }
    .slip-logo { font-family:'Clash Display',sans-serif; font-size:26px; font-weight:700; }
    .slip-logo span { color:#C84B2F; }
    .slip-meta { text-align:right; font-size:12px; opacity:.7; font-family:'DM Mono',monospace; }
    .slip-emp { padding:20px 32px; background:#F5F2EC; display:flex; justify-content:space-between; flex-wrap:wrap; gap:12px; }
    .slip-emp-item { }
    .slip-emp-label { font-size:10px; color:#6B6259; font-family:'DM Mono',monospace; letter-spacing:1px; text-transform:uppercase; }
    .slip-emp-value { font-size:14px; font-weight:600; color:#1A1612; }
    .slip-body { padding:24px 32px; }
    .slip-table { width:100%; border-collapse:collapse; margin-bottom:16px; }
    .slip-table th { font-size:11px; color:#6B6259; text-transform:uppercase; letter-spacing:1px; padding:8px 0; border-bottom:2px solid #D6D0C4; font-family:'DM Mono',monospace; }
    .slip-table td { padding:9px 0; border-bottom:1px solid #EDE9E0; font-size:13px; color:#1A1612; }
    .slip-table .amount { text-align:right; font-family:'DM Mono',monospace; font-weight:600; }
    .slip-total { background:#1A1612; color:#fff; padding:16px 32px; display:flex; justify-content:space-between; align-items:center; }
    .slip-total-label { font-family:'DM Mono',monospace; font-size:12px; opacity:.7; }
    .slip-total-value { font-family:'Clash Display',sans-serif; font-size:26px; font-weight:700; color:#C84B2F; }
  </style>
</head>
<body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">My Portal</div>
    <a href="dashboard.php"     class="nav-item"><span class="icon">📊</span> Dashboard</a>
    <a href="attendance.php"    class="nav-item"><span class="icon">📸</span> Mark Attendance</a>
    <a href="my_attendance.php" class="nav-item"><span class="icon">📅</span> My Attendance</a>
    <a href="payslip.php"       class="nav-item active"><span class="icon">💰</span> My Payslips</a>
    <a href="leave.php"         class="nav-item"><span class="icon">🏖️</span> Apply Leave</a>
    <a href="profile.php"       class="nav-item"><span class="icon">👤</span> My Profile</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar"><?= currentRole()==='hr'?'👔':'👤' ?></div>
      <div class="user-info"><div class="user-name"><?= sanitize($_SESSION['name']) ?></div><div class="user-role"><?= strtoupper(currentRole()) ?></div></div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-btn" onclick="return confirm('Logout?')">🚪</a>
    </div>
  </div>
</aside>
<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <button class="menu-btn" onclick="toggleSidebar()">☰</button>
      <div><div class="topbar-title">My Payslips</div><div class="topbar-sub">Download salary slips</div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <?php if($slip): ?><button onclick="window.print()" class="btn btn-primary btn-sm no-print">🖨️ Print / Download</button><?php endif; ?>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm no-print" onclick="return confirm('Logout?')">🚪 Logout</a>
    </div>
  </div>
  <div class="content">
    <?php if ($slip): ?>
    <!-- Single Payslip View -->
    <div class="mb-4 no-print">
      <a href="payslip.php" class="btn btn-secondary btn-sm">← Back to All Slips</a>
    </div>
    <div class="payslip-print animate-fadeUp">
      <div class="slip-header">
        <div><div class="slip-logo">HR<span>Matrix</span></div><div style="font-size:12px;opacity:.6;margin-top:4px;">Salary Slip</div></div>
        <div class="slip-meta">
          <div><?= monthName($slip['month']).' '.$slip['year'] ?></div>
          <div>Generated: <?= date('d M Y') ?></div>
          <div>Status: <?= strtoupper($slip['status']) ?></div>
        </div>
      </div>
      <div class="slip-emp">
        <?php foreach([
          ['Employee Name', $slip['first_name'].' '.$slip['last_name']],
          ['Employee Code', $slip['emp_code']],
          ['Department',    $slip['dept_name']],
          ['Designation',   $slip['designation']],
          ['Email',         $slip['email']],
          ['Bank Account',  $slip['bank_account']??'—'],
          ['Pay Period',    monthName($slip['month']).' '.$slip['year']],
          ['Working Days',  $slip['working_days'].' days'],
          ['Present Days',  $slip['present_days'].' days'],
        ] as $i): ?>
        <div class="slip-emp-item">
          <div class="slip-emp-label"><?= $i[0] ?></div>
          <div class="slip-emp-value"><?= sanitize($i[1]??'—') ?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="slip-body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:32px;">
          <!-- Earnings -->
          <div>
            <div style="font-family:'Clash Display',sans-serif;font-size:14px;font-weight:700;color:#1A1612;margin-bottom:10px;padding-bottom:6px;border-bottom:2px solid #D6D0C4;">Earnings</div>
            <table class="slip-table">
              <thead><tr><th>Component</th><th class="amount">Amount</th></tr></thead>
              <tbody>
                <?php foreach([['Basic Salary',$slip['basic']],['HRA',$slip['hra']],['DA',$slip['da']],['Transport',$slip['ta']],['Medical',$slip['medical']],['Other Allowance',$slip['other_allow']]] as $r): if($r[1]>0): ?>
                <tr><td><?= $r[0] ?></td><td class="amount"><?= formatCurrency($r[1]) ?></td></tr>
                <?php endif; endforeach; ?>
              </tbody>
              <tfoot><tr><td style="font-weight:700;padding-top:10px;">Gross Salary</td><td class="amount" style="font-weight:700;font-size:15px;color:#2EA043;"><?= formatCurrency($slip['gross']) ?></td></tr></tfoot>
            </table>
          </div>
          <!-- Deductions -->
          <div>
            <div style="font-family:'Clash Display',sans-serif;font-size:14px;font-weight:700;color:#1A1612;margin-bottom:10px;padding-bottom:6px;border-bottom:2px solid #D6D0C4;">Deductions</div>
            <table class="slip-table">
              <thead><tr><th>Component</th><th class="amount">Amount</th></tr></thead>
              <tbody>
                <?php foreach([['Provident Fund',$slip['pf_deduction']],['ESI',$slip['esi_deduction']],['TDS',$slip['tds_deduction']],['Other',$slip['other_deduction']]] as $r): if($r[1]>0): ?>
                <tr><td><?= $r[0] ?></td><td class="amount" style="color:#C84B2F;"><?= formatCurrency($r[1]) ?></td></tr>
                <?php endif; endforeach; ?>
              </tbody>
              <tfoot><tr><td style="font-weight:700;padding-top:10px;">Total Deductions</td><td class="amount" style="font-weight:700;font-size:15px;color:#C84B2F;"><?= formatCurrency($slip['total_deduction']) ?></td></tr></tfoot>
            </table>
          </div>
        </div>
      </div>
      <div class="slip-total">
        <div>
          <div class="slip-total-label">NET PAY — <?= strtoupper(monthName($slip['month']).' '.$slip['year']) ?></div>
          <?php if($slip['paid_on']): ?><div style="font-size:11px;opacity:.5;margin-top:2px;">Paid on <?= formatDate($slip['paid_on']) ?></div><?php endif; ?>
        </div>
        <div class="slip-total-value"><?= formatCurrency($slip['net_pay']) ?></div>
      </div>
      <div style="padding:14px 32px;font-size:11px;color:#6B6259;font-family:'DM Mono',monospace;background:#F5F2EC;">
        This is a computer-generated payslip and does not require a signature. — <?= APP_NAME ?> v<?= APP_VERSION ?>
      </div>
    </div>

    <?php else: ?>
    <!-- Payslip List -->
    <div class="card animate-fadeUp">
      <div class="card-header"><div class="card-title">💰 All Payslips</div></div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Month</th><th>Working Days</th><th>Present</th><th>Gross</th><th>Deductions</th><th>Net Pay</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
            <?php if(empty($payslips)): ?>
            <tr><td colspan="8"><div class="empty-state"><div class="empty-icon">💰</div><p>No payslips generated yet.</p></div></td></tr>
            <?php else: foreach($payslips as $p): ?>
            <tr>
              <td style="font-weight:600;"><?= monthName($p['month']).' '.$p['year'] ?></td>
              <td class="text-mono text-sm"><?= $p['working_days'] ?></td>
              <td class="text-mono text-sm"><?= $p['present_days'] ?></td>
              <td class="text-mono"><?= formatCurrency($p['gross']) ?></td>
              <td class="text-mono" style="color:var(--accent);"><?= formatCurrency($p['total_deduction']) ?></td>
              <td class="text-mono fw-bold" style="color:var(--green);"><?= formatCurrency($p['net_pay']) ?></td>
              <td><span class="badge badge-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span></td>
              <td>
                <a href="payslip.php?id=<?= $p['id'] ?>" class="btn btn-primary btn-sm">⬇️ View & Download</a>
              </td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body></html>
