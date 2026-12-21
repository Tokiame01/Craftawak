<?php use App\Core\Security; ?>
<div class="card card--narrow">
  <h1>My Member Profile</h1>
  <p style="color:var(--muted);margin-top:0;">
    Signed in as <strong><?= e($user['email']) ?></strong> (Role: <span class="badge badge--info"><?= e(ucfirst($user['role'])) ?></span>)
  </p>

  <form method="post" action="profile.php">
    <?= Security::csrfField() ?>
    <div class="form-grid">
      <div class="field field--full">
        <label for="full_name">Full Name</label>
        <span id="pf-name-hint" class="hint">3–100 characters; letters, spaces, and ' - . @ / only</span>
        <input type="text" id="full_name" name="full_name" value="<?= e($form['full_name']) ?>" required minlength="3" maxlength="100" pattern="[\p{L}\s'\-.@\/]{3,100}" autocomplete="name" aria-describedby="pf-name-hint" data-error="pf-name-err" <?= isset($errors['full_name']) ? 'aria-invalid="true"' : '' ?>>
        <div id="pf-name-err" class="error-msg <?= isset($errors['full_name']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['full_name'] ?? 'Enter a valid full name.') ?></div>
      </div>

      <div class="field field--full">
        <label for="contact_number">Malaysian Mobile Number</label>
        <span id="pf-phone-hint" class="hint">01 plus 8–9 digits or +601...</span>
        <input type="tel" id="contact_number" name="contact_number" value="<?= e($form['contact_number']) ?>" required pattern="(?:\+60|0)1[0-9]{8,9}" autocomplete="tel" aria-describedby="pf-phone-hint" data-error="pf-phone-err" <?= isset($errors['contact_number']) ? 'aria-invalid="true"' : '' ?>>
        <div id="pf-phone-err" class="error-msg <?= isset($errors['contact_number']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['contact_number'] ?? 'Enter a valid Malaysian mobile number.') ?></div>
      </div>

      <div class="field field--full">
        <label for="address_line">Default Delivery Street Address</label>
        <span id="pf-addr-hint" class="hint">10–200 characters</span>
        <textarea id="address_line" name="address_line" rows="2" required minlength="10" maxlength="200" autocomplete="street-address" aria-describedby="pf-addr-hint" data-error="pf-addr-err" <?= isset($errors['address_line']) ? 'aria-invalid="true"' : '' ?>><?= e($form['address_line']) ?></textarea>
        <div id="pf-addr-err" class="error-msg <?= isset($errors['address_line']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['address_line'] ?? 'Enter 10–200 characters.') ?></div>
      </div>

      <div class="field">
        <label for="postcode">Postcode</label>
        <input type="text" id="postcode" name="postcode" value="<?= e($form['postcode']) ?>" required pattern="\d{5}" maxlength="5" inputmode="numeric" autocomplete="postal-code" data-error="pf-pc-err" <?= isset($errors['postcode']) ? 'aria-invalid="true"' : '' ?>>
        <div id="pf-pc-err" class="error-msg <?= isset($errors['postcode']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['postcode'] ?? 'Must be 5 digits.') ?></div>
      </div>

      <div class="field">
        <label for="city">City</label>
        <input type="text" id="city" name="city" value="<?= e($form['city']) ?>" required minlength="2" maxlength="80" autocomplete="address-level2" data-error="pf-city-err" <?= isset($errors['city']) ? 'aria-invalid="true"' : '' ?>>
        <div id="pf-city-err" class="error-msg <?= isset($errors['city']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['city'] ?? 'Enter a valid city.') ?></div>
      </div>

      <div class="field field--full">
        <label for="state">State / Federal Territory</label>
        <select id="state" name="state" required autocomplete="address-level1" data-error="pf-state-err">
          <?php foreach (MALAYSIAN_STATES as $st): ?>
            <option value="<?= e($st) ?>" <?= $form['state'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
        <div id="pf-state-err" class="error-msg <?= isset($errors['state']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['state'] ?? 'Select a state.') ?></div>
      </div>

      <div class="field field--full" style="border-top:1px solid var(--border);padding-top:1rem;margin-top:0.25rem;">
        <label for="password">Change Password (Optional)</label>
        <span id="pf-pw-hint" class="hint">Leave blank to keep your current password. New password requires 10–64 chars with uppercase, lowercase, number, and special character.</span>
        <div class="password-wrap">
          <input type="password" id="password" name="password" minlength="10" maxlength="64" pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[^A-Za-z0-9]).{10,64}" autocomplete="new-password" aria-describedby="pf-pw-hint" data-error="pf-pw-err" <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>>
          <button type="button" class="pw-toggle" data-toggle-pw="password" aria-pressed="false">Show</button>
        </div>
        <div id="pf-pw-err" class="error-msg <?= isset($errors['password']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['password'] ?? 'Password does not meet complexity rules.') ?></div>
      </div>

      <div class="field field--full">
        <label for="password_confirm">Confirm New Password</label>
        <div class="password-wrap">
          <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" data-error="pf-pwc-err" <?= isset($errors['password_confirm']) ? 'aria-invalid="true"' : '' ?>>
          <button type="button" class="pw-toggle" data-toggle-pw="password_confirm" aria-pressed="false">Show</button>
        </div>
        <div id="pf-pwc-err" class="error-msg <?= isset($errors['password_confirm']) ? 'error-msg--server' : '' ?>"><span role="img" aria-label="Error">❌</span> <?= e($errors['password_confirm'] ?? 'Passwords must match.') ?></div>
      </div>
    </div>

    <button type="submit" class="btn btn--primary btn--block">Save Profile Changes</button>
  </form>
</div>
