<?php /** @var array $patient @var array $reports @var int $apptId @var int $me */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/doctor') ?>">Dashboard</a> / <?= cb_t('Patient record', 'ملف المريض') ?></div>
  <h1><?= h($patient['first_name'] . ' ' . $patient['last_name']) ?></h1>
  <p class="lead"><?= cb_t('General medical record. Reports you add here appear in the patient\'s medical file.', 'السجل الطبي العام. التقارير التي تضيفها هنا تظهر في الملف الطبي للمريض.') ?></p>
</div>
<section class="section" style="padding-top:1.4rem">
  <div class="card card-pad file-summary">
    <div><span class="muted small">Date of birth</span><b><?= h($patient['dob'] ?: '-') ?></b></div>
    <div><span class="muted small">Gender</span><b><?= h($patient['gender'] ? ucfirst($patient['gender']) : '-') ?></b></div>
    <div><span class="muted small">Phone</span><b><?= h($patient['phone'] ?: '-') ?></b></div>
    <div><span class="muted small"><?= cb_t('Reports', 'التقارير') ?></span><b><?= count($reports) ?></b></div>
  </div>
  <form class="card card-pad" method="post" action="<?= url('/doctor/patients/' . (int)$patient['id'] . '/record') ?>" style="margin-top:1.2rem">
    <?= csrf_field() ?>
    <input type="hidden" name="appointment_id" value="<?= (int)$apptId ?>">
    <h3 style="margin-bottom:.8rem"><?= cb_t('Add a report', 'إضافة تقرير') ?></h3>
    <div class="field"><label for="title"><?= cb_t('Title (optional)', 'العنوان (اختياري)') ?></label><input type="text" id="title" name="title" maxlength="200"></div>
    <div class="field"><label for="body"><?= cb_t('Report', 'التقرير') ?></label><textarea id="body" name="body" rows="6" maxlength="5000" required></textarea></div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= cb_t('Add to patient record', 'إضافة إلى ملف المريض') ?></button>
      <a class="btn btn-ghost" href="<?= url('/doctor') ?>">Back</a>
    </div>
  </form>
  <h2 style="margin:1.6rem 0 .8rem"><?= cb_t('Reports', 'التقارير') ?></h2>
  <?php if (!$reports): ?>
    <p class="muted"><?= cb_t('No reports yet.', 'لا توجد تقارير بعد.') ?></p>
  <?php endif; ?>
  <?php foreach ($reports as $r): ?>
    <article class="card card-pad visit" style="margin-bottom:.8rem">
      <h3><?= h($r['title'] ?: cb_t('Medical report', 'تقرير طبي')) ?></h3>
      <div class="muted small"><?= h(fmt_date(substr($r['created_at'], 0, 10))) ?> · Dr. <?= h($r['dfirst'] . ' ' . $r['dlast']) ?></div>
      <p class="visit-notes" style="white-space:pre-line"><?= h($r['body']) ?></p>
    </article>
  <?php endforeach; ?>
</section>
