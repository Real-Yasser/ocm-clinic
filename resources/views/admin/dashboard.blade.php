<?php /** @var array $stats @var array $recent @var array $charts */ ?>
<div class="page-head">
  <h1>Admin dashboard</h1>
  <p class="lead">Clinic overview and management tools.</p>
</div>
<section class="section" style="padding-top:1.4rem">
  <div class="stat-grid" style="margin-bottom:1.6rem">
    <a class="stat" href="<?= url('/admin/users?role=patient') ?>" style="text-decoration:none;color:inherit"><div class="ic"><svg viewBox="0 0 24 24"><path d="M16 19v-1a4 4 0 0 0-8 0v1" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="12" cy="8" r="3.4" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></div><div><b><?= (int)$stats['patients'] ?></b><span>Patients</span></div></a>
    <a class="stat" href="<?= url('/admin/users?role=doctor') ?>" style="text-decoration:none;color:inherit"><div class="ic"><svg viewBox="0 0 24 24"><path d="M8 3v4a4 4 0 0 0 8 0V3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M12 11v4a5 5 0 0 0 5 5h0a3 3 0 0 0 3-3v-1" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="20" cy="14" r="1.6" fill="currentColor"/></svg></div><div><b><?= (int)$stats['doctors'] ?></b><span>Doctors</span></div></a>
    <a class="stat" href="<?= url('/admin/appointments') ?>" style="text-decoration:none;color:inherit"><div class="ic"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M3 10h18M8 3v4M16 3v4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></div><div><b><?= (int)$stats['upcoming'] ?></b><span>Upcoming appts (<?= (int)$stats['today'] ?> today)</span></div></a>
    <a class="stat" href="<?= url('/admin/enquiries') ?>" style="text-decoration:none;color:inherit"><div class="ic"><svg viewBox="0 0 24 24"><path d="M4 5h16v11H8l-4 4V5Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></div><div><b><?= (int)$stats['open_enquiries'] ?></b><span>Open enquiries</span></div></a>
  </div>

  <div class="row-gap" style="margin-bottom:1.6rem">
    <a class="btn btn-primary" href="<?= url('/admin/users/add') ?>">Add user</a>
    <a class="btn btn-ghost" href="<?= url('/admin/users') ?>">Manage users</a>
    <a class="btn btn-ghost" href="<?= url('/admin/appointments') ?>">Appointments</a>
    <a class="btn btn-ghost" href="<?= url('/admin/enquiries') ?>">Enquiries</a>
    <a class="btn btn-ghost" href="<?= url('/messages') ?>"><?= cb_t('Messages', 'الرسائل') ?></a>
    <a class="btn btn-ghost" href="<?= url('/admin/topics') ?>">Health topics</a>
    <a class="btn btn-ghost" href="<?= url('/admin/departments') ?>">Departments</a>
  </div>

  <h2 style="margin-bottom:1rem">Clinic activity</h2>
  <div class="charts">
    <div class="card card-pad chart-card">
      <h3>Bookings per day</h3>
      <?= chart_stacked($charts['days'], $charts['series'], ['completed' => '#0d9488', 'booked' => '#2563eb', 'cancelled' => '#f87171']) ?>
      <div class="legend"><span><i style="background:#0d9488"></i>Completed</span><span><i style="background:#2563eb"></i>Booked</span><span><i style="background:#f87171"></i>Cancelled</span><span>Last 14 days and next 6</span></div>
    </div>
    <div class="card card-pad chart-card">
      <h3>Bookings by department</h3>
      <?= chart_hbar(array_map(fn($r) => [$r['label'], (int)$r['c']], $charts['byDep'])) ?>
    </div>
    <div class="card card-pad chart-card">
      <h3>Appointment status</h3>
      <?= chart_donut($charts['status'], ['completed' => '#0d9488', 'booked' => '#2563eb', 'cancelled' => '#f87171']) ?>
      <div class="legend"><span><i style="background:#0d9488"></i>Completed <?= (int)$charts['status']['completed'] ?></span><span><i style="background:#2563eb"></i>Booked <?= (int)$charts['status']['booked'] ?></span><span><i style="background:#f87171"></i>Cancelled <?= (int)$charts['status']['cancelled'] ?></span></div>
    </div>
    <div class="card card-pad chart-card">
      <h3>Average doctor rating</h3>
      <?= chart_hbar(array_map(fn($r) => ['Dr. ' . $r['last_name'], round((float)$r['avg_r'], 1)], $charts['ratings']), 'bar2', 5.0, ' ★') ?>
    </div>
  </div>

  <h2 style="margin-bottom:1rem">Latest bookings</h2>
  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>Ref</th><th>Patient</th><th>Doctor</th><th>Date</th><th>Status</th><th>Booked at</th></tr></thead>
      <tbody>
        <?php foreach ($recent as $a): ?>
          <tr>
            <td class="cell-main"><?= h($a['ref']) ?></td>
            <td><?= h($a['pfirst'] . ' ' . $a['plast']) ?></td>
            <td>Dr. <?= h($a['dfirst'] . ' ' . $a['dlast']) ?></td>
            <td><?= h(fmt_date($a['date'])) ?> <span class="cell-sub"><?= h($a['start_time']) ?></span></td>
            <td><?php $cls = ['booked' => 'badge-warn', 'completed' => 'badge-ok', 'cancelled' => 'badge-danger'][$a['status']] ?? 'badge'; ?><span class="badge <?= $cls ?>"><?= h(ucfirst($a['status'])) ?></span></td>
            <td class="cell-sub"><?= h(fmt_dt($a['created_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
