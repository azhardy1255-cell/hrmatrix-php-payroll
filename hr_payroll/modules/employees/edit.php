<?php
require_once '../../includes/config.php';
noCache(); requireLogin(); requireRole(['admin']);
$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

$emp = $pdo->prepare("SELECT * FROM employees WHERE id=?"); $emp->execute([$id]); $emp=$emp->fetch();
if (!$emp) { setFlash('error','Employee not found.'); header('Location: index.php'); exit; }

$departments  = $pdo->query("SELECT id,name FROM departments WHERE status='active' ORDER BY name")->fetchAll();
$designations = $pdo->query("SELECT id,title,department_id FROM designations WHERE status='active' ORDER BY title")->fetchAll();
$salary = $pdo->prepare("SELECT * FROM salary_structures WHERE employee_id=? ORDER BY effective_date DESC LIMIT 1");
$salary->execute([$id]); $salary=$salary->fetch();
$errors = [];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verifyCSRF($_POST['csrf_token']??'')) { setFlash('error','Invalid.'); header('Location: edit.php?id='.$id); exit; }

    // Photo
    $photo = $emp['photo'];
    if (!empty($_FILES['photo']['name'])) {
        $np = uploadImage($_FILES['photo'],'emp');
        if ($np) $photo=$np; else $errors['photo']='Invalid photo.';
    }

    if (empty($errors)) {
        $pdo->prepare("UPDATE employees SET first_name=?,last_name=?,email=?,phone=?,gender=?,dob=?,address=?,department_id=?,designation_id=?,join_date=?,employment_type=?,status=?,photo=?,aadhar=?,pan=?,bank_account=?,bank_name=?,ifsc=? WHERE id=?")
            ->execute([trim($_POST['first_name']),trim($_POST['last_name']),trim($_POST['email']),trim($_POST['phone']??''),$_POST['gender']??'male',$_POST['dob']??null,trim($_POST['address']??''),$_POST['department_id'],$_POST['designation_id'],$_POST['join_date'],$_POST['employment_type']??'full_time',$_POST['status']??'active',$photo,trim($_POST['aadhar']??''),trim($_POST['pan']??''),trim($_POST['bank_account']??''),trim($_POST['bank_name']??''),trim($_POST['ifsc']??''),$id]);

        // Update salary
        if (!empty($_POST['basic']) && (float)$_POST['basic']>0) {
            $basic=$_POST['basic']; $hra=$_POST['hra']??0; $da=$_POST['da']??0;
            $ta=$_POST['ta']??0; $med=$_POST['medical']??0; $other=$_POST['other_allow']??0; $tds=$_POST['tds']??0;
            $pf=round($basic*PF_RATE,2); $gross=$basic+$hra+$da+$ta+$med+$other;
            $esi=($gross<=ESI_LIMIT)?round($gross*ESI_RATE,2):0; $net=$gross-$pf-$esi-$tds;
            if ($salary) {
                $pdo->prepare("UPDATE salary_structures SET basic=?,hra=?,da=?,ta=?,medical=?,other_allow=?,pf_employee=?,pf_employer=?,esi=?,tds=?,gross_salary=?,net_salary=? WHERE id=?")->execute([$basic,$hra,$da,$ta,$med,$other,$pf,$pf,$esi,$tds,$gross,$net,$salary['id']]);
            } else {
                $pdo->prepare("INSERT INTO salary_structures (employee_id,basic,hra,da,ta,medical,other_allow,pf_employee,pf_employer,esi,tds,gross_salary,net_salary,effective_date) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute([$id,$basic,$hra,$da,$ta,$med,$other,$pf,$pf,$esi,$tds,$gross,$net,date('Y-m-d')]);
            }
        }
        logActivity('Edit Employee','Employees','Edited: '.$_POST['first_name'].' '.$_POST['last_name']);
        setFlash('success','Employee updated!');
        header('Location: view.php?id='.$id); exit;
    }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Edit <?= sanitize($emp['first_name']) ?> — HRMatrix</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
</head><body>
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
    <a href="../leave/index.php"      class="nav-item"><span class="icon">📅</span> Leaves</a>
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
      <div><div class="topbar-title">Edit Employee</div><div class="topbar-sub"><?= sanitize($emp['emp_code']) ?></div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="view.php?id=<?= $id ?>" class="btn btn-secondary btn-sm">← Cancel</a>
    </div>
  </div>
  <div class="content">
    <?= showFlash() ?>
    <form method="POST" enctype="multipart/form-data">
      <?= csrfField() ?>
      <div class="card mb-4 animate-fadeUp">
        <div class="card-header"><div class="card-title">👤 Personal Info</div></div>
        <div class="card-body">
          <div class="form-row cols-3">
            <div class="form-group"><label class="form-label">First Name *</label><input type="text" name="first_name" class="form-control" value="<?= sanitize($emp['first_name']) ?>" required/></div>
            <div class="form-group"><label class="form-label">Last Name *</label><input type="text" name="last_name" class="form-control" value="<?= sanitize($emp['last_name']) ?>" required/></div>
            <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" value="<?= sanitize($emp['email']) ?>" required/></div>
          </div>
          <div class="form-row cols-3">
            <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= sanitize($emp['phone']??'') ?>"/></div>
            <div class="form-group"><label class="form-label">Gender</label><select name="gender" class="form-control"><option value="male" <?= $emp['gender']==='male'?'selected':'' ?>>Male</option><option value="female" <?= $emp['gender']==='female'?'selected':'' ?>>Female</option><option value="other" <?= $emp['gender']==='other'?'selected':'' ?>>Other</option></select></div>
            <div class="form-group"><label class="form-label">Date of Birth</label><input type="date" name="dob" class="form-control" value="<?= $emp['dob']??'' ?>"/></div>
          </div>
          <div class="form-row cols-3">
            <div class="form-group"><label class="form-label">Aadhar</label><input type="text" name="aadhar" class="form-control" value="<?= sanitize($emp['aadhar']??'') ?>"/></div>
            <div class="form-group"><label class="form-label">PAN</label><input type="text" name="pan" class="form-control" value="<?= sanitize($emp['pan']??'') ?>"/></div>
            <div class="form-group"><label class="form-label">Status</label><select name="status" class="form-control"><option value="active" <?= $emp['status']==='active'?'selected':'' ?>>Active</option><option value="inactive" <?= $emp['status']==='inactive'?'selected':'' ?>>Inactive</option><option value="terminated" <?= $emp['status']==='terminated'?'selected':'' ?>>Terminated</option></select></div>
          </div>
          <div class="form-group"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?= sanitize($emp['address']??'') ?></textarea></div>
          <div class="form-group"><label class="form-label">Photo (leave blank to keep current)</label><input type="file" name="photo" class="form-control" accept="image/*"/>
            <?php if($emp['photo']): ?><img src="<?= UPLOAD_URL.sanitize($emp['photo']) ?>" alt="" style="width:60px;height:60px;object-fit:cover;border-radius:8px;margin-top:6px;"/><?php endif; ?>
          </div>
        </div>
      </div>
      <div class="card mb-4 animate-fadeUp">
        <div class="card-header"><div class="card-title">💼 Job Info</div></div>
        <div class="card-body">
          <div class="form-row cols-3">
            <div class="form-group"><label class="form-label">Department *</label><select name="department_id" class="form-control" required><?php foreach($departments as $d): ?><option value="<?= $d['id'] ?>" <?= $emp['department_id']==$d['id']?'selected':'' ?>><?= sanitize($d['name']) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label class="form-label">Designation *</label><select name="designation_id" class="form-control" required><?php foreach($designations as $d): ?><option value="<?= $d['id'] ?>" <?= $emp['designation_id']==$d['id']?'selected':'' ?>><?= sanitize($d['title']) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label class="form-label">Join Date *</label><input type="date" name="join_date" class="form-control" value="<?= $emp['join_date'] ?>" required/></div>
          </div>
          <div class="form-row cols-2">
            <div class="form-group"><label class="form-label">Employment Type</label><select name="employment_type" class="form-control"><option value="full_time" <?= $emp['employment_type']==='full_time'?'selected':'' ?>>Full Time</option><option value="part_time" <?= $emp['employment_type']==='part_time'?'selected':'' ?>>Part Time</option><option value="contract" <?= $emp['employment_type']==='contract'?'selected':'' ?>>Contract</option><option value="intern" <?= $emp['employment_type']==='intern'?'selected':'' ?>>Intern</option></select></div>
          </div>
        </div>
      </div>
      <div class="card mb-4 animate-fadeUp">
        <div class="card-header"><div class="card-title">🏦 Bank Details</div></div>
        <div class="card-body">
          <div class="form-row cols-3">
            <div class="form-group"><label class="form-label">Bank Name</label><input type="text" name="bank_name" class="form-control" value="<?= sanitize($emp['bank_name']??'') ?>"/></div>
            <div class="form-group"><label class="form-label">Account No.</label><input type="text" name="bank_account" class="form-control" value="<?= sanitize($emp['bank_account']??'') ?>"/></div>
            <div class="form-group"><label class="form-label">IFSC</label><input type="text" name="ifsc" class="form-control" value="<?= sanitize($emp['ifsc']??'') ?>"/></div>
          </div>
        </div>
      </div>
      <div class="card mb-4 animate-fadeUp">
        <div class="card-header"><div class="card-title">💰 Salary Structure</div></div>
        <div class="card-body">
          <div class="form-row cols-3">
            <?php foreach([['basic','Basic',($salary['basic']??0)],['hra','HRA',($salary['hra']??0)],['da','DA',($salary['da']??0)],['ta','Transport',($salary['ta']??0)],['medical','Medical',($salary['medical']??0)],['other_allow','Other Allow.',($salary['other_allow']??0)],['tds','TDS',($salary['tds']??0)]] as $f): ?>
            <div class="form-group">
              <label class="form-label"><?= $f[1] ?></label>
              <div class="input-icon-wrap"><span class="input-icon">₹</span><input type="number" name="<?= $f[0] ?>" class="form-control" value="<?= $f[2] ?>" min="0" step="0.01" onchange="calcNet()"/></div>
            </div>
            <?php endforeach; ?>
          </div>
          <div style="padding:12px;background:rgba(46,160,67,.08);border-radius:8px;margin-top:8px;">
            <div class="text-sm text-muted">Estimated Net:</div>
            <div id="netDisplay" style="font-family:'Clash Display',sans-serif;font-size:20px;font-weight:700;color:var(--green);">calculating...</div>
          </div>
        </div>
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary btn-lg">💾 Save Changes</button>
        <a href="view.php?id=<?= $id ?>" class="btn btn-secondary btn-lg">✕ Cancel</a>
      </div>
    </form>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
function calcNet(){
    const b=+document.querySelector('[name=basic]').value||0,h=+document.querySelector('[name=hra]').value||0,d=+document.querySelector('[name=da]').value||0,t=+document.querySelector('[name=ta]').value||0,m=+document.querySelector('[name=medical]').value||0,o=+document.querySelector('[name=other_allow]').value||0,x=+document.querySelector('[name=tds]').value||0;
    const gross=b+h+d+t+m+o,pf=b*0.12,esi=gross<=21000?gross*0.0075:0;
    document.getElementById('netDisplay').textContent='₹'+(gross-pf-esi-x).toLocaleString('en-IN',{minimumFractionDigits:2});
}
calcNet();
</script>
</body></html>
