<?php
require __DIR__ . '/app.php';
$featuredQuery = $pdo->query("SELECT pizza_id, name, description, image_file AS image, price FROM pizzas WHERE is_available = 1 AND name IN ('Margherita','Pepperoni','Garden Veggie') ORDER BY pizza_id");
$featuredPizzas = $featuredQuery->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pizza House | Home</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body class="home-page">
    <header id="top">
        <?php require __DIR__ . '/site_nav.php'; ?>
    </header>

    <main>
        <section class="home-hero">
            <div class="hero-copy">
                <p class="eyebrow">PIZZA HOUSE · FRESHLY BAKED</p>
                <h1>Made with<br>goodness</h1>
                <h2 class="hero-highlight">Fresh pizza. Good times.</h2>
                <p>We're all about fun, flavor, and seriously good pizza. Made fresh with delicious ingredients and a whole lot of love.</p>
                <a class="hero-menu-link" href="menu.php">Explore our menu <span aria-hidden="true">→</span></a>
            </div>
            <div class="hero-image-wrap">
                <a class="hero-photo-link" href="menu.php" aria-label="View the Pizza House menu">
                    <img class="hero-photo" src="wagyu.png" alt="Pizza House Wagyu pizza">
                </a>
            </div>
        </section>

        <section class="home-story">
            <a class="story-photo" href="about.php" aria-label="Learn more about Pizza House">
                <img src="pepperoni.png" alt="Pepperoni pizza fresh from the oven">
            </a>
            <div class="story-copy">
                <p class="eyebrow">ABOUT PIZZA HOUSE</p>
                <h2>Good dough.<br>Great company.</h2>
                <p>From the first bite to the last crust, Pizza House is all about simple ingredients, satisfying flavors, and sharing something delicious.</p>
                <a class="text-link" href="about.php">Get to know us <span aria-hidden="true">→</span></a>
            </div>
        </section>

        <section class="home-favorites">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">YOUR NEXT FAVORITE</p>
                    <h2>House favorites</h2>
                </div>
                <a class="text-link" href="menu.php">See the full menu <span aria-hidden="true">→</span></a>
            </div>
            <div class="cards">
                <?php foreach ($featuredPizzas as $pizza): ?>
                    <article>
                        <img class="food-photo" src="<?= h((string)$pizza['image']) ?>" alt="<?= h((string)$pizza['name']) ?> pizza">
                        <div class="favorite-copy"><h3><?= h((string)$pizza['name']) ?></h3><p><?= h((string)$pizza['description']) ?></p><p class="menu-price">RM<?= number_format((float)$pizza['price'], 2) ?></p>
                            <form action="cart_action.php" method="post" data-cart-form><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="cart_action" value="add"><input type="hidden" name="pizza_id" value="<?= (int)$pizza['pizza_id'] ?>"><button class="button" type="submit">Add to Cart</button></form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="home-order">
            <p class="eyebrow">GOOD FOOD IS BETTER SHARED</p>
            <h2>Ready for a<br>really good pizza?</h2>
            <a class="button button-light" href="menu.php">Order pizza</a>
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
