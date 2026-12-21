<?php use App\Core\Security; ?>
<div class="card card--narrow">
  <h1>Create Your Craftawak Account</h1>
  <p style="color:var(--muted);margin-top:0;">Join Craftawak to purchase directly from verified Sarawakian artisans, track orders, and unlock voucher <strong>WELCOME10</strong>.</p>

  <form method="post" action="register.php">
    <?= Security::csrfField() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">

    <div class="form-grid">
      <div class="field field--full">
        <label for="full_name">Full Name</label>
        <span id="full-name-hint" class="hint">3–100 characters; letters, spaces, and ' - . @ / only (e.g. Siti Aminah binti Ali)</span>
        <input
          type="text"
          id="full_name"
          name="full_name"
          value="<?= e($old['full_name']) ?>"
          required
          minlength="3"
          maxlength="100"
          pattern="[\p{L}\s'\-.@\/]{3,100}"
          autocomplete="name"
          enterkeyhint="next"
          aria-describedby="full-name-hint"
          data-error="full-name-error"
          <?= isset($errors['full_name']) ? 'aria-invalid="true"' : '' ?>
        >
        <div id="full-name-error" class="error-msg <?= isset($errors['full_name']) ? 'error-msg--server' : '' ?>">
          <span role="img" aria-label="Error">❌</span> <?= e($errors['full_name'] ?? "Enter 3–100 characters using letters, spaces, and ' - . @ / only.") ?>
        </div>
      </div>

      <div class="field">
        <label for="email">Email Address</label>
        <span id="email-hint" class="hint">Max 100 characters; stored in lowercase (e.g. aminah@example.com)</span>
        <input
          type="email"
          id="email"
          name="email"
          value="<?= e($old['email']) ?>"
          required
          maxlength="100"
          autocomplete="username"
          spellcheck="false"
          enterkeyhint="next"
          aria-describedby="email-hint"
          data-error="email-error"
          <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>
        >
        <div id="email-error" class="error-msg <?= isset($errors['email']) ? 'error-msg--server' : '' ?>">
          <span role="img" aria-label="Error">❌</span> <?= e($errors['email'] ?? 'Enter a valid email address in the format you@example.com.') ?>
        </div>
      </div>

      <div class="field">
        <label for="contact_number">Malaysian Mobile Number</label>
        <span id="phone-hint" class="hint">01 plus 8–9 digits, or +601... (e.g. 0128765432)</span>
        <input
          type="tel"
          id="contact_number"
          name="contact_number"
          value="<?= e($old['contact_number']) ?>"
          required
          pattern="(?:\+60|0)1[0-9]{8,9}"
          autocomplete="tel"
          inputmode="tel"
          enterkeyhint="next"
          aria-describedby="phone-hint"
          data-error="phone-error"
          <?= isset($errors['contact_number']) ? 'aria-invalid="true"' : '' ?>
        >
        <div id="phone-error" class="error-msg <?= isset($errors['contact_number']) ? 'error-msg--server' : '' ?>">
          <span role="img" aria-label="Error">❌</span> <?= e($errors['contact_number'] ?? 'Enter a Malaysian mobile starting with 01 or +601 followed by 8–9 digits.') ?>
        </div>
      </div>

      <div class="field field--full">
        <label for="address_line">Delivery Street Address</label>
        <span id="addr-hint" class="hint">10–200 characters (e.g. Lot 12, Jalan Muara Tuang)</span>
        <textarea
          id="address_line"
          name="address_line"
          rows="2"
          required
          minlength="10"
          maxlength="200"
          autocomplete="street-address"
          aria-describedby="addr-hint"
          data-error="addr-error"
          <?= isset($errors['address_line']) ? 'aria-invalid="true"' : '' ?>
        ><?= e($old['address_line']) ?></textarea>
        <div id="addr-error" class="error-msg <?= isset($errors['address_line']) ? 'error-msg--server' : '' ?>">
          <span role="img" aria-label="Error">❌</span> <?= e($errors['address_line'] ?? 'Enter a street address between 10 and 200 characters.') ?>
        </div>
      </div>

      <div class="field">
        <label for="postcode">Postcode</label>
        <span id="pc-hint" class="hint">5-digit Malaysian postcode (e.g. 94300)</span>
        <input
          type="text"
          id="postcode"
          name="postcode"
          value="<?= e($old['postcode']) ?>"
          required
          pattern="\d{5}"
          maxlength="5"
          inputmode="numeric"
          autocomplete="postal-code"
          enterkeyhint="next"
          aria-describedby="pc-hint"
          data-error="pc-error"
          <?= isset($errors['postcode']) ? 'aria-invalid="true"' : '' ?>
        >
        <div id="pc-error" class="error-msg <?= isset($errors['postcode']) ? 'error-msg--server' : '' ?>">
          <span role="img" aria-label="Error">❌</span> <?= e($errors['postcode'] ?? 'Enter a 5-digit Malaysian postcode (e.g. 94300).') ?>
        </div>
      </div>

      <div class="field">
        <label for="city">City</label>
        <span id="city-hint" class="hint">e.g. Kuching, Kota Samarahan, Miri</span>
        <input
          type="text"
          id="city"
          name="city"
          value="<?= e($old['city']) ?>"
          required
          minlength="2"
          maxlength="80"
          autocomplete="address-level2"
          enterkeyhint="next"
          aria-describedby="city-hint"
          data-error="city-error"
          <?= isset($errors['city']) ? 'aria-invalid="true"' : '' ?>
        >
        <div id="city-error" class="error-msg <?= isset($errors['city']) ? 'error-msg--server' : '' ?>">
          <span role="img" aria-label="Error">❌</span> <?= e($errors['city'] ?? 'Enter your city name (2–80 characters).') ?>
        </div>
      </div>

      <div class="field field--full">
        <label for="state">State / Federal Territory</label>
        <select id="state" name="state" required autocomplete="address-level1" data-error="state-error" <?= isset($errors['state']) ? 'aria-invalid="true"' : '' ?>>
          <option value="">-- Select Malaysian State --</option>
          <?php foreach (MALAYSIAN_STATES as $st): ?>
            <option value="<?= e($st) ?>" <?= $old['state'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
        <div id="state-error" class="error-msg <?= isset($errors['state']) ? 'error-msg--server' : '' ?>">
          <span role="img" aria-label="Error">❌</span> <?= e($errors['state'] ?? 'Please select your state from the list.') ?>
        </div>
      </div>

      <div class="field field--full">
        <label for="password">Password</label>
        <ul id="password-rules" class="rules-list">
          <li>10–64 characters long</li>
          <li>At least one uppercase letter, one lowercase letter, one number, and one special character (e.g. Kraf@Sarawak2026)</li>
        </ul>
        <div class="password-wrap">
          <input
            type="password"
            id="password"
            name="password"
            required
            minlength="10"
            maxlength="64"
            pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[^A-Za-z0-9]).{10,64}"
            autocomplete="new-password"
            enterkeyhint="next"
            aria-describedby="password-rules"
            data-error="password-error"
            <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>
          >
          <button type="button" class="pw-toggle" data-toggle-pw="password" aria-pressed="false">Show</button>
        </div>
        <div id="password-error" class="error-msg <?= isset($errors['password']) ? 'error-msg--server' : '' ?>">
          <span role="img" aria-label="Error">❌</span> <?= e($errors['password'] ?? 'Password does not meet all the requirements listed above.') ?>
        </div>
      </div>

      <div class="field field--full">
        <label for="password_confirm">Confirm Password</label>
        <div class="password-wrap">
          <input
            type="password"
            id="password_confirm"
            name="password_confirm"
            required
            minlength="10"
            maxlength="64"
            autocomplete="new-password"
            enterkeyhint="done"
            data-error="pw-confirm-error"
            <?= isset($errors['password_confirm']) ? 'aria-invalid="true"' : '' ?>
          >
          <button type="button" class="pw-toggle" data-toggle-pw="password_confirm" aria-pressed="false">Show</button>
        </div>
        <div id="pw-confirm-error" class="error-msg <?= isset($errors['password_confirm']) ? 'error-msg--server' : '' ?>">
          <span role="img" aria-label="Error">❌</span> <?= e($errors['password_confirm'] ?? 'Password confirmation must match your password.') ?>
        </div>
      </div>
    </div>

    <button type="submit" class="btn btn--accent btn--block" style="margin-top:0.5rem;">Create Craftawak Account</button>
  </form>

  <p style="text-align:center;font-size:0.9rem;margin-top:1.15rem;color:var(--muted);">
    Already have an account? <a href="login.php?next=<?= rawurlencode($next) ?>"><strong>Sign in here</strong></a>.
  </p>
</div>
