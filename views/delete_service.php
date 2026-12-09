<?php require __DIR__ . '/partials/management_header.php'; ?>
<?php if ($errorTitle !== null): ?>
    <h1><?= escapeHtml($errorTitle) ?></h1>
    <div class="alert alert-danger" role="alert"><?= escapeHtml($errorMessage) ?></div>
    <a href="index.php?page=manage_services" class="btn btn-outline-secondary">Back to Manage Services</a>
<?php else: ?>
    <div class="management-heading">
        <div>
            <h1>Delete Service</h1>
            <p class="mb-0">Review the service before confirming its removal.</p>
        </div>
    </div>
    <section class="management-panel management-confirmation" aria-labelledby="delete-service-name">
        <h2 id="delete-service-name" class="h4"><?= escapeHtml($service['name']) ?></h2>
        <dl class="row mt-3">
            <dt class="col-sm-3">Category</dt>
            <dd class="col-sm-9"><?= escapeHtml($service['category_name']) ?></dd>
            <dt class="col-sm-3">Duration</dt>
            <dd class="col-sm-9"><?= escapeHtml(formatServiceDuration($service)) ?></dd>
            <dt class="col-sm-3">Price</dt>
            <dd class="col-sm-9"><?= escapeHtml(formatServicePrice($service)) ?></dd>
        </dl>
        <div class="alert alert-warning" id="delete-warning">
            Deleting this service removes it from the database and public catalog. This cannot be undone here. Its image file will be kept.
        </div>
        <?php if ($formError !== null): ?>
            <div class="alert alert-danger" id="delete-error" role="alert"><?= escapeHtml($formError) ?></div>
        <?php endif; ?>
        <form method="post" action="index.php?page=delete_service&id=<?= escapeHtml($service['id']) ?>" aria-describedby="delete-warning<?= $formError !== null ? ' delete-error' : '' ?>">
            <input type="hidden" name="csrf_token" value="<?= escapeHtml($token) ?>">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="confirm_delete" id="confirm-delete" value="1" required>
                <label class="form-check-label" for="confirm-delete">I confirm that I want to delete <?= escapeHtml($service['name']) ?>.</label>
            </div>
            <div class="management-actions">
                <button class="btn btn-danger" type="submit">Delete Service</button>
                <a class="btn btn-outline-secondary" href="index.php?page=manage_services">Cancel</a>
            </div>
        </form>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/partials/management_footer.php'; ?>
