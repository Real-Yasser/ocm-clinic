<?php /** @var array $upcoming @var array $past */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/admin') ?>">Admin</a> / Appointments</div>
  <h1>Appointments</h1>
</div>
<section class="section" style="padding-top:1.4rem">
  <h2 style="margin-bottom:1rem">Upcoming (<?= count($upcoming) ?>)</h2>
  <div class="table-wrap" style="margin-bottom:2rem">
    <table class="tbl">
      <thead><tr><th>Ref</th><th>Date</th><th>Patient</th><th>Doctor</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($upcoming as $a): ?>
          <tr>
            <td class="cell-main"><?= h($a['ref']) ?></td>
            <td><?= h(fmt_date($a['date'])) ?> <span class="cell-sub"><?= h($a['start_time']) ?></span></td>
            <td><?= h($a['pfirst'] . ' ' . $a['plast']) ?></td>
            <td>Dr. <?= h($a['dfirst'] . ' ' . $a['dlast']) ?></td>
            <td><?php $cls = ['booked' => 'badge-warn', 'completed' => 'badge-ok', 'cancelled' => 'badge-danger'][$a['status']] ?? 'badge'; ?><span class="badge <?= $cls ?>"><?= h(ucfirst($a['status'])) ?></span></td>
            <td>
              <?php if ($a['status'] === 'booked'): ?>
                <div class="tbl-actions">
                  <form method="post" action="<?= url('/appointments/' . (int)$a['id'] . '/cancel') ?>" data-confirm="Cancel appointment <?= h($a['ref']) ?>?" data-confirm-label="Yes, cancel it"><?= csrf_field() ?><button class="btn btn-danger-soft btn-sm" type="submit">Cancel</button></form>
                </div>
              <?php else: ?><span class="muted small">—</span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$upcoming): ?><tr><td colspan="6" class="muted" style="text-align:center;padding:2rem">No upcoming appointments.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="section-head">
    <div><h2 style="margin:0">Past (<?= count($past) ?>)</h2><p class="muted small">Old appointments can be cleaned from the system.</p></div>
    <?php if ($past): ?>
      <form method="post" action="<?= url('/admin/appointments/delete-past') ?>" data-confirm="Delete ALL <?= count($past) ?> past appointments from the database? This cannot be undone." data-confirm-label="Delete all past">
        <?= csrf_field() ?>
        <button class="btn btn-danger btn-sm" type="submit">Delete all past appointments</button>
      </form>
    <?php endif; ?>
  </div>
  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>Ref</th><th>Date</th><th>Patient</th><th>Doctor</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($past as $a): ?>
          <tr>
            <td class="cell-main"><?= h($a['ref']) ?></td>
            <td><?= h(fmt_date($a['date'])) ?> <span class="cell-sub"><?= h($a['start_time']) ?></span></td>
            <td><?= h($a['pfirst'] . ' ' . $a['plast']) ?></td>
            <td>Dr. <?= h($a['dfirst'] . ' ' . $a['dlast']) ?></td>
            <td><?php $cls = ['booked' => 'badge-warn', 'completed' => 'badge-ok', 'cancelled' => 'badge-danger'][$a['status']] ?? 'badge'; ?><span class="badge <?= $cls ?>"><?= h(ucfirst($a['status'])) ?></span></td>
            <td><form method="post" action="<?= url('/admin/appointments/' . (int)$a['id'] . '/delete') ?>" data-confirm="Delete appointment <?= h($a['ref']) ?>?" data-confirm-label="Delete"><?= csrf_field() ?><button class="btn btn-danger-soft btn-sm" type="submit">Delete</button></form></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$past): ?><tr><td colspan="6" class="muted" style="text-align:center;padding:2rem">No past appointments.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
