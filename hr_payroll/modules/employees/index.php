<?php
require_once '../../includes/config.php';
noCache(); requireLogin(); requireRole(['admin']);

$search = trim($_GET['search'] ?? '');
$dept_filter = $_GET['dept'] ?? '';
$status_filter = $_GET['status'] ?? 'active';
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 15;

$where = ['1=1'];
$params = [];
if ($search) { $where[] = "(e.first_name LIKE ? OR e.last_name LIKE ? OR e.emp_code LIKE ? OR e.email LIKE ?)"; $s="%$search%"; $params=array_merge($params,[$s,$s,$s,$s]); }
if ($dept_filter) { $where[] = "e.department_id=?"; $params[]=$dept_filter; }
if ($status_filter) { $where[] = "e.status=?"; $params[]=$status_filter; }

$where_sql = implode(' AND ', $where);
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM employees e WHERE $where_sql");
$count_stmt->execute($params); $total = $count_stmt->fetchColumn();
$pg = paginate($total, $per_page, $page);

$stmt = $pdo->prepare("SELECT e.*,d.name as dept_name,des.title as designation FROM employees e LEFT JOIN departments d ON e.department_id=d.id LEFT JOIN designations des ON e.designation_id=des.id WHERE $where_sql ORDER BY e.created_at DESC LIMIT $per_page OFFSET {$pg['offset']}");
$stmt->execute($params); $employees = $stmt->fetchAll();

$departments = $pdo->query("SELECT id,name FROM departments WHERE status='active' ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Employees — HRMatrix</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
</head>
<body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <a href="../admin/dashboard.php" class="nav-item"><span class="icon">📊</span> Dashboard</a>
    <a href="index.php" class="nav-item active"><span class="icon">👥</span> Employees</a>
    <a href="../modules/departments/index.php" class="nav-item"><span class="icon">🏗️</span> Departments</a>
    <div class="nav-section-label">Payroll</div>
    <a href="../modules/payroll/index.php" class="nav-item"><span class="icon">💰</span> Payroll</a>
    <div class="nav-section-label">HR</div>
    <a href="../modules/attendance/index.php" class="nav-item"><span class="icon">🕐</span> Attendance</a>
    <a href="../modules/leave/index.php" class="nav-item"><span class="icon">📅</span> Leaves</a>
    <a href="../modules/reports/index.php" class="nav-item"><span class="icon">📈</span> Reports</a>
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
      <div><div class="topbar-title">Employees</div><div class="topbar-sub"><?= $total ?> total records</div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="add.php" class="btn btn-primary btn-sm">➕ Add Employee</a>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">🚪 Logout</a>
    </div>
  </div>
  <div class="content">
    <?= showFlash() ?>
    <!-- Filters -->
    <div class="card mb-4 animate-fadeUp">
      <div class="card-body" style="padding:14px 18px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
          <div style="flex:1;min-width:200px;">
            <label class="form-label">Search</label>
            <div class="input-icon-wrap"><span class="input-icon">🔍</span>
              <input type="text" name="search" class="form-control" placeholder="Name, code, email..." value="<?= sanitize($search) ?>"/>
            </div>
          </div>
          <div style="min-width:160px;">
            <label class="form-label">Department</label>
            <select name="dept" class="form-control">
              <option value="">All Departments</option>
              <?php foreach($departments as $d): ?>
              <option value="<?= $d['id'] ?>" <?= $dept_filter==$d['id']?'selected':'' ?>><?= sanitize($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div style="min-width:130px;">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
              <option value="">All</option>
              <option value="active"     <?= $status_filter==='active'?'selected':'' ?>>Active</option>
              <option value="inactive"   <?= $status_filter==='inactive'?'selected':'' ?>>Inactive</option>
              <option value="terminated" <?= $status_filter==='terminated'?'selected':'' ?>>Terminated</option>
            </select>
          </div>
          <div style="display:flex;gap:8px;">
            <button type="submit" class="btn btn-primary">🔍 Search</button>
            <a href="index.php" class="btn btn-secondary">✕ Clear</a>
          </div>
        </form>
      </div>
    </div>
    <!-- Table -->
    <div class="card animate-fadeUp">
      <div class="card-header">
        <div class="card-title">👥 Employee List</div>
        <span class="text-mono text-sm text-muted"><?= $total ?> records</span>
      </div>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Employee</th><th>Emp Code</th><th>Department</th><th>Designation</th>
              <th>Phone</th><th>Join Date</th><th>Type</th><th>Status</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if(empty($employees)): ?>
            <tr><td colspan="9"><div class="empty-state"><div class="empty-icon">👥</div><p>No employees found. <a href="add.php" style="color:var(--accent);">Add Employee →</a></p></div></td></tr>
            <?php else: foreach($employees as $e): ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <div class="avatar avatar-sm" style="background:var(--accent);color:#fff;font-size:11px;"><?= getInitials($e['first_name'].' '.$e['last_name']) ?></div>
                  <div>
                    <div style="font-weight:600;font-size:13px;"><?= sanitize($e['first_name'].' '.$e['last_name']) ?></div>
                    <div class="text-sm text-muted"><?= sanitize($e['email']) ?></div>
                  </div>
                </div>
              </td>
              <td class="text-mono text-sm"><?= sanitize($e['emp_code']) ?></td>
              <td class="text-sm"><?= sanitize($e['dept_name']??'—') ?></td>
              <td class="text-sm"><?= sanitize($e['designation']??'—') ?></td>
              <td class="text-mono text-sm"><?= sanitize($e['phone']??'—') ?></td>
              <td class="text-mono text-sm"><?= formatDate($e['join_date']) ?></td>
              <td><span class="badge badge-active" style="font-size:10px;"><?= str_replace('_',' ',ucfirst($e['employment_type'])) ?></span></td>
              <td><span class="badge badge-<?= $e['status'] ?>"><?= ucfirst($e['status']) ?></span></td>
              <td>
                <div style="display:flex;gap:6px;">
                  <a href="view.php?id=<?= $e['id'] ?>"   class="btn btn-secondary btn-sm" title="View">👁️</a>
                  <a href="edit.php?id=<?= $e['id'] ?>"   class="btn btn-secondary btn-sm" title="Edit">✏️</a>
                  <a href="delete.php?id=<?= $e['id'] ?>" class="btn btn-danger    btn-sm" title="Delete" onclick="return confirmDelete('Delete <?= sanitize($e['first_name']) ?>?')">🗑️</a>
                </div>
              </td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
      <!-- Pagination -->
      <?php if($pg['total_pages'] > 1): ?>
      <div class="card-footer">
        <div class="pagination">
          <?php if($pg['has_prev']): ?><a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&dept=<?= $dept_filter ?>&status=<?= $status_filter ?>" class="page-btn">← Prev</a><?php endif; ?>
          <?php for($i=max(1,$page-2); $i<=min($pg['total_pages'],$page+2); $i++): ?>
          <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&dept=<?= $dept_filter ?>&status=<?= $status_filter ?>" class="page-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
          <?php endfor; ?>
          <?php if($pg['has_next']): ?><a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&dept=<?= $dept_filter ?>&status=<?= $status_filter ?>" class="page-btn">Next →</a><?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body></html>
