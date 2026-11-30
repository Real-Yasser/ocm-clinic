<?php /** @var array|null $u @var array|null $prof @var array $deps @var array $errors */ ?>
<div class="page-head">
  <div class="crumbs"><a href="<?= url('/admin') ?>">Admin</a> / <a href="<?= url('/admin/users') ?>">Users</a> / <?= $u ? 'Edit' : 'Add' ?></div>
  <h1><?= $u ? 'Edit user: ' . h($u['first_name'] . ' ' . $u['last_name']) : 'Add a new user' ?></h1>
</div>
<section class="section" style="padding-top:1.4rem;max-width:760px">
  <?php if ($errors): ?>
    <div class="errors"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <form class="card card-pad" method="post">
    <?= csrf_field() ?>
    <div class="form-grid">
      <?php if (!$u): ?>
        <div class="field full"><label for="role">Role</label>
          <select id="role" name="role">
            <option value="patient">Patient</option>
            <option value="doctor">Doctor</option>
            <option value="admin">Administrator</option>
          </select>
        </div>
      <?php else: ?>
        <input type="hidden" name="role" value="<?= h($u['role']) ?>">
      <?php endif; ?>
      <div class="field"><label>First name</label><input type="text" name="first_name" required value="<?= h($u['first_name'] ?? post_in('first_name')) ?>"></div>
      <div class="field"><label>Last name</label><input type="text" name="last_name" required value="<?= h($u['last_name'] ?? post_in('last_name')) ?>"></div>
      <div class="field full"><label>Email</label><input type="email" name="email" required value="<?= h($u['email'] ?? post_in('email')) ?>"></div>
      <div class="field"><label>Date of birth</label><input type="date" name="dob" value="<?= h((string)($u['dob'] ?? '')) ?>"></div>
      <div class="field"><label>Gender</label>
        <select name="gender">
          <option value="">—</option>
          <option value="male" <?= ($u['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
          <option value="female" <?= ($u['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
        </select>
      </div>
      <div class="field"><label>Telephone</label><input type="tel" name="phone" value="<?= h((string)($u['phone'] ?? '')) ?>"></div>
      <div class="field"><label>Address</label><input type="text" name="address" value="<?= h((string)($u['address'] ?? '')) ?>"></div>
      <?php if (!$u || $u['role'] === 'doctor'): ?>
        <div class="field"><label>Department (doctors)</label>
          <select name="department_id">
            <option value="0">—</option>
            <?php foreach ($deps as $d): ?>
              <option value="<?= (int)$d['id'] ?>" <?= (int)($prof['department_id'] ?? 0) === (int)$d['id'] ? 'selected' : '' ?>><?= h($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label>Title</label><input type="text" name="title" value="<?= h((string)($prof['title'] ?? 'Dr.')) ?>"></div>
        <div class="field full"><label>Bio</label><input type="text" name="bio" value="<?= h((string)($prof['bio'] ?? '')) ?>"></div>
      <?php endif; ?>
      <div class="field full"><label><?= $u ? 'New password (leave empty to keep current)' : 'Password' ?></label><input type="password" name="password" <?= $u ? '' : 'required' ?> minlength="6" autocomplete="new-password"></div>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= $u ? 'Save changes' : 'Add user' ?></button>
      <a class="btn btn-ghost" href="<?= url('/admin/users') ?>">Cancel</a>
    </div>
  </form>
</section>
