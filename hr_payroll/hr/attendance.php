<?php
require_once '../includes/config.php';
noCache(); requireLogin(); requireRole(['employee']);

$emp_id = $_SESSION['user']['employee_id'];
$today  = date('Y-m-d');
$now    = date('H:i:s');

// Check today's attendance
$att = $pdo->prepare("SELECT * FROM attendance WHERE employee_id=? AND date=?");
$att->execute([$emp_id, $today]); $att = $att->fetch();

// Handle form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
        setFlash('error','Invalid request.'); header('Location: attendance.php'); exit;
    }

    $action   = $_POST['action'] ?? '';
    $photo_b64 = $_POST['photo_data'] ?? '';

    // Save photo from base64
    $photo_file = null;
    if ($photo_b64 && str_contains($photo_b64, ',')) {
        $data = base64_decode(explode(',', $photo_b64)[1]);
        $filename = 'att_'.$emp_id.'_'.date('Ymd_His').'.jpg';
        if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
        file_put_contents(UPLOAD_PATH.$filename, $data);
        $photo_file = $filename;
    }

    if ($action === 'checkin' && !$att) {
        $pdo->prepare("INSERT INTO attendance (employee_id,date,check_in,status,late,remarks) VALUES (?,?,?,?,?,?)")
            ->execute([
                $emp_id, $today, $now, 'present',
                ($now > '09:15:00') ? 1 : 0,
                $photo_file ? 'Photo: '.$photo_file : ''
            ]);
        setFlash('success', 'Check-in marked at '.date('h:i A').' ✅');

    } elseif ($action === 'checkout' && $att && !$att['check_out']) {
        // Calculate hours
        $hours = round((strtotime($now) - strtotime($att['check_in'])) / 3600, 2);
        $pdo->prepare("UPDATE attendance SET check_out=?, total_hours=? WHERE id=?")
            ->execute([$now, $hours, $att['id']]);
        setFlash('success', 'Check-out marked at '.date('h:i A').'. Total: '.$hours.' hrs ✅');
    }

    logActivity($action === 'checkin' ? 'Check-In' : 'Check-Out', 'Attendance');
    header('Location: attendance.php'); exit;
}

// Last 7 days attendance
$recent = $pdo->prepare("SELECT * FROM attendance WHERE employee_id=? ORDER BY date DESC LIMIT 7");
$recent->execute([$emp_id]); $recent = $recent->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Mark Attendance — HRMatrix</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
  <style>
    .camera-box {
      background: var(--surface2); border: 2px dashed var(--border);
      border-radius: 14px; overflow: hidden;
      aspect-ratio: 4/3; max-width: 480px; margin: 0 auto;
      position: relative; display: flex; align-items: center; justify-content: center;
    }
    .camera-box video, .camera-box canvas { width:100%; height:100%; object-fit:cover; border-radius:12px; }
    .camera-box canvas { display:none; }
    .camera-overlay {
      position: absolute; inset: 0;
      display: flex; align-items: center; justify-content: center;
      flex-direction: column; gap: 12px;
      background: rgba(13,17,23,.7);
    }
    .capture-ring {
      width: 80px; height: 80px; border-radius: 50%;
      border: 3px solid var(--accent);
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; transition: all .2s;
      background: rgba(200,75,47,.15);
      font-size: 32px;
    }
    .capture-ring:hover { background: var(--accent); transform: scale(1.05); }
    .status-ring {
      position: absolute; top: 14px; right: 14px;
      display: flex; align-items: center; gap: 6px;
      background: rgba(13,17,23,.8); padding: 6px 12px;
      border-radius: 999px; font-size: 12px; font-family: 'DM Mono', monospace;
    }
    .live-dot { width:8px; height:8px; border-radius:50%; background:var(--accent); animation:pulse 1.5s infinite; }
    @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.3} }
    .preview-photo { width:100%; height:100%; object-fit:cover; border-radius:12px; display:none; }
    .time-display {
      font-family:'Clash Display',sans-serif; font-size:48px; font-weight:700;
      text-align:center; color:var(--ink); letter-spacing:-2px; line-height:1;
    }
    .date-display { font-family:'DM Mono',monospace; font-size:12px; color:var(--ink2); text-align:center; letter-spacing:1px; }
  </style>
</head>
<body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">My Portal</div>
    <a href="dashboard.php"     class="nav-item"><span class="icon">📊</span> Dashboard</a>
    <a href="attendance.php"    class="nav-item active"><span class="icon">📸</span> Mark Attendance</a>
    <a href="my_attendance.php" class="nav-item"><span class="icon">📅</span> My Attendance</a>
    <a href="payslip.php"       class="nav-item"><span class="icon">💰</span> My Payslips</a>
    <a href="leave.php"         class="nav-item"><span class="icon">🏖️</span> Apply Leave</a>
    <a href="profile.php"       class="nav-item"><span class="icon">👤</span> My Profile</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar">👤</div>
      <div class="user-info">
        <div class="user-name"><?= sanitize($_SESSION['name']) ?></div>
        <div class="user-role">EMPLOYEE</div>
      </div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-btn" onclick="return confirm('Logout?')">🚪</a>
    </div>
  </div>
