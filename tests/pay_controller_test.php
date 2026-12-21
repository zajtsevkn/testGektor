<?php

declare(strict_types=1);

require_once __DIR__ . '/../controllers/PayController.php';

if ((new PayController())->generateOrderPayment() !== true) {
    fwrite(STDERR, "FAIL: generateOrderPayment must always return true\n");
    exit(1);
}

echo "PASS: generateOrderPayment returns true\n";
