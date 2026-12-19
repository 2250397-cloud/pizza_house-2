<?php
declare(strict_types=1);
require __DIR__ . '/app.php';
require __DIR__ . '/order_service.php';
header('Cache-Control: no-store, private');

$configuredPasswordHash = getenv('PIZZA_HOUSE_ADMIN_PASSWORD_HASH');
$passwordHashIsConfigured = is_string($configuredPasswordHash)
    && $configuredPasswordHash !== ''
    && password_get_info($configuredPasswordHash)['algo'] !== null;
$adminSessionKey = $passwordHashIsConfigured ? hash('sha256', $configuredPasswordHash) : '';
$isAdmin = $passwordHashIsConfigured
    && isset($_SESSION['pizza_house_admin'])
    && is_string($_SESSION['pizza_house_admin'])
    && hash_equals($adminSessionKey, $_SESSION['pizza_house_admin']);
$errorMessage = '';
$noticeMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['admin_action'] ?? '');

    if ($action === 'login') {
        $password = (string)($_POST['admin_password'] ?? '');
        if (!$passwordHashIsConfigured) {
            http_response_code(503);
            $errorMessage = 'Admin login is not configured on the server.';
        } elseif (!password_verify($password, $configuredPasswordHash)) {
            $errorMessage = 'The admin password is incorrect.';
        } else {
            session_regenerate_id(true);
            $_SESSION['pizza_house_admin'] = $adminSessionKey;
            header('Location: admin.php');
            exit;
        }
    } elseif ($action === 'logout') {
        unset($_SESSION['pizza_house_admin']);
        session_regenerate_id(true);
        header('Location: admin.php');
        exit;
    } elseif ($action === 'order_event' && $isAdmin) {
        $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
        $event = (string)($_POST['event'] ?? '');
        if (!$orderId || !in_array($event, ['complete', 'refund', 'cancel'], true)) {
            $errorMessage = 'Choose a valid order action.';
        } else {
            try {
                process_order_event($pdo, $orderId, $event);
                $messages = [
                    'complete' => 'Order #' . $orderId . ' marked paid and completed.',
                    'refund' => 'Order #' . $orderId . ' marked refunded.',
                    'cancel' => 'Order #' . $orderId . ' cancelled.',
                ];
                header('Location: admin.php?notice=' . rawurlencode($messages[$event]));
                exit;
            } catch (AppValidationException $error) {
                $errorMessage = $error->getMessage();
            } catch (Throwable $error) {
                error_log('Pizza House admin order update failed: ' . $error->getMessage());
                http_response_code(500);
                $errorMessage = 'The order status could not be updated. Check the server log for details.';
            }
        }
    } else {
        http_response_code(403);
        $errorMessage = 'This admin action is not allowed.';
    }
}

if ($isAdmin && isset($_GET['notice'])) {
    $noticeMessage = trim((string)$_GET['notice']);
}

