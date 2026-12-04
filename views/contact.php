<!DOCTYPE html>
<html lang="en"<?= themeAttribute() ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact &amp; Booking | Mây Spa</title>
    <meta name="description" content="Contact Mây Spa in Ho Chi Minh City. Find our address, phone, email, and opening hours, or book a treatment with your preferred specialist.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body>
    <?php require_once __DIR__ . '/partials/header.php'; ?>

    <main id="main-content" class="container py-5" tabindex="-1">
        <?php $breadcrumbs = ['Contact' => null]; require __DIR__ . '/partials/breadcrumbs.php'; ?>
        <h1 class="text-center mb-2">Contact Us</h1>
        <p class="lead text-center mb-5">Visit us, call us, or book your next treatment right here.</p>

        <div class="row g-4">
            <section class="col-lg-5" aria-labelledby="visit-heading">
                <div class="info-panel h-100">
                    <h2 id="visit-heading" class="h4">Visit or call us</h2>
                    <dl class="mb-0">
                        <dt>Address</dt>
                        <dd>
                            74/1A Hai Bà Trưng, Sài Gòn Ward, Ho Chi Minh City<br>
                            <a href="https://www.google.com/maps/search/?api=1&amp;query=Temple+Leaf+Spa%2C+74%2F1A+Hai+Ba+Trung%2C+Ho+Chi+Minh+City&amp;query_place_id=ChIJ6z0BKEYvdTERNOEWHZxqvcc">Open in Google Maps</a>
                        </dd>
                        <dt>Phone</dt>
                        <dd><a href="tel:0123456789">0123456789</a></dd>
                        <dt>Email</dt>
                        <dd><a href="mailto:quan.nguyenrandomword@hcmut.edu.vn">quan.nguyenrandomword@hcmut.edu.vn</a></dd>
                        <dt>Opening hours</dt>
                        <dd class="mb-0">Every day, 09:00–18:00<br>
                            <a href="index.php?page=specialists">See each specialist's working hours</a></dd>
                    </dl>
                </div>
            </section>

            <section id="booking" class="col-lg-7" aria-labelledby="booking-heading">
                <div class="info-panel h-100">
                    <h2 id="booking-heading" class="h4">Book an appointment</h2>

                    <?php if ($bookingError !== null): ?>
                        <div class="alert alert-danger" role="alert"><?= escapeHtml($bookingError) ?></div>
                    <?php endif; ?>

                    <?php if ($services !== []): ?>
                        <?php // availability.js loads the times; it shows this form once JavaScript is running. ?>
                        <form id="availability-form" method="post" action="index.php?page=contact#booking"
                              data-times-url="index.php?page=available_times" data-specialists-url="index.php?page=specialists_for_service" hidden>
                            <?php if ($token !== null): ?>
                                <input type="hidden" name="csrf_token" value="<?= escapeHtml($token) ?>">
                            <?php endif; ?>
                            <div class="mb-3">
                                <label for="booking-service" class="form-label">Service</label>
                                <select id="booking-service" name="service_id" class="form-select" required>
                                    <?php foreach ($services as $service): ?>
                                        <option value="<?= (int) $service['id'] ?>"<?= (int) $service['id'] === $selectedService ? ' selected' : '' ?>>
                                            <?= escapeHtml($service['name'] . ' (' . formatServiceDuration($service) . ', ' . formatServicePrice($service) . ')') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <label for="staff-choice" class="form-label">Specialist</label>
                                    <select id="staff-choice" name="staff_id" class="form-select" required>
                                        <?php foreach ($specialists as $specialist): ?>
                                            <option value="<?= (int) $specialist['id'] ?>"<?= (int) $specialist['id'] === $selectedStaff ? ' selected' : '' ?>><?= escapeHtml($specialist['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label for="visit-date" class="form-label">Date</label>
                                    <input id="visit-date" class="form-control" type="date" name="date" aria-describedby="availability-status"
                                           min="<?= $today ?>" value="<?= escapeHtml($selectedDate) ?>" required>
                                </div>
                            </div>
                            <button id="check-times" class="btn btn-outline-secondary mt-3" type="button">Check times</button>
                            <p id="availability-status" class="mt-3 mb-2" role="status"></p>
                            <ul id="available-times" class="availability-times" aria-label="Available start times in Ho Chi Minh City"></ul>
                            <?php if ($authenticatedUser !== null): ?>
                                <button id="confirm-booking" class="btn btn-primary" type="submit" disabled>Confirm appointment</button>
                            <?php else: ?>
                                <a class="btn btn-primary" href="index.php?page=login">Log in to book</a>
                            <?php endif; ?>
                        </form>
                        <noscript><p>Enable JavaScript to check available times, or call us to book.</p></noscript>
                    <?php elseif ($bookingError === null): ?>
                        <p class="mb-0">No services are available to book yet. Please call us.</p>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <?php require_once __DIR__ . '/partials/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="public/js/script.js"></script>
    <script src="public/js/availability.js"></script>
</body>
</html>
