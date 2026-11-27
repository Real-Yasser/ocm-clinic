<?php /** @var array $rows */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/dashboard') ?>">Dashboard</a> / My enquiries</div>
  <h1>My enquiries</h1>
  <p class="lead">Your messages to the clinic and the team's replies.</p>
</div>
<section class="section" style="padding-top:1.4rem">
  <div class="row-gap" style="margin-bottom:1.2rem"><a class="btn btn-primary" href="<?= url('/contact') ?>">New enquiry</a></div>
  <?php if (!$rows): ?>
    <div class="card empty-state"><h3>No enquiries yet</h3><p class="muted">Questions you send from the contact page will appear here with our replies.</p></div>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($rows as $e): ?>
        <div class="card enquiry-card">
          <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap">
            <div><b><?= h($e['subject'] ?: 'General enquiry') ?></b> <span class="muted small">· <?= h(fmt_dt($e['created_at'])) ?></span></div>
            <?php if ($e['status'] === 'replied'): ?><span class="badge badge-ok">Replied</span><?php else: ?><span class="badge badge-warn">Open</span><?php endif; ?>
          </div>
          <p style="margin:.6rem 0 0"><?= nl2br(h($e['message'])) ?></p>
          <?php if ($e['reply']): ?>
            <div class="reply-box"><b>Clinic reply</b> <span class="muted small">· <?= h(fmt_dt($e['replied_at'])) ?></span><br><?= nl2br(h($e['reply'])) ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