$orders = [];
$itemsByOrder = [];
$summary = ['pending' => 0, 'processing' => 0, 'completed' => 0, 'cancelled' => 0, 'refunded' => 0];
if ($isAdmin) {
    $summaryRows = $pdo->query('SELECT status, COUNT(*) AS order_count FROM orders GROUP BY status')->fetchAll();
    foreach ($summaryRows as $row) {
        if (array_key_exists((string)$row['status'], $summary)) {
            $summary[(string)$row['status']] = (int)$row['order_count'];
        }
    }

    $statusFilter = (string)($_GET['status'] ?? '');
    if (in_array($statusFilter, ['pending', 'processing', 'completed', 'cancelled', 'refunded'], true)) {
        $orderQuery = $pdo->prepare(
            'SELECT order_id, customer_name, email, phone, delivery_address, payment_method, payment_status, status, total, created_at
             FROM orders WHERE status = :status ORDER BY created_at DESC LIMIT 100'
        );
        $orderQuery->execute(['status' => $statusFilter]);
    } else {
        $statusFilter = '';
        $orderQuery = $pdo->query(
            'SELECT order_id, customer_name, email, phone, delivery_address, payment_method, payment_status, status, total, created_at
             FROM orders ORDER BY created_at DESC LIMIT 100'
        );
    }
    $orders = $orderQuery->fetchAll();
    if ($orders) {
        $orderIds = array_map(static fn(array $order): int => (int)$order['order_id'], $orders);
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $itemQuery = $pdo->prepare(
            "SELECT i.order_id, COALESCE(NULLIF(i.pizza_name, ''), p.name, 'Menu item') AS pizza_name, i.quantity, i.price_each
             FROM order_items i LEFT JOIN pizzas p ON p.pizza_id = i.pizza_id
             WHERE i.order_id IN ($placeholders) ORDER BY i.order_id, pizza_name"
        );
        $itemQuery->execute($orderIds);
        foreach ($itemQuery->fetchAll() as $item) {
            $itemsByOrder[(int)$item['order_id']][] = $item;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin | Pizza House</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body class="admin-page">
    <header>
        <nav aria-label="Admin navigation">
            <a class="brand-logo-link" href="index.php" aria-label="Pizza House home">
                <img class="brand-logo" src="logo.png" alt="Pizza House">
                <span class="brand-name">Pizza <span class="brand-house">House</span></span>
            </a>
            <div class="links"><a href="index.php">View website</a></div>
        </nav>
    </header>
    <main class="section admin-main">
        <?php if (!$passwordHashIsConfigured): ?>
            <section class="admin-login-card account-card">
                <p class="eyebrow">ADMIN SETUP REQUIRED</p>
                <h1>Configure admin access</h1>
                <p>Set the <code>PIZZA_HOUSE_ADMIN_PASSWORD_HASH</code> environment variable in Apache before using this page. Generate a hash with:</p>
                <pre><code>php -r "echo password_hash('your-strong-password', PASSWORD_DEFAULT);"</code></pre>
                <p>Restart Apache after adding the hash. Do not put a plain-text password or generated hash in public source code.</p>
            </section>
        <?php elseif (!$isAdmin): ?>
            <section class="admin-login-card account-card">
                <p class="eyebrow">PIZZA HOUSE MANAGEMENT</p>
                <h1>Admin sign in</h1>
                <?php if ($errorMessage !== ''): ?><p class="notice notice-error" role="alert"><?= h($errorMessage) ?></p><?php endif; ?>
                <form method="post" action="admin.php">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="admin_action" value="login">
                    <label for="admin-password">Admin password</label>
                    <input id="admin-password" type="password" name="admin_password" autocomplete="current-password" required>
                    <button class="button" type="submit">Sign in</button>
                </form>
            </section>
        <?php else: ?>
            <div class="admin-heading">
                <div>
                    <p class="eyebrow">PIZZA HOUSE MANAGEMENT</p>
                    <h1>Order dashboard</h1>
                </div>
                <form method="post" action="admin.php">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="admin_action" value="logout">
                    <button class="button button-secondary" type="submit">Admin logout</button>
                </form>
            </div>
            <p class="admin-payment-note">Only mark an order paid and complete after payment has actually been collected and fulfillment is complete. Online payments are not processed by this website.</p>
            <?php if ($noticeMessage !== ''): ?><p class="notice notice-success" role="status"><?= h($noticeMessage) ?></p><?php endif; ?>
            <?php if ($errorMessage !== ''): ?><p class="notice notice-error" role="alert"><?= h($errorMessage) ?></p><?php endif; ?>
            <div class="admin-stats">
                <?php foreach ($summary as $status => $count): ?>
                    <a class="admin-stat" href="admin.php?status=<?= rawurlencode($status) ?>">
                        <span><?= h(ucfirst($status)) ?></span><strong><?= $count ?></strong>
                    </a>
                <?php endforeach; ?>
            </div>
            <section class="admin-orders">
                <div class="admin-orders-heading">
                    <h2><?= $statusFilter !== '' ? h(ucfirst($statusFilter)) . ' orders' : 'Recent orders' ?></h2>
                    <?php if ($statusFilter !== ''): ?><a class="text-link" href="admin.php">Show all</a><?php endif; ?>
                </div>
                <?php if (!$orders): ?>
                    <p class="account-card">No orders found.</p>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <?php $orderId = (int)$order['order_id']; ?>
                        <article class="admin-order-card">
                            <div class="admin-order-top">
                                <div><p class="eyebrow">ORDER #<?= $orderId ?></p><h3><?= h((string)$order['customer_name']) ?></h3></div>
                                <div class="admin-order-badges">
                                    <span class="order-status-badge status-<?= h((string)$order['status']) ?>"><?= h(ucfirst((string)$order['status'])) ?></span>
                                    <span class="order-status-badge">Payment: <?= h(ucfirst((string)$order['payment_status'])) ?></span>
                                </div>
                            </div>
                            <div class="admin-order-details">
                                <p><strong>Placed:</strong> <?= h((string)$order['created_at']) ?></p>
                                <p><strong>Phone:</strong> <a href="tel:<?= h((string)$order['phone']) ?>"><?= h((string)$order['phone']) ?></a></p>
                                <?php if ((string)$order['email'] !== ''): ?><p><strong>Email:</strong> <a href="mailto:<?= h((string)$order['email']) ?>"><?= h((string)$order['email']) ?></a></p><?php endif; ?>
                                <p><strong>Payment method:</strong> <?= h(ucwords(str_replace('_', ' ', (string)$order['payment_method']))) ?></p>
                                <p><strong>Delivery address:</strong> <?= nl2br(h((string)($order['delivery_address'] ?? 'Not provided'))) ?></p>
                            </div>
                            <div class="admin-order-items">
                                <strong>Items</strong>
                                <?php if (empty($itemsByOrder[$orderId])): ?>
                                    <p>Item details are unavailable for this legacy order.</p>
                                <?php else: ?>
                                    <ul>
                                        <?php foreach ($itemsByOrder[$orderId] as $item): ?>
                                            <li><?= h((string)$item['pizza_name']) ?> × <?= (int)$item['quantity'] ?> <span>RM<?= number_format((float)$item['price_each'] * (int)$item['quantity'], 2) ?></span></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                            <div class="admin-order-actions">
                                <strong class="admin-order-total">Total RM<?= number_format((float)$order['total'], 2) ?></strong>
                                <?php if (!in_array((string)$order['status'], ['cancelled', 'refunded'], true)): ?>
                                    <?php if ((string)$order['payment_status'] !== 'paid'): ?>
                                        <?php if ((string)$order['payment_method'] === 'cash_on_delivery'): ?>
                                            <form method="post" action="admin.php" onsubmit="return confirm('Confirm the order has been paid and fulfilled? This will complete the order and award loyalty points.');">
                                                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                                <input type="hidden" name="admin_action" value="order_event">
                                                <input type="hidden" name="order_id" value="<?= $orderId ?>">
                                                <input type="hidden" name="event" value="complete">
                                                <button class="button" type="submit">Mark paid &amp; complete</button>
                                            </form>
                                        <?php else: ?>
                                            <p class="admin-payment-pending">Payment must be verified by the payment provider before completion.</p>
                                        <?php endif; ?>
                                        <form method="post" action="admin.php" onsubmit="return confirm('Cancel this unpaid order?');">
                                            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                            <input type="hidden" name="admin_action" value="order_event">
                                            <input type="hidden" name="order_id" value="<?= $orderId ?>">
                                            <input type="hidden" name="event" value="cancel">
                                            <button class="button button-secondary" type="submit">Cancel order</button>
                                        </form>
                                    <?php elseif ((string)$order['status'] !== 'refunded'): ?>
                                        <form method="post" action="admin.php" onsubmit="return confirm('Confirm this order has been refunded? Loyalty points will be reversed where applicable.');">
                                            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                            <input type="hidden" name="admin_action" value="order_event">
                                            <input type="hidden" name="order_id" value="<?= $orderId ?>">
                                            <input type="hidden" name="event" value="refund">
                                            <button class="remove-button" type="submit">Mark refunded</button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                    <p class="field-help">Showing up to 100 most recent matching orders.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
