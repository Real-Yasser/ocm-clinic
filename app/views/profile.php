<?php /** @var array $u @var array|null $prof @var array $deps */ ?>
<div class="page-head">
  <h1>My profile</h1>
  <p class="lead">View and update your personal information.</p>
</div>
<section class="section" style="padding-top:1.4rem">
  <div class="grid" style="grid-template-columns:1fr 1fr;align-items:start" id="profileGrid">
    <form class="card card-pad" method="post" action="<?= url('/profile') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="section" value="info">
      <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.2rem">
        <span class="avatar avatar-lg"><?= h(initials($u['first_name'], $u['last_name'])) ?></span>
        <div>
          <h3 style="margin:0"><?= h($u['first_name'] . ' ' . $u['last_name']) ?></h3>
          <span class="badge badge-primary"><?= h(ucfirst($u['role'])) ?></span>
          <div class="muted small"><?= h($u['email']) ?></div>
        </div>
      </div>
      <div class="form-grid">
        <div class="field"><label>First name</label><input type="text" name="first_name" required value="<?= h($u['first_name']) ?>"></div>
        <div class="field"><label>Last name</label><input type="text" name="last_name" required value="<?= h($u['last_name']) ?>"></div>
        <div class="field"><label>Date of birth</label><input type="date" name="dob" value="<?= h((string)$u['dob']) ?>"></div>
        <div class="field"><label>Gender</label>
          <select name="gender">
            <option value="">Prefer not to say</option>
            <option value="male" <?= $u['gender'] === 'male' ? 'selected' : '' ?>>Male</option>
            <option value="female" <?= $u['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
          </select>
        </div>
        <div class="field"><label>Telephone</label><input type="tel" name="phone" value="<?= h((string)$u['phone']) ?>"></div>
        <div class="field"><label>Address</label><input type="text" name="address" value="<?= h((string)$u['address']) ?>"></div>
        <?php if ($u['role'] === 'doctor' && $prof): ?>
          <div class="field"><label>Department</label>
            <select name="department_id">
              <?php foreach ($deps as $d): ?>
                <option value="<?= (int)$d['id'] ?>" <?= (int)$prof['department_id'] === (int)$d['id'] ? 'selected' : '' ?>><?= h($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label>Bio</label><input type="text" name="bio" value="<?= h((string)$prof['bio']) ?>"></div>
        <?php endif; ?>
      </div>
      <div class="form-actions"><button class="btn btn-primary" type="submit">Save changes</button></div>
    </form>

    <form class="card card-pad" method="post" action="<?= url('/profile') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="section" value="password">
      <h3>Change password</h3>
      <div class="field" style="margin-bottom:.9rem"><label>Current password</label><input type="password" name="current_password" required autocomplete="current-password"></div>
      <div class="field" style="margin-bottom:.9rem"><label>New password</label><input type="password" name="new_password" required minlength="6" autocomplete="new-password"></div>
      <div class="field"><label>Confirm new password</label><input type="password" name="confirm_password" required minlength="6" autocomplete="new-password"></div>
      <div class="form-actions"><button class="btn btn-primary" type="submit">Update password</button></div>
      <p class="muted small" style="margin-top:1rem">Member since <?= h(fmt_dt($u['created_at'])) ?></p>
    </form>
  </div>
  <style>@media (max-width:860px){#profileGrid{grid-template-columns:1fr !important}}</style>
</section>
