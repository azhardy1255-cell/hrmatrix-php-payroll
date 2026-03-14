<?php
// ================================================================
//  HRMatrix — Shared Layout Components
//  Used by all dashboards — change once, reflects everywhere
// ================================================================

function renderHead(string $title, string $extraCss = '') {
    echo '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>'.sanitize($title).' — '.APP_NAME.'</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Clash+Display:wght@500;600;700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
  <link rel="stylesheet" href="'.BASE_URL.'/assets/css/main.css"/>
  '.$extraCss.'
</head>
<body>';
}

function renderFoot(string $extraJs = '') {
    echo '<script src="'.BASE_URL.'/assets/js/main.js"></script>
  '.$extraJs.'
</body></html>';
}

function renderSidebar(string $active, array $navItems, string $role) {
    $roleIcons = ['admin'=>'🛡️','hr'=>'👔','employee'=>'👤'];
    $icon = $roleIcons[$role] ?? '👤';
    $user = getUser();
    echo '<aside class="sidebar" id="sidebar">
      <div class="sidebar-logo">
        <div class="logo-icon">🏢</div>
        <div class="logo-text">HR<span>Matrix</span></div>
      </div>
      <nav class="sidebar-nav">';

    foreach ($navItems as $item) {
        if (isset($item['section'])) {
            echo '<div class="nav-section-label">'.$item['section'].'</div>';
            continue;
        }
        $isActive = ($active === $item['key']) ? ' active' : '';
        $badge = isset($item['badge']) && $item['badge'] > 0
            ? '<span class="nav-badge">'.$item['badge'].'</span>' : '';
        echo '<a href="'.BASE_URL.$item['href'].'" class="nav-item'.$isActive.'">
            <span class="icon">'.$item['icon'].'</span> '.$item['label'].$badge.'
          </a>';
    }

    echo '</nav>
      <div class="sidebar-footer">
        <div class="user-card">
          <div class="user-avatar">'.$icon.'</div>
          <div class="user-info">
            <div class="user-name">'.sanitize($user['name'] ?? '').'</div>
            <div class="user-role">'.strtoupper($role).'</div>
          </div>
          <a href="'.BASE_URL.'/auth/logout.php" class="logout-btn"
             onclick="return confirm(\'Logout?\')">🚪</a>
        </div>
      </div>
    </aside>';
}

function renderTopbar(string $title, string $subtitle = '') {
    echo '<div class="topbar">
      <div class="topbar-left">
        <button class="menu-btn" id="menuBtn" onclick="toggleSidebar()">☰</button>
        <div>
          <div class="topbar-title">'.$title.'</div>
          '.($subtitle ? '<div class="topbar-sub">'.sanitize($subtitle).'</div>' : '').'
        </div>
      </div>
      <div class="topbar-right">
        <div class="topbar-date" id="clock"></div>
        <a href="'.BASE_URL.'/auth/logout.php" class="btn btn-danger btn-sm"
           onclick="return confirm(\'Logout?\')">🚪 Logout</a>
      </div>
    </div>';
}
