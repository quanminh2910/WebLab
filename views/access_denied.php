<?php
// Shown by requireAdministrator() (auth/auth.php) when a customer opens an admin page.
$pageTitle = 'Access Denied';
$isAuthPage = true;
require __DIR__ . '/partials/management_header.php';
?>
<section class="auth-panel management-panel mx-auto" aria-labelledby="access-denied-heading">
    <h1 id="access-denied-heading">Access Denied</h1>
    <p role="alert">Administrator access is required to manage services.</p>
    <p>You can still explore our treatments and view your account.</p>
    <div class="management-actions mt-4">
        <a href="index.php?page=dashboard" class="btn btn-primary">My Account</a>
        <a href="index.php?page=home#items" class="btn btn-outline-secondary">Explore Services</a>
    </div>
</section>
<?php require __DIR__ . '/partials/management_footer.php'; ?>
