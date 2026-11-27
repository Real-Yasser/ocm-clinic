<?php /** @var array $rows */ ?>
<div class="page-head">
  <h1>Notifications</h1>
  <p class="lead">Booking updates, replies and reminders appear here instead of email.</p>
</div>
<section class="section narrow" style="padding-top:1.4rem">
  <div class="row-gap" style="margin-bottom:1rem">
    <form method="post" action="<?= url('/notifications/read-all') ?>"><?= csrf_field() ?><button class="btn btn-soft btn-sm" type="submit">Mark all as read</button></form>
    <form method="post" action="<?= url('/notifications/clear') ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Clear read</button></form>
  </div>
  <?php if (!$rows): ?>
    <div class="card empty-state"><h3>No notifications</h3><p class="muted">You are all caught up.</p></div>
  <?php else: ?>
    <div class="notif-list">
      <?php foreach ($rows as $n): ?>
        <a class="notif <?= $n['is_read'] ? '' : 'unread' ?>" href="<?= url('/notifications/' . (int)$n['id'] . '/go') ?>">
          <span class="dot"></span>
          <span class="notif-body"><span><?= h($n['message']) ?></span><small><?= h(fmt_dt($n['created_at'])) ?></small></span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
