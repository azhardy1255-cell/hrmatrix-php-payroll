<?php
require_once '../includes/config.php';
noCache(); requireLogin();

// Handle AJAX
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['message'])) {
    header('Content-Type: application/json');
    $msg = trim($_POST['message'] ?? '');
    $api_key = CLAUDE_API_KEY;
    if (!$msg) { echo json_encode(['error'=>'Empty message']); exit; }

    // Gather HR context
    $emp_count = $pdo->query("SELECT COUNT(*) FROM employees WHERE status='active'")->fetchColumn();
    $pending_leaves = $pdo->query("SELECT COUNT(*) FROM leaves WHERE status='pending'")->fetchColumn();
    $today = date('Y-m-d');
    $present_today = $pdo->query("SELECT COUNT(*) FROM attendance WHERE date='$today' AND status='present'")->fetchColumn();

    if (!$api_key) {
        // Demo mode
        $responses = [
            'leave'       => "There are currently **$pending_leaves pending leave requests** awaiting approval. You can manage them at Leaves → Leave Management.",
            'attendance'  => "Today **$present_today employees** have marked their attendance as present.",
            'employee'    => "There are **$emp_count active employees** in the system.",
            'payroll'     => "Payroll can be generated from Payroll → Generate Payroll. Select month and year, then click Generate.",
            'salary'      => "Salary structures are set per employee. Go to Employees → Edit Employee → Salary Structure.",
            'report'      => "Go to Reports section to see monthly payroll summary, attendance and leave analytics with charts.",
        ];
        $reply = "I'm HRMatrix AI Assistant! Here's what I know:\n\n- **Employees**: $emp_count active\n- **Present Today**: $present_today\n- **Pending Leaves**: $pending_leaves\n\n*Note: Add your Claude API key in includes/config.php for full AI chat.*";
        foreach ($responses as $k=>$v) { if (stripos($msg,$k)!==false) { $reply=$v; break; } }
        $pdo->prepare("INSERT INTO ai_chat_history (user_id,user_message,ai_response) VALUES (?,?,?)")->execute([currentUserId(),$msg,$reply]);
        echo json_encode(['reply'=>$reply]); exit;
    }

    // Real Claude API
    $system = "You are HRMatrix AI Assistant. Company HR data: $emp_count active employees, $present_today present today, $pending_leaves pending leaves. Help with HR, payroll, attendance queries. Be concise and professional. Use markdown.";
    $body = json_encode(['model'=>CLAUDE_MODEL,'max_tokens'=>600,'system'=>$system,'messages'=>[['role'=>'user','content'=>$msg]]]);
    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>['Content-Type: application/json','x-api-key: '.$api_key,'anthropic-version: 2023-06-01']]);
    $res = curl_exec($ch); $err=curl_error($ch); curl_close($ch);
    if ($err) { echo json_encode(['error'=>$err]); exit; }
    $data = json_decode($res,true);
    $reply = $data['content'][0]['text'] ?? 'Sorry, could not get a response.';
    $pdo->prepare("INSERT INTO ai_chat_history (user_id,user_message,ai_response) VALUES (?,?,?)")->execute([currentUserId(),$msg,$reply]);
    echo json_encode(['reply'=>$reply]); exit;
}

