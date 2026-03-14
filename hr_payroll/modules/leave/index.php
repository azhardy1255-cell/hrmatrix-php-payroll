<?php
require_once '../../includes/config.php';
noCache(); requireLogin(); requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { setFlash('error','Invalid request.'); header('Location: index.php'); exit; }
    $id = (int)($_POST['leave_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $remark = trim($_POST['remark'] ?? '');
    if ($id && in_array($action, ['approved','rejected'])) {
        $pdo->prepare("UPDATE leaves SET status=?, approved_by=?, approved_at=NOW(), remarks=? WHERE id=?")
            ->execute([$action, currentUserId(), $remark, $id]);
        logActivity(ucfirst($action).' Leave', 'Leave');
        setFlash('success', 'Leave '.$action.' successfully!');
    }
    header('Location: index.php'); exit;
}

$status_filter = $_GET['status'] ?? '';
$month_filter  = $_GET['month']  ?? '';
$year_filter   = (int)($_GET['year'] ?? date('Y'));
$page = max(1,(int)($_GET['page']??1));
$per_page = 15;

$where = ['1=1']; $params = [];
if ($status_filter) { $where[] = 'l.status=?';         $params[] = $status_filter; }
if ($month_filter)  { $where[] = 'MONTH(l.from_date)=?'; $params[] = $month_filter; }
if ($year_filter)   { $where[] = 'YEAR(l.from_date)=?';  $params[] = $year_filter; }
$w = implode(' AND ', $where);

$total = $pdo->prepare("SELECT COUNT(*) FROM leaves l WHERE $w");
$total->execute($params); $total = $total->fetchColumn();
$pg = paginate($total, $per_page, $page);

$leaves = $pdo->prepare("
    SELECT l.*, lt.name as leave_type, lt.code,
           CONCAT(e.first_name,' ',e.last_name) as emp_name, e.emp_code, d.name as dept_name
    FROM leaves l
    JOIN employees e ON l.employee_id=e.id
    JOIN leave_types lt ON l.leave_type_id=lt.id
    LEFT JOIN departments d ON e.department_id=d.id
    WHERE $w ORDER BY FIELD(l.status,'pending','approved','rejected','cancelled'), l.created_at DESC
    LIMIT $per_page OFFSET {$pg['offset']}
");
$leaves->execute($params); $leaves = $leaves->fetchAll();

$counts_raw = $pdo->query("SELECT status, COUNT(*) as cnt FROM leaves WHERE YEAR(from_date)=".date('Y')." GROUP BY status")->fetchAll();
$counts = [];
foreach($counts_raw as $c) $counts[$c['status']] = $c['cnt'];
$pending_count = $counts['pending'] ?? 0;
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Leave Management — HRMatrix</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
<style>
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);z-index:1000;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:28px;width:100%;max-width:420px;animation:fadeUp .2s ease;}
</style>
</head><body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Main</div>
    <a href="../../admin/dashboard.php" class="nav-item"><span class="icon">📊</span> Dashboard</a>
    <a href="../employees/index.php"    class="nav-item"><span class="icon">👥</span> Employees</a>
    <a href="../departments/index.php"  class="nav-item"><span class="icon">🏗️</span> Departments</a>
    <div class="nav-section-label">Payroll</div>
    <a href="../payroll/index.php"      class="nav-item"><span class="icon">💰</span> Payroll</a>
    <div class="nav-section-label">HR</div>
    <a href="../attendance/index.php"   class="nav-item"><span class="icon">🕐</span> Attendance</a>
    <a href="index.php"                 class="nav-item active"><span class="icon">📅</span> Leaves <?php if($pending_count>0): ?><span class="nav-badge"><?= $pending_count ?></span><?php endif; ?></a>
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
    <div class="topbar-left">
      <button class="menu-btn" onclick="toggleSidebar()">☰</button>
      <div><div class="topbar-title">Leave Management</div><div class="topbar-sub"><?= $total ?> total requests</div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">🚪 Logout</a>
    </div>
  </div>

  <div class="content">
    <?= showFlash() ?>

    <!-- Stats -->
    <div class="stats-grid mb-4">
      <div class="stat-card gold"><div class="stat-top"><div class="stat-label">Pending</div><div class="stat-icon">⏳</div></div><div class="stat-value"><?= $counts['pending']??0 ?></div><div class="stat-sub">Need approval</div></div>
      <div class="stat-card green"><div class="stat-top"><div class="stat-label">Approved</div><div class="stat-icon">✅</div></div><div class="stat-value"><?= $counts['approved']??0 ?></div><div class="stat-sub">This year</div></div>
      <div class="stat-card red"><div class="stat-top"><div class="stat-label">Rejected</div><div class="stat-icon">❌</div></div><div class="stat-value"><?= $counts['rejected']??0 ?></div><div class="stat-sub">This year</div></div>
      <div class="stat-card blue"><div class="stat-top"><div class="stat-label">Total</div><div class="stat-icon">📅</div></div><div class="stat-value"><?= array_sum($counts) ?></div><div class="stat-sub">All requests</div></div>
    </div>

    <!-- Filters -->
    <div class="card mb-4 animate-fadeUp">
      <div class="card-body" style="padding:12px 16px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
          <div><label class="form-label">Status</label>
            <select name="status" class="form-control">
              <option value="">All</option>
              <option value="pending"  <?= $status_filter==='pending'?'selected':'' ?>>⏳ Pending</option>
              <option value="approved" <?= $status_filter==='approved'?'selected':'' ?>>✅ Approved</option>
              <option value="rejected" <?= $status_filter==='rejected'?'selected':'' ?>>❌ Rejected</option>
            </select>
          </div>
          <div><label class="form-label">Month</label>
            <select name="month" class="form-control">
              <option value="">All Months</option>
              <?php for($m=1;$m<=12;$m++): ?>
              <option value="<?= $m ?>" <?= $month_filter==$m?'selected':'' ?>><?= monthName($m) ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div><label class="form-label">Year</label>
            <select name="year" class="form-control">
              <?php for($y=date('Y');$y>=date('Y')-2;$y--): ?>
              <option value="<?= $y ?>" <?= $year_filter==$y?'selected':'' ?>><?= $y ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-primary">🔍 Filter</button>
          <a href="index.php" class="btn btn-secondary">✕ Clear</a>
        </form>
      </div>
    </div>

    <!-- Table -->
    <div class="card animate-fadeUp">
      <div class="card-header">
        <div class="card-title">📋 All Leave Requests</div>
        <?php if($pending_count>0): ?><span style="color:var(--gold);font-size:12px;">⚠️ <?= $pending_count ?> pending</span><?php endif; ?>
      </div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Employee</th><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Reason</th><th>Applied</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
            <?php if(empty($leaves)): ?>
            <tr><td colspan="9"><div class="empty-state"><div class="empty-icon">📅</div><p>No leave requests found.</p></div></td></tr>
            <?php else: foreach($leaves as $l): ?>
            <tr>
              <td>
                <div style="font-weight:600;font-size:13px;"><?= sanitize($l['emp_name']) ?></div>
                <div class="text-mono text-sm text-muted"><?= sanitize($l['emp_code']) ?></div>
              </td>
              <td>
                <span class="badge badge-active"><?= sanitize($l['code']) ?></span>
                <div class="text-sm text-muted mt-1"><?= sanitize($l['leave_type']) ?></div>
              </td>
              <td class="text-mono text-sm"><?= formatDate($l['from_date'],'d M Y') ?></td>
              <td class="text-mono text-sm"><?= formatDate($l['to_date'],'d M Y') ?></td>
              <td style="font-weight:700;text-align:center;"><?= $l['days'] ?></td>
              <td style="font-size:12px;color:var(--ink2);max-width:140px;"><?= sanitize(mb_substr($l['reason']??'—',0,50)) ?></td>
              <td class="text-mono text-sm text-muted"><?= formatDate($l['created_at'],'d M') ?></td>
              <td><span class="badge badge-<?= $l['status'] ?>"><?= ucfirst($l['status']) ?></span></td>
              <td>
                <?php if($l['status']==='pending'): ?>
                <div style="display:flex;gap:5px;">
                  <button onclick="openModal(<?= $l['id'] ?>,'approved','<?= addslashes(sanitize($l['emp_name'])) ?>')" class="btn btn-success btn-sm">✅</button>
                  <button onclick="openModal(<?= $l['id'] ?>,'rejected','<?= addslashes(sanitize($l['emp_name'])) ?>')" class="btn btn-danger  btn-sm">❌</button>
                </div>
                <?php else: ?>
                <span class="text-muted text-sm"><?= $l['approved_at'] ? formatDate($l['approved_at'],'d M') : '—' ?></span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
      <?php if($pg['total_pages']>1): ?>
      <div class="card-footer">
        <div class="pagination">
          <?php if($pg['has_prev']): ?><a href="?page=<?= $page-1 ?>&status=<?= $status_filter ?>&month=<?= $month_filter ?>&year=<?= $year_filter ?>" class="page-btn">← Prev</a><?php endif; ?>
          <?php for($i=max(1,$page-2);$i<=min($pg['total_pages'],$page+2);$i++): ?>
          <a href="?page=<?= $i ?>&status=<?= $status_filter ?>&month=<?= $month_filter ?>&year=<?= $year_filter ?>" class="page-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
          <?php endfor; ?>
          <?php if($pg['has_next']): ?><a href="?page=<?= $page+1 ?>&status=<?= $status_filter ?>&month=<?= $month_filter ?>&year=<?= $year_filter ?>" class="page-btn">Next →</a><?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Modal -->
