<?php
declare(strict_types=1);
require __DIR__ . '/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
$wantsJson = str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
verify_csrf($wantsJson);
$respond = static function (bool $ok, string $message, int $status = 200, array $data = []) use ($wantsJson): void {
    if (!$wantsJson) {
        return;
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => $ok, 'message' => $message] + $data);
    exit;
};
$action = (string)($_POST['cart_action'] ?? $_POST['action'] ?? '');
$pizzaId = filter_var($_POST['pizza_id'] ?? null, FILTER_VALIDATE_INT);
$quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
$user = current_user();

if ($action === 'add' && $pizzaId) {
    $available = $pdo->prepare('SELECT pizza_id FROM pizzas WHERE pizza_id = :id AND is_available = 1');
    $available->execute(['id' => $pizzaId]);
    if (!$available->fetch()) {
        $respond(false, 'That menu item is not available.', 404);
        http_response_code(404);
        exit('That menu item is not available.');
    }
    if ($user) {
        $add = $pdo->prepare('INSERT INTO cart_items (user_id, pizza_id, quantity) VALUES (:user_id, :pizza_id, 1) ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + 1, 20)');
        $add->execute(['user_id' => $user['user_id'], 'pizza_id' => $pizzaId]);
    } else {
        $_SESSION['guest_cart'] = $_SESSION['guest_cart'] ?? [];
        $_SESSION['guest_cart'][$pizzaId] = min(20, (int)($_SESSION['guest_cart'][$pizzaId] ?? 0) + 1);
    }
    $respond(true, 'Added to your cart.', 200, ['cart_count' => cart_count($pdo)]);
    header('Location: menu.php#shopping-cart');
    exit;
}

if (!$user) {
    $guestPizzaId = filter_var($_POST['pizza_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$guestPizzaId || !in_array($action, ['increase', 'decrease', 'set', 'remove'], true)) {
        $respond(false, 'Invalid cart item.', 422);
        http_response_code(422);
        exit('Invalid cart item.');
    }
    $guestCart = $_SESSION['guest_cart'] ?? [];
    $currentQuantity = (int)($guestCart[$guestPizzaId] ?? 0);
    if ($action === 'remove' || ($action === 'decrease' && $currentQuantity <= 1)) {
        unset($guestCart[$guestPizzaId]);
    } elseif ($action === 'increase') {
        $guestCart[$guestPizzaId] = min(20, $currentQuantity + 1);
    } elseif ($action === 'decrease') {
        $guestCart[$guestPizzaId] = $currentQuantity - 1;
    } elseif ($action === 'set' && $quantity !== false) {
        $guestCart[$guestPizzaId] = $quantity;
    } else {
        $respond(false, 'Choose a quantity between 1 and 20.', 422);
        http_response_code(422);
        exit('Choose a quantity between 1 and 20.');
    }
    $_SESSION['guest_cart'] = $guestCart;
    $respond(true, 'Cart updated.', 200, ['cart_count' => cart_count($pdo)]);
    header('Location: menu.php#shopping-cart');
    exit;
}
$cartItemId = filter_var($_POST['cart_item_id'] ?? null, FILTER_VALIDATE_INT);
if (!$cartItemId || !in_array($action, ['increase', 'decrease', 'set', 'remove'], true)) {
    $respond(false, 'Invalid cart item.', 422);
    http_response_code(422);
    exit('Invalid cart item.');
}
$pdo->beginTransaction();
try {
    $find = $pdo->prepare('SELECT cart_item_id, quantity, reward_redemption_id FROM cart_items WHERE cart_item_id = :id AND user_id = :user_id FOR UPDATE');
    $find->execute(['id' => $cartItemId, 'user_id' => $user['user_id']]);
    $item = $find->fetch();
    if (!$item) {
        throw new AppValidationException('This cart item is no longer available.');
    }
    if ($action === 'increase' || $action === 'decrease' || $action === 'set') {
        $newQuantity = $action === 'increase'
            ? min(20, (int)$item['quantity'] + 1)
            : ($action === 'decrease' ? (int)$item['quantity'] - 1 : $quantity);
        if ($item['reward_redemption_id'] !== null && $newQuantity > 1) {
            throw new AppValidationException('Each free-pizza redemption is limited to one pizza.');
        }
        if ($newQuantity === false || $newQuantity === null || $newQuantity > 20) {
            throw new AppValidationException('Choose a quantity between 1 and 20.');
        }
        if ($newQuantity < 1) {
            $action = 'remove';
        } else {
            $update = $pdo->prepare('UPDATE cart_items SET quantity = :quantity WHERE cart_item_id = :id');
            $update->execute(['quantity' => $newQuantity, 'id' => $cartItemId]);
        }
    }
    if ($action === 'remove') {
        if ($item['reward_redemption_id'] !== null) {
            $redemptionId = (int)$item['reward_redemption_id'];
            $redemptionQuery = $pdo->prepare('SELECT redemption_id, points_spent FROM reward_redemptions WHERE redemption_id = :id AND user_id = :user_id AND status = \'in_cart\' FOR UPDATE');
            $redemptionQuery->execute(['id' => $redemptionId, 'user_id' => $user['user_id']]);
            $redemption = $redemptionQuery->fetch();
            if ($redemption) {
                $pdo->prepare('UPDATE loyalty_accounts SET current_points = current_points + :points WHERE user_id = :user_id')
                    ->execute(['points' => $redemption['points_spent'], 'user_id' => $user['user_id']]);
                $pdo->prepare('INSERT INTO loyalty_transactions (user_id, redemption_id, points, transaction_type, description) VALUES (:user_id, :redemption_id, :points, \'refund\', \'Reward returned from cart\')')
                    ->execute(['user_id' => $user['user_id'], 'redemption_id' => $redemptionId, 'points' => $redemption['points_spent']]);
                $pdo->prepare('UPDATE reward_redemptions SET status = \'cancelled\' WHERE redemption_id = :id')->execute(['id' => $redemptionId]);
            }
        }
        $pdo->prepare('DELETE FROM cart_items WHERE cart_item_id = :id')->execute(['id' => $cartItemId]);
    }
    $pdo->commit();
    $respond(true, 'Cart updated.', 200, ['cart_count' => cart_count($pdo)]);
    header('Location: menu.php#shopping-cart');
    exit;
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code($error instanceof AppValidationException ? 422 : 500);
    if (!$error instanceof AppValidationException) {
        error_log('Pizza House cart update failed: ' . $error->getMessage());
    }
    $respond(false, $error instanceof AppValidationException ? $error->getMessage() : 'The cart could not be updated.', $error instanceof AppValidationException ? 422 : 500);
    exit($error instanceof AppValidationException ? h($error->getMessage()) : 'The cart could not be updated.');
}
