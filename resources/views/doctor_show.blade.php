<?php /** @var array $doc @var array $reviews */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/') ?>">Home</a> / <a href="<?= url('/doctors') ?>">Doctors</a> / <?= h($doc['first_name'] . ' ' . $doc['last_name']) ?></div>
</div>
<section class="section" style="padding-top:1.4rem">
  <div class="card" style="overflow:hidden">
    <div style="display:grid;grid-template-columns:minmax(220px,320px) 1fr;gap:0" class="doc-profile-grid">
      <div style="background:var(--surface-2)">
        <?php if (!empty($doc['photo'])): ?>
          <img src="<?= url('/assets/img/doctors/' . h($doc['photo'])) ?>" alt="<?= h($doc['title'] . ' ' . $doc['first_name'] . ' ' . $doc['last_name']) ?>" style="width:100%;height:100%;object-fit:cover;aspect-ratio:4/4.4">
        <?php else: ?>
          <div class="avatar avatar-xl"><?= h(initials($doc['first_name'], $doc['last_name'])) ?></div>
        <?php endif; ?>
      </div>
      <div class="card-pad">
        <span class="badge dep-badge" style="position:static"><?= h($doc['department'] ?? 'General') ?></span>
        <h1 style="margin-top:.6rem"><?= h($doc['title'] . ' ' . $doc['first_name'] . ' ' . $doc['last_name']) ?></h1>
        <div style="margin:.3rem 0"><?= stars_html((float)$doc['avg_rating'], (int)$doc['rating_count']) ?></div>
        <p class="doc-next" style="margin:.2rem 0 .6rem">Next available: <b><?= h(slot_label($doc['next_slot'])) ?></b></p>
        <p class="muted"><?= h($doc['bio'] ?? '') ?></p>
        <div class="row-gap" style="margin-top:1rem">
          <a class="btn btn-primary" href="<?= url('/book?doctor=' . (int)$doc['id']) ?>">
            <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M3 10h18M8 3v4M16 3v4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            Book an appointment
          </a>
          <a class="btn btn-ghost" href="<?= url('/doctors?dep=' . (int)$doc['department_id']) ?>">More in <?= h($doc['department'] ?? 'this department') ?></a>
        </div>
      </div>
    </div>
  </div>
  <h2 style="margin:2rem 0 1rem">Patient reviews</h2>
  <?php if (!$reviews): ?>
    <p class="muted">No reviews yet. Patients can review a doctor after a completed visit.</p>
  <?php else: ?>
    <div class="review-list">
      <?php foreach ($reviews as $r): ?>
        <div class="card card-pad review">
          <div class="review-head"><b><?= h($r['first_name'] . ' ' . mb_substr($r['last_name'], 0, 1) . '.') ?></b> <?= stars_html((float)$r['rating']) ?> <span class="muted small"><?= h(fmt_date(substr($r['created_at'], 0, 10))) ?></span></div>
          <?php if (!empty($r['comment'])): ?><p><?= h($r['comment']) ?></p><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <style>@media (max-width:720px){.doc-profile-grid{grid-template-columns:1fr !important}}</style>
</section>