<div class="modal-overlay" id="modal">
  <div class="modal">
    <div style="font-family:'Clash Display',sans-serif;font-size:18px;font-weight:700;margin-bottom:16px;" id="modalTitle">Confirm</div>
    <form method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="leave_id" id="modalLeaveId"/>
      <input type="hidden" name="action"   id="modalAction"/>
      <div class="form-group">
        <label class="form-label">Remark (optional)</label>
        <textarea name="remark" class="form-control" rows="3" placeholder="Add a note..."></textarea>
      </div>
      <div style="display:flex;gap:10px;margin-top:12px;">
        <button type="submit" class="btn btn-primary" id="modalBtn">Confirm</button>
        <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
function openModal(id, action, name) {
    document.getElementById('modalLeaveId').value = id;
    document.getElementById('modalAction').value  = action;
    document.getElementById('modalTitle').textContent = (action==='approved'?'✅ Approve':'❌ Reject')+' — '+name;
    document.getElementById('modalBtn').className = 'btn '+(action==='approved'?'btn-success':'btn-danger');
    document.getElementById('modalBtn').textContent = action==='approved'?'✅ Approve':'❌ Reject';
    document.getElementById('modal').classList.add('open');
}
function closeModal() { document.getElementById('modal').classList.remove('open'); }
document.getElementById('modal').addEventListener('click', e => { if(e.target===document.getElementById('modal')) closeModal(); });
</script>
</body></html>
