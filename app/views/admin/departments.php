<?php /** @var array $rows */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/admin') ?>">Admin</a> / Departments</div>
  <h1>Departments</h1>
</div>
<section class="section" style="padding-top:1.4rem">
  <form class="card card-pad" method="post" action="<?= url('/admin/departments') ?>" style="margin-bottom:1.6rem">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="form-grid" style="grid-template-columns:1fr 2fr auto;align-items:end">
      <div class="field"><label for="name">Name</label><input type="text" id="name" name="name" required></div>
      <div class="field"><label for="description">Description</label><input type="text" id="description" name="description"></div>
      <button class="btn btn-primary" type="submit">Add department</button>
    </div>
  </form>
  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>Department</th><th>Description</th><th>Doctors</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($rows as $d): ?>
          <tr>
            <td class="cell-main"><?= h($d['name']) ?></td>
            <td><?= h($d['description'] ?? '—') ?></td>
            <td><?= (int)$d['doctors'] ?></td>
            <td><form method="post" action="<?= url('/admin/departments') ?>" data-confirm="Delete the department &quot;<?= h($d['name']) ?>&quot;?" data-confirm-label="Delete"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>"><button class="btn btn-danger-soft btn-sm" type="submit">Delete</button></form></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
