<?php /** @var array $topics */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/') ?>">Home</a> / Health library</div>
  <h1>Health library</h1>
  <p class="lead">Pre-written health education topics from our medical team, to help you and your family stay informed.</p>
</div>
<section class="section" style="padding-top:1.4rem">
  <div class="grid grid-3">
    <?php foreach ($topics as $t): ?>
      <a class="card topic-card" href="<?= url('/topics/' . (int)$t['id']) ?>">
        <?php if (!empty($t['image'])): ?><img src="<?= url('/assets/img/topics/' . h($t['image'])) ?>" alt="<?= h($t['title']) ?>" loading="lazy"><?php endif; ?>
        <div class="topic-body">
          <span class="badge badge-primary"><?= h($t['category'] ?? 'Health') ?></span>
          <h3 style="margin-top:.5rem"><?= h($t['title']) ?></h3>
          <p><?php $intro = trim(explode("\n", $t['body'])[0]); ?><?= h(mb_strimwidth(preg_replace('/\s+/', ' ', $intro), 0, 140, '…')) ?></p>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</section>
