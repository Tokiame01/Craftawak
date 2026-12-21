<?php use App\Core\Security; ?>
<div class="card card--narrow" style="max-width:480px;">
  <h1>Sign In to Craftawak</h1>
  <p style="color:var(--muted);margin-top:0;">Sign in as a Registered Member or Administrator.</p>

  <?php if ($error): ?>
    <div class="alert alert--error" style="margin-bottom:1rem;"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" action="login.php">
    <?= Security::csrfField() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">

    <div class="field">
      <label for="login-email">Email Address</label>
      <span id="login-email-hint" class="hint">Format: you@example.com</span>
      <input
        type="email"
        id="login-email"
        name="email"
        value="<?= e($email) ?>"
        required
        autocomplete="username"
        spellcheck="false"
        enterkeyhint="next"
        aria-describedby="login-email-hint"
        data-error="login-email-error"
      >
      <div id="login-email-error" class="error-msg">
        <span role="img" aria-label="Error">❌</span> Enter a valid email address.
      </div>
    </div>

    <div class="field">
      <label for="login-password">Password</label>
      <div class="password-wrap">
        <input
          type="password"
          id="login-password"
          name="password"
          required
          autocomplete="current-password"
          enterkeyhint="done"
          data-error="login-pw-error"
        >
        <button type="button" class="pw-toggle" data-toggle-pw="login-password" aria-pressed="false">Show</button>
      </div>
      <div id="login-pw-error" class="error-msg">
        <span role="img" aria-label="Error">❌</span> Please enter your password.
      </div>
    </div>

    <button type="submit" class="btn btn--primary btn--block" style="margin-top:0.5rem;">Sign In</button>
  </form>

  <p style="text-align:center;font-size:0.9rem;margin-top:1.1rem;color:var(--muted);">
    New to Craftawak? <a href="register.php?next=<?= rawurlencode($next) ?>"><strong>Create an account</strong></a>.
  </p>

  <div class="alert alert--info" style="margin-top:1.25rem;font-size:0.82rem;">
    <strong>Test Accounts (Seeded with Bcrypt Hashes):</strong><br>
    Member: <code>aminah@craftawak.my</code> / <code>Kraf@Sarawak2026</code><br>
    Admin: <code>admin@craftawak.my</code> / <code>Admin@Craft2026!</code>
  </div>
</div>
