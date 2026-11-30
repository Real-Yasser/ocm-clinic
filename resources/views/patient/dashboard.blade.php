<?php /** @var array $u @var array $up @var array $past */ ?>
<div class="page-head">
  <h1>Hello, <?= h($u['first_name']) ?></h1>
  <p class="lead">Here are your appointments and quick actions.</p>
</div>
<section class="section" style="padding-top:1.4rem">
  <div class="row-gap" style="margin-bottom:1.4rem">
    <a class="btn btn-primary" href="<?= url('/doctors') ?>">Book new appointment</a>
    <a class="btn btn-ghost" href="<?= url('/appointments') ?>">All my appointments</a>
    <a class="btn btn-ghost" href="<?= url('/records') ?>">My medical file</a>
    <a class="btn btn-ghost" href="<?= url('/my-enquiries') ?>">My enquiries</a>
    <a class="btn btn-ghost" href="<?= url('/messages') ?>"><?= cb_t('Messages', 'الرسائل') ?></a>
    <a class="btn btn-ghost" href="<?= url('/profile') ?>">My profile</a>
  </div>

  <h2 style="margin-bottom:1rem">Upcoming appointments</h2>
  <?php if (!$up): ?>
    <div class="card empty-state">
      <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M3 10h18M8 3v4M16 3v4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
      <h3>No upcoming appointments</h3>
      <p class="muted">Book a visit with one of our specialists.</p>
      <a class="btn btn-primary" href="<?= url('/doctors') ?>">Find a doctor</a>
    </div>
  <?php else: ?>
    <div class="appt-list">
      <?php foreach ($up as $a): ?>
        <div class="appt-item">
          <div class="appt-when"><b><?= h(date('j M', strtotime($a['date']))) ?></b><span><?= h($a['start_time']) ?></span></div>
          <div class="appt-info">
            <div class="t">Dr. <?= h($a['dfirst'] . ' ' . $a['dlast']) ?> <span class="badge badge-primary"><?= h($a['department'] ?? 'General') ?></span></div>
            <div class="s"><?= h(fmt_date($a['date'])) ?> · <?= h($a['start_time']) ?> – <?= h($a['end_time']) ?> · Ref <b><?= h($a['ref']) ?></b><?= $a['reason'] ? ' · ' . h($a['reason']) : '' ?></div>
          </div>
          <div class="appt-actions">
            <a class="btn btn-ghost btn-sm" href="<?= url('/confirmation/' . h($a['ref']) . '/pdf') ?>">PDF</a>
            <a class="btn btn-soft btn-sm" href="<?= url('/appointments/' . (int)$a['id'] . '/modify') ?>">Reschedule</a>
            <form method="post" action="<?= url('/appointments/' . (int)$a['id'] . '/cancel') ?>" data-confirm="Cancel your appointment on <?= h(fmt_date($a['date'])) ?> at <?= h($a['start_time']) ?>? The slot will become free for others." data-confirm-label="Yes, cancel it">
              <?= csrf_field() ?>
              <button class="btn btn-danger-soft btn-sm" type="submit">Cancel</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($past): ?>
    <h2 style="margin:2rem 0 1rem">History</h2>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>Date</th><th>Doctor</th><th>Department</th><th>Ref</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($past as $a): ?>
            <tr>
              <td class="cell-main"><?= h(fmt_date($a['date'])) ?><div class="cell-sub"><?= h($a['start_time']) ?></div></td>
              <td>Dr. <?= h($a['dfirst'] . ' ' . $a['dlast']) ?></td>
              <td><?= h($a['department'] ?? '—') ?></td>
              <td><?= h($a['ref']) ?></td>
              <td><?php $cls = ['booked' => 'badge-warn', 'completed' => 'badge-ok', 'cancelled' => 'badge-danger'][$a['status']] ?? 'badge'; ?><span class="badge <?= $cls ?>"><?= h(ucfirst($a['status'])) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