</aside>

<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <button class="menu-btn" onclick="toggleSidebar()">☰</button>
      <div><div class="topbar-title">Mark Attendance</div><div class="topbar-sub">Photo verification required</div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">🚪 Logout</a>
    </div>
  </div>

  <div class="content">
    <?= showFlash() ?>

    <div class="grid-main-side">

      <!-- Camera Section -->
      <div class="card animate-fadeUp">
        <div class="card-header">
          <div class="card-title">📸 Camera Attendance</div>
          <div style="font-family:'DM Mono',monospace;font-size:11px;color:var(--ink2);"><?= date('d M Y') ?></div>
        </div>
        <div class="card-body">

          <!-- Time Display -->
          <div style="text-align:center;margin-bottom:20px;">
            <div class="time-display" id="bigClock">--:--:--</div>
            <div class="date-display mt-1"><?= strtoupper(date('l, d F Y')) ?></div>
          </div>

          <?php if ($att && $att['check_out']): ?>
            <!-- Both marked -->
            <div style="text-align:center;padding:30px;background:rgba(46,160,67,.08);border:1px solid rgba(46,160,67,.2);border-radius:12px;">
              <div style="font-size:48px;margin-bottom:12px;">✅</div>
              <div style="font-family:'Clash Display',sans-serif;font-size:20px;font-weight:700;color:var(--green);">Attendance Complete!</div>
              <div class="text-muted mt-2">Check-in: <?= date('h:i A',strtotime($att['check_in'])) ?> &nbsp;|&nbsp; Check-out: <?= date('h:i A',strtotime($att['check_out'])) ?></div>
              <div class="text-muted mt-1">Total Hours: <strong><?= $att['total_hours'] ?> hrs</strong></div>
            </div>

          <?php elseif ($att && !$att['check_out']): ?>
            <!-- Check-in done, show checkout -->
            <div style="text-align:center;margin-bottom:16px;padding:14px;background:rgba(46,160,67,.08);border:1px solid rgba(46,160,67,.2);border-radius:10px;">
              <div class="text-green fw-bold">✅ Checked in at <?= date('h:i A',strtotime($att['check_in'])) ?></div>
              <?php if($att['late']): ?><div style="color:var(--gold);font-size:12px;margin-top:4px;">⚠️ Marked as Late</div><?php endif; ?>
            </div>

            <!-- Camera for checkout -->
            <div class="camera-box" id="cameraBox">
              <video id="video" autoplay playsinline></video>
              <canvas id="canvas"></canvas>
              <img id="previewPhoto" class="preview-photo"/>
              <div class="camera-overlay" id="cameraOverlay">
                <div style="color:#fff;font-size:14px;text-align:center;">Click to start camera<br><span style="font-size:12px;opacity:.6;">then capture photo to check-out</span></div>
              </div>
              <div class="status-ring" id="statusRing" style="display:none;"><div class="live-dot"></div> LIVE</div>
            </div>

            <div style="margin-top:16px;display:flex;flex-direction:column;gap:8px;max-width:480px;margin:16px auto 0;">
              <button onclick="startCamera()" class="btn btn-secondary btn-block" id="startBtn">📷 Start Camera</button>
              <button onclick="capturePhoto()" class="btn btn-success btn-block" id="captureBtn" style="display:none;">📸 Capture & Check Out</button>
              <button onclick="retakePhoto()" class="btn btn-secondary btn-block" id="retakeBtn" style="display:none;">🔄 Retake</button>
              <form id="checkoutForm" method="POST" style="display:none;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="checkout"/>
                <input type="hidden" name="photo_data" id="photoData"/>
                <button type="submit" class="btn btn-primary btn-block btn-lg">✅ Confirm Check Out</button>
              </form>
            </div>

          <?php else: ?>
            <!-- No check-in yet -->
            <div class="camera-box" id="cameraBox">
              <video id="video" autoplay playsinline></video>
              <canvas id="canvas"></canvas>
              <img id="previewPhoto" class="preview-photo"/>
              <div class="camera-overlay" id="cameraOverlay">
                <div class="capture-ring" onclick="startCamera()">📷</div>
                <div style="color:#fff;font-size:13px;text-align:center;">Tap to start camera<br><span style="font-size:11px;opacity:.6;">Photo required for check-in</span></div>
              </div>
              <div class="status-ring" id="statusRing" style="display:none;"><div class="live-dot"></div> LIVE</div>
            </div>

            <div style="max-width:480px;margin:16px auto 0;display:flex;flex-direction:column;gap:8px;">
              <button onclick="startCamera()" class="btn btn-secondary btn-block" id="startBtn">📷 Start Camera</button>
              <button onclick="capturePhoto()" class="btn btn-success btn-block" id="captureBtn" style="display:none;">📸 Capture Photo</button>
              <button onclick="retakePhoto()" class="btn btn-secondary btn-block" id="retakeBtn" style="display:none;">🔄 Retake</button>
              <form id="checkinForm" method="POST" style="display:none;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="checkin"/>
                <input type="hidden" name="photo_data" id="photoData"/>
                <button type="submit" class="btn btn-primary btn-block btn-lg">✅ Confirm Check In</button>
              </form>
            </div>
          <?php endif; ?>

        </div>
      </div>

      <!-- Right Side -->
      <div style="display:flex;flex-direction:column;gap:18px;">

        <!-- Today Status -->
        <div class="card animate-fadeUp">
          <div class="card-header"><div class="card-title">📊 Today's Status</div></div>
          <div class="card-body">
            <div style="display:flex;flex-direction:column;gap:8px;">
              <?php foreach([
                ['Check-In',  $att?($att['check_in']?date('h:i A',strtotime($att['check_in'])):'—'):'Not Marked', $att&&$att['check_in']?'green':'red'],
                ['Check-Out', $att?($att['check_out']?date('h:i A',strtotime($att['check_out'])):'Pending'):'—', $att&&$att['check_out']?'green':'gold'],
                ['Status',    $att?ucfirst($att['status']):'Absent', $att&&$att['status']==='present'?'green':'red'],
                ['Late',      $att?($att['late']?'Yes':'No'):'—', $att&&$att['late']?'red':'green'],
                ['Hours',     $att&&$att['total_hours']?$att['total_hours'].' hrs':'—', 'blue'],
              ] as $r): ?>
              <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid rgba(48,54,61,.3);">
                <span class="text-sm text-muted"><?= $r[0] ?></span>
                <span style="font-size:12px;font-weight:600;font-family:'DM Mono',monospace;" class="text-<?= $r[2] ?>"><?= $r[1] ?></span>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- Last 7 Days -->
        <div class="card animate-fadeUp">
          <div class="card-header">
            <div class="card-title">📅 Last 7 Days</div>
            <a href="my_attendance.php" class="btn btn-secondary btn-sm">View All</a>
          </div>
          <div class="card-body" style="padding-top:8px;">
            <?php if(empty($recent)): ?>
            <div class="empty-state"><div class="empty-icon">📅</div><p>No records yet.</p></div>
            <?php else: foreach($recent as $r): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid rgba(48,54,61,.3);">
              <div>
                <div style="font-size:13px;font-weight:600;"><?= formatDate($r['date'],'d M') ?></div>
                <div class="text-mono text-sm text-muted"><?= date('D',strtotime($r['date'])) ?></div>
              </div>
              <div style="text-align:right;">
                <div><span class="badge badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></div>
                <?php if($r['check_in']): ?><div class="text-mono text-sm text-muted mt-1"><?= date('h:i A',strtotime($r['check_in'])) ?></div><?php endif; ?>
              </div>
            </div>
            <?php endforeach; endif; ?>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
