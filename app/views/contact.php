<?php /** @var array|null $u */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/') ?>">Home</a> / Contact</div>
  <h1>Contact &amp; enquiries</h1>
  <p class="lead">Questions about appointments, working hours or services? Send us an enquiry and the clinic team will reply to your email.</p>
</div>
<section class="section" style="padding-top:1.4rem">
  <div class="grid" style="grid-template-columns:1.2fr .8fr;align-items:start" id="contactGrid">
    <form class="card card-pad" method="post" action="<?= url('/contact') ?>">
      <?= csrf_field() ?>
      <div class="form-grid">
        <?php if (!$u): ?>
          <div class="field"><label for="name">Your name</label><input type="text" id="name" name="name" required value="<?= h(post_in('name')) ?>"></div>
          <div class="field"><label for="email">Your email</label><input type="email" id="email" name="email" required value="<?= h(post_in('email')) ?>" placeholder="So we can reply to you"></div>
        <?php endif; ?>
        <div class="field full"><label for="subject">Subject</label><input type="text" id="subject" name="subject" value="<?= h(post_in('subject')) ?>" placeholder="e.g. Working hours"></div>
        <div class="field full"><label for="message">Your enquiry</label><textarea id="message" name="message" required placeholder="Write your question or feedback here…"><?= h(post_in('message')) ?></textarea></div>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Send enquiry</button>
        <?php if ($u && $u['role'] === 'patient'): ?><a class="btn btn-ghost" href="<?= url('/my-enquiries') ?>">My enquiries</a><?php endif; ?>
      </div>
    </form>
    <div class="card card-pad">
      <h3>Clinic information</h3>
      <p class="muted small">OCM Clinic<br>Gaza, Palestine</p>
      <p class="small"><b>Working hours</b><br><span class="muted">Saturday – Thursday: 9:00 – 18:00<br>Friday: closed</span></p>
      <p class="small"><b>Payment</b><br><span class="muted">Payment is made at the clinic after your appointment.</span></p>
    </div>
  </div>
  <style>@media (max-width:860px){#contactGrid{grid-template-columns:1fr !important}}</style>
</section>
