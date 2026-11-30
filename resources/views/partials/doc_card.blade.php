<?php /** expects $doc */ ?>
<div class="card doc-card">
  <div class="doc-photo">
    <?php if (!empty($doc['photo'])): ?>
      <img src="<?= url('/assets/img/doctors/' . h($doc['photo'])) ?>" alt="<?= h($doc['title'] . ' ' . $doc['first_name'] . ' ' . $doc['last_name']) ?>" loading="lazy">
    <?php else: ?>
      <div class="avatar avatar-xl"><?= h(initials($doc['first_name'], $doc['last_name'])) ?></div>
    <?php endif; ?>
    <?php if (!empty($doc['department'])): ?><span class="badge dep-badge"><?= h($doc['department']) ?></span><?php endif; ?>
  </div>
  <div class="doc-body">
    <div class="doc-name"><?= h($doc['title'] . ' ' . $doc['first_name'] . ' ' . $doc['last_name']) ?></div>
    <div class="doc-meta"><?= stars_html((float)($doc['avg_rating'] ?? 0), (int)($doc['rating_count'] ?? 0)) ?></div>
    <div class="doc-next"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 7v5l3.5 2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg> Next: <b><?= h(slot_label($doc['next_slot'] ?? null)) ?></b></div>
    <div class="doc-bio"><?= h(mb_strimwidth((string)$doc['bio'], 0, 120, '…')) ?></div>
    <div class="doc-foot">
      <a class="btn btn-soft btn-sm" href="<?= url('/doctors/' . (int)$doc['id']) ?>">View profile</a>
      <a class="btn btn-primary btn-sm" href="<?= url('/book?doctor=' . (int)$doc['id']) ?>">Book now</a>
    </div>
  </div>
</div>
