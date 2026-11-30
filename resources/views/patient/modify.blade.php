<?php /** @var array $a @var string $date */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/appointments') ?>">My appointments</a> / Reschedule</div>
  <h1>Reschedule appointment</h1>
  <p class="lead">Booking <b><?= h($a['ref']) ?></b> with Dr. <?= h($a['dfirst'] . ' ' . $a['dlast']) ?> — currently <?= h(fmt_date($a['date'])) ?> at <?= h($a['start_time']) ?>. Pick a new time below; your booking reference stays the same.</p>
</div>
<section class="section" style="padding-top:1.4rem">
  <div class="card card-pad narrow" style="margin-inline:auto">
    <div data-slot-picker data-doctor="<?= (int)$a['doctor_id'] ?>" data-api="<?= url('/api/slots') ?>" data-initial="<?= h($date >= date('Y-m-d') ? $date : date('Y-m-d')) ?>">
      <div class="date-nav" style="margin-bottom:.8rem">
        <?php for ($i = 0; $i < 7; $i++): $d = date('Y-m-d', strtotime("+$i day")); ?>
          <button type="button" class="date-pill" data-date="<?= $d ?>"><?= $i === 0 ? 'Today' : ($i === 1 ? 'Tomorrow' : date('D j M', strtotime($d))) ?></button>
        <?php endfor; ?>
        <input type="date" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+30 day')) ?>" value="<?= h($date) ?>" style="max-width:170px">
      </div>
      <div class="slots-status muted small"></div>
      <div class="slot-grid"></div>
    </div>
    <form method="post" action="<?= url('/appointments/' . (int)$a['id'] . '/modify') ?>" style="margin-top:1.2rem">
      <?= csrf_field() ?>
      <input type="hidden" name="slot_id" id="slot_id" value="">
      <div class="form-actions">
        <button class="btn btn-primary" id="bookSubmit" type="submit" disabled>Save new time</button>
        <a class="btn btn-ghost" href="<?= url('/appointments') ?>">Keep current time</a>
      </div>
    </form>
  </div>
</section>
