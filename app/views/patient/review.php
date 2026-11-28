<?php /** @var array $a @var array|null $rv */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/records') ?>">My medical file</a> / Review</div>
  <h1>Review your visit</h1>
  <p class="lead">Visit with Dr. <?= h($a['dfirst'] . ' ' . $a['dlast']) ?> on <?= h(fmt_date($a['date'])) ?>. Your feedback helps other patients.</p>
</div>
<section class="section narrow" style="padding-top:1.4rem">
  <form class="card card-pad" method="post" action="<?= url('/appointments/' . (int)$a['id'] . '/review') ?>">
    <?= csrf_field() ?>
    <div class="field">
      <label>Your rating</label>
      <div class="star-input" role="radiogroup" aria-label="Rating">
        <?php for ($i = 5; $i >= 1; $i--): ?>
          <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= ($rv && (int)$rv['rating'] === $i) ? 'checked' : '' ?>><label for="star<?= $i ?>" title="<?= $i ?> stars">★</label>
        <?php endfor; ?>
      </div>
    </div>
    <div class="field">
      <label for="comment"><?= cb_t('Your notes (optional)', 'ملاحظاتك (اختياري)') ?></label>
      <textarea id="comment" name="comment" rows="4" maxlength="500" placeholder="<?= h(cb_t('Write your notes about the visit', 'اكتب ملاحظاتك عن الزيارة')) ?>"><?= h($rv['comment'] ?? '') ?></textarea>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= $rv ? 'Update review' : 'Submit review' ?></button>
      <a class="btn btn-ghost" href="<?= url('/records') ?>">Cancel</a>
    </div>
  </form>
</section>
