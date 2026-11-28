<?php
/** Doctor workspace layout: sidebar on desktop, bottom tab bar on mobile. No patient-facing hero, footer or assistant. */
/** @var string $title @var string $content @var array $user @var array $flashList */
$msgUnread = msg_unread_total($user);
$unread = unread_count((int)$user['id']);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
if ($base !== '' && str_starts_with($path, $base)) $path = substr($path, strlen($base));
$path = '/' . trim($path, '/');
$navItems = [
    ['/doctor', cb_t('Overview', 'نظرة عامة'), '<path d="M4 13h6V4H4v9Zm10 7h6V11h-6v9ZM4 20h6v-5H4v5Zm10-11h6V4h-6v5Z"/>', fn($p) => $p === '/doctor' || str_starts_with($p, '/doctor/visit')],
    ['/doctor/calendar', cb_t('Schedule', 'الجدول'), '<rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M3 10h18M8 3v4M16 3v4"/>', fn($p) => str_starts_with($p, '/doctor/calendar')],
    ['/doctor/availability', cb_t('Availability', 'أوقات العمل'), '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>', fn($p) => str_starts_with($p, '/doctor/availability')],
    ['/doctor/patients', cb_t('Patients', 'المرضى'), '<circle cx="9" cy="8" r="3.4"/><path d="M2.5 20c.6-3.6 3.2-5.4 6.5-5.4s5.9 1.8 6.5 5.4M16 4.8a3.2 3.2 0 0 1 0 6.2M18 14.8c2 .6 3.2 2.2 3.5 5.2"/>', fn($p) => str_starts_with($p, '/doctor/patients')],
    ['/messages', cb_t('Messages', 'الرسائل'), '<path d="M4 5h16v11H9l-5 4V5Z"/>', fn($p) => str_starts_with($p, '/messages')],
];
$icon = fn($d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
?>
<!DOCTYPE html>
<html lang="<?= lang() ?>" dir="<?= lang() === 'ar' ? 'rtl' : 'ltr' ?>" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($title) ?> · <?= h(APP_SHORT) ?> <?= h(cb_t('Doctor', 'الطبيب')) ?></title>
<script>
(function(){try{var t=localStorage.getItem('ocm-theme');if(t==='dark'||t==='light'){document.documentElement.setAttribute('data-theme',t);}else if(window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}})();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<?php if (lang() === 'ar'): ?><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@400;600;700&display=swap">
<script>window.OCM_T=<?= json_encode(array_intersect_key(ar_dict(), array_flip(['Loading available times…','No free times on this day. Try another date.','Could not load times. Check your connection and try again.','Are you sure?','Keep it','Yes, continue'])), JSON_UNESCAPED_UNICODE) ?>;</script><?php endif; ?>
<link rel="stylesheet" href="<?= url('/assets/app.css') ?>?v=21">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><rect width='24' height='24' rx='6' fill='%230d9488'/><path d='M7 12h3l2-4 3 8 2-4h2' stroke='white' stroke-width='2' fill='none' stroke-linecap='round' stroke-linejoin='round'/></svg>">
</head>
<body class="dw">
<aside class="dw-side">
  <a class="dw-brand" href="<?= url('/doctor') ?>">
    <svg class="brand-mark" viewBox="0 0 24 24" aria-hidden="true"><rect width="24" height="24" rx="6" fill="currentColor" opacity=".15"/><path d="M6 12h3l2-4 3 8 2-4h3" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <span>OCM <em><?= cb_t('Doctor', 'الطبيب') ?></em></span>
  </a>
  <div class="dw-who">
    <span class="avatar"><?= h(initials($user['first_name'], $user['last_name'])) ?></span>
    <div><b><?= h('Dr. ' . $user['first_name'] . ' ' . $user['last_name']) ?></b><small><?= cb_t('Doctor workspace', 'مساحة عمل الطبيب') ?></small></div>
  </div>
  <nav class="dw-nav">
    <?php foreach ($navItems as [$href, $label, $svg, $match]): ?>
      <a href="<?= url($href) ?>" class="<?= $match($path) ? 'active' : '' ?>"><?= $icon($svg) ?><span><?= $label ?></span>
        <?php if ($href === '/messages'): ?><span class="bell-badge dw-badge js-msg-badge" id="msgBadge"<?= $msgUnread > 0 ? '' : ' hidden' ?>><?= $msgUnread > 9 ? '9+' : $msgUnread ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
    <a href="<?= url('/notifications') ?>" class="<?= str_starts_with($path, '/notifications') ? 'active' : '' ?>"><?= $icon('<path d="M6 17h12l-1.5-2V10a4.5 4.5 0 0 0-9 0v5L6 17Zm4 2a2 2 0 0 0 4 0"/>') ?><span><?= cb_t('Notifications', 'الإشعارات') ?></span></a>
    <a href="<?= url('/profile') ?>" class="<?= str_starts_with($path, '/profile') ? 'active' : '' ?>"><?= $icon('<circle cx="12" cy="8" r="4"/><path d="M4 21c.8-4.2 4-6 8-6s7.2 1.8 8 6"/>') ?><span><?= cb_t('My profile', 'ملفي الشخصي') ?></span></a>
  </nav>
  <a class="dw-logout" href="<?= url('/logout') ?>"><?= $icon('<path d="M9 4H5v16h4M16 8l4 4-4 4M20 12H9"/>') ?><span><?= cb_t('Log out', 'تسجيل الخروج') ?></span></a>
</aside>

<div class="dw-main">
  <header class="dw-top">
    <a class="dw-brand dw-brand-m" href="<?= url('/doctor') ?>">
      <svg class="brand-mark" viewBox="0 0 24 24" aria-hidden="true"><rect width="24" height="24" rx="6" fill="currentColor" opacity=".15"/><path d="M6 12h3l2-4 3 8 2-4h3" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span>OCM <em><?= cb_t('Doctor', 'الطبيب') ?></em></span>
    </a>
    <div class="dw-top-title"><?= h($title) ?></div>
    <div class="nav-actions">
      <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch dark / light mode">
        <svg class="ic-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4.2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 2.5v2.4M12 19.1v2.4M2.5 12h2.4M19.1 12h2.4M4.9 4.9l1.7 1.7M17.4 17.4l1.7 1.7M19.1 4.9l-1.7 1.7M6.6 17.4l-1.7 1.7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <svg class="ic-moon" viewBox="0 0 24 24"><path d="M20 13.6A8.4 8.4 0 0 1 10.4 4 8.6 8.6 0 1 0 20 13.6Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
      </button>
      <a class="lang-toggle" href="<?= url('/lang/' . (lang() === 'ar' ? 'en' : 'ar')) ?>"><?= lang() === 'ar' ? 'EN' : 'عربي' ?></a>
      <a class="bell" href="<?= url('/notifications') ?>" aria-label="Notifications">
        <svg viewBox="0 0 24 24"><path d="M6 17h12l-1.5-2V10a4.5 4.5 0 0 0-9 0v5L6 17Zm4 2a2 2 0 0 0 4 0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span class="bell-badge" id="bellBadge"<?= $unread > 0 ? '' : ' hidden' ?>><?= $unread > 9 ? '9+' : $unread ?></span>
      </a>
      <a class="user-chip dw-chip-m" href="<?= url('/profile') ?>" aria-label="My profile"><span class="avatar avatar-sm"><?= h(initials($user['first_name'], $user['last_name'])) ?></span></a>
      <a class="bell dw-out-m" href="<?= url('/logout') ?>" aria-label="Log out"><?= $icon('<path d="M9 4H5v16h4M16 8l4 4-4 4M20 12H9"/>') ?></a>
    </div>
  </header>

  <?php if (!empty($flashList)): ?>
  <div class="flash-wrap">
    <?php foreach ($flashList as $f): ?>
      <div class="flash flash-<?= h($f['type']) ?>" role="status">
        <?php if ($f['type'] === 'ok'): ?><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <?php else: ?><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 7.5v6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><circle cx="12" cy="16.8" r="1.3" fill="currentColor"/></svg><?php endif; ?>
        <span><?= h($f['msg']) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <main class="page dw-page">
    <?= $content ?>
  </main>
</div>

<nav class="dw-tabs" aria-label="Doctor navigation">
  <?php foreach ($navItems as [$href, $label, $svg, $match]): ?>
    <a href="<?= url($href) ?>" class="<?= $match($path) ? 'active' : '' ?>"><?= $icon($svg) ?><span><?= $label ?></span>
      <?php if ($href === '/messages'): ?><span class="bell-badge dw-badge js-msg-badge"<?= $msgUnread > 0 ? '' : ' hidden' ?>><?= $msgUnread > 9 ? '9+' : $msgUnread ?></span><?php endif; ?>
    </a>
  <?php endforeach; ?>
</nav>

<script src="<?= url('/assets/app.js') ?>?v=5"></script>
<script>window.OCM_BASE=<?= json_encode(url('')) ?>;</script><script src="<?= url('/assets/messages.js') ?>?v=2"></script>
</body>
</html>
