<?php

declare(strict_types=1);

require_once __DIR__ . '/../controllers/PrintController.php';

$existingInvoice = new PrintController(__DIR__ . '/../invoice-demo.pdf');
$missingInvoice = new PrintController(__DIR__ . '/invoice-that-does-not-exist.pdf');

if (!$existingInvoice->checkInvoice()) {
    fwrite(STDERR, "FAIL: existing invoice should be detected\n");
    exit(1);
}
echo "PASS: existing invoice detected\n";

if ($missingInvoice->checkInvoice()) {
    fwrite(STDERR, "FAIL: missing invoice should not be detected\n");
    exit(1);
}
echo "PASS: missing invoice reported absent\n";
