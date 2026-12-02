<?php
require_once __DIR__ . '/../auth/auth.php';
$navigationUser = null;
if (array_key_exists('authenticatedUser', get_defined_vars())) {
    $navigationUser = $authenticatedUser;
} else {
    try {
        $navigationUser = currentUser();
    } catch (PDOException | RuntimeException $error) {
        error_log('Account navigation error: ' . $error->getMessage());
    }
}
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$isHomePage = $currentPage === 'index.php';
$catalogHref = $isHomePage ? '' : '../public/index.php';
$isItemPage = $currentPage === 'item_details.php';
$isManagementPage = in_array($currentPage, ['manage_services.php', 'service_form.php', 'delete_service.php'], true);
?>
<a class="skip-link visually-hidden-focusable" href="#main-content">Skip to main content</a>
<header>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark" aria-label="Main navigation">
        <div class="container">
            <a class="navbar-brand" href="../public/index.php">
                <img
                    src="../public/images/logo.png"
                    class="site-logo"
                    alt=""
                    width="48"
                    height="48"
                >
                <span>Mây Spa</span>
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a
                            class="nav-link<?= $isHomePage ? ' active' : '' ?>"
                            <?= $isHomePage ? 'aria-current="page"' : '' ?>
                            href="../public/index.php"
                        >
                            Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a
                            class="nav-link<?= $isItemPage ? ' active' : '' ?>"
                            href="<?= $catalogHref ?>#items"
                        >
                            Services
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= $currentPage === 'specialists.php' ? ' active' : '' ?>"
                           <?= $currentPage === 'specialists.php' ? 'aria-current="page"' : '' ?>
                           href="../public/specialists.php">Specialists</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $catalogHref ?>#service-search-input">
                            Search
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= $currentPage === 'about.php' ? ' active' : '' ?>"
                           <?= $currentPage === 'about.php' ? 'aria-current="page"' : '' ?>
                           href="../public/about.php">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= $currentPage === 'contact.php' ? ' active' : '' ?>"
                           <?= $currentPage === 'contact.php' ? 'aria-current="page"' : '' ?>
                           href="../public/contact.php">Contact</a>
                    </li>
                    <?php if (($navigationUser['role'] ?? null) === 'admin'): ?>
                        <?php
                        // Admin pages are grouped in one dropdown to keep the menu short.
                        $adminLinks = [
                            'manage_services.php' => 'Manage Services',
                            'manage_appointments.php' => 'Manage Appointments',
                            'manage_messages.php' => 'Contact Messages',
                        ];
                        $isAdminPage = $isManagementPage || isset($adminLinks[$currentPage]);
                        ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle<?= $isAdminPage ? ' active' : '' ?>" href="#"
                               role="button" data-bs-toggle="dropdown" aria-expanded="false">Admin</a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <?php foreach ($adminLinks as $file => $label): ?>
                                    <li>
                                        <a class="dropdown-item<?= $currentPage === $file ? ' active' : '' ?>"
                                           <?= $currentPage === $file ? 'aria-current="page"' : '' ?>
                                           href="../public/<?= $file ?>"><?= $label ?></a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                    <?php endif; ?>
                    <?php if ($navigationUser !== null): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $currentPage === 'dashboard.php' ? ' active' : '' ?>"
                               <?= $currentPage === 'dashboard.php' ? 'aria-current="page"' : '' ?>
                               href="../public/dashboard.php">My Account</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $currentPage === 'login.php' ? ' active' : '' ?>"
                               <?= $currentPage === 'login.php' ? 'aria-current="page"' : '' ?>
                               href="../public/login.php">Log In</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link<?= $currentPage === 'register.php' ? ' active' : '' ?>"
                               <?= $currentPage === 'register.php' ? 'aria-current="page"' : '' ?>
                               href="../public/register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>

                <button
                    id="theme-toggle"
                    class="theme-toggle btn btn-sm ms-lg-3 mt-3 mt-lg-0"
                    type="button"
                    aria-pressed="false"
                    aria-label="Switch to dark mode"
                >
                    <span id="theme-icon" aria-hidden="true">&#9790;</span>
                    <span id="theme-label">Dark mode</span>
                </button>
            </div>
        </div>
    </nav>
</header>
