<?php
/** @var string $title @var string $content @var array|null $user @var array $flashList */
$theme = 'light';
?>
<!DOCTYPE html>
<html lang="<?= lang() ?>" dir="<?= lang() === 'ar' ? 'rtl' : 'ltr' ?>" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($title) ?> · <?= h(APP_SHORT) ?></title>
<script>
// Apply saved theme before first paint (REQ4: dark/light mode)
(function(){try{var t=localStorage.getItem('ocm-theme');if(t==='dark'||t==='light'){document.documentElement.setAttribute('data-theme',t);}else if(window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}})();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<?php if (lang() === 'ar'): ?><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@400;600;700&display=swap">
<script>window.OCM_T=<?= json_encode(array_intersect_key(ar_dict(), array_flip(['Loading available times…','No free times on this day. Try another date.','Could not load times. Check your connection and try again.','Are you sure?','Keep it','Yes, continue'])), JSON_UNESCAPED_UNICODE) ?>;</script><?php endif; ?>
<link rel="stylesheet" href="<?= url('/assets/app.css') ?>?v=19">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><rect width='24' height='24' rx='6' fill='%230d9488'/><path d='M7 12h3l2-4 3 8 2-4h2' stroke='white' stroke-width='2' fill='none' stroke-linecap='round' stroke-linejoin='round'/></svg>">
</head>
<body>
<header class="nav">
  <div class="nav-inner">
    <a class="brand" href="<?= url('/') ?>">
      <svg class="brand-mark" viewBox="0 0 24 24" aria-hidden="true"><rect width="24" height="24" rx="6" fill="currentColor" opacity=".15"/><path d="M6 12h3l2-4 3 8 2-4h3" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <span>OCM <em>Clinic</em></span>
    </a>
    <button class="nav-burger" id="navBurger" type="button" aria-label="Menu"><span></span><span></span><span></span></button>
    <div class="nav-overlay" id="navOverlay"></div>
    <nav class="nav-links" id="navLinks">
      <button class="nav-close" id="navClose" type="button" aria-label="Close menu"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path d="M5 5l14 14M19 5L5 19" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" fill="none"/></svg></button>
      <a href="<?= url('/') ?>">Home</a>
      <a href="<?= url('/doctors') ?>">Find a Doctor</a>
      <a href="<?= url('/topics') ?>">Health Library</a>
      <a href="<?= url('/contact') ?>">Contact</a>
      <?php if ($user): $msgUnread = msg_unread_total($user); ?>
        <?php if ($user['role'] === 'admin'): ?>
          <a href="<?= url('/admin') ?>">Admin</a>
        <?php elseif ($user['role'] === 'doctor'): ?>
          <a href="<?= url('/doctor') ?>">Dashboard</a>
          <a href="<?= url('/doctor/calendar') ?>">Calendar</a>
          <a href="<?= url('/doctor/availability') ?>">Availability</a>
        <?php else: ?>
          <a href="<?= url('/dashboard') ?>">Dashboard</a>
          <a href="<?= url('/appointments') ?>">My Appointments</a>
          <a href="<?= url('/records') ?>">My Records</a>
        <?php endif; ?>
      <?php endif; ?>
      <?php if ($user): ?>
        <a class="nav-msg" href="<?= url('/messages') ?>"><?= cb_t('Messages', 'الرسائل') ?><span class="bell-badge nav-msg-badge" id="msgBadge"<?= $msgUnread > 0 ? '' : ' hidden' ?>><?= $msgUnread > 9 ? '9+' : $msgUnread ?></span></a>
        <a class="nav-auth-mobile" href="<?= url('/logout') ?>">Log out</a>
      <?php else: ?>
        <a class="nav-auth-mobile" href="<?= url('/login') ?>">Log in</a>
        <a class="nav-auth-mobile" href="<?= url('/register') ?>">Sign up</a>
      <?php endif; ?>
    </nav>
    <div class="nav-actions">
      <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch dark / light mode" title="Switch dark / light mode">
        <svg class="ic-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4.2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 2.5v2.4M12 19.1v2.4M2.5 12h2.4M19.1 12h2.4M4.9 4.9l1.7 1.7M17.4 17.4l1.7 1.7M19.1 4.9l-1.7 1.7M6.6 17.4l-1.7 1.7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <svg class="ic-moon" viewBox="0 0 24 24"><path d="M20 13.6A8.4 8.4 0 0 1 10.4 4 8.6 8.6 0 1 0 20 13.6Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
      </button>
      <a class="lang-toggle" href="<?= url('/lang/' . (lang() === 'ar' ? 'en' : 'ar')) ?>" title="Language / اللغة"><?= lang() === 'ar' ? 'EN' : 'عربي' ?></a>
      <?php if ($user): $unread = unread_count((int)$user['id']); ?>
        <a class="bell" href="<?= url('/notifications') ?>" title="Notifications" aria-label="Notifications">
          <svg viewBox="0 0 24 24"><path d="M6 17h12l-1.5-2V10a4.5 4.5 0 0 0-9 0v5L6 17Zm4 2a2 2 0 0 0 4 0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
          <span class="bell-badge" id="bellBadge"<?= $unread > 0 ? '' : ' hidden' ?>><?= $unread > 9 ? '9+' : $unread ?></span>
        </a>
        <a class="user-chip" href="<?= url('/profile') ?>" title="My profile">
          <span class="avatar avatar-sm"><?= h(initials($user['first_name'], $user['last_name'])) ?></span>
          <span class="user-chip-name"><?= h($user['first_name']) ?></span>
        </a>
        <a class="btn btn-ghost btn-sm nav-auth-desktop" href="<?= url('/logout') ?>">Log out</a>
      <?php else: ?>
        <a class="btn btn-ghost btn-sm nav-auth-desktop" href="<?= url('/login') ?>">Log in</a>
        <a class="btn btn-primary btn-sm nav-auth-desktop" href="<?= url('/register') ?>">Sign up</a>
      <?php endif; ?>
    </div>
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

<main class="page">
  <?= $content ?>
</main>

<footer class="footer">
  <div class="footer-inner">
    <div class="footer-col footer-brand">
      <div class="brand"><svg class="brand-mark" viewBox="0 0 24 24"><rect width="24" height="24" rx="6" fill="currentColor" opacity=".15"/><path d="M6 12h3l2-4 3 8 2-4h3" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg><span>OCM <em>Clinic</em></span></div>
      <p>Online appointment booking that connects patients and doctors in one organized, friendly platform.</p>
    </div>
    <div class="footer-col">
      <h4>Platform</h4>
      <a href="<?= url('/doctors') ?>">Find a doctor</a>
      <a href="<?= url('/topics') ?>">Health library</a>
      <?php if (!$user): ?>
        <a href="<?= url('/register') ?>">Create an account</a>
      <?php endif; ?>
      <a href="<?= url('/contact') ?>">Make an enquiry</a>
    </div>
    <div class="footer-col">
      <h4>Clinic</h4>
      <p>Sat – Thu, 9:00 – 18:00<br>Closed on Fridays</p>
      <p>Gaza, Palestine</p>
    </div>
  </div>
  <div class="footer-note">OCM — Online Clinic Management Platform · Graduation project, Computer Systems Engineering, Al-Azhar University – Gaza</div>
</footer>

<?php require __DIR__ . '/partials/chat_widget.php'; ?>
<script src="<?= url('/assets/app.js') ?>?v=5"></script>
<script src="<?= url('/assets/assistant.js') ?>?v=1"></script>
<?php if ($user): ?><script>window.OCM_BASE=<?= json_encode(url('')) ?>;</script><script src="<?= url('/assets/messages.js') ?>?v=1"></script><?php endif; ?>
</body>
</html>
