<?php /** @var array $rows @var string $role @var string $q */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/admin') ?>">Admin</a> / Users</div>
  <h1>Manage users</h1>
</div>
<section class="section" style="padding-top:1.4rem">
  <form class="card card-pad" method="get" action="<?= url('/admin/users') ?>" style="display:flex;gap:.8rem;align-items:end;margin-bottom:1.2rem;flex-wrap:wrap">
    <div class="field" style="flex:2;min-width:180px"><label for="q">Search</label><input type="text" id="q" name="q" value="<?= h($q) ?>" placeholder="Name or email"></div>
    <div class="field" style="flex:1;min-width:140px"><label for="role">Role</label>
      <select id="role" name="role">
        <option value="">All roles</option>
        <?php foreach (['admin', 'doctor', 'patient'] as $r): ?>
          <option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn-primary" type="submit">Filter</button>
    <a class="btn btn-soft" href="<?= url('/admin/users/add') ?>">+ Add user</a>
  </form>

  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>User</th><th>Email</th><th>Role</th><th>Phone</th><th>Joined</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><div style="display:flex;align-items:center;gap:.6rem"><span class="avatar avatar-sm"><?= h(initials($r['first_name'], $r['last_name'])) ?></span><div><div class="cell-main"><?= h($r['first_name'] . ' ' . $r['last_name']) ?></div><?php if (!empty($r['department'])): ?><div class="cell-sub"><?= h($r['department']) ?></div><?php endif; ?></div></div></td>
            <td><?= h($r['email']) ?></td>
            <td><span class="badge <?= $r['role'] === 'admin' ? 'badge-danger' : ($r['role'] === 'doctor' ? 'badge-primary' : 'badge-ok') ?>"><?= h(ucfirst($r['role'])) ?></span></td>
            <td><?= h($r['phone'] ?? '—') ?></td>
            <td class="cell-sub"><?= h(fmt_dt($r['created_at'])) ?></td>
            <td>
              <div class="tbl-actions">
                <a class="btn btn-soft btn-sm" href="<?= url('/admin/users/' . (int)$r['id'] . '/edit') ?>">Edit</a>
                <form method="post" action="<?= url('/admin/users/' . (int)$r['id'] . '/delete') ?>" data-confirm="Delete <?= h($r['first_name'] . ' ' . $r['last_name']) ?> (<?= h($r['role']) ?>)? Their appointments will be removed too." data-confirm-label="Yes, delete user">
                  <?= csrf_field() ?>
                  <button class="btn btn-danger-soft btn-sm" type="submit">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6" class="muted" style="text-align:center;padding:2rem">No users found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
