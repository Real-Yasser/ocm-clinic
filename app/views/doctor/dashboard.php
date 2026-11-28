<?php /** @var array $u @var array|null $prof @var array $today @var array $up @var array $counts */ ?>
<div class="page-head">
  <h1>Welcome, Dr. <?= h($u['last_name']) ?></h1>
  <p class="lead"><?= h($prof['department'] ?? 'General') ?> · Manage your schedule and upcoming visits.</p>
</div>
<section class="section" style="padding-top:1.4rem">
  <div class="stat-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.6rem">
    <div class="stat"><div class="ic"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 7v5l3.5 2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></div><div><b><?= (int)$counts['today'] ?></b><span>Today's visits</span></div></div>
    <div class="stat"><div class="ic"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M3 10h18M8 3v4M16 3v4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></div><div><b><?= (int)$counts['upcoming'] ?></b><span>Upcoming booked</span></div></div>
    <div class="stat"><div class="ic"><svg viewBox="0 0 24 24"><path d="M12 6v6l4 2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></div><div><b><?= (int)$counts['slots'] ?></b><span>Open slots (14 days)</span></div></div>
  </div>

  <div class="row-gap" style="margin-bottom:1.4rem">
    <a class="btn btn-primary" href="<?= url('/doctor/availability') ?>">Manage my availability</a>
    <a class="btn btn-ghost" href="<?= url('/doctor/calendar') ?>">Weekly calendar</a>
    <a class="btn btn-ghost" href="<?= url('/messages') ?>"><?= cb_t('Messages', 'الرسائل') ?></a>
    <a class="btn btn-ghost" href="<?= url('/profile') ?>">My profile</a>
  </div>

  <h2 style="margin-bottom:1rem"><?= cb_t('Visits to complete', 'زيارات بانتظار الإنهاء') ?> · <?= h(date('j M Y')) ?></h2>
  <?php if (!$today): ?>
    <p class="muted">No visits waiting to be completed.</p>
  <?php else: ?>
    <div class="appt-list">
      <?php foreach ($today as $a): ?>
        <div class="appt-item">
          <div class="appt-when"><b><?= h($a['start_time']) ?></b><span><?= $a['date'] < date('Y-m-d') ? h(fmt_date($a['date'])) : h($a['end_time']) ?></span></div>
          <div class="appt-info">
            <div class="t"><?= h($a['pfirst'] . ' ' . $a['plast']) ?></div>
            <div class="s"><?= h($a['reason'] ?? 'Visit') ?> · Ref <?= h($a['ref']) ?> · <?= h($a['pphone'] ?? 'no phone') ?> · <?= h($a['pemail']) ?></div>
          </div>
          <div class="appt-actions">
            <a class="btn btn-soft btn-sm" href="<?= url('/doctor/patients/' . (int)$a['patient_id']) ?>"><?= cb_t('Patient profile', 'ملف المريض') ?></a>
            <a class="btn btn-ghost btn-sm" href="<?= url('/doctor/visit/' . (int)$a['id']) ?>">Notes</a>
            <form method="post" action="<?= url('/doctor/appointments/' . (int)$a['id'] . '/complete') ?>" data-confirm="<?= h(cb_t('Mark this visit as completed? The patient will be able to rate it.', 'تأكيد إنهاء هذه الزيارة؟ سيتمكن المريض من تقييمها.')) ?>" data-confirm-label="<?= h(cb_t('Yes, completed', 'نعم، انتهت')) ?>"><?= csrf_field() ?><button class="btn btn-primary btn-sm" type="submit"><?= cb_t('Mark as completed', 'تم إنهاء الموعد') ?></button></form>
            <form method="post" action="<?= url('/appointments/' . (int)$a['id'] . '/cancel') ?>" data-confirm="Cancel the visit of <?= h($a['pfirst'] . ' ' . $a['plast']) ?> at <?= h($a['start_time']) ?>?" data-confirm-label="Yes, cancel it"><?= csrf_field() ?><button class="btn btn-danger-soft btn-sm" type="submit">Cancel</button></form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <h2 style="margin:2rem 0 1rem">Upcoming</h2>
  <?php if (!$up): ?>
    <p class="muted">No upcoming visits. Add availability so patients can book you.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>Date</th><th>Time</th><th>Patient</th><th>Contact</th><th>Reason</th><th>Ref</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($up as $a): ?>
            <tr>
              <td class="cell-main"><?= h(fmt_date($a['date'])) ?></td>
              <td><?= h($a['start_time']) ?></td>
              <td class="cell-main"><?= h($a['pfirst'] . ' ' . $a['plast']) ?></td>
              <td><div class="cell-sub"><?= h($a['pphone'] ?? '—') ?><br><?= h($a['pemail']) ?></div></td>
              <td><?= h($a['reason'] ?? '—') ?></td>
              <td><?= h($a['ref']) ?></td>
              <td style="white-space:nowrap">
                <a class="btn btn-soft btn-sm" href="<?= url('/doctor/patients/' . (int)$a['patient_id']) ?>"><?= cb_t('Patient profile', 'ملف المريض') ?></a>
                <form style="display:inline" method="post" action="<?= url('/appointments/' . (int)$a['id'] . '/cancel') ?>" data-confirm="Cancel the visit of <?= h($a['pfirst'] . ' ' . $a['plast']) ?> on <?= h(fmt_date($a['date'])) ?>?" data-confirm-label="Yes, cancel it"><?= csrf_field() ?><button class="btn btn-danger-soft btn-sm" type="submit">Cancel</button></form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <h2 style="margin:2rem 0 1rem"><?= cb_t('Completed visits', 'الزيارات المنتهية') ?></h2>
  <?php if (!$done): ?>
    <p class="muted"><?= cb_t('No completed visits yet.', 'لا توجد زيارات منتهية بعد.') ?></p>
  <?php else: ?>
    <div class="appt-list">
      <?php foreach ($done as $a): ?>
        <div class="appt-item">
          <div class="appt-when"><b><?= h($a['start_time']) ?></b><span><?= h(fmt_date($a['date'])) ?></span></div>
          <div class="appt-info">
            <div class="t"><?= h($a['pfirst'] . ' ' . $a['plast']) ?></div>
            <div class="s"><?= h($a['reason'] ?? 'Visit') ?> · Ref <?= h($a['ref']) ?></div>
            <div class="s" style="margin-top:.3rem">
              <?php if ($a['rating']): ?><?= stars_html((float)$a['rating']) ?><?php if ($a['review_comment']): ?> · <?= h($a['review_comment']) ?><?php endif; ?>
              <?php else: ?><span class="muted"><?= cb_t('Not rated yet', 'لم يقيّم المريض بعد') ?></span><?php endif; ?>
            </div>
          </div>
          <div class="appt-actions">
            <a class="btn btn-soft btn-sm" href="<?= url('/doctor/patients/' . (int)$a['patient_id']) ?>"><?= cb_t('Patient profile', 'ملف المريض') ?></a>
            <a class="btn btn-ghost btn-sm" href="<?= url('/doctor/visit/' . (int)$a['id']) ?>"><?= $a['has_visit'] ? 'Notes' : cb_t('Visit notes', 'ملاحظات الزيارة') ?></a>
            <a class="btn btn-soft btn-sm" href="<?= url('/doctor/patients/' . (int)$a['patient_id'] . '/record?appt=' . (int)$a['id']) ?>"><?= cb_t('Add report', 'إضافة تقرير') ?></a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
