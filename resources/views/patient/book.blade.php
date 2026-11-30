<?php /** @var array $u @var array $doc @var string $date */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/') ?>">Home</a> / <a href="<?= url('/doctors') ?>">Doctors</a> / Book appointment</div>
  <h1>Book an appointment</h1>
  <p class="lead">Choose a day and time with Dr. <?= h($doc['first_name'] . ' ' . $doc['last_name']) ?><?= $doc['department'] ? ' (' . h($doc['department']) . ')' : '' ?>.</p>
</div>
<section class="section" style="padding-top:1.4rem">
  <div class="grid" style="grid-template-columns:1.25fr .75fr;align-items:start" id="bookGrid">
    <div class="card card-pad">
      <h3>1 · Pick a day</h3>
      <div data-slot-picker data-doctor="<?= (int)$doc['id'] ?>" data-api="<?= url('/api/slots') ?>" data-initial="<?= h($date >= date('Y-m-d') ? $date : date('Y-m-d')) ?>">
        <div class="date-nav" style="margin-bottom:.8rem">
          <?php for ($i = 0; $i < 7; $i++): $d = date('Y-m-d', strtotime("+$i day")); ?>
            <button type="button" class="date-pill" data-date="<?= $d ?>"><?= $i === 0 ? 'Today' : ($i === 1 ? 'Tomorrow' : date('D j M', strtotime($d))) ?></button>
          <?php endfor; ?>
          <input type="date" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+30 day')) ?>" value="<?= h($date) ?>" style="max-width:170px">
        </div>
        <h3 style="margin-top:1.2rem">2 · Pick a time</h3>
        <div class="slots-status muted small"></div>
        <div class="slot-grid"></div>
      </div>

      <form method="post" action="<?= url('/book?doctor=' . (int)$doc['id']) ?>" style="margin-top:1.4rem">
        <?= csrf_field() ?>
        <input type="hidden" name="slot_id" id="slot_id" value="">
        <h3>3 · Confirm</h3>
        <div class="field">
          <label for="reason">Reason for visit (optional)</label>
          <input type="text" id="reason" name="reason" placeholder="e.g. Follow-up visit" maxlength="200">
        </div>
        <div class="form-actions">
          <button class="btn btn-primary btn-lg" id="bookSubmit" type="submit" disabled>Book appointment</button>
          <span class="muted small">You will get a unique booking reference. Payment is at the clinic after the visit.</span>
        </div>
      </form>
    </div>

    <div class="card" style="overflow:hidden">
      <?php if (!empty($doc['photo'])): ?><img src="<?= url('/assets/img/doctors/' . h($doc['photo'])) ?>" alt="" style="width:100%;aspect-ratio:16/9;object-fit:cover"><?php endif; ?>
      <div class="card-pad">
        <span class="badge dep-badge" style="position:static"><?= h($doc['department'] ?? 'General') ?></span>
        <h3 style="margin-top:.5rem"><?= h($doc['title'] . ' ' . $doc['first_name'] . ' ' . $doc['last_name']) ?></h3>
        <p class="muted small">Booking as <b><?= h($u['first_name'] . ' ' . $u['last_name']) ?></b> (<?= h($u['email']) ?>)</p>
        <p class="muted small">Slots are reserved in real time — two patients cannot book the same time.</p>
      </div>
    </div>
  </div>
  <style>@media (max-width:860px){#bookGrid{grid-template-columns:1fr !important}}</style>
</section>
