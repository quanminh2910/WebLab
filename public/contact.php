<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../includes/preferences.php';
require_once __DIR__ . '/../includes/contact.php';

$values = ['name' => '', 'email' => '', 'message' => ''];
$errors = [];
$formError = null;
$flashMessage = null;
$token = null;

try {
    startSpaSession();
    // Logged-in visitors get their name and email filled in for them.
    $user = currentUser();
    if ($user !== null) {
        $values['name'] = $user['full_name'];
        $values['email'] = $user['email'];
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $result = validateContactInput($_POST);
        $values = $result['values'];
        $errors = $result['errors'];
        if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            $formError = 'Your form expired. Please send your message again.';
        } elseif ($errors !== []) {
            http_response_code(400);
            $formError = 'Please correct the highlighted fields.';
        } else {
            saveContactMessage($values);
            // Post/Redirect/Get: refreshing the page will not send the message twice.
            setAuthFlash('Thank you, ' . $values['name'] . '. Your message has been sent. We will reply by email.');
            header('Location: contact.php', true, 303);
            exit;
        }
    }
    $token = csrfToken();
    $flashMessage = pullAuthFlash();
} catch (RuntimeException $error) { // Includes PDOException
    error_log('Contact page error: ' . $error->getMessage());
    http_response_code(503);
    $formError = 'Your message could not be sent right now. Please email or call us instead.';
}

// Prints Bootstrap's invalid styling and the error message for one field.
function fieldError(array $errors, string $field): string
{
    return isset($errors[$field])
        ? '<div id="' . $field . '-error" class="invalid-feedback d-block">' . escapeHtml($errors[$field]) . '</div>'
        : '';
}
?>
<!DOCTYPE html>
<html lang="en"<?= themeAttribute() ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | Mây Spa</title>
    <meta name="description" content="Contact Mây Spa in Ho Chi Minh City. Find our address, phone, email, and opening hours, or send us a message.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php require_once __DIR__ . '/../components/header.php'; ?>

    <main id="main-content" class="container py-5" tabindex="-1">
        <?php $breadcrumbs = ['Contact' => null]; require __DIR__ . '/../components/breadcrumbs.php'; ?>
        <h1 class="text-center mb-2">Contact Us</h1>
        <p class="lead text-center mb-5">Questions about a treatment or your booking? We are happy to help.</p>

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
                            <a href="specialists.php">See each specialist's working hours</a></dd>
                    </dl>
                </div>
            </section>

            <section class="col-lg-7" aria-labelledby="message-heading">
                <div class="info-panel h-100">
                    <h2 id="message-heading" class="h4">Send us a message</h2>

                    <?php if ($flashMessage !== null): ?>
                        <div class="alert alert-success" role="status"><?= escapeHtml($flashMessage) ?></div>
                    <?php endif; ?>
                    <?php if ($formError !== null): ?>
                        <div class="alert alert-danger" role="alert"><?= escapeHtml($formError) ?></div>
                    <?php endif; ?>

                    <?php if ($token !== null): ?>
                        <form id="contact-form" method="post" action="contact.php" data-validate>
                            <input type="hidden" name="csrf_token" value="<?= escapeHtml($token) ?>">
                            <div class="mb-3">
                                <label for="contact-name" class="form-label">Name</label>
                                <input id="contact-name" name="name" type="text" maxlength="100" required autocomplete="name"
                                       class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                                       value="<?= escapeHtml($values['name']) ?>">
                                <?= fieldError($errors, 'name') ?>
                            </div>
                            <div class="mb-3">
                                <label for="contact-email" class="form-label">Email</label>
                                <input id="contact-email" name="email" type="email" maxlength="254" required autocomplete="email"
                                       class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
                                       value="<?= escapeHtml($values['email']) ?>">
                                <?= fieldError($errors, 'email') ?>
                            </div>
                            <div class="mb-3">
                                <label for="contact-message" class="form-label">Message</label>
                                <textarea id="contact-message" name="message" rows="5" minlength="10" maxlength="2000" required
                                          class="form-control<?= isset($errors['message']) ? ' is-invalid' : '' ?>"
                                          aria-describedby="message-help"><?= escapeHtml($values['message']) ?></textarea>
                                <div id="message-help" class="form-text">10 to 2000 characters.</div>
                                <?= fieldError($errors, 'message') ?>
                            </div>
                            <button type="submit" class="btn btn-primary">Send message</button>
                        </form>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <?php require_once __DIR__ . '/../components/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>
