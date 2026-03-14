<?php
require_once '../includes/config.php';
noCache(); requireLogin(); requireRole(['employee','hr']);
$emp_id = $_SESSION['user']['employee_id'];
$leave_types = $pdo->query("SELECT * FROM leave_types WHERE status='active'")->fetchAll();
$my_leaves = $pdo->prepare("SELECT l.*,lt.name as type_name FROM leaves l JOIN leave_types lt ON l.leave_type_id=lt.id WHERE l.employee_id=? ORDER BY l.created_at DESC LIMIT 20");
$my_leaves->execute([$emp_id]); $my_leaves=$my_leaves->fetchAll();

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verifyCSRF($_POST['csrf_token']??'')){setFlash('error','Invalid request.');header('Location: leave.php');exit;}
    $from=$_POST['from_date']; $to=$_POST['to_date'];
    $days=max(1,(int)((strtotime($to)-strtotime($from))/86400)+1);
    $pdo->prepare("INSERT INTO leaves (employee_id,leave_type_id,from_date,to_date,days,reason,status) VALUES (?,?,?,?,?,?,'pending')")
        ->execute([$emp_id,$_POST['leave_type_id'],$from,$to,$days,trim($_POST['reason']??'')]);
    setFlash('success','Leave request submitted!');
    header('Location: leave.php'); exit;
}
$role=currentRole();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Apply Leave — HRMatrix</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/></head>
<body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">My Portal</div>
    <a href="dashboard.php" class="nav-item"><span class="icon">📊</span> Dashboard</a>
    <a href="attendance.php" class="nav-item"><span class="icon">📸</span> Mark Attendance</a>
    <a href="my_attendance.php" class="nav-item"><span class="icon">📅</span> My Attendance</a>
    <a href="payslip.php" class="nav-item"><span class="icon">💰</span> My Payslips</a>
    <a href="leave.php" class="nav-item active"><span class="icon">🏖️</span> Apply Leave</a>
    <a href="profile.php" class="nav-item"><span class="icon">👤</span> My Profile</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar"><?= $role==='hr'?'👔':'👤' ?></div>
      <div class="user-info"><div class="user-name"><?= sanitize($_SESSION['name']) ?></div><div class="user-role"><?= strtoupper($role) ?></div></div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-btn" onclick="return confirm('Logout?')">🚪</a>
    </div>
  </div>
</aside>
<div class="main">
  <div class="topbar">
    <div class="topbar-left"><button class="menu-btn" onclick="toggleSidebar()">☰</button>
      <div><div class="topbar-title">Apply for Leave</div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">🚪 Logout</a>
    </div>
  </div>
  <div class="content">
    <?= showFlash() ?>
    <div class="grid-main-side">
      <div>
        <div class="card animate-fadeUp mb-4">
          <div class="card-header"><div class="card-title">🏖️ New Leave Request</div></div>
          <div class="card-body">
            <form method="POST">
              <?= csrfField() ?>
              <div class="form-row cols-2">
                <div class="form-group">
                  <label class="form-label">Leave Type <span style="color:var(--accent)">*</span></label>
                  <select name="leave_type_id" class="form-control" required>
                    <option value="">Select Type</option>
                    <?php foreach($leave_types as $lt): ?>
                    <option value="<?= $lt['id'] ?>"><?= sanitize($lt['name']) ?> (<?= sanitize($lt['code']) ?>)</option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
              <div class="form-row cols-2">
                <div class="form-group">
                  <label class="form-label">From Date <span style="color:var(--accent)">*</span></label>
                  <input type="date" name="from_date" class="form-control" min="<?= date('Y-m-d') ?>" required/>
                </div>
                <div class="form-group">
                  <label class="form-label">To Date <span style="color:var(--accent)">*</span></label>
                  <input type="date" name="to_date" class="form-control" min="<?= date('Y-m-d') ?>" required/>
                </div>
              </div>
              <div class="form-group">
                <label class="form-label">Reason</label>
                <textarea name="reason" class="form-control" rows="3" placeholder="Reason for leave..."></textarea>
              </div>
              <button type="submit" class="btn btn-primary btn-lg btn-block">✅ Submit Leave Request</button>
            </form>
          </div>
        </div>
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">📋 My Leave History</div></div>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Status</th></tr></thead>
              <tbody>
                <?php if(empty($my_leaves)): ?>
                <tr><td colspan="5"><div class="empty-state"><div class="empty-icon">🏖️</div><p>No leave requests yet.</p></div></td></tr>
                <?php else: foreach($my_leaves as $l): ?>
                <tr>
                  <td style="font-weight:600;"><?= sanitize($l['type_name']) ?></td>
                  <td class="text-mono text-sm"><?= formatDate($l['from_date']) ?></td>
                  <td class="text-mono text-sm"><?= formatDate($l['to_date']) ?></td>
                  <td class="text-mono"><?= $l['days'] ?></td>
                  <td><span class="badge badge-<?= $l['status'] ?>"><?= ucfirst($l['status']) ?></span></td>
                </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <div>
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">📊 Leave Policy</div></div>
          <div class="card-body">
            <?php foreach($leave_types as $lt): ?>
            <div style="padding:10px 0;border-bottom:1px solid rgba(48,54,61,.3);">
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <div style="font-weight:600;font-size:13px;"><?= sanitize($lt['name']) ?></div>
                <span class="badge badge-active"><?= $lt['days_allowed']?$lt['days_allowed'].' days':'Unlimited' ?></span>
              </div>
              <div class="text-mono text-sm text-muted mt-1"><?= sanitize($lt['code']) ?><?= $lt['carry_forward']?' · Carry Forward':'' ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body></html>
