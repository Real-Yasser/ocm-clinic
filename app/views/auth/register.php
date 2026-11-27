<?php /** @var array $deps @var array $errors @var array $old */ ?>
<div class="auth-wrap" style="max-width:640px">
  <div class="card auth-card">
    <h1>Create your account</h1>
    <p class="muted">Patients book appointments. Doctors manage their schedule.</p>

    <?php if ($errors): ?>
      <div class="errors"><ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <div class="role-tabs">
      <div class="role-tab <?= ($old['role'] ?? 'patient') !== 'doctor' ? 'active' : '' ?>" data-role="patient">
        <svg viewBox="0 0 24 24" style="width:20px;height:20px;vertical-align:-4px;margin-right:6px"><path d="M16 19v-1a4 4 0 0 0-8 0v1" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="12" cy="8" r="3.4" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
        I'm a patient
      </div>
      <div class="role-tab <?= ($old['role'] ?? '') === 'doctor' ? 'active' : '' ?>" data-role="doctor">
        <svg viewBox="0 0 24 24" style="width:20px;height:20px;vertical-align:-4px;margin-right:6px"><path d="M8 3v4a4 4 0 0 0 8 0V3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M12 11v4a5 5 0 0 0 5 5h0a3 3 0 0 0 3-3v-1" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="20" cy="14" r="1.6" fill="currentColor"/></svg>
        I'm a doctor
      </div>
    </div>

    <form method="post" action="<?= url('/register') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="role" id="roleInput" value="<?= h($old['role'] ?? 'patient') ?>">
      <div class="form-grid">
        <div class="field"><label for="first_name">First name</label><input type="text" id="first_name" name="first_name" required value="<?= h($old['first_name'] ?? '') ?>"></div>
        <div class="field"><label for="last_name">Last name</label><input type="text" id="last_name" name="last_name" required value="<?= h($old['last_name'] ?? '') ?>"></div>
        <div class="field full"><label for="email">Email address</label><input type="email" id="email" name="email" required value="<?= h($old['email'] ?? '') ?>" autocomplete="email"></div>
        <div class="field"><label for="dob">Date of birth</label><input type="date" id="dob" name="dob" value="<?= h($old['dob'] ?? '') ?>"></div>
        <div class="field"><label for="gender">Gender</label>
          <select id="gender" name="gender">
            <option value="">Prefer not to say</option>
            <option value="male" <?= ($old['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
            <option value="female" <?= ($old['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
          </select>
        </div>
        <div class="field"><label for="phone">Telephone</label><input type="tel" id="phone" name="phone" value="<?= h($old['phone'] ?? '') ?>" placeholder="+970 ..."></div>
        <div class="field"><label for="address">Address</label><input type="text" id="address" name="address" value="<?= h($old['address'] ?? '') ?>"></div>
        <div class="doctor-fields full" id="doctorFields" style="display:<?= ($old['role'] ?? '') === 'doctor' ? '' : 'none' ?>">
          <div class="form-grid">
            <div class="field"><label for="department_id">Department</label>
              <select id="department_id" name="department_id">
                <option value="0">Choose your department…</option>
                <?php foreach ($deps as $d): ?>
                  <option value="<?= (int)$d['id'] ?>" <?= (int)($old['department_id'] ?? 0) === (int)$d['id'] ? 'selected' : '' ?>><?= h($d['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field"><label for="bio">Short bio</label><input type="text" id="bio" name="bio" value="<?= h($old['bio'] ?? '') ?>" placeholder="Your specialty and experience"></div>
          </div>
        </div>
        <div class="field"><label for="password">Password</label><input type="password" id="password" name="password" required minlength="6" autocomplete="new-password"></div>
        <div class="field"><label for="password_confirm">Confirm password</label><input type="password" id="password_confirm" name="password_confirm" required minlength="6" autocomplete="new-password"></div>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary btn-block" type="submit">Create account</button>
      </div>
    </form>
    <p class="small muted" style="margin-top:1rem">Already registered? <a href="<?= url('/login') ?>">Log in</a>.</p>
  </div>
</div>
