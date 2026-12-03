<?php
// Breadcrumb trail. A page sets $breadcrumbs before including this file:
//   $breadcrumbs = ['Services' => '../public/index.php#items', 'Swedish Massage' => null];
// Each label maps to its link; the last item (the current page) has no link.
// "Home" is always added first. Links use ../public/ so they work from public/ and pages/.
if (!empty($breadcrumbs)):
    $trail = ['Home' => '../public/index.php'] + $breadcrumbs;
    $lastLabel = array_key_last($trail);
?>
<nav aria-label="Breadcrumb" class="breadcrumb-nav">
    <ol class="breadcrumb mb-0">
        <?php foreach ($trail as $label => $url): ?>
            <?php if ($label === $lastLabel || $url === null): ?>
                <li class="breadcrumb-item active" <?= $label === $lastLabel ? 'aria-current="page"' : '' ?>><?= escapeHtml($label) ?></li>
            <?php else: ?>
                <li class="breadcrumb-item"><a href="<?= escapeHtml($url) ?>"><?= escapeHtml($label) ?></a></li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>
<?php endif; ?>
