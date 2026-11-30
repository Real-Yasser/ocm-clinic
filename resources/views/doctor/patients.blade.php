<?php /** @var array $rows @var string $q */ ?>
<section class="dw-hero">
  <div>
    <div class="dw-hello"><?= cb_t('My patients', 'مرضاي') ?></div>
    <div class="dw-sub"><?= cb_t('Everyone who has booked or completed a visit with you.', 'كل من حجز أو أنهى زيارة معك.') ?></div>
  </div>
</section>
<div class="dw-body">
  <form class="dw-search" method="get" action="<?= url('/doctor/patients') ?>">
    <input type="text" name="q" value="<?= h($q) ?>" placeholder="<?= h(cb_t('Search by name or email', 'ابحث بالاسم أو البريد')) ?>">
    <button class="btn btn-primary" type="submit"><?= cb_t('Search', 'بحث') ?></button>
  </form>
  <?php if (!$rows): ?>
    <div class="dw-card"><p class="muted dw-empty"><?= cb_t('No patients found.', 'لم يتم العثور على مرضى.') ?></p></div>
  <?php else: ?>
    <div class="dw-patients">
      <?php foreach ($rows as $r): ?>
        <a class="dw-patient" href="<?= url('/doctor/patients/' . (int)$r['id']) ?>">
          <span class="avatar"><?= h(initials($r['first_name'], $r['last_name'])) ?></span>
          <span class="dw-patient-body">
            <b><?= h($r['first_name'] . ' ' . $r['last_name']) ?></b>
            <small class="muted"><?= h($r['phone'] ?: $r['email']) ?></small>
            <span class="dw-patient-meta">
              <span class="badge"><?= cb_t('Visits', 'الزيارات') ?>: <?= (int)$r['visits'] ?></span>
              <?php if ($r['next_date']): ?><span class="badge badge-primary"><?= cb_t('Next', 'التالية') ?>: <?= h(date('j M', strtotime($r['next_date']))) ?></span>
              <?php else: ?><span class="badge"><?= cb_t('Last', 'الأخيرة') ?>: <?= h(date('j M', strtotime($r['last_date']))) ?></span><?php endif; ?>
            </span>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