let stream = null;
let photoTaken = false;

// Big live clock
function updateBigClock() {
    document.getElementById('bigClock').textContent =
        new Date().toLocaleTimeString('en-IN',{hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:false});
}
updateBigClock(); setInterval(updateBigClock, 1000);

async function startCamera() {
    try {
        stream = await navigator.mediaDevices.getUserMedia({video:{facingMode:'user',width:640,height:480}});
        const video = document.getElementById('video');
        video.srcObject = stream;
        document.getElementById('cameraOverlay').style.display = 'none';
        document.getElementById('statusRing').style.display   = 'flex';
        document.getElementById('startBtn').style.display     = 'none';
        document.getElementById('captureBtn').style.display   = 'block';
    } catch(e) {
        alert('Camera access denied. Please allow camera permission and try again.\n\nError: ' + e.message);
    }
}

function capturePhoto() {
    const video   = document.getElementById('video');
    const canvas  = document.getElementById('canvas');
    const preview = document.getElementById('previewPhoto');
    canvas.width  = video.videoWidth  || 640;
    canvas.height = video.videoHeight || 480;
    canvas.getContext('2d').drawImage(video, 0, 0);
    const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
    document.getElementById('photoData').value = dataUrl;
    preview.src = dataUrl;
    preview.style.display = 'block';
    video.style.display   = 'none';
    document.getElementById('captureBtn').style.display = 'none';
    document.getElementById('retakeBtn').style.display  = 'block';
    // Show confirm form
    const form = document.getElementById('checkinForm') || document.getElementById('checkoutForm');
    if (form) form.style.display = 'block';
    // Stop stream
    if(stream) stream.getTracks().forEach(t => t.stop());
    document.getElementById('statusRing').style.display = 'none';
    photoTaken = true;
}

function retakePhoto() {
    document.getElementById('previewPhoto').style.display = 'none';
    document.getElementById('video').style.display = 'block';
    const form = document.getElementById('checkinForm') || document.getElementById('checkoutForm');
    if (form) form.style.display = 'none';
    document.getElementById('retakeBtn').style.display  = 'none';
    document.getElementById('photoData').value = '';
    photoTaken = false;
    startCamera();
}
</script>
</body>
</html>
