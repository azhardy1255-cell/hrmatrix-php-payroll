<?php
require_once '../../includes/config.php';
noCache(); requireLogin(); requireRole(['admin']);

$departments  = $pdo->query("SELECT id,name FROM departments WHERE status='active' ORDER BY name")->fetchAll();
$designations = $pdo->query("SELECT id,title,department_id FROM designations WHERE status='active' ORDER BY title")->fetchAll();
$errors = []; $old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { setFlash('error','Invalid request.'); header('Location: add.php'); exit; }
    $old = $_POST;
    $required = ['first_name','last_name','email','emp_code','department_id','designation_id','join_date'];
    foreach ($required as $f) { if (empty(trim($_POST[$f]??''))) $errors[$f] = ucfirst(str_replace('_',' ',$f)).' is required.'; }

    // Check duplicate email/code
    if (empty($errors['email'])) {
        $chk = $pdo->prepare("SELECT id FROM employees WHERE email=?"); $chk->execute([trim($_POST['email'])]); if ($chk->fetch()) $errors['email']='Email already exists.';
    }
    if (empty($errors['emp_code'])) {
        $chk = $pdo->prepare("SELECT id FROM employees WHERE emp_code=?"); $chk->execute([trim($_POST['emp_code'])]); if ($chk->fetch()) $errors['emp_code']='Employee code already exists.';
    }

    if (empty($errors)) {
        // Handle photo upload
        $photo = null;
        if (!empty($_FILES['photo']['name'])) {
            $photo = uploadImage($_FILES['photo'], 'emp');
            if (!$photo) $errors['photo'] = 'Invalid photo. Use JPG/PNG under 5MB.';
        }

        if (empty($errors)) {
            $pdo->prepare("INSERT INTO employees (emp_code,first_name,last_name,email,phone,gender,dob,address,department_id,designation_id,join_date,employment_type,status,photo,aadhar,pan,bank_account,bank_name,ifsc) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([
                    trim($_POST['emp_code']), trim($_POST['first_name']), trim($_POST['last_name']),
                    trim($_POST['email']), trim($_POST['phone']??''), $_POST['gender']??'male',
                    $_POST['dob']??null, trim($_POST['address']??''),
                    $_POST['department_id'], $_POST['designation_id'],
                    $_POST['join_date'], $_POST['employment_type']??'full_time',
                    $_POST['status']??'active', $photo,
                    trim($_POST['aadhar']??''), trim($_POST['pan']??''),
                    trim($_POST['bank_account']??''), trim($_POST['bank_name']??''), trim($_POST['ifsc']??'')
                ]);
            $emp_id = $pdo->lastInsertId();

            // Create login account if email + password provided
            if (!empty($_POST['login_password'])) {
                $hash = password_hash($_POST['login_password'], PASSWORD_BCRYPT);
                $pdo->prepare("INSERT INTO users (employee_id,name,email,password,role,status) VALUES (?,?,?,?,?,?)")
                    ->execute([$emp_id, trim($_POST['first_name']).' '.trim($_POST['last_name']), trim($_POST['email']), $hash, 'employee', 'active']);
            }

            // Add salary structure if provided
            if (!empty($_POST['basic']) && (float)$_POST['basic'] > 0) {
                $basic=$_POST['basic']; $hra=$_POST['hra']??0; $da=$_POST['da']??0;
                $ta=$_POST['ta']??0; $med=$_POST['medical']??0; $other=$_POST['other_allow']??0;
                $pf = round($basic * PF_RATE, 2);
                $gross = $basic+$hra+$da+$ta+$med+$other;
                $esi = ($gross <= ESI_LIMIT) ? round($gross * ESI_RATE, 2) : 0;
                $tds = $_POST['tds']??0;
                $net = $gross - $pf - $esi - $tds;
                $pdo->prepare("INSERT INTO salary_structures (employee_id,basic,hra,da,ta,medical,other_allow,pf_employee,pf_employer,esi,tds,gross_salary,net_salary,effective_date) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$emp_id,$basic,$hra,$da,$ta,$med,$other,$pf,$pf,$esi,$tds,$gross,$net,$_POST['join_date']]);
            }

            logActivity('Add Employee','Employees','Added: '.trim($_POST['first_name'].' '.$_POST['last_name']));
            setFlash('success','Employee added successfully!');
            header('Location: index.php'); exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Add Employee — HRMatrix</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
</head>
<body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <a href="../../admin/dashboard.php" class="nav-item"><span class="icon">📊</span> Dashboard</a>
    <a href="index.php" class="nav-item active"><span class="icon">👥</span> Employees</a>
    <a href="../departments/index.php" class="nav-item"><span class="icon">🏗️</span> Departments</a>
    <div class="nav-section-label">Payroll</div>
    <a href="../payroll/index.php" class="nav-item"><span class="icon">💰</span> Payroll</a>
    <div class="nav-section-label">HR</div>
    <a href="../attendance/index.php" class="nav-item"><span class="icon">🕐</span> Attendance</a>
    <a href="../leave/index.php" class="nav-item"><span class="icon">📅</span> Leaves</a>
    <a href="../reports/index.php" class="nav-item"><span class="icon">📈</span> Reports</a>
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
    <div class="topbar-left">
      <button class="menu-btn" onclick="toggleSidebar()">☰</button>
      <div><div class="topbar-title">Add Employee</div><div class="topbar-sub">Fill all required fields</div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="index.php" class="btn btn-secondary btn-sm">← Back</a>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">🚪 Logout</a>
    </div>
  </div>
  <div class="content">
    <?= showFlash() ?>
    <?php if(!empty($errors)): ?>
    <div class="flash flash-error">❌ Please fix the errors below before submitting.</div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <?= csrfField() ?>

      <!-- Personal Info -->
      <div class="card mb-4 animate-fadeUp">
        <div class="card-header"><div class="card-title">👤 Personal Information</div></div>
        <div class="card-body">
          <div class="form-row cols-3">
            <div class="form-group">
              <label class="form-label">First Name <span style="color:var(--accent)">*</span></label>
              <input type="text" name="first_name" class="form-control" value="<?= sanitize($old['first_name']??'') ?>" placeholder="Rahul" required/>
              <?php if(isset($errors['first_name'])): ?><div class="form-hint" style="color:var(--accent)"><?= $errors['first_name'] ?></div><?php endif; ?>
            </div>
            <div class="form-group">
              <label class="form-label">Last Name <span style="color:var(--accent)">*</span></label>
              <input type="text" name="last_name" class="form-control" value="<?= sanitize($old['last_name']??'') ?>" placeholder="Sharma" required/>
            </div>
            <div class="form-group">
              <label class="form-label">Employee Code <span style="color:var(--accent)">*</span></label>
              <input type="text" name="emp_code" class="form-control" value="<?= sanitize($old['emp_code']??'') ?>" placeholder="EMP006" required/>
              <?php if(isset($errors['emp_code'])): ?><div class="form-hint" style="color:var(--accent)"><?= $errors['emp_code'] ?></div><?php endif; ?>
            </div>
          </div>
          <div class="form-row cols-3">
            <div class="form-group">
              <label class="form-label">Email <span style="color:var(--accent)">*</span></label>
              <div class="input-icon-wrap"><span class="input-icon">✉️</span>
                <input type="email" name="email" class="form-control" value="<?= sanitize($old['email']??'') ?>" placeholder="rahul@company.com" required/>
              </div>
              <?php if(isset($errors['email'])): ?><div class="form-hint" style="color:var(--accent)"><?= $errors['email'] ?></div><?php endif; ?>
            </div>
            <div class="form-group">
              <label class="form-label">Phone</label>
              <div class="input-icon-wrap"><span class="input-icon">📱</span>
                <input type="text" name="phone" class="form-control" value="<?= sanitize($old['phone']??'') ?>" placeholder="9876543210"/>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Gender</label>
              <select name="gender" class="form-control">
                <option value="male"   <?= ($old['gender']??'male')==='male'?'selected':'' ?>>Male</option>
                <option value="female" <?= ($old['gender']??'')==='female'?'selected':'' ?>>Female</option>
                <option value="other"  <?= ($old['gender']??'')==='other'?'selected':'' ?>>Other</option>
              </select>
            </div>
          </div>
          <div class="form-row cols-3">
            <div class="form-group">
              <label class="form-label">Date of Birth</label>
              <input type="date" name="dob" class="form-control" value="<?= $old['dob']??'' ?>"/>
            </div>
            <div class="form-group">
              <label class="form-label">Aadhar No.</label>
              <input type="text" name="aadhar" class="form-control" value="<?= sanitize($old['aadhar']??'') ?>" placeholder="1234 5678 9012"/>
            </div>
            <div class="form-group">
              <label class="form-label">PAN No.</label>
              <input type="text" name="pan" class="form-control" value="<?= sanitize($old['pan']??'') ?>" placeholder="ABCDE1234F"/>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" rows="2" placeholder="Full address..."><?= sanitize($old['address']??'') ?></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Photo</label>
            <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp"/>
            <div class="form-hint">JPG/PNG/WEBP, max 5MB</div>
            <?php if(isset($errors['photo'])): ?><div class="form-hint" style="color:var(--accent)"><?= $errors['photo'] ?></div><?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Job Info -->
      <div class="card mb-4 animate-fadeUp">
        <div class="card-header"><div class="card-title">💼 Job Information</div></div>
        <div class="card-body">
          <div class="form-row cols-3">
            <div class="form-group">
              <label class="form-label">Department <span style="color:var(--accent)">*</span></label>
              <select name="department_id" id="deptSelect" class="form-control" onchange="loadDesignations(this.value)" required>
                <option value="">Select Department</option>
                <?php foreach($departments as $d): ?>
                <option value="<?= $d['id'] ?>" <?= ($old['department_id']??'')==$d['id']?'selected':'' ?>><?= sanitize($d['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if(isset($errors['department_id'])): ?><div class="form-hint" style="color:var(--accent)"><?= $errors['department_id'] ?></div><?php endif; ?>
            </div>
            <div class="form-group">
              <label class="form-label">Designation <span style="color:var(--accent)">*</span></label>
              <select name="designation_id" id="desigSelect" class="form-control" required>
                <option value="">Select Designation</option>
                <?php foreach($designations as $d): ?>
                <option value="<?= $d['id'] ?>" data-dept="<?= $d['department_id'] ?>" <?= ($old['designation_id']??'')==$d['id']?'selected':'' ?>><?= sanitize($d['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Join Date <span style="color:var(--accent)">*</span></label>
              <input type="date" name="join_date" class="form-control" value="<?= $old['join_date']??date('Y-m-d') ?>" required/>
            </div>
          </div>
          <div class="form-row cols-3">
            <div class="form-group">
              <label class="form-label">Employment Type</label>
              <select name="employment_type" class="form-control">
                <option value="full_time" <?= ($old['employment_type']??'full_time')==='full_time'?'selected':'' ?>>Full Time</option>
                <option value="part_time" <?= ($old['employment_type']??'')==='part_time'?'selected':'' ?>>Part Time</option>
                <option value="contract"  <?= ($old['employment_type']??'')==='contract'?'selected':'' ?>>Contract</option>
                <option value="intern"    <?= ($old['employment_type']??'')==='intern'?'selected':'' ?>>Intern</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Status</label>
              <select name="status" class="form-control">
                <option value="active"   <?= ($old['status']??'active')==='active'?'selected':'' ?>>Active</option>
                <option value="inactive" <?= ($old['status']??'')==='inactive'?'selected':'' ?>>Inactive</option>
              </select>
            </div>
          </div>
        </div>
      </div>

      <!-- Bank Info -->
      <div class="card mb-4 animate-fadeUp">
        <div class="card-header"><div class="card-title">🏦 Bank Details</div></div>
        <div class="card-body">
          <div class="form-row cols-3">
            <div class="form-group">
              <label class="form-label">Bank Name</label>
              <input type="text" name="bank_name" class="form-control" value="<?= sanitize($old['bank_name']??'') ?>" placeholder="SBI / HDFC..."/>
            </div>
            <div class="form-group">
              <label class="form-label">Account Number</label>
              <input type="text" name="bank_account" class="form-control" value="<?= sanitize($old['bank_account']??'') ?>" placeholder="1234567890"/>
            </div>
            <div class="form-group">
              <label class="form-label">IFSC Code</label>
              <input type="text" name="ifsc" class="form-control" value="<?= sanitize($old['ifsc']??'') ?>" placeholder="SBIN0001234"/>
            </div>
          </div>
        </div>
      </div>

      <!-- Salary Structure -->
      <div class="card mb-4 animate-fadeUp">
        <div class="card-header"><div class="card-title">💰 Salary Structure (Optional)</div></div>
        <div class="card-body">
          <div class="form-row cols-3">
            <?php foreach([['basic','Basic Salary'],['hra','HRA'],['da','DA'],['ta','Transport'],['medical','Medical'],['other_allow','Other Allowance'],['tds','TDS Deduction']] as $f): ?>
            <div class="form-group">
              <label class="form-label"><?= $f[1] ?></label>
              <div class="input-icon-wrap"><span class="input-icon">₹</span>
                <input type="number" name="<?= $f[0] ?>" class="form-control" value="<?= $old[$f[0]]??0 ?>" min="0" step="0.01" onchange="calcNet()"/>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <div style="padding:14px;background:rgba(46,160,67,.08);border:1px solid rgba(46,160,67,.2);border-radius:8px;margin-top:8px;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <div><div class="text-sm text-muted">Estimated Net Salary</div><div id="netDisplay" style="font-family:'Clash Display',sans-serif;font-size:22px;font-weight:700;color:var(--green);">₹0.00</div></div>
              <div class="text-sm text-muted">PF (12%) + ESI auto calculated</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Login Account -->
      <div class="card mb-4 animate-fadeUp">
        <div class="card-header"><div class="card-title">🔐 Login Account</div></div>
        <div class="card-body">
          <div class="form-row cols-2">
            <div class="form-group">
              <label class="form-label">Login Password</label>
              <div class="input-icon-wrap"><span class="input-icon">🔒</span>
                <input type="password" name="login_password" class="form-control" placeholder="Leave blank to create later"/>
              </div>
              <div class="form-hint">Employee will use their email + this password to login</div>
            </div>
          </div>
        </div>
      </div>

      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary btn-lg">✅ Add Employee</button>
        <a href="index.php" class="btn btn-secondary btn-lg">✕ Cancel</a>
      </div>
    </form>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
const allDesig = <?= json_encode($designations) ?>;
function loadDesignations(deptId) {
    const sel = document.getElementById('desigSelect');
    sel.innerHTML = '<option value="">Select Designation</option>';
    allDesig.filter(d => d.department_id == deptId).forEach(d => {
        sel.innerHTML += `<option value="${d.id}">${d.title}</option>`;
    });
}
function calcNet() {
    const basic=+document.querySelector('[name=basic]').value||0;
    const hra  =+document.querySelector('[name=hra]').value||0;
    const da   =+document.querySelector('[name=da]').value||0;
    const ta   =+document.querySelector('[name=ta]').value||0;
    const med  =+document.querySelector('[name=medical]').value||0;
    const other=+document.querySelector('[name=other_allow]').value||0;
    const tds  =+document.querySelector('[name=tds]').value||0;
    const gross = basic+hra+da+ta+med+other;
    const pf    = basic * 0.12;
    const esi   = gross <= 21000 ? gross * 0.0075 : 0;
    const net   = gross - pf - esi - tds;
    document.getElementById('netDisplay').textContent = '₹' + net.toLocaleString('en-IN',{minimumFractionDigits:2});
}
</script>
</body></html>
