<?php require __DIR__ . '/partials/management_header.php'; ?>
<section class="auth-panel management-panel mx-auto" aria-labelledby="login-heading">
    <h1 id="login-heading">Log In</h1>
    <p class="text-muted">Welcome back to Mây Spa.</p>
    <?php if ($flashMessage !== null): ?><div class="alert alert-info" role="status"><?= escapeHtml($flashMessage) ?></div><?php endif; ?>
    <?php if ($errorMessage !== null): ?><div class="alert alert-danger" role="alert"><?= escapeHtml($errorMessage) ?></div><?php endif; ?>
    <?php if ($errors !== []): ?><div class="alert alert-danger" role="alert">Please correct the highlighted fields.</div><?php endif; ?>
    <?php if ($token !== null): ?>
        <form method="post" action="index.php?page=login<?= escapeHtml($serviceQuery) ?>" class="auth-form" data-validate>
            <input type="hidden" name="csrf_token" value="<?= escapeHtml($token) ?>">
            <div class="mb-3">
                <label for="login-email" class="form-label">Email address</label>
                <input type="email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="login-email" name="email" value="<?= escapeHtml($email) ?>" maxlength="254" autocomplete="username" required<?= isset($errors['email']) ? ' aria-invalid="true" aria-describedby="login-email-error"' : '' ?>>
                <?php if (isset($errors['email'])): ?><div class="invalid-feedback" id="login-email-error"><?= escapeHtml($errors['email']) ?></div><?php endif; ?>
            </div>
            <div class="mb-4">
                <label for="login-password" class="form-label">Password</label>
                <input type="password" class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>" id="login-password" name="password" maxlength="72" autocomplete="current-password" required<?= isset($errors['password']) ? ' aria-invalid="true" aria-describedby="login-password-error"' : '' ?>>
                <?php if (isset($errors['password'])): ?><div class="invalid-feedback" id="login-password-error"><?= escapeHtml($errors['password']) ?></div><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary w-100">Log In</button>
        </form>
    <?php endif; ?>
    <p class="auth-links mb-0 mt-4">New here? <a href="index.php?page=register<?= escapeHtml($serviceQuery) ?>">Create an account</a></p>
</section>
<?php require __DIR__ . '/partials/management_footer.php'; ?>
