<?php
declare(strict_types=1);

function process_order_event(PDO $pdo, int $orderId, string $event): void
{
    if (!in_array($event, ['complete', 'refund', 'cancel'], true)) {
        throw new AppValidationException('Invalid order event.');
    }

    $pdo->beginTransaction();
    try {
        $orderQuery = $pdo->prepare('SELECT order_id, user_id, total, status, payment_status, loyalty_points_credited FROM orders WHERE order_id = :id FOR UPDATE');
        $orderQuery->execute(['id' => $orderId]);
        $order = $orderQuery->fetch();
        if (!$order) {
            throw new AppValidationException('Order not found.');
        }

        if ($event === 'complete') {
            if ($order['status'] === 'cancelled' || $order['status'] === 'refunded') {
                throw new AppValidationException('A cancelled or refunded order cannot be completed.');
            }
            $pdo->prepare('UPDATE orders SET status = \'completed\', payment_status = \'paid\' WHERE order_id = :id')->execute(['id' => $orderId]);
            if ($order['user_id'] !== null && !(int)$order['loyalty_points_credited']) {
                $points = (int)floor((float)$order['total']);
                if ($points > 0) {
                    $pdo->prepare('UPDATE loyalty_accounts SET current_points = current_points + :current_points, lifetime_earned = lifetime_earned + :lifetime_points WHERE user_id = :user_id')
                        ->execute(['current_points' => $points, 'lifetime_points' => $points, 'user_id' => $order['user_id']]);
                    $pdo->prepare('INSERT INTO loyalty_transactions (user_id, order_id, points, transaction_type, description) VALUES (:user_id, :order_id, :points, \'earned\', :description)')
                        ->execute(['user_id' => $order['user_id'], 'order_id' => $orderId, 'points' => $points, 'description' => 'Points earned for completed order #' . $orderId]);
                    $pdo->prepare('UPDATE orders SET loyalty_points_credited = 1 WHERE order_id = :id')->execute(['id' => $orderId]);
                }
            }
        } elseif ($event === 'refund') {
            if ($order['status'] !== 'refunded') {
                $pdo->prepare('UPDATE orders SET status = \'refunded\', payment_status = \'refunded\' WHERE order_id = :id')->execute(['id' => $orderId]);
                $earnedQuery = $pdo->prepare('SELECT points FROM loyalty_transactions WHERE order_id = :id AND transaction_type = \'earned\'');
                $earnedQuery->execute(['id' => $orderId]);
                $earned = $earnedQuery->fetchColumn();
                if ($order['user_id'] !== null && $earned !== false) {
                    $points = (int)$earned;
                    $pdo->prepare('UPDATE loyalty_accounts SET current_points = current_points - :points WHERE user_id = :user_id')
                        ->execute(['points' => $points, 'user_id' => $order['user_id']]);
                    $pdo->prepare('INSERT INTO loyalty_transactions (user_id, order_id, points, transaction_type, description) VALUES (:user_id, :order_id, :points, \'refund\', :description)')
                        ->execute(['user_id' => $order['user_id'], 'order_id' => $orderId, 'points' => -$points, 'description' => 'Points reversed for refunded order #' . $orderId]);
                }
                $returnRewards = $pdo->prepare('SELECT r.redemption_id, r.points_spent FROM reward_redemptions r JOIN order_items i ON i.reward_redemption_id = r.redemption_id WHERE i.order_id = :order_id AND r.status = \'ordered\' FOR UPDATE');
                $returnRewards->execute(['order_id' => $orderId]);
                foreach ($returnRewards->fetchAll() as $reward) {
                    if ($order['user_id'] !== null) {
                        $pdo->prepare('UPDATE loyalty_accounts SET current_points = current_points + :points WHERE user_id = :user_id')
                            ->execute(['points' => $reward['points_spent'], 'user_id' => $order['user_id']]);
                        $pdo->prepare('INSERT INTO loyalty_transactions (user_id, redemption_id, points, transaction_type, description) VALUES (:user_id, :redemption_id, :points, \'refund\', \'Points returned for refunded reward order\')')
                            ->execute(['user_id' => $order['user_id'], 'redemption_id' => $reward['redemption_id'], 'points' => $reward['points_spent']]);
                    }
                    $pdo->prepare('UPDATE reward_redemptions SET status = \'cancelled\' WHERE redemption_id = :id')->execute(['id' => $reward['redemption_id']]);
                }
            }
        } else {
            if ($order['status'] === 'completed' || $order['payment_status'] === 'paid' || $order['status'] === 'refunded') {
                throw new AppValidationException('Paid orders must be refunded rather than cancelled.');
            }
            if ($order['status'] !== 'cancelled') {
                $pdo->prepare('UPDATE orders SET status = \'cancelled\' WHERE order_id = :id')->execute(['id' => $orderId]);
                $returnRewards = $pdo->prepare('SELECT r.redemption_id, r.points_spent FROM reward_redemptions r JOIN order_items i ON i.reward_redemption_id = r.redemption_id WHERE i.order_id = :order_id AND r.status = \'ordered\' FOR UPDATE');
                $returnRewards->execute(['order_id' => $orderId]);
                foreach ($returnRewards->fetchAll() as $reward) {
                    if ($order['user_id'] !== null) {
                        $pdo->prepare('UPDATE loyalty_accounts SET current_points = current_points + :points WHERE user_id = :user_id')
                            ->execute(['points' => $reward['points_spent'], 'user_id' => $order['user_id']]);
                        $pdo->prepare('INSERT INTO loyalty_transactions (user_id, redemption_id, points, transaction_type, description) VALUES (:user_id, :redemption_id, :points, \'refund\', \'Points returned for cancelled reward order\')')
                            ->execute(['user_id' => $order['user_id'], 'redemption_id' => $reward['redemption_id'], 'points' => $reward['points_spent']]);
                    }
                    $pdo->prepare('UPDATE reward_redemptions SET status = \'cancelled\' WHERE redemption_id = :id')->execute(['id' => $reward['redemption_id']]);
                }
            }
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
