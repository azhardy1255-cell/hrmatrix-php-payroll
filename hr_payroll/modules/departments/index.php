<?php
require_once '../../includes/config.php';
noCache(); requireLogin(); requireRole(['admin']);

// Add department
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='add') {
    if (!verifyCSRF($_POST['csrf_token']??'')) { setFlash('error','Invalid request.'); header('Location: index.php'); exit; }
    $name = trim($_POST['name']??''); $code = strtoupper(trim($_POST['code']??'')); $desc = trim($_POST['description']??'');
    if ($name && $code) {
        try {
            $pdo->prepare("INSERT INTO departments (name,code,description) VALUES (?,?,?)")->execute([$name,$code,$desc]);
            setFlash('success','Department "'.$name.'" added!');
        } catch(Exception $e) { setFlash('error','Code already exists. Use a unique code.'); }
    } else { setFlash('error','Name and Code are required.'); }
    header('Location: index.php'); exit;
}

// Delete department
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $emp_count = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE department_id=? AND status='active'");
    $emp_count->execute([$id]); $emp_count=$emp_count->fetchColumn();
    if ($emp_count > 0) { setFlash('error','Cannot delete — '.$emp_count.' active employees in this department.'); }
    else { $pdo->prepare("DELETE FROM departments WHERE id=?")->execute([$id]); setFlash('success','Department deleted.'); }
    header('Location: index.php'); exit;
}

$departments = $pdo->query("
    SELECT d.*, COUNT(e.id) as emp_count
    FROM departments d
    LEFT JOIN employees e ON e.department_id=d.id AND e.status='active'
    GROUP BY d.id ORDER BY d.name
")->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Departments — HRMatrix</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
</head><body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <a href="../../admin/dashboard.php" class="nav-item"><span class="icon">📊</span> Dashboard</a>
    <a href="../employees/index.php"    class="nav-item"><span class="icon">👥</span> Employees</a>
    <a href="index.php"                 class="nav-item active"><span class="icon">🏗️</span> Departments</a>
    <div class="nav-section-label">Payroll</div>
    <a href="../payroll/index.php"      class="nav-item"><span class="icon">💰</span> Payroll</a>
    <div class="nav-section-label">HR</div>
    <a href="../attendance/index.php"   class="nav-item"><span class="icon">🕐</span> Attendance</a>
    <a href="../leave/index.php"        class="nav-item"><span class="icon">📅</span> Leaves</a>
    <a href="../reports/index.php"      class="nav-item"><span class="icon">📈</span> Reports</a>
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
      <div><div class="topbar-title">Departments</div><div class="topbar-sub"><?= count($departments) ?> departments</div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">🚪 Logout</a>
    </div>
  </div>

  <div class="content">
    <?= showFlash() ?>
    <div class="grid-main-side">
      <!-- Department List -->
      <div class="card animate-fadeUp">
        <div class="card-header"><div class="card-title">🏗️ All Departments</div></div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Department</th><th>Code</th><th>Employees</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php if(empty($departments)): ?>
              <tr><td colspan="5"><div class="empty-state"><div class="empty-icon">🏗️</div><p>No departments yet.</p></div></td></tr>
              <?php else: foreach($departments as $d): ?>
              <tr>
                <td>
                  <div style="font-weight:600;font-size:13px;"><?= sanitize($d['name']) ?></div>
                  <?php if($d['description']): ?><div class="text-sm text-muted"><?= sanitize(mb_substr($d['description'],0,50)) ?></div><?php endif; ?>
                </td>
                <td><span class="badge badge-active"><?= sanitize($d['code']) ?></span></td>
                <td style="font-weight:600;text-align:center;"><?= $d['emp_count'] ?></td>
                <td><span class="badge badge-<?= $d['status'] ?>"><?= ucfirst($d['status']) ?></span></td>
                <td>
                  <a href="?delete=<?= $d['id'] ?>" class="btn btn-danger btn-sm"
                     onclick="return confirmDelete('Delete <?= sanitize($d['name']) ?>?')">🗑️</a>
                </td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Add Department -->
      <div class="card animate-fadeUp">
        <div class="card-header"><div class="card-title">➕ Add Department</div></div>
        <div class="card-body">
          <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add"/>
            <div class="form-group">
              <label class="form-label">Department Name <span style="color:var(--accent)">*</span></label>
              <input type="text" name="name" class="form-control" placeholder="e.g. Marketing" required/>
            </div>
            <div class="form-group">
              <label class="form-label">Code <span style="color:var(--accent)">*</span></label>
              <input type="text" name="code" class="form-control" placeholder="e.g. MKT" maxlength="10" required/>
              <div class="form-hint">Short unique code (uppercase)</div>
            </div>
            <div class="form-group">
              <label class="form-label">Description</label>
              <textarea name="description" class="form-control" rows="3" placeholder="Brief description..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-block">➕ Add Department</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body></html>
