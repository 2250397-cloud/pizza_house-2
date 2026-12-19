<?php
require __DIR__ . '/app.php';
$user = current_user();
if (!$user) {
    header('Location: login.php?return_to=checkout.php');
    exit;
}
$items = cart_items($pdo);
if (!$items) {
    header('Location: cart.php');
    exit;
}
$checkoutToken = bin2hex(random_bytes(32));
$_SESSION['checkout_token'] = $checkoutToken;
$total = 0.0;
foreach ($items as $item) {
    $total += (float)$item['unit_price'] * (int)$item['quantity'];
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Checkout | Pizza House</title><link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>"></head>
<body>
<header><?php require __DIR__ . '/site_nav.php'; ?></header>
<main class="section commerce-page"><p class="eyebrow">ALMOST THERE</p><h1>Checkout</h1><div class="cart-layout"><form class="checkout-form" action="place_order.php" method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="checkout_token" value="<?= h($checkoutToken) ?>"><label for="full_name">Full name</label><input id="full_name" name="full_name" autocomplete="name" maxlength="100" value="<?= h((string)$user['full_name']) ?>" required><label for="phone">Phone number</label><input id="phone" name="phone" type="tel" autocomplete="tel" maxlength="30" value="<?= h((string)$user['phone']) ?>" required><label for="address">Delivery address</label><textarea id="address" name="address" autocomplete="street-address" maxlength="500" required></textarea><fieldset><legend>Payment method</legend><label class="radio-choice"><input type="radio" name="payment_method" value="cash_on_delivery" checked> Cash on Delivery</label></fieldset><button class="button" type="submit">Place order</button></form><aside class="cart-summary"><h2>Your items</h2><?php foreach ($items as $item): ?><p><span><?= h((string)$item['name']) ?> × <?= (int)$item['quantity'] ?></span><strong>RM<?= number_format((float)$item['unit_price'] * (int)$item['quantity'], 2) ?></strong></p><?php endforeach; ?><p><span>Subtotal</span><strong>RM<?= number_format($total, 2) ?></strong></p><p><span>Discounts</span><strong>RM0.00</strong></p><p><span>Delivery fee</span><strong>RM0.00</strong></p><p class="summary-total"><span>Total</span><strong>RM<?= number_format($total, 2) ?></strong></p></aside></div></main><script src="script.js?v=<?= filemtime(__DIR__ . '/script.js') ?>" defer></script></body></html>
