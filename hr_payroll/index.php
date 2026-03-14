<?php
require_once 'includes/config.php';

// No cache — back button pe bhi session check hoga
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// No cache — back button pe session check hoga
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Already logged in? Redirect to dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'employee';

    if (empty($email) || empty($password)) {
        $error = 'Please enter email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$email, $role]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['user']    = $user;

            // Update last login
            $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);

            // Role-based redirect
            switch($user['role']) {
                case 'admin':    header('Location: admin/dashboard.php');    break;
                case 'hr':       header('Location: hr/dashboard.php');       break;
                case 'employee': header('Location: employee/dashboard.php'); break;
                default:         header('Location: employee/dashboard.php');
            }
            exit;
        } else {
            $error = 'Invalid email, password, or role. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>HRMatrix — Sign In</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
  <style>
    :root {
      --bg:       #F5F2EC;
      --ink:      #1A1612;
      --ink-soft: #6B6259;
      --cream:    #EDE9E0;
      --line:     #D6D0C4;
      --accent:   #C84B2F;
      --accent2:  #2D6A4F;
      --card:     #FFFFFF;
    }

    *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

    html, body { height:100%; background:var(--bg); color:var(--ink); font-family:'Instrument Sans',sans-serif; overflow-x:hidden; }

    body::before {
      content:''; position:fixed; inset:0;
      background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noise'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noise)' opacity='0.04'/%3E%3C/svg%3E");
      pointer-events:none; z-index:0; opacity:.5;
    }

    .wrapper { min-height:100vh; display:grid; grid-template-columns:1fr 1fr; position:relative; z-index:1; }

    /* ── LEFT ── */
    .left-panel {
      background:var(--ink); padding:52px 56px;
      display:flex; flex-direction:column; justify-content:space-between;
      position:relative; overflow:hidden;
    }
    .left-panel::before {
      content:''; position:absolute; inset:0;
      background-image:
        repeating-linear-gradient(0deg,transparent,transparent 59px,rgba(255,255,255,.03) 59px,rgba(255,255,255,.03) 60px),
        repeating-linear-gradient(90deg,transparent,transparent 59px,rgba(255,255,255,.03) 59px,rgba(255,255,255,.03) 60px);
      pointer-events:none;
    }
    .left-panel::after {
      content:'HR'; position:absolute; bottom:-40px; right:-20px;
      font-family:'Clash Display',sans-serif; font-size:280px; font-weight:700;
      color:rgba(255,255,255,.03); line-height:1; pointer-events:none; letter-spacing:-8px;
    }

    .logo-area { display:flex; align-items:center; gap:12px; animation:fadeUp .6s ease both; }
    .logo-icon { width:40px; height:40px; background:var(--accent); border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:18px; }
    .logo-name { font-family:'Clash Display',sans-serif; font-size:22px; font-weight:700; color:#fff; letter-spacing:-.5px; }
    .logo-name span { color:var(--accent); }

    .hero-text { position:relative; z-index:1; animation:fadeUp .6s .15s ease both; }
    .hero-eyebrow { font-family:'DM Mono',monospace; font-size:11px; color:rgba(255,255,255,.35); letter-spacing:2.5px; text-transform:uppercase; margin-bottom:20px; display:flex; align-items:center; gap:10px; }
    .hero-eyebrow::before { content:''; display:inline-block; width:24px; height:1px; background:var(--accent); }
    .hero-h1 { font-family:'Clash Display',sans-serif; font-size:clamp(38px,4vw,54px); font-weight:700; color:#fff; line-height:1.05; letter-spacing:-1.5px; margin-bottom:22px; }
    .hero-h1 em { font-style:normal; color:var(--accent); }
    .hero-desc { font-size:15px; color:rgba(255,255,255,.45); line-height:1.7; max-width:380px; }

    .stats-row { display:flex; border:1px solid rgba(255,255,255,.08); border-radius:12px; overflow:hidden; position:relative; z-index:1; animation:fadeUp .6s .3s ease both; }
    .stat-item { flex:1; padding:20px 24px; border-right:1px solid rgba(255,255,255,.08); }
    .stat-item:last-child { border-right:none; }
    .stat-num { font-family:'Clash Display',sans-serif; font-size:28px; font-weight:700; color:#fff; letter-spacing:-1px; line-height:1; margin-bottom:4px; }
    .stat-num span { color:var(--accent); }
    .stat-lbl { font-family:'DM Mono',monospace; font-size:10px; color:rgba(255,255,255,.3); letter-spacing:1px; text-transform:uppercase; }

    .features-list { display:flex; flex-wrap:wrap; gap:8px; position:relative; z-index:1; animation:fadeUp .6s .45s ease both; }
    .feat-chip { display:flex; align-items:center; gap:7px; padding:8px 14px; border:1px solid rgba(255,255,255,.1); border-radius:100px; font-size:12px; color:rgba(255,255,255,.6); font-family:'DM Mono',monospace; letter-spacing:.3px; transition:all .2s; }
    .feat-chip:hover { border-color:var(--accent); color:#fff; }
    .feat-chip .dot { width:6px; height:6px; border-radius:50%; background:var(--accent2); flex-shrink:0; }
    .feat-chip .dot.red { background:var(--accent); }
    .feat-chip .dot.gold { background:#E8B84B; }

    /* ── RIGHT ── */
    .right-panel { background:var(--bg); padding:52px 56px; display:flex; flex-direction:column; justify-content:center; position:relative; }
    .right-panel .top-bar { position:absolute; top:52px; right:56px; font-family:'DM Mono',monospace; font-size:11px; color:var(--ink-soft); letter-spacing:1px; }

    .form-card { max-width:400px; width:100%; animation:fadeUp .7s .1s ease both; }
    .form-eyebrow { font-family:'DM Mono',monospace; font-size:11px; color:var(--accent); letter-spacing:2px; text-transform:uppercase; margin-bottom:12px; }
    .form-title { font-family:'Clash Display',sans-serif; font-size:36px; font-weight:700; color:var(--ink); letter-spacing:-1px; line-height:1.1; margin-bottom:8px; }
    .form-sub { font-size:14px; color:var(--ink-soft); margin-bottom:36px; line-height:1.6; }

    /* Error box */
    .error-box { background:#FEE2E2; border:1px solid #FECACA; border-radius:10px; padding:12px 16px; margin-bottom:20px; font-size:13px; color:#991B1B; display:flex; align-items:center; gap:8px; }

    .role-tabs { display:flex; gap:8px; margin-bottom:28px; background:var(--cream); padding:5px; border-radius:10px; border:1px solid var(--line); }
    .role-tab { flex:1; padding:9px 12px; border:none; background:transparent; border-radius:7px; font-family:'Instrument Sans',sans-serif; font-size:13px; font-weight:500; color:var(--ink-soft); cursor:pointer; transition:all .2s; display:flex; align-items:center; justify-content:center; gap:6px; }
    .role-tab.active { background:var(--card); color:var(--ink); box-shadow:0 1px 6px rgba(26,22,18,.1); }

    .field-group { margin-bottom:18px; }
    .field-label { display:block; font-size:12px; font-weight:600; color:var(--ink); margin-bottom:7px; letter-spacing:.3px; }
    .field-wrap { position:relative; }
    .field-icon { position:absolute; left:14px; top:50%; transform:translateY(-50%); font-size:15px; pointer-events:none; opacity:.5; }
    .field-input { width:100%; padding:13px 14px 13px 40px; border:1.5px solid var(--line); border-radius:10px; background:var(--card); font-family:'Instrument Sans',sans-serif; font-size:14px; color:var(--ink); outline:none; transition:border-color .2s,box-shadow .2s; }
    .field-input::placeholder { color:#B8B0A4; }
    .field-input:focus { border-color:var(--ink); box-shadow:0 0 0 3px rgba(26,22,18,.06); }

    .field-row { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }
    .remember-label { display:flex; align-items:center; gap:8px; font-size:13px; color:var(--ink-soft); cursor:pointer; }
    .remember-label input[type="checkbox"] { width:16px; height:16px; accent-color:var(--ink); cursor:pointer; }
    .forgot-link { font-size:13px; color:var(--accent); text-decoration:none; font-weight:500; }
    .forgot-link:hover { text-decoration:underline; }

    .btn-login { width:100%; padding:15px; background:var(--ink); color:#fff; border:none; border-radius:10px; font-family:'Clash Display',sans-serif; font-size:16px; font-weight:600; letter-spacing:.3px; cursor:pointer; transition:all .2s; display:flex; align-items:center; justify-content:center; gap:8px; position:relative; overflow:hidden; }
    .btn-login:hover { background:#2D2520; transform:translateY(-1px); box-shadow:0 8px 24px rgba(26,22,18,.2); }
    .btn-login:active { transform:translateY(0); }

    .divider { display:flex; align-items:center; gap:14px; margin:22px 0; }
    .divider-line { flex:1; height:1px; background:var(--line); }
    .divider-text { font-family:'DM Mono',monospace; font-size:10px; color:var(--ink-soft); letter-spacing:1px; text-transform:uppercase; }

    .demo-accounts { display:flex; flex-direction:column; gap:8px; }
    .demo-btn { display:flex; align-items:center; gap:12px; padding:11px 14px; border:1.5px solid var(--line); border-radius:9px; background:var(--card); cursor:pointer; transition:all .2s; text-align:left; width:100%; }
    .demo-btn:hover { border-color:var(--ink); background:var(--cream); }
    .demo-avatar { width:32px; height:32px; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:15px; flex-shrink:0; }
    .demo-info { flex:1; }
    .demo-name { font-size:13px; font-weight:600; color:var(--ink); line-height:1.2; }
    .demo-role { font-family:'DM Mono',monospace; font-size:10px; color:var(--ink-soft); letter-spacing:.5px; }
    .demo-arrow { font-size:14px; color:var(--ink-soft); transition:transform .2s; }
    .demo-btn:hover .demo-arrow { transform:translateX(3px); }

    .bottom-note { margin-top:28px; font-family:'DM Mono',monospace; font-size:10px; color:var(--ink-soft); letter-spacing:.5px; text-align:center; opacity:.6; }

    @keyframes fadeUp { from{opacity:0;transform:translateY(18px)} to{opacity:1;transform:translateY(0)} }

    @media(max-width:900px) {
      .wrapper { grid-template-columns:1fr; }
      .left-panel { padding:40px 32px; min-height:auto; }
      .left-panel::after { display:none; }
      .right-panel { padding:40px 32px; }
      .form-card { max-width:100%; }
      .hero-h1 { font-size:36px; }
    }
  </style>
</head>
<body>
<div class="wrapper">

  <!-- LEFT -->
  <div class="left-panel">
    <div class="logo-area">
      <div class="logo-icon">🏢</div>
      <div class="logo-name">HR<span>Matrix</span></div>
    </div>
    <div class="hero-text">
      <p class="hero-eyebrow">Smart HR & Payroll</p>
      <h1 class="hero-h1">Manage Your<br>Team <em>Smarter</em><br>with AI</h1>
      <p class="hero-desc">Complete HR & Payroll solution — from employee management to AI-powered analytics, all in one platform.</p>
    </div>
    <div class="stats-row">
      <div class="stat-item"><div class="stat-num">500<span>+</span></div><div class="stat-lbl">Employees</div></div>
      <div class="stat-item"><div class="stat-num">99<span>%</span></div><div class="stat-lbl">Uptime</div></div>
      <div class="stat-item"><div class="stat-num">3<span>x</span></div><div class="stat-lbl">Faster Payroll</div></div>
    </div>
    <div class="features-list">
      <div class="feat-chip"><span class="dot red"></span> Payroll Automation</div>
      <div class="feat-chip"><span class="dot"></span> Attendance Tracking</div>
      <div class="feat-chip"><span class="dot gold"></span> AI Chatbot</div>
      <div class="feat-chip"><span class="dot"></span> Leave Management</div>
      <div class="feat-chip"><span class="dot red"></span> Analytics</div>
      <div class="feat-chip"><span class="dot gold"></span> ID Card Generator</div>
    </div>
  </div>

  <!-- RIGHT -->
  <div class="right-panel">
    <div class="top-bar">v1.0.0 — 2025</div>
    <div class="form-card">
      <p class="form-eyebrow">// Welcome back</p>
      <h2 class="form-title">Sign in to<br>your account</h2>
      <p class="form-sub">Enter your credentials to access the HR dashboard.</p>

      <?php if ($error): ?>
      <div class="error-box">⚠️ <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="">
        <input type="hidden" name="role" id="roleInput" value="admin"/>

        <div class="role-tabs">
          <button type="button" class="role-tab active" onclick="setRole(this,'admin')">🛡️ Admin</button>
          <button type="button" class="role-tab" onclick="setRole(this,'hr')">👔 HR Manager</button>
          <button type="button" class="role-tab" onclick="setRole(this,'employee')">👤 Employee</button>
        </div>

        <div class="field-group">
          <label class="field-label" for="email">Email Address</label>
          <div class="field-wrap">
            <span class="field-icon">✉️</span>
            <input class="field-input" type="email" id="email" name="email" placeholder="admin@hrmatrix.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required/>
          </div>
        </div>

        <div class="field-group">
          <label class="field-label" for="password">Password</label>
          <div class="field-wrap">
            <span class="field-icon">🔒</span>
            <input class="field-input" type="password" id="password" name="password" placeholder="Enter your password" required/>
          </div>
        </div>

        <div class="field-row">
          <label class="remember-label"><input type="checkbox" name="remember"/> Remember me</label>
          <a href="#" class="forgot-link">Forgot password?</a>
        </div>

        <button type="submit" class="btn-login">Sign In &nbsp;→</button>
      </form>

      <div class="divider">
        <div class="divider-line"></div>
        <div class="divider-text">or try a demo</div>
        <div class="divider-line"></div>
      </div>

      <div class="demo-accounts">
        <button type="button" class="demo-btn" onclick="fillDemo('admin@hrmatrix.com','Admin@123','admin')">
          <div class="demo-avatar" style="background:#FEE2E2;">🛡️</div>
          <div class="demo-info"><div class="demo-name">Super Admin</div><div class="demo-role">admin@hrmatrix.com</div></div>
          <div class="demo-arrow">→</div>
        </button>
        <button type="button" class="demo-btn" onclick="fillDemo('hr@hrmatrix.com','Hr@123','hr')">
          <div class="demo-avatar" style="background:#DCFCE7;">👔</div>
          <div class="demo-info"><div class="demo-name">HR Manager</div><div class="demo-role">hr@hrmatrix.com</div></div>
          <div class="demo-arrow">→</div>
        </button>
        <button type="button" class="demo-btn" onclick="fillDemo('emp@hrmatrix.com','Emp@123','employee')">
          <div class="demo-avatar" style="background:#EDE9FE;">👤</div>
          <div class="demo-info"><div class="demo-name">Employee</div><div class="demo-role">emp@hrmatrix.com</div></div>
          <div class="demo-arrow">→</div>
        </button>
      </div>

      <p class="bottom-note">© 2025 HRMatrix — Secure & Encrypted</p>
    </div>
  </div>
</div>

<script>
  function setRole(btn, role) {
    document.querySelectorAll('.role-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('roleInput').value = role;
  }
  function fillDemo(email, pass, role) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = pass;
    const map = {admin:0, hr:1, employee:2};
    const tabs = document.querySelectorAll('.role-tab');
    tabs.forEach(t => t.classList.remove('active'));
    tabs[map[role]].classList.add('active');
    document.getElementById('roleInput').value = role;
  }
</script>
</body>
</html>
