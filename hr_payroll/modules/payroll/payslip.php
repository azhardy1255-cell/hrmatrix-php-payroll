<?php
require_once '../../includes/config.php';
noCache(); requireLogin(); requireRole(['admin']);

$id = (int)($_GET['id'] ?? 0);
$month = (int)($_GET['month'] ?? date('n'));
$year  = (int)($_GET['year']  ?? date('Y'));

if ($id) {
    $slip = $pdo->prepare("SELECT p.*,CONCAT(e.first_name,' ',e.last_name) as emp_name,e.emp_code,e.email,e.phone,e.bank_account,e.bank_name,e.ifsc,d.name as dept_name,des.title as designation FROM payroll p JOIN employees e ON e.id=p.employee_id LEFT JOIN departments d ON e.department_id=d.id LEFT JOIN designations des ON e.designation_id=des.id WHERE p.id=?");
    $slip->execute([$id]); $slip=$slip->fetch();
    if (!$slip) { setFlash('error','Payslip not found.'); header('Location: payslip.php'); exit; }
} else {
    // List all payslips
    $page=$max=max(1,(int)($_GET['page']??1)); $per=15;
    $where=['1=1']; $params=[];
    if ($month) { $where[]='p.month=?'; $params[]=$month; }
    if ($year)  { $where[]='p.year=?';  $params[]=$year; }
    $w=implode(' AND ',$where);
    $total=$pdo->prepare("SELECT COUNT(*) FROM payroll p WHERE $w"); $total->execute($params); $total=$total->fetchColumn();
    $pg=paginate($total,$per,$page);
    $slips=$pdo->prepare("SELECT p.*,CONCAT(e.first_name,' ',e.last_name) as emp_name,e.emp_code,d.name as dept_name FROM payroll p JOIN employees e ON e.id=p.employee_id LEFT JOIN departments d ON e.department_id=d.id WHERE $w ORDER BY p.year DESC,p.month DESC,e.first_name LIMIT $per OFFSET {$pg['offset']}");
    $slips->execute($params); $slips=$slips->fetchAll();
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title><?= $id ? 'Payslip #'.$id : 'All Payslips' ?> — HRMatrix</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
<style>
@media print{.sidebar,.topbar,.no-print{display:none!important}.main{margin-left:0!important}.content{padding:0!important}}
.payslip{background:#fff;color:#1a1612;border-radius:12px;overflow:hidden}
.ps-head{background:#1A1612;color:#fff;padding:26px 32px;display:flex;justify-content:space-between;align-items:center}
.ps-logo{font-family:'Clash Display',sans-serif;font-size:24px;font-weight:700}
.ps-logo span{color:#C84B2F}
.ps-emp{padding:18px 32px;background:#F5F2EC;display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
.ps-field label{font-size:10px;color:#6B6259;text-transform:uppercase;letter-spacing:1px;font-family:'DM Mono',monospace}
.ps-field span{display:block;font-size:13px;font-weight:600;color:#1A1612;margin-top:2px}
.ps-body{padding:24px 32px;display:grid;grid-template-columns:1fr 1fr;gap:32px}
.ps-tbl{width:100%;border-collapse:collapse}
.ps-tbl th{font-size:10px;color:#6B6259;text-transform:uppercase;letter-spacing:1px;padding:7px 0;border-bottom:2px solid #D6D0C4;font-family:'DM Mono',monospace}
.ps-tbl td{padding:8px 0;border-bottom:1px solid #EDE9E0;font-size:13px;color:#1A1612}
.ps-tbl .amt{text-align:right;font-family:'DM Mono',monospace;font-weight:600}
.ps-foot{background:#1A1612;color:#fff;padding:18px 32px;display:flex;justify-content:space-between;align-items:center}
</style>
</head><body>
<aside class="sidebar no-print" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <a href="../../admin/dashboard.php" class="nav-item"><span class="icon">📊</span> Dashboard</a>
    <div class="nav-section-label">Payroll</div>
    <a href="index.php"    class="nav-item"><span class="icon">💰</span> Payroll</a>
    <a href="generate.php" class="nav-item"><span class="icon">💸</span> Generate</a>
    <a href="payslip.php"  class="nav-item active"><span class="icon">📄</span> All Payslips</a>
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
  <div class="topbar no-print">
    <div class="topbar-left"><button class="menu-btn" onclick="toggleSidebar()">☰</button>
      <div><div class="topbar-title"><?= $id ? 'Payslip' : 'All Payslips' ?></div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <?php if($id): ?>
      <button onclick="window.print()" class="btn btn-primary btn-sm">🖨️ Print</button>
      <a href="payslip.php" class="btn btn-secondary btn-sm">← All Slips</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="content">
    <?= showFlash() ?>
    <?php if($id && $slip): ?>
    <!-- SINGLE PAYSLIP -->
    <div class="payslip animate-fadeUp">
      <div class="ps-head">
        <div><div class="ps-logo">HR<span>Matrix</span></div><div style="font-size:11px;opacity:.6;margin-top:3px;">Salary Slip — <?= monthName($slip['month']).' '.$slip['year'] ?></div></div>
        <div style="text-align:right;font-family:'DM Mono',monospace;font-size:11px;opacity:.6;">
          <div>Generated: <?= date('d M Y') ?></div>
          <div>Slip #<?= str_pad($slip['id'],5,'0',STR_PAD_LEFT) ?></div>
          <div>Status: <?= strtoupper($slip['status']) ?></div>
        </div>
      </div>
      <div class="ps-emp">
        <?php foreach([['Name',$slip['emp_name']],['Emp Code',$slip['emp_code']],['Department',$slip['dept_name']],['Designation',$slip['designation']],['Email',$slip['email']],['Phone',$slip['phone']??'—'],['Bank',$slip['bank_name']??'—'],['Account',$slip['bank_account']??'—']] as $f): ?>
        <div class="ps-field"><label><?= $f[0] ?></label><span><?= sanitize($f[1]??'—') ?></span></div>
        <?php endforeach; ?>
      </div>
      <div style="padding:12px 32px;background:#F5F2EC;border-top:1px solid #D6D0C4;display:flex;gap:24px;">
        <?php foreach([['Pay Period',monthName($slip['month']).' '.$slip['year']],['Working Days',$slip['working_days']],['Present Days',$slip['present_days']],['Paid On',$slip['paid_on']?formatDate($slip['paid_on']):'Pending']] as $f): ?>
        <div class="ps-field"><label><?= $f[0] ?></label><span><?= $f[1] ?></span></div>
        <?php endforeach; ?>
      </div>
      <div class="ps-body">
        <div>
          <div style="font-family:'Clash Display',sans-serif;font-size:14px;font-weight:700;color:#1A1612;margin-bottom:10px;">Earnings</div>
          <table class="ps-tbl">
            <thead><tr><th>Component</th><th class="amt">Amount</th></tr></thead>
            <tbody>
              <?php foreach([['Basic',$slip['basic']],['HRA',$slip['hra']],['DA',$slip['da']],['Transport',$slip['ta']],['Medical',$slip['medical']],['Other Allow.',$slip['other_allow']]] as $r): if($r[1]>0): ?>
              <tr><td><?= $r[0] ?></td><td class="amt"><?= formatCurrency($r[1]) ?></td></tr>
              <?php endif; endforeach; ?>
            </tbody>
            <tfoot><tr><td style="font-weight:700;padding-top:8px;">Gross Salary</td><td class="amt" style="font-size:15px;color:#2EA043;"><?= formatCurrency($slip['gross']) ?></td></tr></tfoot>
          </table>
        </div>
        <div>
          <div style="font-family:'Clash Display',sans-serif;font-size:14px;font-weight:700;color:#1A1612;margin-bottom:10px;">Deductions</div>
          <table class="ps-tbl">
            <thead><tr><th>Component</th><th class="amt">Amount</th></tr></thead>
            <tbody>
              <?php foreach([['Provident Fund',$slip['pf_deduction']],['ESI',$slip['esi_deduction']],['TDS',$slip['tds_deduction']],['Other',$slip['other_deduction']??0]] as $r): if($r[1]>0): ?>
              <tr><td><?= $r[0] ?></td><td class="amt" style="color:#C84B2F;"><?= formatCurrency($r[1]) ?></td></tr>
              <?php endif; endforeach; ?>
            </tbody>
            <tfoot><tr><td style="font-weight:700;padding-top:8px;">Total Deductions</td><td class="amt" style="font-size:15px;color:#C84B2F;"><?= formatCurrency($slip['total_deduction']) ?></td></tr></tfoot>
          </table>
        </div>
      </div>
      <div class="ps-foot">
        <div>
          <div style="font-family:'DM Mono',monospace;font-size:11px;opacity:.6;">NET PAY — <?= strtoupper(monthName($slip['month']).' '.$slip['year']) ?></div>
          <?php if($slip['paid_on']): ?><div style="font-size:11px;opacity:.4;margin-top:2px;">Paid on <?= formatDate($slip['paid_on']) ?></div><?php endif; ?>
        </div>
        <div style="font-family:'Clash Display',sans-serif;font-size:28px;font-weight:700;color:#C84B2F;"><?= formatCurrency($slip['net_pay']) ?></div>
      </div>
      <div style="padding:12px 32px;background:#F5F2EC;font-size:10px;color:#6B6259;font-family:'DM Mono',monospace;">
        Computer generated payslip. No signature required. — HRMatrix v1.0
      </div>
    </div>

    <?php else: ?>
    <!-- LIST -->
    <div class="card mb-4 animate-fadeUp">
      <div class="card-body" style="padding:12px 16px;">
        <form method="GET" style="display:flex;gap:10px;align-items:flex-end;">
          <div><label class="form-label">Month</label><select name="month" class="form-control"><option value="">All</option><?php for($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $m==$month?'selected':'' ?>><?= monthName($m) ?></option><?php endfor; ?></select></div>
          <div><label class="form-label">Year</label><select name="year" class="form-control"><?php for($y=date('Y');$y>=date('Y')-3;$y--): ?><option value="<?= $y ?>" <?= $y==$year?'selected':'' ?>><?= $y ?></option><?php endfor; ?></select></div>
          <button type="submit" class="btn btn-primary">Filter</button>
          <a href="payslip.php" class="btn btn-secondary">Clear</a>
        </form>
      </div>
    </div>
    <div class="card animate-fadeUp">
      <div class="card-header"><div class="card-title">📄 All Payslips</div><span class="text-mono text-sm text-muted"><?= $total ?> records</span></div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Employee</th><th>Period</th><th>Gross</th><th>Net Pay</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
            <?php if(empty($slips)): ?>
            <tr><td colspan="6"><div class="empty-state"><div class="empty-icon">📄</div><p>No payslips found.</p></div></td></tr>
            <?php else: foreach($slips as $s): ?>
            <tr>
              <td><div style="font-weight:600;font-size:13px;"><?= sanitize($s['emp_name']) ?></div><div class="text-mono text-sm text-muted"><?= $s['emp_code'] ?> · <?= sanitize($s['dept_name']??'') ?></div></td>
              <td style="font-weight:600;"><?= monthName($s['month']).' '.$s['year'] ?></td>
              <td class="text-mono"><?= formatCurrency($s['gross']) ?></td>
              <td class="text-mono" style="color:var(--green);font-weight:700;"><?= formatCurrency($s['net_pay']) ?></td>
              <td><span class="badge badge-<?= $s['status'] ?>"><?= ucfirst($s['status']) ?></span></td>
              <td><a href="payslip.php?id=<?= $s['id'] ?>" class="btn btn-primary btn-sm">👁️ View</a></td>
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
