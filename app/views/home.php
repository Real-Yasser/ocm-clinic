<?php /** @var array $deps @var array $docs @var array $topics @var array $stats */ ?>
<section class="hero">
  <div class="hero-inner">
    <div>
      <h1>Your doctor's appointment, booked in a minute.</h1>
      <p class="lead">OCM Clinic connects you with trusted specialists. Search by department, pick a time that suits you, and manage your visits online — no queues, no phone calls.</p>
      <div class="hero-badges">
        <span class="hero-badge">Online booking 24/7</span>
        <span class="hero-badge">Trusted specialists</span>
        <span class="hero-badge">Free cancellation</span>
      </div>
      <div class="row-gap">
        <a class="btn btn-lg" style="background:#fff;color:#0b7a70" href="<?= url('/doctors') ?>">Find a doctor</a>
        <?php $heroUser = current_user(); ?>
        <?php if ($heroUser): ?>
          <a class="btn btn-lg btn-ghost" style="color:#fff;border-color:rgba(255,255,255,.5)" href="<?= url(home_for($heroUser)) ?>">Dashboard</a>
        <?php else: ?>
          <a class="btn btn-lg btn-ghost" style="color:#fff;border-color:rgba(255,255,255,.5)" href="<?= url('/register') ?>">Create account</a>
        <?php endif; ?>
      </div>
    </div>
    <div class="hero-media">
      <img src="<?= url('/assets/img/hero.jpg') ?>" alt="Doctor consulting a patient at OCM Clinic">
      <div class="hero-card">
        <div class="pulse"><svg viewBox="0 0 24 24"><path d="M6 12h3l2-4 3 8 2-4h3" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
        <div><b><?= (int)$stats['appointments'] ?>+ appointments</b><span>booked through the platform</span></div>
      </div>
    </div>
  </div>
</section>

