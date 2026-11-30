<section class="section narrow center-block">
  <div class="empty-state">
    <div class="empty-code"><?= h((string)$code) ?></div>
    <h1><?= h($message) ?></h1>
    <p class="muted">If you think this is a mistake, go back and try again, or contact the clinic.</p>
    <div class="row-gap">
      <a class="btn btn-primary" href="<?= url('/') ?>">Back to home</a>
      <a class="btn btn-ghost" href="<?= url('/contact') ?>">Contact us</a>
    </div>
  </div>
</section>
