<?php /** @var array $a */ ?>
<section class="section narrow">
  <div class="card" style="overflow:hidden">
    <div class="confirm-hero">
      <div class="confirm-check"><svg viewBox="0 0 24 24"><path d="M4.5 12.5l5 5L19.5 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
      <h1>Appointment booked</h1>
      <p class="muted">A confirmation was sent to your email. Keep your booking reference:</p>
      <div class="ref-box">
        <svg viewBox="0 0 24 24" style="width:20px;height:20px;color:var(--primary)"><path d="M9 3v2m6-2v2M4 8h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <?= h($a['ref']) ?>
      </div>
    </div>
    <div class="card-pad" style="border-top:1px solid var(--border)">
      <div class="table-wrap" style="box-shadow:none;border:0">
        <table class="tbl" style="min-width:0">
          <tbody>
            <tr><td class="cell-sub">Doctor</td><td class="cell-main">Dr. <?= h($a['dfirst'] . ' ' . $a['dlast']) ?></td></tr>
            <tr><td class="cell-sub">Department</td><td class="cell-main"><?= h($a['department'] ?? 'General') ?></td></tr>
            <tr><td class="cell-sub">Date</td><td class="cell-main"><?= h(fmt_date($a['date'])) ?></td></tr>
            <tr><td class="cell-sub">Time</td><td class="cell-main"><?= h($a['start_time']) ?> – <?= h($a['end_time']) ?></td></tr>
            <?php if ($a['reason']): ?><tr><td class="cell-sub">Reason</td><td class="cell-main"><?= h($a['reason']) ?></td></tr><?php endif; ?>
            <tr><td class="cell-sub">Status</td><td><span class="badge badge-ok">Booked</span></td></tr>
          </tbody>
        </table>
      </div>
      <div class="confirm-qr">
        <div class="qr-box"><?= qr_svg(verify_url($a['ref'])) ?></div>
        <span class="muted small">Show this QR code at the reception</span>
      </div>
      <div class="form-actions">
        <a class="btn btn-primary" href="<?= url('/confirmation/' . h($a['ref']) . '/pdf') ?>">Download PDF</a>
        <a class="btn btn-soft" href="<?= url('/dashboard') ?>">Go to my dashboard</a>
        <a class="btn btn-ghost" href="<?= url('/appointments/' . (int)$a['id'] . '/modify') ?>">Change time</a>
      </div>
    </div>
  </div>
</section>
