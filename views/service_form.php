<?php require __DIR__ . '/partials/management_header.php'; ?>
<div class="management-heading d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <h1><?= escapeHtml($pageTitle) ?></h1>
    <a href="index.php?page=manage_services" class="btn btn-outline-secondary">Back to Service Management</a>
</div>
<?php if ($pageError !== null): ?>
    <div class="alert alert-danger" role="alert"><?= escapeHtml($pageError) ?></div>
<?php else: ?>
    <?php require __DIR__ . '/partials/service_form_fields.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/management_footer.php'; ?>
