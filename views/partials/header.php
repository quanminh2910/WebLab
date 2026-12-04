<?php
// The controller passes $authenticatedUser (null when logged out); the menu changes with it.
$navigationUser = $authenticatedUser ?? null;
$currentPage = CURRENT_PAGE; // set by the front controller (index.php), e.g. 'specialists'
$isHomePage = $currentPage === 'home';
$catalogHref = $isHomePage ? '' : 'index.php?page=home';
$isItemPage = $currentPage === 'service';
$isManagementPage = in_array($currentPage, ['manage_services', 'service_form', 'delete_service'], true);
?>
<a class="skip-link visually-hidden-focusable" href="#main-content">Skip to main content</a>
<header>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark" aria-label="Main navigation">
        <div class="container">
            <a class="navbar-brand" href="index.php?page=home">
                <img
                    src="public/images/logo.png"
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
                            href="index.php?page=home"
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
                        <a class="nav-link<?= $currentPage === 'index.php?page=specialists' ? ' active' : '' ?>"
                           <?= $currentPage === 'index.php?page=specialists' ? 'aria-current="page"' : '' ?>
                           href="index.php?page=specialists">Specialists</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $catalogHref ?>#service-search-input">
                            Search
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= $currentPage === 'index.php?page=about' ? ' active' : '' ?>"
                           <?= $currentPage === 'index.php?page=about' ? 'aria-current="page"' : '' ?>
                           href="index.php?page=about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= $currentPage === 'index.php?page=contact' ? ' active' : '' ?>"
                           <?= $currentPage === 'index.php?page=contact' ? 'aria-current="page"' : '' ?>
                           href="index.php?page=contact">Contact</a>
                    </li>
                    <?php if (($navigationUser['role'] ?? null) === 'admin'): ?>
                        <?php
                        // Admin pages are grouped in one dropdown to keep the menu short.
                        $adminLinks = [
                            'manage_services' => 'Manage Services',
                            'manage_appointments' => 'Manage Appointments',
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
                                           href="index.php?page=<?= $file ?>"><?= $label ?></a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                    <?php endif; ?>
                    <?php if ($navigationUser !== null): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $currentPage === 'index.php?page=dashboard' ? ' active' : '' ?>"
                               <?= $currentPage === 'index.php?page=dashboard' ? 'aria-current="page"' : '' ?>
                               href="index.php?page=dashboard">My Account</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $currentPage === 'index.php?page=login' ? ' active' : '' ?>"
                               <?= $currentPage === 'index.php?page=login' ? 'aria-current="page"' : '' ?>
                               href="index.php?page=login">Log In</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link<?= $currentPage === 'index.php?page=register' ? ' active' : '' ?>"
                               <?= $currentPage === 'index.php?page=register' ? 'aria-current="page"' : '' ?>
                               href="index.php?page=register">Register</a>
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
