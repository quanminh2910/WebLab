<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../includes/preferences.php';

try {
    startSpaSession(); // Keeps the header's login state and session timeout consistent.
} catch (RuntimeException $error) {
    error_log('About page session error: ' . $error->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en"<?= themeAttribute() ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | Mây Spa</title>
    <meta name="description" content="Mây Spa is a calm day spa in Ho Chi Minh City offering massage, facial, wellness, and nail care treatments by experienced specialists.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php require_once __DIR__ . '/../components/header.php'; ?>

    <main id="main-content" tabindex="-1">
        <div class="container pt-3">
            <?php $breadcrumbs = ['About' => null]; require __DIR__ . '/../components/breadcrumbs.php'; ?>
        </div>
        <section class="hero-section py-5">
            <div class="container text-center">
                <h1>About Mây Spa</h1>
                <p class="lead mb-0">
                    <em>Mây</em> means "cloud" in Vietnamese: a light, quiet place to rest in the middle of a busy city.
                </p>
            </div>
        </section>

        <div class="container py-5">
            <div class="row g-4 align-items-stretch">
                <section class="col-lg-7" aria-labelledby="story-heading">
                    <div class="info-panel h-100">
                        <h2 id="story-heading" class="h4">Our story</h2>
                        <p>
                            Mây Spa is a small day spa in central Ho Chi Minh City. We offer massage, facial,
                            wellness, and nail care treatments in a calm space where guests can slow down for an hour or two.
                        </p>
                        <p class="mb-0">
                            Every treatment is carried out by a specialist trained in that area. You can choose your
                            specialist, see their available times, and book online in a few steps.
                        </p>
                    </div>
                </section>

                <section class="col-lg-5" aria-labelledby="hours-heading">
                    <div class="info-panel h-100">
                        <h2 id="hours-heading" class="h4">Opening hours</h2>
                        <p class="mb-2"><strong>Every day, 09:00–18:00</strong></p>
                        <p class="mb-0">Each specialist has their own working days. Check their schedules on the
                            <a href="specialists.php">Specialists page</a>.</p>
                    </div>
                </section>
            </div>

            <section class="mt-5" aria-labelledby="why-heading">
                <h2 id="why-heading" class="h4 text-center mb-4">Why guests choose us</h2>
                <div class="row g-4 text-center">
                    <div class="col-md-4">
                        <div class="info-panel h-100">
                            <h3 class="h5">Dedicated specialists</h3>
                            <p class="mb-0">Each treatment is matched to a specialist who focuses on that service.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-panel h-100">
                            <h3 class="h5">Clear prices</h3>
                            <p class="mb-0">Every service shows its price and duration before you book. No surprises.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-panel h-100">
                            <h3 class="h5">Easy online booking</h3>
                            <p class="mb-0">Pick a service, a specialist, and a free time slot, then manage your visits online.</p>
                        </div>
                    </div>
                </div>
            </section>

            <div class="d-flex flex-wrap justify-content-center gap-2 mt-5">
                <a href="index.php#items" class="btn btn-primary">Explore our services</a>
                <a href="specialists.php" class="btn btn-outline-secondary">Meet our specialists</a>
                <a href="contact.php" class="btn btn-outline-secondary">Contact us</a>
            </div>
        </div>
    </main>

    <?php require_once __DIR__ . '/../components/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>