// Chat history
$history = $pdo->prepare("SELECT * FROM ai_chat_history WHERE user_id=? ORDER BY created_at DESC LIMIT 20");
$history->execute([currentUserId()]); $history=array_reverse($history->fetchAll());
$role = currentRole();
$backUrl = $role==='admin' ? '../admin/dashboard.php' : ($role==='hr' ? '../hr/dashboard.php' : '../employee/dashboard.php');
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"/><meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>AI Chatbot — HRMatrix</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
<style>
.chat-wrap{display:flex;flex-direction:column;height:calc(100vh - 180px);}
.chat-body{flex:1;overflow-y:auto;padding:16px;display:flex;flex-direction:column;gap:12px;background:var(--bg);border-radius:12px 12px 0 0;border:1px solid var(--border);}
.chat-foot{padding:12px;background:var(--surface);border:1px solid var(--border);border-top:none;border-radius:0 0 12px 12px;}
.msg{max-width:75%;padding:12px 16px;border-radius:14px;font-size:14px;line-height:1.6;animation:fadeUp .2s ease;}
.msg-user{background:var(--accent);color:#fff;align-self:flex-end;border-radius:14px 14px 4px 14px;}
.msg-ai{background:var(--surface);border:1px solid var(--border);color:var(--ink);align-self:flex-start;border-radius:14px 14px 14px 4px;}
.msg-ai p{margin:0 0 6px 0;} .msg-ai p:last-child{margin:0;}
.msg-ai strong{color:var(--accent);}
.msg-time{font-size:10px;opacity:.5;font-family:'DM Mono',monospace;margin-top:4px;}
.typing{display:none;align-self:flex-start;}
.typing.show{display:flex;}
.typing-dot{width:8px;height:8px;background:var(--ink2);border-radius:50%;margin:0 3px;animation:bounce 1.2s infinite;}
.typing-dot:nth-child(2){animation-delay:.2s;} .typing-dot:nth-child(3){animation-delay:.4s;}
@keyframes bounce{0%,80%,100%{transform:translateY(0);}40%{transform:translateY(-8px);}}
.quick-btn{padding:6px 12px;border:1px solid var(--border);border-radius:20px;font-size:12px;cursor:pointer;background:var(--surface);color:var(--ink);transition:all .2s;}
.quick-btn:hover{background:var(--accent);color:#fff;border-color:var(--accent);}
</style>
</head><body>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><div class="logo-icon">🏢</div><div class="logo-text">HR<span>Matrix</span></div></div>
  <nav class="sidebar-nav">
    <div class="nav-section-label">Navigation</div>
    <a href="<?= $backUrl ?>" class="nav-item"><span class="icon">📊</span> Dashboard</a>
    <?php if($role==='admin'): ?>
    <a href="../modules/employees/index.php" class="nav-item"><span class="icon">👥</span> Employees</a>
    <a href="../modules/payroll/index.php"   class="nav-item"><span class="icon">💰</span> Payroll</a>
    <a href="../modules/leave/index.php"     class="nav-item"><span class="icon">📅</span> Leaves</a>
    <a href="../modules/reports/index.php"   class="nav-item"><span class="icon">📈</span> Reports</a>
    <?php endif; ?>
    <div class="nav-section-label">AI Tools</div>
    <a href="chatbot.php"   class="nav-item active"><span class="icon">🤖</span> AI Chatbot</a>
    <a href="analytics.php" class="nav-item"><span class="icon">🧠</span> AI Analytics</a>
    <a href="idcard.php"    class="nav-item"><span class="icon">🪪</span> ID Card Gen</a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar"><?= $role==='admin'?'🛡️':($role==='hr'?'👔':'👤') ?></div>
      <div class="user-info"><div class="user-name"><?= sanitize($_SESSION['name']) ?></div><div class="user-role"><?= strtoupper($role) ?></div></div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="logout-btn" onclick="return confirm('Logout?')">🚪</a>
    </div>
  </div>
</aside>
<div class="main">
  <div class="topbar">
    <div class="topbar-left"><button class="menu-btn" onclick="toggleSidebar()">☰</button>
      <div><div class="topbar-title">🤖 AI HR Assistant</div><div class="topbar-sub">Powered by Claude <?= CLAUDE_API_KEY?'AI':'(Demo Mode)' ?></div></div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="clock"></div>
      <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">🚪 Logout</a>
    </div>
  </div>
  <div class="content" style="padding-bottom:0;">
    <?php if(!CLAUDE_API_KEY): ?>
    <div class="flash flash-warning mb-3">🔑 Demo mode — Add <strong>CLAUDE_API_KEY</strong> in <code>includes/config.php</code> for real AI.</div>
    <?php endif; ?>
    <!-- Quick prompts -->
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;">
      <?php foreach(['How many employees are present today?','Show pending leave requests','Payroll generation steps','How to add new employee?','Attendance report summary'] as $q): ?>
      <button class="quick-btn" onclick="sendQuick('<?= $q ?>')"><?= $q ?></button>
      <?php endforeach; ?>
    </div>
    <div class="chat-wrap">
      <div class="chat-body" id="chatBody">
        <div class="msg msg-ai">
          <strong>🤖 HRMatrix AI</strong><br/>
          Hello! I'm your HR assistant. Ask me about employees, payroll, attendance, leaves, or anything HR-related!
        </div>
        <?php foreach($history as $h): ?>
        <div class="msg msg-user"><?= sanitize($h['user_message']) ?><div class="msg-time"><?= date('h:i A',strtotime($h['created_at'])) ?></div></div>
        <div class="msg msg-ai"><div class="ai-text"><?= nl2br(sanitize($h['ai_response'])) ?></div><div class="msg-time"><?= date('h:i A',strtotime($h['created_at'])) ?></div></div>
        <?php endforeach; ?>
        <div class="msg msg-ai typing" id="typingIndicator">
          <div class="typing-dot"></div><div class="typing-dot"></div><div class="typing-dot"></div>
        </div>
      </div>
      <div class="chat-foot">
        <div style="display:flex;gap:10px;">
          <input type="text" id="chatInput" class="form-control" placeholder="Ask about HR, payroll, attendance..." autocomplete="off" style="flex:1;"/>
          <button onclick="sendMessage()" class="btn btn-primary" id="sendBtn">Send ↗</button>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script>
const body = document.getElementById('chatBody');
const input = document.getElementById('chatInput');
const typing = document.getElementById('typingIndicator');

function scrollDown() { body.scrollTop = body.scrollHeight; }
scrollDown();

input.addEventListener('keydown', e => { if(e.key==='Enter') sendMessage(); });

function sendQuick(q) { input.value=q; sendMessage(); }

function renderMarkdown(text) {
    return text
        .replace(/\*\*(.*?)\*\*/g,'<strong>$1</strong>')
        .replace(/\*(.*?)\*/g,'<em>$1</em>')
        .replace(/^- (.+)$/gm,'<li>$1</li>')
        .replace(/(<li>.*<\/li>)/s,'<ul>$1</ul>')
        .replace(/\n/g,'<br/>');
}

async function sendMessage() {
    const msg = input.value.trim(); if(!msg) return;
    input.value=''; document.getElementById('sendBtn').disabled=true;

    // User bubble
    const ub=document.createElement('div'); ub.className='msg msg-user';
    ub.textContent=msg; body.insertBefore(ub,typing); scrollDown();

    // Show typing
    typing.classList.add('show'); scrollDown();

    try {
        const fd=new FormData(); fd.append('message',msg);
        const r=await fetch('chatbot.php',{method:'POST',body:fd});
        const d=await r.json();
        typing.classList.remove('show');
        const ab=document.createElement('div'); ab.className='msg msg-ai';
        const txt=d.reply||d.error||'Error';
        ab.innerHTML='<div>'+renderMarkdown(txt)+'</div><div class="msg-time">'+new Date().toLocaleTimeString('en-IN',{hour:'2-digit',minute:'2-digit'})+'</div>';
        body.insertBefore(ab,typing); scrollDown();
    } catch(e) {
        typing.classList.remove('show');
        const ab=document.createElement('div'); ab.className='msg msg-ai';
        ab.textContent='Network error. Try again.'; body.insertBefore(ab,typing);
    }
    document.getElementById('sendBtn').disabled=false; input.focus();
}
</script>
</body></html>
