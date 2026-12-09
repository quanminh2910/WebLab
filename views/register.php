<?php require __DIR__ . '/partials/management_header.php'; ?>
<section class="auth-panel management-panel mx-auto" aria-labelledby="register-heading">
    <h1 id="register-heading">Create an Account</h1>
    <p class="text-muted">Join Mây Spa and access your personal dashboard.</p>
    <?php if ($errorMessage !== null): ?>
        <div class="alert alert-danger" role="alert"><?= escapeHtml($errorMessage) ?></div>
    <?php endif; ?>
    <?php if ($errors !== []): ?>
        <div class="alert alert-danger" role="alert">Please correct the highlighted fields.</div>
    <?php endif; ?>
    <?php if ($token !== null): ?>
        <form method="post" action="index.php?page=register<?= escapeHtml($serviceQuery) ?>" class="auth-form" data-validate>
            <input type="hidden" name="csrf_token" value="<?= escapeHtml($token) ?>">
            <div class="mb-3">
                <label for="full-name" class="form-label">Full name</label>
                <input type="text" class="form-control<?= isset($errors['full_name']) ? ' is-invalid' : '' ?>" id="full-name" name="full_name" value="<?= escapeHtml($values['full_name']) ?>" maxlength="100" autocomplete="name" required<?= isset($errors['full_name']) ? ' aria-invalid="true" aria-describedby="full-name-error"' : '' ?>>
                <?php if (isset($errors['full_name'])): ?><div class="invalid-feedback" id="full-name-error"><?= escapeHtml($errors['full_name']) ?></div><?php endif; ?>
            </div>
            <div class="mb-3">
                <label for="register-email" class="form-label">Email address</label>
                <input type="email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="register-email" name="email" value="<?= escapeHtml($values['email']) ?>" maxlength="254" autocomplete="email" required<?= isset($errors['email']) ? ' aria-invalid="true" aria-describedby="register-email-error"' : '' ?>>
                <?php if (isset($errors['email'])): ?><div class="invalid-feedback" id="register-email-error"><?= escapeHtml($errors['email']) ?></div><?php endif; ?>
            </div>
            <div class="mb-3">
                <label for="register-password" class="form-label">Password</label>
                <input type="password" class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>" id="register-password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required aria-describedby="password-help<?= isset($errors['password']) ? ' password-error' : '' ?>"<?= isset($errors['password']) ? ' aria-invalid="true"' : '' ?>>
                <div class="form-text" id="password-help">Use at least 8 characters.</div>
                <?php if (isset($errors['password'])): ?><div class="invalid-feedback" id="password-error"><?= escapeHtml($errors['password']) ?></div><?php endif; ?>
            </div>
            <div class="mb-4">
                <label for="password-confirmation" class="form-label">Confirm password</label>
                <input type="password" class="form-control<?= isset($errors['password_confirmation']) ? ' is-invalid' : '' ?>" id="password-confirmation" name="password_confirmation" data-match="#register-password" maxlength="72" autocomplete="new-password" required<?= isset($errors['password_confirmation']) ? ' aria-invalid="true" aria-describedby="password-confirmation-error"' : '' ?>>
                <?php if (isset($errors['password_confirmation'])): ?><div class="invalid-feedback" id="password-confirmation-error"><?= escapeHtml($errors['password_confirmation']) ?></div><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary w-100">Create Account</button>
        </form>
    <?php endif; ?>
    <p class="auth-links mb-0 mt-4">Already have an account? <a href="index.php?page=login<?= escapeHtml($serviceQuery) ?>">Log in</a></p>
</section>
<?php require __DIR__ . '/partials/management_footer.php'; ?>
