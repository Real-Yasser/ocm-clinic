<?php /** @var array $u @var array $visits @var array $pending @var array $reports */ ?>
<div class="page-head">
  <h1>My medical file</h1>
  <p class="lead">Your visits, doctor's notes and prescriptions in one place (demo data).</p>
</div>
<section class="section" style="padding-top:1.4rem">
  <div class="card card-pad file-summary">
    <div><span class="muted small">Patient</span><b><?= h($u['first_name'] . ' ' . $u['last_name']) ?></b></div>
    <div><span class="muted small">Date of birth</span><b><?= h($u['dob'] ?: '-') ?></b></div>
    <div><span class="muted small">Gender</span><b><?= h($u['gender'] ? ucfirst($u['gender']) : '-') ?></b></div>
    <div><span class="muted small">Recorded visits</span><b><?= count($visits) ?></b></div>
  </div>

  <?php if ($reports): ?>
    <h2 style="margin:1.4rem 0 .8rem"><?= cb_t('Doctor reports', 'تقارير الأطباء') ?></h2>
    <?php foreach ($reports as $r): ?>
      <article class="card card-pad visit" style="margin-bottom:.8rem">
        <h3><?= h($r['title'] ?: cb_t('Medical report', 'تقرير طبي')) ?></h3>
        <div class="muted small"><?= h(fmt_date(substr($r['created_at'], 0, 10))) ?> · Dr. <?= h($r['dfirst'] . ' ' . $r['dlast']) ?></div>
        <p class="visit-notes" style="white-space:pre-line"><?= h($r['body']) ?></p>
      </article>
    <?php endforeach; ?>
    <h2 style="margin:1.4rem 0 .8rem"><?= cb_t('Visits', 'الزيارات') ?></h2>
  <?php endif; ?>

  <?php if (!$visits && !$pending): ?>
    <div class="card empty-state" style="margin-top:1.2rem">
      <h3>No visit records yet</h3>
      <p class="muted">After a doctor completes your visit, the notes and prescriptions appear here.</p>
      <a class="btn btn-primary" href="<?= url('/doctors') ?>">Find a doctor</a>
    </div>
  <?php endif; ?>

  <div class="timeline">
    <?php foreach ($visits as $v): ?>
      <article class="card card-pad visit">
        <div class="visit-head">
          <div>
            <span class="badge badge-primary"><?= h($v['department'] ?? 'General') ?></span>
            <h3 style="margin-top:.4rem"><?= h($v['diagnosis'] ?: 'Visit notes') ?></h3>
            <div class="muted small"><?= h(fmt_date($v['date'])) ?> · Dr. <?= h($v['dfirst'] . ' ' . $v['dlast']) ?> · Ref <?= h($v['ref']) ?></div>
          </div>
          <div class="visit-review">
            <?php if ($v['rating']): ?>
              <?= stars_html((float)$v['rating']) ?><br><a class="small" href="<?= url('/appointments/' . (int)$v['appt_id'] . '/review') ?>">Edit review</a>
            <?php else: ?>
              <a class="btn btn-soft btn-sm" href="<?= url('/appointments/' . (int)$v['appt_id'] . '/review') ?>">Rate this visit</a>
            <?php endif; ?>
          </div>
        </div>
        <?php if ($v['reason']): ?><p class="small muted">Reason: <?= h($v['reason']) ?></p><?php endif; ?>
        <?php if ($v['notes']): ?><p class="visit-notes"><b>Doctor's notes:</b> <?= h($v['notes']) ?></p><?php endif; ?>
        <?php if ($v['rx']): ?>
          <div class="table-wrap" style="margin-top:.8rem"><table class="tbl">
            <thead><tr><th>Prescription</th><th>Dosage</th><th>Instructions</th></tr></thead>
            <tbody><?php foreach ($v['rx'] as $r): ?>
              <tr><td class="cell-main"><?= h($r['medication']) ?></td><td><?= h($r['dosage'] ?? '-') ?></td><td><?= h($r['instructions'] ?? '-') ?></td></tr>
            <?php endforeach; ?></tbody>
          </table></div>
        <?php else: ?>
          <p class="small muted">No prescriptions for this visit.</p>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
    <?php foreach ($pending as $a): ?>
      <article class="card card-pad visit">
        <h3>Visit with Dr. <?= h($a['dfirst'] . ' ' . $a['dlast']) ?></h3>
        <div class="muted small"><?= h(fmt_date($a['date'])) ?> · Ref <?= h($a['ref']) ?> · Doctor has not added notes yet.</div>
        <div style="margin-top:.6rem">
          <?php if ($a['rating']): ?><?= stars_html((float)$a['rating']) ?><?php else: ?><a class="btn btn-soft btn-sm" href="<?= url('/appointments/' . (int)$a['id'] . '/review') ?>">Rate this visit</a><?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
