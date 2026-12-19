<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

class AppValidationException extends RuntimeException
{
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    $rememberedSession = isset($_COOKIE['pizza_house_remember']) && $_COOKIE['pizza_house_remember'] === '1';
    if ($rememberedSession) {
        ini_set('session.gc_maxlifetime', (string)(30 * 24 * 60 * 60));
    }
    session_set_cookie_params([
        'lifetime' => $rememberedSession ? 30 * 24 * 60 * 60 : 0,
        'path' => '/',
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(bool $jsonResponse = false): void
{
    $token = (string)($_POST['csrf_token'] ?? '');
    if ($token === '' || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        if ($jsonResponse) {
            header('Content-Type: application/json; charset=utf-8');
            exit(json_encode(['ok' => false, 'message' => 'Your session expired. Refresh the page and try again.']));
        }
        exit('Your session expired. Please refresh the page and try again.');
    }
}

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        $returnPage = safe_return_page((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
        header('Location: login.php?return_to=' . rawurlencode($returnPage));
        exit;
    }
    return $user;
}

function safe_return_page(string $page): string
{
    $path = parse_url($page, PHP_URL_PATH);
    $page = basename(is_string($path) ? $path : '');
    $allowed = ['index.php', 'about.php', 'menu.php', 'account.php', 'checkout.php', 'confirmation.php'];
    return in_array($page, $allowed, true) ? $page : 'index.php';
}

function set_remember_me(bool $remember): void
{
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $cookieOptions = [
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ];
    $rememberOptions = $cookieOptions;
    $rememberOptions['expires'] = $remember ? time() + 30 * 24 * 60 * 60 : time() - 3600;
    setcookie('pizza_house_remember', $remember ? '1' : '', $rememberOptions);
    $sessionOptions = $cookieOptions;
    $sessionOptions['expires'] = $remember ? $rememberOptions['expires'] : 0;
    setcookie(session_name(), session_id(), $sessionOptions);
}

function clear_remember_me(): void
{
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $options = [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ];
    setcookie('pizza_house_remember', '', $options);
    setcookie(session_name(), '', $options);
}

function cart_items(PDO $pdo): array
{
    $user = current_user();
    if ($user) {
        $query = $pdo->prepare(
            'SELECT c.cart_item_id, c.pizza_id, c.quantity, c.reward_redemption_id,
                    p.name, p.image_file AS image, p.price,
                    CASE WHEN c.reward_redemption_id IS NULL THEN p.price ELSE 0 END AS unit_price
             FROM cart_items c
             JOIN pizzas p ON p.pizza_id = c.pizza_id
             WHERE c.user_id = :user_id
             ORDER BY c.cart_item_id'
        );
        $query->execute(['user_id' => $user['user_id']]);
        return $query->fetchAll();
    }

    $items = [];
    $guestCart = $_SESSION['guest_cart'] ?? [];
    if (!$guestCart) {
        return $items;
    }
    $ids = array_values(array_filter(array_map('intval', array_keys($guestCart))));
    if (!$ids) {
        return $items;
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $query = $pdo->prepare("SELECT pizza_id, name, image_file AS image, price FROM pizzas WHERE is_available = 1 AND pizza_id IN ($placeholders)");
    $query->execute($ids);
    foreach ($query->fetchAll() as $pizza) {
        $quantity = (int)($guestCart[$pizza['pizza_id']] ?? 0);
        if ($quantity > 0) {
            $items[] = [
                'cart_item_id' => null,
                'pizza_id' => (int)$pizza['pizza_id'],
                'quantity' => $quantity,
                'reward_redemption_id' => null,
                'name' => $pizza['name'],
                'image' => $pizza['image'],
                'price' => $pizza['price'],
                'unit_price' => $pizza['price'],
            ];
        }
    }
    return $items;
}

function cart_count(PDO $pdo): int
{
    $count = 0;
    foreach (cart_items($pdo) as $item) {
        $count += (int)$item['quantity'];
    }
    return $count;
}

function merge_guest_cart(PDO $pdo, int $userId): void
{
    $guestCart = $_SESSION['guest_cart'] ?? [];
    if (!$guestCart) {
        return;
    }
    $find = $pdo->prepare('SELECT cart_item_id, quantity FROM cart_items WHERE user_id = :user_id AND pizza_id = :pizza_id AND reward_redemption_id IS NULL');
    $insert = $pdo->prepare('INSERT INTO cart_items (user_id, pizza_id, quantity) VALUES (:user_id, :pizza_id, :quantity)');
    $update = $pdo->prepare('UPDATE cart_items SET quantity = LEAST(quantity + :quantity, 20) WHERE cart_item_id = :id');
    foreach ($guestCart as $pizzaId => $quantity) {
        $pizzaId = filter_var($pizzaId, FILTER_VALIDATE_INT);
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
        if (!$pizzaId || !$quantity) {
            continue;
        }
        $find->execute(['user_id' => $userId, 'pizza_id' => $pizzaId]);
        $existing = $find->fetch();
        if ($existing) {
            $update->execute(['quantity' => $quantity, 'id' => $existing['cart_item_id']]);
        } else {
            $insert->execute(['user_id' => $userId, 'pizza_id' => $pizzaId, 'quantity' => $quantity]);
        }
    }
    unset($_SESSION['guest_cart']);
}

function loyalty_balance(PDO $pdo, int $userId): array
{
    $query = $pdo->prepare('SELECT current_points, lifetime_earned, total_redeemed FROM loyalty_accounts WHERE user_id = :user_id');
    $query->execute(['user_id' => $userId]);
    $balance = $query->fetch();
    return $balance ?: ['current_points' => 0, 'lifetime_earned' => 0, 'total_redeemed' => 0];
}
