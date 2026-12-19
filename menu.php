<?php
require __DIR__ . '/app.php';
$menuItems = $pdo->query('SELECT pizza_id, name, description, price, image_file AS image FROM pizzas WHERE is_available = 1 ORDER BY pizza_id')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Pizza Menu</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body class="menu-page">
    <header id="top">
        <?php require __DIR__ . '/site_nav.php'; ?>
    </header>

    <main>
        <section class="menu-showcase" id="menu-showcase" aria-labelledby="menu-showcase-title" data-csrf="<?= h(csrf_token()) ?>" data-menu-items="<?= h((string)json_encode($menuItems, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>">
            <div class="menu-showcase-copy">
                <p class="eyebrow">PIZZA HOUSE · MADE FRESH</p>
                <h1 id="menu-showcase-title">Pick your<br><span>perfect pizza</span></h1>
                <p>Find your next favorite, made fresh and ready to share.</p>
            </div>
            <div class="pizza-carousel" aria-label="Featured pizzas" aria-roledescription="carousel">
                <button class="carousel-arrow carousel-previous" type="button" aria-label="Previous pizza">&#8592;</button>
                <div class="pizza-carousel-track" aria-live="polite"></div>
                <button class="carousel-arrow carousel-next" type="button" aria-label="Next pizza">&#8594;</button>
            </div>
            <p class="carousel-hint">Choose a pizza or use the arrows to explore</p>
        </section>
        <?php require __DIR__ . '/cart_section.php'; ?>
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <a class="footer-logo" href="index.php" aria-label="Pizza House home"><img src="logo.png" alt="Pizza House"></a>
            <p class="footer-intro">Questions? Call our team or browse the menu.</p>
            <nav class="footer-links" aria-label="Footer navigation">
                <a href="menu.php">Explore our menu</a>
                <a href="about.php">About Pizza House</a>
            </nav>
            <div class="footer-contact-details">
                <a href="https://www.google.com/maps/place/National+Defence+University+of+Malaysia/@3.0527284,101.7234116,17z/data=!3m1!4b1!4m6!3m5!1s0x31cc357ad56c0001:0x3d5c81a579c4ae1d!8m2!3d3.0527284!4d101.7234116!16s%2Fm%2F047q4g_?entry=ttu&g_ep=EgoyMDI2MTExOC4xIKXMDSoASAFQAw%3D%3D" target="_blank" rel="noopener noreferrer">View our location</a>
                <div class="contact-numbers">
                    <a href="tel:+60123456789">Contact 1: +60 12-345 6789</a>
                    <a href="tel:+60198765432">Contact 2: +60 19-876 5432</a>
                    <a href="tel:+60112223344">Contact 3: +60 11-222 3344</a>
                </div>
            </div>
            <p class="footer-copyright">&copy; 2026 Pizza House | Freshly baked with care</p>
        </div>
    </footer>
    <script src="script.js?v=<?= filemtime(__DIR__ . '/script.js') ?>"></script>
</body>
</html>
