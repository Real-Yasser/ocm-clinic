<?php /** @var array $u @var array|null $prof @var array $today @var array $up @var array $counts @var array $done @var array|null $next @var array $reviews */
$hr = (int)date('G');
$greet = $hr < 12 ? cb_t('Good morning', 'صباح الخير') : ($hr < 18 ? cb_t('Good afternoon', 'مساء الخير') : cb_t('Good evening', 'مساء الخير'));
$dayLabel = function (string $d): string {
    if ($d === date('Y-m-d')) return cb_t('Today', 'اليوم');
    if ($d === date('Y-m-d', strtotime('+1 day'))) return cb_t('Tomorrow', 'غداً');
    return fmt_date($d);
};
$upByDay = []; foreach ($up as $a) $upByDay[$a['date']][] = $a;
?>
<section class="dw-hero">
  <div>
    <div class="dw-hello"><?= $greet ?>, <?= h('Dr. ' . $u['last_name']) ?></div>
    <div class="dw-sub"><?= h($prof['department'] ?? cb_t('General', 'عام')) ?> · <?= h(fmt_date(date('Y-m-d'))) ?></div>
  </div>
  <div class="dw-hero-actions">
    <a class="btn btn-primary btn-sm" href="<?= url('/doctor/availability') ?>">+ <?= cb_t('Add availability', 'إضافة أوقات') ?></a>
    <a class="btn btn-ghost btn-sm" href="<?= url('/doctor/calendar') ?>"><?= cb_t('Weekly schedule', 'الجدول الأسبوعي') ?></a>
  </div>
</section>

