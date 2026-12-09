<?php
$pageTitle = 'Page Not Found';
require __DIR__ . '/partials/management_header.php';
?>
<section class="auth-panel management-panel mx-auto text-center" aria-labelledby="not-found-heading">
    <h1 id="not-found-heading">Page Not Found</h1>
    <p>The page you asked for does not exist.</p>
    <a href="index.php?page=home" class="btn btn-primary">Back to Home</a>
</section>
<?php require __DIR__ . '/partials/management_footer.php'; ?>
