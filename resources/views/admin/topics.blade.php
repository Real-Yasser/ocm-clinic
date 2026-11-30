<?php /** @var array $rows */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/admin') ?>">Admin</a> / Health topics</div>
  <h1>Health topics</h1>
</div>
<section class="section" style="padding-top:1.4rem">
  <form class="card card-pad" method="post" action="<?= url('/admin/topics') ?>" style="margin-bottom:1.6rem">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <h3>Add a topic</h3>
    <div class="form-grid">
      <div class="field"><label for="title">Title</label><input type="text" id="title" name="title" required></div>
      <div class="field"><label for="category">Category</label><input type="text" id="category" name="category" placeholder="e.g. Nutrition"></div>
      <div class="field full"><label for="body">Content</label><textarea id="body" name="body" required></textarea></div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Publish topic</button></div>
  </form>

  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>Title</th><th>Category</th><th>Published</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($rows as $t): ?>
          <tr>
            <td class="cell-main"><a href="<?= url('/topics/' . (int)$t['id']) ?>"><?= h($t['title']) ?></a></td>
            <td><?= h($t['category'] ?? '—') ?></td>
            <td class="cell-sub"><?= h(fmt_dt($t['created_at'])) ?></td>
            <td><form method="post" action="<?= url('/admin/topics') ?>" data-confirm="Delete the topic &quot;<?= h($t['title']) ?>&quot;?" data-confirm-label="Delete"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="btn btn-danger-soft btn-sm" type="submit">Delete</button></form></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