<div class="dw-body">
  <div class="dw-kpis">
    <div class="dw-kpi"><span><?= cb_t('Visits today', 'زيارات اليوم') ?></span><b><?= (int)$counts['today'] ?></b></div>
    <div class="dw-kpi"><span><?= cb_t('Upcoming', 'القادمة') ?></span><b><?= (int)$counts['upcoming'] ?></b></div>
    <div class="dw-kpi"><span><?= cb_t('Patients', 'المرضى') ?></span><b><?= (int)$counts['patients'] ?></b></div>
    <div class="dw-kpi"><span><?= cb_t('Rating', 'التقييم') ?></span><b><?= $counts['reviews'] ? h(number_format($counts['rating'], 1)) . ' <i>★</i>' : '—' ?></b><small><?= $counts['reviews'] ? (int)$counts['reviews'] . ' ' . cb_t('reviews', 'تقييم') : cb_t('No reviews yet', 'لا تقييمات بعد') ?></small></div>
  </div>

  <div class="dw-cols">
    <div class="dw-col-main">
      <?php if ($next): ?>
      <div class="dw-next">
        <div class="dw-next-label"><?= cb_t('Next patient', 'المريض التالي') ?></div>
        <div class="dw-next-row">
          <div class="dw-next-time"><b><?= h($next['start_time']) ?></b><span><?= h($dayLabel($next['date'])) ?></span></div>
          <div class="dw-next-info">
            <div class="t"><?= h($next['pfirst'] . ' ' . $next['plast']) ?></div>
            <div class="s"><?= h($next['reason'] ?? cb_t('Visit', 'زيارة')) ?> · <?= h($next['ref']) ?></div>
          </div>
        </div>
        <div class="dw-next-actions">
          <a class="btn btn-sm" href="<?= url('/doctor/patients/' . (int)$next['patient_id']) ?>"><?= cb_t('Patient profile', 'ملف المريض') ?></a>
          <a class="btn btn-sm" href="<?= url('/doctor/visit/' . (int)$next['id']) ?>"><?= cb_t('Visit notes', 'ملاحظات الزيارة') ?></a>
        </div>
      </div>
      <?php endif; ?>

      <div class="dw-card">
        <div class="dw-card-head"><h2><?= cb_t('Visits to complete', 'زيارات بانتظار الإنهاء') ?></h2><span class="badge badge-primary"><?= count($today) ?></span></div>
        <?php if (!$today): ?>
          <p class="muted dw-empty"><?= cb_t('Nothing waiting. You are all caught up.', 'لا شيء بانتظارك. كل شيء منجز.') ?></p>
        <?php else: foreach ($today as $a): ?>
          <div class="dw-visit">
            <div class="dw-visit-time"><b><?= h($a['start_time']) ?></b><span><?= $a['date'] < date('Y-m-d') ? h(fmt_date($a['date'])) : h($a['end_time']) ?></span></div>
            <div class="dw-visit-info">
              <div class="t"><?= h($a['pfirst'] . ' ' . $a['plast']) ?></div>
              <div class="s"><?= h($a['reason'] ?? cb_t('Visit', 'زيارة')) ?> · <?= h($a['ref']) ?></div>
              <div class="s"><?= h($a['pphone'] ?? cb_t('no phone', 'لا هاتف')) ?></div>
            </div>
            <div class="dw-visit-actions">
              <form method="post" action="<?= url('/doctor/appointments/' . (int)$a['id'] . '/complete') ?>" data-confirm="<?= h(cb_t('Mark this visit as completed? The patient will be able to rate it.', 'تأكيد إنهاء هذه الزيارة؟ سيتمكن المريض من تقييمها.')) ?>" data-confirm-label="<?= h(cb_t('Yes, completed', 'نعم، انتهت')) ?>"><?= csrf_field() ?><button class="btn btn-primary btn-sm" type="submit"><?= cb_t('Complete', 'إنهاء') ?></button></form>
              <a class="btn btn-ghost btn-sm" href="<?= url('/doctor/visit/' . (int)$a['id']) ?>"><?= cb_t('Notes', 'ملاحظات') ?></a>
              <a class="btn btn-ghost btn-sm" href="<?= url('/doctor/patients/' . (int)$a['patient_id']) ?>"><?= cb_t('Profile', 'الملف') ?></a>
              <form method="post" action="<?= url('/appointments/' . (int)$a['id'] . '/cancel') ?>" data-confirm="Cancel the visit of <?= h($a['pfirst'] . ' ' . $a['plast']) ?> at <?= h($a['start_time']) ?>?" data-confirm-label="Yes, cancel it"><?= csrf_field() ?><button class="btn btn-danger-soft btn-sm" type="submit"><?= cb_t('Cancel', 'إلغاء') ?></button></form>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>

      <div class="dw-card">
        <div class="dw-card-head"><h2><?= cb_t('Upcoming appointments', 'المواعيد القادمة') ?></h2><span class="badge"><?= count($up) ?></span></div>
        <?php if (!$up): ?>
          <p class="muted dw-empty"><?= cb_t('No upcoming visits. Add availability so patients can book you.', 'لا زيارات قادمة. أضف أوقاتاً ليتمكن المرضى من الحجز.') ?></p>
        <?php else: foreach ($upByDay as $d => $list): ?>
          <div class="dw-day"><?= h($dayLabel($d)) ?></div>
          <?php foreach ($list as $a): ?>
            <div class="dw-visit">
              <div class="dw-visit-time"><b><?= h($a['start_time']) ?></b><span><?= h($a['end_time']) ?></span></div>
              <div class="dw-visit-info">
                <div class="t"><?= h($a['pfirst'] . ' ' . $a['plast']) ?></div>
                <div class="s"><?= h($a['reason'] ?? cb_t('Visit', 'زيارة')) ?> · <?= h($a['ref']) ?></div>
              </div>
              <div class="dw-visit-actions">
                <a class="btn btn-soft btn-sm" href="<?= url('/doctor/patients/' . (int)$a['patient_id']) ?>"><?= cb_t('Profile', 'الملف') ?></a>
                <form method="post" action="<?= url('/appointments/' . (int)$a['id'] . '/cancel') ?>" data-confirm="Cancel the visit of <?= h($a['pfirst'] . ' ' . $a['plast']) ?> on <?= h(fmt_date($a['date'])) ?>?" data-confirm-label="Yes, cancel it"><?= csrf_field() ?><button class="btn btn-danger-soft btn-sm" type="submit"><?= cb_t('Cancel', 'إلغاء') ?></button></form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <aside class="dw-col-side">
      <div class="dw-card">
        <div class="dw-card-head"><h2><?= cb_t('Quick actions', 'إجراءات سريعة') ?></h2></div>
        <div class="dw-actions">
          <a href="<?= url('/doctor/availability') ?>"><?= cb_t('Manage availability', 'إدارة أوقات العمل') ?></a>
          <a href="<?= url('/doctor/calendar') ?>"><?= cb_t('Weekly schedule', 'الجدول الأسبوعي') ?></a>
          <a href="<?= url('/doctor/patients') ?>"><?= cb_t('My patients', 'مرضاي') ?></a>
          <a href="<?= url('/messages') ?>"><?= cb_t('Messages', 'الرسائل') ?></a>
          <a href="<?= url('/profile') ?>"><?= cb_t('My profile', 'ملفي الشخصي') ?></a>
        </div>
      </div>

      <div class="dw-card">
        <div class="dw-card-head"><h2><?= cb_t('Recent reviews', 'آخر التقييمات') ?></h2></div>
        <?php if (!$reviews): ?><p class="muted dw-empty"><?= cb_t('No reviews yet.', 'لا تقييمات بعد.') ?></p>
        <?php else: foreach ($reviews as $r): ?>
          <div class="dw-review">
            <div><?= stars_html((float)$r['rating']) ?></div>
            <?php if ($r['comment']): ?><p><?= h($r['comment']) ?></p><?php endif; ?>
            <small class="muted"><?= h($r['first_name'] . ' ' . mb_substr($r['last_name'], 0, 1) . '.') ?></small>
          </div>
        <?php endforeach; endif; ?>
      </div>

      <div class="dw-card">
        <div class="dw-card-head"><h2><?= cb_t('Completed visits', 'الزيارات المنتهية') ?></h2></div>
        <?php if (!$done): ?><p class="muted dw-empty"><?= cb_t('No completed visits yet.', 'لا توجد زيارات منتهية بعد.') ?></p>
        <?php else: foreach ($done as $a): ?>
          <div class="dw-done">
            <div class="dw-done-top"><b><?= h($a['pfirst'] . ' ' . $a['plast']) ?></b><small class="muted"><?= h(fmt_date($a['date'])) ?></small></div>
            <div class="dw-done-btns">
              <a class="btn btn-ghost btn-sm" href="<?= url('/doctor/visit/' . (int)$a['id']) ?>"><?= $a['has_visit'] ? cb_t('Notes', 'ملاحظات') : cb_t('Visit notes', 'ملاحظات الزيارة') ?></a>
              <a class="btn btn-soft btn-sm" href="<?= url('/doctor/patients/' . (int)$a['patient_id'] . '/record?appt=' . (int)$a['id']) ?>"><?= cb_t('Add report', 'إضافة تقرير') ?></a>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </aside>
  </div>
</div>