<div class="search-panel">
  <form class="card" method="get" action="<?= url('/doctors') ?>">
    <div class="field">
      <label for="q">Doctor's name</label>
      <input type="text" id="q" name="q" placeholder="e.g. Dr. Haddad" value="<?= h(get_in('q')) ?>">
    </div>
    <div class="field">
      <label for="dep">Department</label>
      <select id="dep" name="dep">
        <option value="0">All departments</option>
        <?php foreach ($deps as $d): ?>
          <option value="<?= (int)$d['id'] ?>"><?= h($d['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn-primary" type="submit">
      <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="M16.5 16.5L21 21" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
      Search
    </button>
  </form>
</div>

<section class="section">
  <div class="stat-grid">
    <div class="stat"><div class="ic"><svg viewBox="0 0 24 24"><path d="M16 19v-1a4 4 0 0 0-8 0v1" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="12" cy="8" r="3.4" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></div><div><b><?= (int)$stats['doctors'] ?></b><span>Specialist doctors</span></div></div>
    <div class="stat"><div class="ic"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M3 10h18M8 3v4M16 3v4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></div><div><b><?= (int)$stats['departments'] ?></b><span>Medical departments</span></div></div>
    <div class="stat"><div class="ic"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 7v5l3.5 2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></div><div><b>30 min</b><span>Average visit length</span></div></div>
    <div class="stat"><div class="ic"><svg viewBox="0 0 24 24"><path d="M12 21s-7.5-4.9-9.5-9.6C1 7.6 3.6 4 7.2 4c2 0 3.7 1.1 4.8 2.8C13.1 5.1 14.8 4 16.8 4c3.6 0 6.2 3.6 4.7 7.4C19.5 16.1 12 21 12 21Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></div><div><b>24/7</b><span>Online access</span></div></div>
  </div>
</section>

<section class="section">
  <div class="section-head">
    <div><h2>Our departments</h2><p>Care across the specialties our community needs most.</p></div>
    <a class="btn btn-ghost btn-sm" href="<?= url('/doctors') ?>">All doctors</a>
  </div>
  <div class="dep-grid">
    <?php
    $icons = [
      'General Medicine' => '<path d="M8 3v4a4 4 0 0 0 8 0V3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M12 11v4a5 5 0 0 0 5 5h0a3 3 0 0 0 3-3v-1" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="20" cy="14" r="1.6" fill="currentColor"/>',
      'Cardiology' => '<path d="M12 21s-7.5-4.9-9.5-9.6C1 7.6 3.6 4 7.2 4c2 0 3.7 1.1 4.8 2.8C13.1 5.1 14.8 4 16.8 4c3.6 0 6.2 3.6 4.7 7.4C19.5 16.1 12 21 12 21Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>',
      'Pediatrics' => '<circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M5 21c.8-3.5 3.5-5.5 7-5.5s6.2 2 7 5.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>',
      'Dermatology' => '<circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="9" cy="10" r="1" fill="currentColor"/><circle cx="14.5" cy="9" r="1.4" fill="currentColor"/><circle cx="11" cy="14.5" r="1.2" fill="currentColor"/><circle cx="15" cy="14" r=".8" fill="currentColor"/>',
      'Dentistry' => '<path d="M7 4c-2.2 0-3.5 1.8-3.5 4 0 4 2 11 3.3 11 1.4 0 1.2-4 2.7-4h1c1.5 0 1.3 4 2.7 4 1.3 0 3.3-7 3.3-11 0-2.2-1.3-4-3.5-4-1.5 0-2 .8-3 .8s-1.5-.8-3-.8Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>',
      'Orthopedics' => '<path d="M7 17.5 17.5 7M7.5 13.5l3 3M13.5 7.5l3 3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="6" cy="18" r="2.2" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="18" cy="6" r="2.2" fill="none" stroke="currentColor" stroke-width="1.8"/>',
      'Ophthalmology' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.8"/>',
      'Neurology' => '<path d="M9 3.5A3.5 3.5 0 0 0 5.5 7c-1.8.6-3 2.2-3 4.2 0 1.6.8 3 2.2 3.7A4 4 0 0 0 8 21.5c1.4.6 3 .2 4-1V4.5c-1-.7-2.2-1-3-1Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M15 3.5c.8 0 2 .3 3 1v16c1 1.2 2.6 1.6 4 1a4 4 0 0 0-2.7-6.6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" opacity="0"/>',
    ];
    foreach ($deps as $d): ?>
      <a class="card dep-card" href="<?= url('/doctors?dep=' . (int)$d['id']) ?>">
        <div class="ic"><svg viewBox="0 0 24 24"><?= $icons[$d['name']] ?? '<circle cx="12" cy="12" r="8" fill="none" stroke="currentColor" stroke-width="1.8"/>' ?></svg></div>
        <b><?= h($d['name']) ?></b>
        <span><?= h($d['description'] ?? '') ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="section">
  <div class="section-head">
    <div><h2>Meet our doctors</h2><p>Book directly with the specialist you choose.</p></div>
    <a class="btn btn-ghost btn-sm" href="<?= url('/doctors') ?>">View all</a>
  </div>
  <div class="grid grid-3">
    <?php foreach ($docs as $doc): ?>
      <?php require __DIR__ . '/partials/doc_card.php'; ?>
    <?php endforeach; ?>
  </div>
</section>

<section class="section">
  <div class="section-head">
    <div><h2>Health library</h2><p>Reliable, doctor-written health education for every family.</p></div>
    <a class="btn btn-ghost btn-sm" href="<?= url('/topics') ?>">All topics</a>
  </div>
  <div class="grid grid-3">
    <?php foreach ($topics as $t): ?>
      <a class="card topic-card" href="<?= url('/topics/' . (int)$t['id']) ?>">
        <?php if (!empty($t['image'])): ?><img src="<?= url('/assets/img/topics/' . h($t['image'])) ?>" alt="<?= h($t['title']) ?>"><?php endif; ?>
        <div class="topic-body">
          <span class="badge badge-primary"><?= h($t['category'] ?? 'Health') ?></span>
          <h3 style="margin-top:.5rem"><?= h($t['title']) ?></h3>
          <p><?= h(mb_strimwidth(preg_replace('/\s+/', ' ', trim(explode("\n", $t['body'])[0])), 0, 110, '…')) ?></p>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="section">
  <div class="card card-pad" style="display:flex;gap:1.5rem;align-items:center;justify-content:space-between;flex-wrap:wrap;background:linear-gradient(135deg,var(--primary) 0%,var(--accent) 140%);border:0;color:#fff">
    <div>
      <h2 style="color:#fff">Ready to book your visit?</h2>
      <?php if (current_user()): ?>
        <p style="margin:0;opacity:.9">Choose your appointment time in under a minute.</p>
      <?php else: ?>
        <p style="margin:0;opacity:.9">Create a free account and choose your appointment time in under a minute.</p>
      <?php endif; ?>
    </div>
    <?php if (current_user()): ?>
      <a class="btn btn-lg" style="background:#fff;color:#0b7a70" href="<?= url('/doctors') ?>">Book now</a>
    <?php else: ?>
      <a class="btn btn-lg" style="background:#fff;color:#0b7a70" href="<?= url('/register') ?>">Get started</a>
    <?php endif; ?>
  </div>
</section>
