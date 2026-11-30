<?php /** @var array $t */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/') ?>">Home</a> / <a href="<?= url('/topics') ?>">Health library</a> / <?= h($t['title']) ?></div>
</div>
<section class="section narrow" style="padding-top:1.4rem;max-width:760px">
  <article class="card" style="overflow:hidden">
    <?php if (!empty($t['image'])): ?><img src="<?= url('/assets/img/topics/' . h($t['image'])) ?>" alt="<?= h($t['title']) ?>" style="width:100%;aspect-ratio:16/8;object-fit:cover"><?php endif; ?>
    <div class="card-pad" style="padding:1.8rem">
      <span class="badge badge-primary"><?= h($t['category'] ?? 'Health') ?></span>
      <h1 style="margin-top:.7rem"><?= h($t['title']) ?></h1>
      <p class="muted small">Published <?= h(fmt_dt($t['created_at'])) ?> · <?= h(APP_SHORT) ?> medical team</p>
      <div style="margin-top:1rem;white-space:pre-line;line-height:1.75"><?= h($t['body']) ?></div>
    </div>
  </article>
  <div class="card card-pad" style="margin-top:1.2rem;display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
    <div><b>Need personal advice?</b><br><span class="muted small">This topic is general information, not a diagnosis.</span></div>
    <a class="btn btn-primary" href="<?= url('/doctors') ?>">Book a doctor</a>
  </div>
</section>
