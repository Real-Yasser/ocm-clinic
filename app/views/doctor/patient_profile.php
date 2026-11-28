<?php /** @var array $patient @var array $appts @var array $reports @var bool $hasDone */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/doctor') ?>">Dashboard</a> / <?= cb_t('Patient profile', 'ملف المريض الشخصي') ?></div>
  <h1><?= h($patient['first_name'] . ' ' . $patient['last_name']) ?></h1>
  <p class="lead"><?= cb_t('Patient details, your visits with this patient and the reports in their record.', 'بيانات المريض وزياراته معك والتقارير في سجله.') ?></p>
</div>
<section class="section" style="padding-top:1.4rem">
  <div class="card card-pad file-summary">
    <div><span class="muted small"><?= cb_t('Email', 'البريد الإلكتروني') ?></span><b style="word-break:break-all"><?= h($patient['email']) ?></b></div>
    <div><span class="muted small">Phone</span><b><?= h($patient['phone'] ?: '-') ?></b></div>
    <div><span class="muted small">Date of birth</span><b><?= h($patient['dob'] ?: '-') ?></b></div>
    <div><span class="muted small">Gender</span><b><?= h($patient['gender'] ? ucfirst($patient['gender']) : '-') ?></b></div>
    <div><span class="muted small"><?= cb_t('Address', 'العنوان') ?></span><b><?= h($patient['address'] ?: '-') ?></b></div>
  </div>
  <div class="row-gap" style="margin-top:1.2rem">
    <?php if ($hasDone): ?><a class="btn btn-primary" href="<?= url('/doctor/patients/' . (int)$patient['id'] . '/record') ?>"><?= cb_t('Add report', 'إضافة تقرير') ?></a><?php endif; ?>
    <a class="btn btn-ghost" href="<?= url('/messages') ?>"><?= cb_t('Messages', 'الرسائل') ?></a>
    <a class="btn btn-ghost" href="<?= url('/doctor') ?>">Back</a>
  </div>
  <h2 style="margin:1.6rem 0 .8rem"><?= cb_t('Visits with you', 'زياراته معك') ?></h2>
  <div class="appt-list">
    <?php foreach ($appts as $a): ?>
      <div class="appt-item">
        <div class="appt-when"><b><?= h($a['start_time']) ?></b><span><?= h(fmt_date($a['date'])) ?></span></div>
        <div class="appt-info">
          <div class="t"><?= h($a['reason'] ?? 'Visit') ?></div>
          <div class="s">Ref <?= h($a['ref']) ?> · <?= $a['status'] === 'completed' ? cb_t('Completed', 'منتهي') : cb_t('Booked', 'محجوز') ?></div>
        </div>
        <div class="appt-actions"><a class="btn btn-ghost btn-sm" href="<?= url('/doctor/visit/' . (int)$a['id']) ?>">Notes</a></div>
      </div>
    <?php endforeach; ?>
  </div>
  <h2 style="margin:1.6rem 0 .8rem"><?= cb_t('Reports', 'التقارير') ?></h2>
  <?php if (!$reports): ?><p class="muted"><?= cb_t('No reports yet.', 'لا توجد تقارير بعد.') ?></p><?php endif; ?>
  <?php foreach ($reports as $r): ?>
    <article class="card card-pad visit" style="margin-bottom:.8rem">
      <h3><?= h($r['title'] ?: cb_t('Medical report', 'تقرير طبي')) ?></h3>
      <div class="muted small"><?= h(fmt_date(substr($r['created_at'], 0, 10))) ?> · Dr. <?= h($r['dfirst'] . ' ' . $r['dlast']) ?></div>
      <p class="visit-notes" style="white-space:pre-line"><?= h($r['body']) ?></p>
    </article>
  <?php endforeach; ?>
</section>
