<?php

declare(strict_types=1);

require_once __DIR__ . '/../controllers/OrderController.php';

$controller = new OrderController();
$cases = [
    'missing items => new' => [['number' => 'test'], OrderStatusDTO::NEW],
    'empty items => new' => [['items' => []], OrderStatusDTO::NEW],
    'one pending item => pending' => [
        ['items' => [['status' => OrderStatusDTO::PENDING]]],
        OrderStatusDTO::PENDING,
    ],
    'pending has priority over matched' => [
        ['items' => [['status' => OrderStatusDTO::MATCHED], ['status' => OrderStatusDTO::PENDING]]],
        OrderStatusDTO::PENDING,
    ],
    'all matched => matched' => [
        ['items' => [['status' => OrderStatusDTO::MATCHED], ['status' => OrderStatusDTO::MATCHED]]],
        OrderStatusDTO::MATCHED,
    ],
    'all closed => closed' => [
        ['items' => [['status' => OrderStatusDTO::CLOSED]]],
        OrderStatusDTO::CLOSED,
    ],
    'all refunded => refunded' => [
        ['items' => [['status' => OrderStatusDTO::REFUNDED]]],
        OrderStatusDTO::REFUNDED,
    ],
];

foreach ($cases as $description => [$order, $expected]) {
    $actual = $controller->determineStatus($order);
    if ($actual !== $expected) {
        fwrite(STDERR, sprintf("FAIL: %s (expected %s, got %s)\n", $description, $expected, $actual));
        exit(1);
    }
    echo "PASS: {$description}\n";
}

$orderData = json_decode($controller->getOrderJson(), true, 512, JSON_THROW_ON_ERROR);
if (($orderData['currentStatus'] ?? null) !== OrderStatusDTO::PENDING) {
    fwrite(STDERR, "FAIL: current order JSON must include the computed pending status\n");
    exit(1);
}
echo "PASS: order JSON includes currentStatus\n";
