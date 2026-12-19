<?php
require_once __DIR__ . '/app.php';
$navPage = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
?>
<nav aria-label="Main navigation">
    <a class="brand-logo-link" href="index.php" aria-label="Pizza House home">
        <img class="brand-logo" src="logo.png" alt="Pizza House">
        <span class="brand-name">Pizza <span class="brand-house">House</span></span>
    </a>
    <div class="links">
        <a href="index.php"<?= $navPage === 'index.php' ? ' aria-current="page"' : '' ?>>Home</a>
        <a href="about.php"<?= $navPage === 'about.php' ? ' aria-current="page"' : '' ?>>About</a>
        <a href="menu.php#menu-showcase"<?= $navPage === 'menu.php' ? ' aria-current="page"' : '' ?>>Our Menu</a>
        <?php require __DIR__ . '/nav_extra.php'; ?>
    </div>
</nav>
