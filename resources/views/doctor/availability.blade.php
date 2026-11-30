<?php /** @var array $byDate */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/doctor') ?>">Doctor dashboard</a> / Availability</div>
  <h1>My availability</h1>
  <p class="lead">Set the times patients can book. Booked slots cannot be removed.</p>
</div>
<section class="section" style="padding-top:1.4rem">
  <form class="card card-pad dw-avail-form" method="post" action="<?= url('/doctor/availability') ?>" style="margin-bottom:1.6rem">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <h3>Add available time</h3>
    <div class="dw-chips"><button type="button" class="date-pill" data-from="09:00" data-to="12:00"><?= cb_t('Morning', 'صباحاً') ?> 09-12</button><button type="button" class="date-pill" data-from="13:00" data-to="17:00"><?= cb_t('Afternoon', 'بعد الظهر') ?> 13-17</button><button type="button" class="date-pill" data-from="09:00" data-to="17:00"><?= cb_t('Full day', 'يوم كامل') ?> 09-17</button></div>
    <div class="dw-avail-grid">
      <div class="field"><label for="date">Date</label><input type="date" id="date" name="date" required min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+60 day')) ?>"></div>
      <div class="field"><label for="from">From</label><input type="time" id="from" name="from" required value="09:00"></div>
      <div class="field"><label for="to">To</label><input type="time" id="to" name="to" required value="12:00"></div>
      <div class="field"><label for="length">Slot length</label>
        <select id="length" name="length"><option value="15">15 min</option><option value="20">20 min</option><option value="30" selected>30 min</option><option value="45">45 min</option><option value="60">60 min</option></select>
      </div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Add slots</button><span class="muted small">Duplicate slots are skipped automatically.</span></div>
  </form>
  <script>document.querySelectorAll('.dw-chips [data-from]').forEach(function(b){b.addEventListener('click',function(){document.getElementById('from').value=b.dataset.from;document.getElementById('to').value=b.dataset.to;});});</script>

  <?php if (!$byDate): ?>
    <div class="card empty-state"><h3>No availability set</h3><p class="muted">Add your first available times above so patients can book you.</p></div>
  <?php else: ?>
    <?php foreach ($byDate as $date => $slots): ?>
      <div class="card card-pad" style="margin-bottom:1rem">
        <h3 style="margin-bottom:.8rem"><?= h(fmt_date($date)) ?></h3>
        <div class="slot-grid">
          <?php foreach ($slots as $s): ?>
            <?php if ((int)$s['booked'] > 0): ?>
              <span class="slot booked-tag" title="Booked by a patient"><?= h($s['start_time']) ?> ✓</span>
            <?php else: ?>
              <form method="post" action="<?= url('/doctor/availability') ?>" data-confirm="Remove the free slot at <?= h($s['start_time']) ?> on <?= h(fmt_date($date)) ?>?" data-confirm-label="Remove">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="slot_id" value="<?= (int)$s['id'] ?>">
                <button class="slot" type="submit" title="Free — click to remove"><?= h($s['start_time']) ?></button>
              </form>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
        <p class="muted small" style="margin:.7rem 0 0">Dashed = booked by a patient · solid = free (click to remove)</p>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
