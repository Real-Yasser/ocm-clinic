<?php /** @var array $rows */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/dashboard') ?>">Dashboard</a> / My appointments</div>
  <h1>My appointments</h1>
  <p class="lead">View, reschedule or cancel your bookings. Only future booked visits can be changed.</p>
</div>
<section class="section" style="padding-top:1.4rem">
  <?php if (!$rows): ?>
    <div class="card empty-state">
      <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M3 10h18M8 3v4M16 3v4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
      <h3>No appointments yet</h3>
      <p class="muted">Book your first visit with one of our doctors.</p>
      <a class="btn btn-primary" href="<?= url('/doctors') ?>">Find a doctor</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>Date</th><th>Doctor</th><th>Reason</th><th>Ref</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $a): $future = $a['status'] === 'booked' && $a['date'] >= date('Y-m-d'); ?>
            <tr>
              <td class="cell-main"><?= h(fmt_date($a['date'])) ?><div class="cell-sub"><?= h($a['start_time']) ?> – <?= h($a['end_time']) ?></div></td>
              <td>Dr. <?= h($a['dfirst'] . ' ' . $a['dlast']) ?><div class="cell-sub"><?= h($a['department'] ?? '—') ?></div></td>
              <td><?= h($a['reason'] ?? '—') ?></td>
              <td><?= h($a['ref']) ?></td>
              <td><?php $cls = ['booked' => 'badge-warn', 'completed' => 'badge-ok', 'cancelled' => 'badge-danger'][$a['status']] ?? 'badge'; ?><span class="badge <?= $cls ?>"><?= h(ucfirst($a['status'])) ?></span></td>
              <td>
                <?php if ($future): ?>
                  <div class="tbl-actions">
                    <a class="btn btn-ghost btn-sm" href="<?= url('/confirmation/' . h($a['ref']) . '/pdf') ?>">PDF</a>
                    <a class="btn btn-soft btn-sm" href="<?= url('/appointments/' . (int)$a['id'] . '/modify') ?>">Reschedule</a>
                    <form method="post" action="<?= url('/appointments/' . (int)$a['id'] . '/cancel') ?>" data-confirm="Cancel your appointment on <?= h(fmt_date($a['date'])) ?> at <?= h($a['start_time']) ?>?" data-confirm-label="Yes, cancel it">
                      <?= csrf_field() ?>
                      <button class="btn btn-danger-soft btn-sm" type="submit">Cancel</button>
                    </form>
                  </div>
                <?php elseif ($a['status'] === 'completed'): ?>
                  <div class="tbl-actions">
                    <?php if ($a['rating']): ?><?= stars_html((float)$a['rating']) ?><?php endif; ?>
                    <a class="btn btn-soft btn-sm" href="<?= url('/appointments/' . (int)$a['id'] . '/review') ?>"><?= $a['rating'] ? cb_t('Edit review', 'تعديل التقييم') : cb_t('Rate this visit', 'قيّم الزيارة') ?></a>
                  </div>
                <?php else: ?><span class="muted small">—</span><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
