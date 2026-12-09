<?php require __DIR__ . '/partials/management_header.php'; ?>
<section class="auth-panel management-panel mx-auto" aria-labelledby="logout-heading">
    <h1 id="logout-heading">Log Out</h1>
    <?php if ($errorMessage !== null): ?><div class="alert alert-danger" role="alert"><?= escapeHtml($errorMessage) ?></div><?php endif; ?>
    <?php if ($authenticatedUser !== null && $token !== null): ?>
        <p>Are you sure you want to log out, <?= escapeHtml($authenticatedUser['full_name']) ?>?</p>
        <form method="post" action="index.php?page=logout" class="management-actions">
            <input type="hidden" name="csrf_token" value="<?= escapeHtml($token) ?>">
            <button type="submit" class="btn btn-primary">Log Out</button>
            <a href="index.php?page=dashboard" class="btn btn-outline-secondary">Cancel</a>
        </form>
    <?php elseif ($errorMessage === null): ?>
        <p>You are currently logged out.</p>
        <a href="index.php?page=login" class="btn btn-primary">Log In</a>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/partials/management_footer.php'; ?>
