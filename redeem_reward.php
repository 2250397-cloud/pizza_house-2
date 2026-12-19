<?php
declare(strict_types=1);
require __DIR__ . '/app.php';
$wantsJson = str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
$respond = static function (bool $ok, string $message, int $status = 200, array $data = []) use ($wantsJson): void {
    if (!$wantsJson) {
        return;
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => $ok, 'message' => $message] + $data);
    exit;
};
$user = current_user();
if (!$user) {
    $respond(false, 'Your session expired. Please sign in again to redeem a reward.', 401);
    $user = require_login();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $respond(false, 'Method not allowed.', 405);
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf($wantsJson);
$submittedToken = (string)($_POST['redemption_token'] ?? '');
$sessionToken = (string)($_SESSION['redemption_token'] ?? '');
if ($submittedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    $respond(false, 'This redemption has already been submitted. Refresh your account to try again.', 409);
    http_response_code(409);
    exit('This redemption has already been submitted. Refresh your account to try again.');
}
$pizzaId = filter_var($_POST['pizza_id'] ?? null, FILTER_VALIDATE_INT);
if (!$pizzaId) {
    $respond(false, 'Choose a pizza to redeem.', 422);
    http_response_code(422);
    exit('Choose a pizza to redeem.');
}

$pdo->beginTransaction();
try {
    $accountQuery = $pdo->prepare('SELECT current_points FROM loyalty_accounts WHERE user_id = :user_id FOR UPDATE');
    $accountQuery->execute(['user_id' => $user['user_id']]);
    $account = $accountQuery->fetch();
    $pizzaQuery = $pdo->prepare('SELECT pizza_id FROM pizzas WHERE pizza_id = :pizza_id AND is_available = 1 FOR UPDATE');
    $pizzaQuery->execute(['pizza_id' => $pizzaId]);
    if (!$pizzaQuery->fetch()) {
        throw new AppValidationException('That pizza is not available.');
    }
    if (!$account || (int)$account['current_points'] < 300) {
        throw new AppValidationException('You need at least 300 points to redeem a free pizza.');
    }
    $pdo->prepare('UPDATE loyalty_accounts SET current_points = current_points - 300, total_redeemed = total_redeemed + 300 WHERE user_id = :user_id')
        ->execute(['user_id' => $user['user_id']]);
    $pdo->prepare('INSERT INTO reward_redemptions (user_id, pizza_id, points_spent) VALUES (:user_id, :pizza_id, 300)')
        ->execute(['user_id' => $user['user_id'], 'pizza_id' => $pizzaId]);
    $redemptionId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO loyalty_transactions (user_id, redemption_id, points, transaction_type, description) VALUES (:user_id, :redemption_id, -300, \'redeemed\', \'Free pizza reward redemption\')')
        ->execute(['user_id' => $user['user_id'], 'redemption_id' => $redemptionId]);
    $pdo->prepare('INSERT INTO cart_items (user_id, pizza_id, quantity, reward_redemption_id) VALUES (:user_id, :pizza_id, 1, :redemption_id)')
        ->execute(['user_id' => $user['user_id'], 'pizza_id' => $pizzaId, 'redemption_id' => $redemptionId]);
    $pdo->commit();
    unset($_SESSION['redemption_token']);
    $updatedBalance = loyalty_balance($pdo, (int)$user['user_id']);
    $newRedemptionToken = bin2hex(random_bytes(32));
    $_SESSION['redemption_token'] = $newRedemptionToken;
    $respond(true, 'Free pizza added to your cart. 300 points have been redeemed.', 200, [
        'current_points' => (int)$updatedBalance['current_points'],
        'total_redeemed' => (int)$updatedBalance['total_redeemed'],
        'redemption_token' => $newRedemptionToken,
    ]);
    header('Location: account.php?redemption=success#loyalty');
    exit;
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($error instanceof AppValidationException) {
        $respond(false, $error->getMessage(), 422);
        header('Location: account.php?redemption=error');
        exit;
    }
    error_log('Pizza House reward redemption failed: ' . $error->getMessage());
    $respond(false, 'The reward could not be redeemed. Please try again.', 500);
    http_response_code(500);
    exit('The reward could not be redeemed. Please try again.');
}
