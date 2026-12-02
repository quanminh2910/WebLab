<?php
require_once __DIR__ . '/../includes/service-management.php';
require_once __DIR__ . '/../includes/contact.php';
requireManagementAccess(); // Administrators only; customers receive 403.

$pageTitle = 'Contact Messages';
$messages = [];
$errorMessage = null;
try {
    $messages = fetchContactMessages();
} catch (RuntimeException $error) { // Includes PDOException
    error_log('Contact messages error: ' . $error->getMessage());
    http_response_code(503);
    $errorMessage = 'Messages are temporarily unavailable. Please try again shortly.';
}

$breadcrumbs = ['My Account' => '../public/dashboard.php', 'Contact Messages' => null];
require __DIR__ . '/../components/management_header.php';
?>
<div class="management-heading">
    <div>
        <h1>Contact Messages</h1>
        <p class="mb-0">Messages sent through the Contact page, newest first.</p>
    </div>
</div>

<?php if ($errorMessage !== null): ?>
    <div class="alert alert-danger" role="alert"><?= escapeHtml($errorMessage) ?></div>
<?php elseif ($messages === []): ?>
    <p class="management-panel">No messages yet.</p>
<?php else: ?>
    <?php foreach ($messages as $message): ?>
        <article class="management-panel mb-3">
            <h2 class="h6 mb-1"><?= escapeHtml($message['name']) ?>
                &lt;<a href="mailto:<?= escapeHtml($message['email']) ?>"><?= escapeHtml($message['email']) ?></a>&gt;</h2>
            <p class="text-muted small mb-2"><?= escapeHtml($message['created_at']) ?></p>
            <?php // nl2br keeps the sender's line breaks; escaping runs first so no HTML gets through. ?>
            <p class="mb-0"><?= nl2br(escapeHtml($message['message'])) ?></p>
        </article>
    <?php endforeach; ?>
<?php endif; ?>
<?php require __DIR__ . '/../components/management_footer.php'; ?>
