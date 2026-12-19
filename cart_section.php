<?php
require_once __DIR__ . '/app.php';
$cartItems = cart_items($pdo);
$subtotal = 0.0;
foreach ($cartItems as $cartItem) {
    $subtotal += (float)$cartItem['unit_price'] * (int)$cartItem['quantity'];
}
?>
<section class="section shopping-cart-section" id="shopping-cart" aria-labelledby="shopping-cart-title">
    <p class="eyebrow">READY WHEN YOU ARE</p>
    <h2 id="shopping-cart-title">Your Shopping Cart</h2>
    <p class="cart-notice notice" id="cart-notice" role="status" hidden></p>
    <?php if (!$cartItems): ?>
        <div class="empty-cart">
            <p>Your cart is empty. Choose something delicious from the menu.</p>
            <a class="button" href="#menu-showcase">Continue shopping</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="cart-list">
                <?php foreach ($cartItems as $cartItem): ?>
                    <?php $itemTotal = (float)$cartItem['unit_price'] * (int)$cartItem['quantity']; ?>
                    <article class="cart-item">
                        <img src="<?= h((string)$cartItem['image']) ?>" alt="<?= h((string)$cartItem['name']) ?> pizza">
                        <div class="cart-item-info">
                            <h3><?= h((string)$cartItem['name']) ?><?= $cartItem['reward_redemption_id'] !== null ? ' <span class="free-item-badge">FREE</span>' : '' ?></h3>
                            <p>Unit price: RM<?= number_format((float)$cartItem['unit_price'], 2) ?></p>
                            <div class="cart-controls">
                                <form action="cart_action.php" method="post" data-cart-form>
                                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                    <input type="hidden" name="cart_action" value="decrease">
                                    <?php if ($cartItem['cart_item_id'] === null): ?>
                                        <input type="hidden" name="pizza_id" value="<?= (int)$cartItem['pizza_id'] ?>">
                                    <?php else: ?>
                                        <input type="hidden" name="cart_item_id" value="<?= (int)$cartItem['cart_item_id'] ?>">
                                    <?php endif; ?>
                                    <button class="quantity-button" type="submit" aria-label="Decrease quantity of <?= h((string)$cartItem['name']) ?>">−</button>
                                </form>
                                <span class="quantity-value" aria-label="Quantity"><?= (int)$cartItem['quantity'] ?></span>
                                <form action="cart_action.php" method="post" data-cart-form>
                                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                    <input type="hidden" name="cart_action" value="increase">
                                    <?php if ($cartItem['cart_item_id'] === null): ?>
                                        <input type="hidden" name="pizza_id" value="<?= (int)$cartItem['pizza_id'] ?>">
                                    <?php else: ?>
                                        <input type="hidden" name="cart_item_id" value="<?= (int)$cartItem['cart_item_id'] ?>">
                                    <?php endif; ?>
                                    <button class="quantity-button" type="submit" aria-label="Increase quantity of <?= h((string)$cartItem['name']) ?>">+</button>
                                </form>
                                <form action="cart_action.php" method="post" data-cart-form>
                                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                    <input type="hidden" name="cart_action" value="remove">
                                    <?php if ($cartItem['cart_item_id'] === null): ?>
                                        <input type="hidden" name="pizza_id" value="<?= (int)$cartItem['pizza_id'] ?>">
                                    <?php else: ?>
                                        <input type="hidden" name="cart_item_id" value="<?= (int)$cartItem['cart_item_id'] ?>">
                                    <?php endif; ?>
                                    <button class="remove-button" type="submit">Remove</button>
                                </form>
                                <strong>RM<?= number_format($itemTotal, 2) ?></strong>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <aside class="cart-summary">
                <h2>Order summary</h2>
                <p><span>Subtotal</span><strong>RM<?= number_format($subtotal, 2) ?></strong></p>
                <p><span>Discounts</span><strong>RM0.00</strong></p>
                <p><span>Delivery fee</span><strong>RM0.00</strong></p>
                <p class="summary-total"><span>Total</span><strong>RM<?= number_format($subtotal, 2) ?></strong></p>
                <a class="button" href="checkout.php">Proceed to checkout</a>
                <a class="text-link" href="#menu-showcase">Continue shopping</a>
            </aside>
        </div>
    <?php endif; ?>
</section>
