<?php
require_once '../../includes/config.php';
noCache(); requireLogin(); requireRole(['admin']);
$id=(int)($_GET['id']??0);
$emp=$pdo->prepare("SELECT e.*,d.name as dept_name,des.title as designation FROM employees e LEFT JOIN departments d ON e.department_id=d.id LEFT JOIN designations des ON e.designation_id=des.id WHERE e.id=?");
$emp->execute([$id]); $emp=$emp->fetch();
if(!$emp){setFlash('error','Employee not found.');header('Location: index.php');exit;}
$salary=$pdo->prepare("SELECT * FROM salary_structures WHERE employee_id=? ORDER BY effective_date DESC LIMIT 1");
$salary->execute([$id]); $salary=$salary->fetch();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title><?= sanitize($emp['first_name']) ?> — HRMatrix</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/></head>
<body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <a href="../../admin/dashboard.php" class="nav-item"><span class="icon">📊</span> Dashboard</a>
    <a href="index.php" class="nav-item active"><span class="icon">👥</span> Employees</a>
    <div class="nav-section-label">Payroll</div>
    <a href="../payroll/index.php" class="nav-item"><span class="icon">💰</span> Payroll</a>
    <div class="nav-section-label">HR</div>
    <a href="../attendance/index.php" class="nav-item"><span class="icon">🕐</span> Attendance</a>
    <a href="../leave/index.php" class="nav-item"><span class="icon">📅</span> Leaves</a>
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
      <div><div class="topbar-title"><?= sanitize($emp['first_name'].' '.$emp['last_name']) ?></div><div class="topbar-sub"><?= sanitize($emp['emp_code']) ?></div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="edit.php?id=<?= $id ?>" class="btn btn-primary btn-sm">✏️ Edit</a>
      <a href="index.php" class="btn btn-secondary btn-sm">← Back</a>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">🚪 Logout</a>
    </div>
  </div>
  <div class="content">
    <?= showFlash() ?>
    <div class="grid-main-side">
      <div class="card animate-fadeUp">
        <div class="card-header"><div class="card-title">👤 Employee Details</div></div>
        <div class="card-body">
          <div style="display:flex;align-items:center;gap:20px;margin-bottom:24px;padding-bottom:20px;border-bottom:1px solid var(--border);">
            <div class="avatar avatar-xl" style="background:var(--accent);color:#fff;">
              <?php if($emp['photo']): ?><img src="<?= UPLOAD_URL.sanitize($emp['photo']) ?>" alt=""/>
              <?php else: ?><?= getInitials($emp['first_name'].' '.$emp['last_name']) ?><?php endif; ?>
            </div>
            <div>
              <div style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;"><?= sanitize($emp['first_name'].' '.$emp['last_name']) ?></div>
              <div class="text-muted mt-1"><?= sanitize($emp['designation']??'') ?> · <?= sanitize($emp['dept_name']??'') ?></div>
              <span class="badge badge-<?= $emp['status'] ?> mt-2"><?= ucfirst($emp['status']) ?></span>
            </div>
          </div>
          <?php
          $fields=[
            ['Emp Code',$emp['emp_code']],['Email',$emp['email']],['Phone',$emp['phone']??'—'],
            ['Gender',ucfirst($emp['gender']??'—')],['DOB',formatDate($emp['dob']??'')],
            ['Department',$emp['dept_name']??'—'],['Designation',$emp['designation']??'—'],
            ['Join Date',formatDate($emp['join_date']??'')],['Type',str_replace('_',' ',ucfirst($emp['employment_type']??''))],
            ['Aadhar',$emp['aadhar']??'—'],['PAN',$emp['pan']??'—'],
            ['Bank',$emp['bank_name']??'—'],['Account',$emp['bank_account']??'—'],['IFSC',$emp['ifsc']??'—'],
          ];
          foreach($fields as $f): ?>
          <div style="display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid rgba(48,54,61,.3);">
            <span class="text-sm text-muted"><?= $f[0] ?></span>
            <span style="font-size:13px;font-weight:600;"><?= sanitize($f[1]) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div style="display:flex;flex-direction:column;gap:18px;">
        <?php if($salary): ?>
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">💰 Salary Structure</div></div>
          <div class="card-body">
            <?php foreach([['Basic',formatCurrency($salary['basic']),'blue'],['HRA',formatCurrency($salary['hra']),'blue'],['DA',formatCurrency($salary['da']),'blue'],['Gross',formatCurrency($salary['gross_salary']),'green'],['PF','–'.formatCurrency($salary['pf_employee']),'red'],['TDS','–'.formatCurrency($salary['tds']),'red'],['Net Pay',formatCurrency($salary['net_salary']),'green']] as $r): ?>
            <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid rgba(48,54,61,.3);">
              <span class="text-sm text-muted"><?= $r[0] ?></span>
              <span style="font-size:13px;font-weight:600;" class="text-<?= $r[2] ?>"><?= $r[1] ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">⚡ Actions</div></div>
          <div class="card-body" style="display:flex;flex-direction:column;gap:8px;">
            <a href="edit.php?id=<?= $id ?>"   class="btn btn-primary  btn-block">✏️ Edit Employee</a>
            <a href="delete.php?id=<?= $id ?>" class="btn btn-danger   btn-block" onclick="return confirmDelete('Delete this employee?')">🗑️ Delete</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body></html>
