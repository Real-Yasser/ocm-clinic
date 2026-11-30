<?php /** @var array $rows */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/admin') ?>">Admin</a> / Enquiries</div>
  <h1>Enquiries</h1>
  <p class="lead">Read and reply to messages from patients and visitors. Replies are emailed to the sender.</p>
</div>
<section class="section" style="padding-top:1.4rem">
  <?php if (!$rows): ?>
    <div class="card empty-state"><h3>No enquiries</h3><p class="muted">New enquiries from the contact page will appear here.</p></div>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($rows as $e): ?>
        <div class="card enquiry-card">
          <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap">
            <div>
              <b><?= h($e['subject'] ?: 'General enquiry') ?></b>
              <span class="muted small">· from <?= h($e['name']) ?> &lt;<?= h($e['email']) ?>&gt; · <?= h(fmt_dt($e['created_at'])) ?></span>
            </div>
            <?php if ($e['status'] === 'replied'): ?><span class="badge badge-ok">Replied</span><?php else: ?><span class="badge badge-warn">Open</span><?php endif; ?>
          </div>
          <p style="margin:.6rem 0 0"><?= nl2br(h($e['message'])) ?></p>
          <?php if ($e['reply']): ?>
            <div class="reply-box"><b>Your reply</b> <span class="muted small">· <?= h(fmt_dt($e['replied_at'])) ?></span><br><?= nl2br(h($e['reply'])) ?></div>
          <?php endif; ?>
          <div class="form-actions">
            <button class="btn btn-soft btn-sm" type="button" data-reply-toggle="reply-<?= (int)$e['id'] ?>"><?= $e['reply'] ? 'Edit reply' : 'Reply' ?></button>
            <form method="post" action="<?= url('/admin/enquiries/' . (int)$e['id'] . '/delete') ?>" data-confirm="Delete this enquiry from <?= h($e['name']) ?>?" data-confirm-label="Delete">
              <?= csrf_field() ?>
              <button class="btn btn-danger-soft btn-sm" type="submit">Delete</button>
            </form>
          </div>
          <form id="reply-<?= (int)$e['id'] ?>" style="display:none;margin-top:.8rem" method="post" action="<?= url('/admin/enquiries/' . (int)$e['id'] . '/reply') ?>">
            <?= csrf_field() ?>
            <div class="field"><label for="rta<?= (int)$e['id'] ?>">Reply to <?= h($e['email']) ?></label>
            <textarea id="rta<?= (int)$e['id'] ?>" name="reply" required><?= h($e['reply'] ?? '') ?></textarea></div>
            <div class="form-actions"><button class="btn btn-primary btn-sm" type="submit">Save &amp; send reply</button></div>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
