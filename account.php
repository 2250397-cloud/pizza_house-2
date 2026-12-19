<?php
require __DIR__ . '/app.php';
$user = require_login();
$profileQuery = $pdo->prepare('SELECT full_name, email, phone FROM users WHERE user_id = :id');
$profileQuery->execute(['id' => $user['user_id']]);
$profile = $profileQuery->fetch();
$balance = loyalty_balance($pdo, (int)$user['user_id']);
$redemptionToken = bin2hex(random_bytes(32));
$_SESSION['redemption_token'] = $redemptionToken;
$ordersQuery = $pdo->prepare('SELECT order_id, status, payment_status, payment_method, total, created_at FROM orders WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 50');
$ordersQuery->execute(['user_id' => $user['user_id']]);
$orders = $ordersQuery->fetchAll();
$transactionsQuery = $pdo->prepare('SELECT t.points, t.transaction_type, t.description, t.created_at, p.name AS pizza_name FROM loyalty_transactions t LEFT JOIN reward_redemptions r ON r.redemption_id = t.redemption_id LEFT JOIN pizzas p ON p.pizza_id = r.pizza_id WHERE t.user_id = :user_id ORDER BY t.created_at DESC LIMIT 20');
$transactionsQuery->execute(['user_id' => $user['user_id']]);
$transactions = $transactionsQuery->fetchAll();
$rewardPizzas = $pdo->query('SELECT pizza_id, name, image_file AS image, price FROM pizzas WHERE is_available = 1 ORDER BY pizza_id')->fetchAll();
$progress = min(100, max(0, (int)$balance['current_points']) / 3);
$remaining = max(0, 300 - (int)$balance['current_points']);
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>My Account | Pizza House</title><link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>"></head>
<body>
<header><?php require __DIR__ . '/site_nav.php'; ?></header>
<main class="section commerce-page account-page"><p class="eyebrow">YOUR PIZZA HOUSE ACCOUNT</p><h1>Welcome, <?= h((string)$profile['full_name']) ?></h1><?php if (isset($_GET['updated'])): ?><p class="notice notice-success">Profile updated.</p><?php endif; ?><?php if (isset($_GET['error'])): ?><p class="notice notice-error" role="alert"><?= h((string)$_GET['error']) ?></p><?php endif; ?>
<div class="account-grid"><section class="account-card"><h2>Profile information</h2><form action="update_profile.php" method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><label for="full_name">Full name</label><input id="full_name" name="full_name" maxlength="100" value="<?= h((string)$profile['full_name']) ?>" required><label for="email">Email address</label><input id="email" name="email" type="email" maxlength="254" value="<?= h((string)$profile['email']) ?>" required><label for="phone">Phone number</label><input id="phone" name="phone" type="tel" maxlength="30" value="<?= h((string)$profile['phone']) ?>" required><button class="button" type="submit">Save profile</button></form></section>
<section class="account-card loyalty-card" id="loyalty"><p class="eyebrow">LOYALTY REWARDS</p><h2>Available points</h2><strong class="loyalty-number" data-loyalty-current><?= max(0, (int)$balance['current_points']) ?></strong><p>Lifetime points earned: <?= (int)$balance['lifetime_earned'] ?> · Points redeemed: <span data-loyalty-redeemed><?= (int)$balance['total_redeemed'] ?></span></p><p>Next reward: FREE Pizza · <span data-loyalty-remaining><?= $remaining ?></span> points to go</p><div class="progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="300" aria-valuenow="<?= min(300, max(0, (int)$balance['current_points'])) ?>"><span data-loyalty-progress style="width: <?= $progress ?>%"></span></div><p class="loyalty-rule">Earn 1 point for every RM1 spent on completed, paid orders. Redeem 300 points for any pizza.</p><button class="button" type="button" data-rewards-open>Explore rewards</button></section></div>
<section class="account-card history-card"><h2>Order history</h2><?php if (!$orders): ?><p>Your orders will appear here.</p><?php else: ?><div class="table-scroll"><table><thead><tr><th>Order</th><th>Date</th><th>Status</th><th>Payment</th><th>Total</th></tr></thead><tbody><?php foreach ($orders as $order): ?><tr><td>#<?= (int)$order['order_id'] ?></td><td><?= h((string)$order['created_at']) ?></td><td><?= h(ucfirst((string)$order['status'])) ?></td><td><?= h(str_replace('_', ' ', ucfirst((string)$order['payment_status']))) ?></td><td>RM<?= number_format((float)$order['total'], 2) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<section class="account-card history-card"><h2>Rewards activity</h2><?php if (!$transactions): ?><p>Earn points on completed, paid orders and your activity will show here.</p><?php else: ?><div class="table-scroll"><table><thead><tr><th>Activity</th><th>Points</th><th>Date</th></tr></thead><tbody><?php foreach ($transactions as $transaction): ?><tr><td><?= h((string)($transaction['pizza_name'] ?: $transaction['description'])) ?></td><td><?= (int)$transaction['points'] > 0 ? '+' : '' ?><?= (int)$transaction['points'] ?></td><td><?= h((string)$transaction['created_at']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<form class="account-logout" action="logout.php" method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="return_to" value="index.php"><button class="button button-secondary" type="submit">Logout</button></form>
</main>
<div class="auth-modal rewards-modal" data-rewards-modal hidden>
    <div class="auth-backdrop" data-rewards-close></div>
    <section class="auth-dialog reward-dialog" role="dialog" aria-modal="true" aria-labelledby="rewards-title" tabindex="-1">
        <button class="modal-close" type="button" data-rewards-close aria-label="Close rewards">&times;</button>
        <p class="eyebrow">PIZZA HOUSE REWARDS</p>
        <h2 id="rewards-title">A free pizza is on us</h2>
        <div class="reward-highlight"><strong><span data-loyalty-current><?= max(0, (int)$balance['current_points']) ?></span> points</strong><span>RM1 = 1 point · 300 points = 1 FREE pizza</span></div>
        <p class="reward-eligibility" data-reward-eligibility><?= $remaining > 0 ? 'You need ' . $remaining . ' more points to unlock a free pizza.' : 'You have enough points to claim a free pizza.' ?></p>
        <button class="gold-button" type="button" data-reward-claim<?= $remaining > 0 ? ' disabled' : '' ?>>Choose your free pizza</button>
        <div class="reward-selection" data-reward-selection hidden>
            <h3>Choose any pizza from our menu</h3>
            <div class="reward-pizza-grid">
                <?php foreach ($rewardPizzas as $pizza): ?>
                    <button class="reward-pizza-option" type="button" data-reward-pizza data-pizza-id="<?= (int)$pizza['pizza_id'] ?>" data-name="<?= h((string)$pizza['name']) ?>" data-image="<?= h((string)$pizza['image']) ?>" data-price="<?= h((string)$pizza['price']) ?>">
                        <img src="<?= h((string)$pizza['image']) ?>" alt="">
                        <span><?= h((string)$pizza['name']) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
            <div class="reward-selected" data-reward-selected hidden>
                <img src="" alt="">
                <div><strong data-selected-name></strong><span data-selected-price></span></div>
            </div>
            <form action="redeem_reward.php" method="post" data-reward-form>
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="redemption_token" value="<?= h($redemptionToken) ?>">
                <input type="hidden" name="pizza_id" value="">
                <button class="gold-button" type="submit" disabled>Confirm redemption · 300 points</button>
            </form>
        </div>
        <p class="reward-status notice" data-reward-status role="status" hidden></p>
    </section>
</div>
<script src="script.js?v=<?= filemtime(__DIR__ . '/script.js') ?>" defer></script></body></html>
