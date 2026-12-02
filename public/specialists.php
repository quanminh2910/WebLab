<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../includes/preferences.php';
require_once __DIR__ . '/../includes/staff.php';

$specialists = [];
$errorMessage = null;
try {
    startSpaSession();
    $specialists = fetchSpecialists();
} catch (RuntimeException $error) { // PDOException is a RuntimeException
    error_log('Specialists page error: ' . $error->getMessage());
    http_response_code(503);
    $errorMessage = 'Our specialist profiles are temporarily unavailable. Please try again shortly.';
}
?>
<!DOCTYPE html>
<html lang="en"<?= themeAttribute() ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Beauty Specialists | Mây Spa</title>
    <meta name="description" content="Meet the Mây Spa team: massage, facial, wellness, and nail care specialists. See each specialist's services and working hours.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php require_once __DIR__ . '/../components/header.php'; ?>

    <main id="main-content" class="container py-5" tabindex="-1">
        <?php $breadcrumbs = ['Specialists' => null]; require __DIR__ . '/../components/breadcrumbs.php'; ?>
        <h1 class="text-center mb-2">Our Beauty Specialists</h1>
        <p class="lead text-center mb-5">Meet the team who will care for you during your visit.</p>

        <?php if ($errorMessage !== null): ?>
            <p class="text-center" role="alert"><?= escapeHtml($errorMessage) ?></p>
        <?php elseif ($specialists === []): ?>
            <p class="text-center">Our team profiles are coming soon.</p>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($specialists as $specialist): ?>
                    <article class="col-12 col-md-6 col-lg-3">
                        <div class="card specialist-card h-100 text-center">
                            <img src="images/staff/<?= escapeHtml(rawurlencode(basename($specialist['photo']))) ?>"
                                 class="specialist-photo mx-auto mt-4"
                                 alt="Portrait of <?= escapeHtml($specialist['name']) ?>"
                                 width="120" height="120">
                            <div class="card-body d-flex flex-column">
                                <h2 class="card-title h5 mb-1"><?= escapeHtml($specialist['name']) ?></h2>
                                <p class="specialist-role mb-3"><?= escapeHtml($specialist['specialization']) ?></p>
                                <p class="card-text text-start"><?= escapeHtml($specialist['biography']) ?></p>

                                <h3 class="h6 text-start mt-auto">Services offered</h3>
                                <?php if ($specialist['services'] === []): ?>
                                    <p class="text-start text-muted">No services assigned yet.</p>
                                <?php else: ?>
                                    <ul class="text-start ps-3">
                                        <?php foreach ($specialist['services'] as $service): ?>
                                            <li>
                                                <a href="../pages/item_details.php?service=<?= escapeHtml(rawurlencode($service['slug'])) ?>#availability">
                                                    <?= escapeHtml($service['name']) ?>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>

                                <h3 class="h6 text-start">Working hours</h3>
                                <?php if ($specialist['hours'] === []): ?>
                                    <p class="text-start text-muted mb-0">Schedule not available.</p>
                                <?php else: ?>
                                    <ul class="list-unstyled text-start small mb-0">
                                        <?php foreach (formatWorkingHours($specialist['hours']) as $line): ?>
                                            <li><?= escapeHtml($line) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php require_once __DIR__ . '/../components/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>
