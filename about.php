<?php require __DIR__ . '/app.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About | Pizza House</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
    <header id="top">
        <?php require __DIR__ . '/site_nav.php'; ?>
    </header>

    <main>
        <section class="hero">
            <p>ABOUT OUR PIZZERIA</p>
            <h1>About <span>Pizza House</span></h1>
        </section>

        <section class="about-story">
            <div class="story-photo">
                <img src="background_about.png" alt="Warm Pizza House dining room with pizza artwork and a wood-fired oven">
            </div>
        </section>

        <section class="section about-content">
            <h2>Our Story</h2>
            <p>Pizza House is a neighborhood pizzeria serving freshly made pizzas. We prepare each order with tasty ingredients and bake it until the crust is golden.</p>

            <h2>Company Background</h2>
            <ul class="experience-list">
                <li><strong>2026 - Present:</strong> Serving handmade pizzas and family meal bundles in our neighborhood.</li>
                <li><strong>2025:</strong> Started as a small weekend pop-up focused on fresh dough and local ingredients.</li>
                <li><strong>Current services:</strong> takeaway, delivery coordination, event catering, and custom pizza orders.</li>
            </ul>

            <h2>Our Mission</h2>
            <p>To serve delicious food and make every meal a little more enjoyable.</p>

            <h2>Our Promise</h2>
            <p>Fresh ingredients, friendly service, and pizza made with care.</p>

        </section>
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
    <script src="script.js?v=<?= filemtime(__DIR__ . '/script.js') ?>" defer></script>
</body>
</html>
