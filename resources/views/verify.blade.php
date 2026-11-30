<?php /** @var array $a */ ?>
<section class="section narrow">
  <div class="card card-pad" style="text-align:center">
    <span class="badge <?= $a['status'] === 'booked' ? 'badge-ok' : ($a['status'] === 'completed' ? 'badge-primary' : 'badge-danger') ?>"><?= $a['status'] === 'booked' ? 'Valid booking' : ucfirst($a['status']) ?></span>
    <h1 style="margin-top:.7rem"><?= h($a['ref']) ?></h1>
    <p class="muted">OCM Clinic booking verification</p>
    <div class="table-wrap" style="box-shadow:none;border:0;text-align:start"><table class="tbl" style="min-width:0"><tbody>
      <tr><td class="cell-sub">Patient</td><td class="cell-main"><?= h(initials($a['pfirst'], $a['plast'])) ?> (name hidden for privacy)</td></tr>
      <tr><td class="cell-sub">Doctor</td><td class="cell-main">Dr. <?= h($a['dfirst'] . ' ' . $a['dlast']) ?></td></tr>
      <tr><td class="cell-sub">Department</td><td class="cell-main"><?= h($a['department'] ?? 'General') ?></td></tr>
      <tr><td class="cell-sub">Date</td><td class="cell-main"><?= h(fmt_date($a['date'])) ?></td></tr>
      <tr><td class="cell-sub">Time</td><td class="cell-main"><?= h($a['start_time']) ?> - <?= h($a['end_time']) ?></td></tr>
    </tbody></table></div>
  </div>
</section>
