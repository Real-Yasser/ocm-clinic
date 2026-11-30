<?php /** @var string $old */ ?>
<div class="auth-wrap">
  <div class="card auth-card">
    <h1>Welcome back</h1>
    <p class="muted">Log in to manage your appointments.</p>
    <form method="post" action="<?= url('/login') ?>">
      <?= csrf_field() ?>
      <div class="field" style="margin-bottom:1rem">
        <label for="email">Email address</label>
        <input type="email" id="email" name="email" required value="<?= h($old) ?>" autocomplete="email" placeholder="you@example.com">
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Your password">
      </div>
      <div class="form-actions">
        <button class="btn btn-primary btn-block" type="submit">Log in</button>
      </div>
    </form>
    <p class="small muted" style="margin-top:1rem">No account yet? <a href="<?= url('/register') ?>">Create one as a patient or a doctor</a>.</p>
    <div class="demo-box">
      <b>Demo accounts</b><br>
      Admin: <code>admin@ocm.clinic</code><br>
      Doctor: <code>sara.haddad@ocm.clinic</code><br>
      Patient: <code>omar.khalil@ocm.clinic</code><br>
      <span class="muted">Demo passwords are provided by the site owner.</span>
    </div>
  </div>
</div>
