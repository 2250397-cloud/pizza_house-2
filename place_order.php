<?php
declare(strict_types=1);
require __DIR__ . '/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();
$checkoutToken = (string)($_POST['checkout_token'] ?? '');
$sessionToken = (string)($_SESSION['checkout_token'] ?? '');
if ($checkoutToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $checkoutToken)) {
    http_response_code(409);
    exit('This checkout has already been submitted or expired. Please review your cart and try again.');
}
$user = require_login();
$name = trim((string)($_POST['full_name'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$address = trim((string)($_POST['address'] ?? ''));
$paymentMethod = (string)($_POST['payment_method'] ?? '');
if ($name === '' || strlen($name) > 100 || !preg_match('/^[+0-9 ()-]{7,30}$/', $phone) || $address === '' || strlen($address) > 500 || $paymentMethod !== 'cash_on_delivery') {
    http_response_code(422);
    exit('Please enter a valid name, phone number, delivery address, and payment method.');
}

$pdo->beginTransaction();
try {
    $cartQuery = $pdo->prepare(
        'SELECT c.cart_item_id, c.pizza_id, c.quantity, c.reward_redemption_id, p.name, p.image_file AS image, p.price
         FROM cart_items c JOIN pizzas p ON p.pizza_id = c.pizza_id
         WHERE c.user_id = :user_id AND p.is_available = 1 FOR UPDATE'
    );
    $cartQuery->execute(['user_id' => $user['user_id']]);
    $items = $cartQuery->fetchAll();
    if (!$items) {
        throw new AppValidationException('Your cart is empty.');
    }
    $total = 0.0;
    foreach ($items as $item) {
        if ((int)$item['quantity'] < 1 || (int)$item['quantity'] > 20) {
            throw new AppValidationException('One or more quantities are invalid.');
        }
        if ($item['reward_redemption_id'] !== null) {
            $rewardCheck = $pdo->prepare('SELECT redemption_id FROM reward_redemptions WHERE redemption_id = :id AND user_id = :user_id AND pizza_id = :pizza_id AND status = \'in_cart\' FOR UPDATE');
            $rewardCheck->execute(['id' => $item['reward_redemption_id'], 'user_id' => $user['user_id'], 'pizza_id' => $item['pizza_id']]);
            if (!$rewardCheck->fetch()) {
                throw new AppValidationException('A reward item is no longer valid. Remove it and try again.');
            }
        } else {
            $total += (float)$item['price'] * (int)$item['quantity'];
        }
    }
    $insertOrder = $pdo->prepare(
        'INSERT INTO orders (user_id, customer_name, email, phone, order_date, order_time, order_type, delivery_address, payment_method, status, payment_status, total)
         VALUES (:user_id, :name, :email, :phone, CURDATE(), CURTIME(), \'delivery\', :address, :method, \'pending\', \'pending\', :total)'
    );
    $insertOrder->execute([
        'user_id' => $user['user_id'], 'name' => $name, 'email' => $user['email'],
        'phone' => $phone, 'address' => $address, 'method' => $paymentMethod, 'total' => $total,
    ]);
    $orderId = (int)$pdo->lastInsertId();
    $insertItem = $pdo->prepare('INSERT INTO order_items (order_id, pizza_id, quantity, price_each, pizza_name, image, reward_redemption_id) VALUES (:order_id, :pizza_id, :quantity, :price, :name, :image, :redemption_id)');
    foreach ($items as $item) {
        $unitPrice = $item['reward_redemption_id'] !== null ? 0 : (float)$item['price'];
        $insertItem->execute([
            'order_id' => $orderId, 'pizza_id' => $item['pizza_id'], 'quantity' => $item['quantity'],
            'price' => $unitPrice, 'name' => $item['name'], 'image' => $item['image'],
            'redemption_id' => $item['reward_redemption_id'],
        ]);
        if ($item['reward_redemption_id'] !== null) {
            $pdo->prepare('UPDATE reward_redemptions SET status = \'ordered\', order_id = :order_id WHERE redemption_id = :id')
                ->execute(['order_id' => $orderId, 'id' => $item['reward_redemption_id']]);
        }
    }
    $pdo->prepare('DELETE FROM cart_items WHERE user_id = :user_id')->execute(['user_id' => $user['user_id']]);
    $pdo->commit();
    unset($_SESSION['checkout_token']);
    header('Location: confirmation.php?order=' . $orderId);
    exit;
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($error instanceof AppValidationException) {
        http_response_code(422);
        exit(h($error->getMessage()));
    }
    error_log('Pizza House checkout failed: ' . $error->getMessage());
    http_response_code(500);
    exit('Your order could not be placed. Please try again.');
}
