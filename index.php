<?php

declare(strict_types=1);

require_once __DIR__ . '/controllers/OrderController.php';
require_once __DIR__ . '/controllers/PrintController.php';
require_once __DIR__ . '/controllers/PayController.php';

function replaceOrderWithDemoFile(string $demoFile): void
{
    $source = __DIR__ . '/demoData/' . $demoFile;
    $target = __DIR__ . '/order.json';

    if (!is_file($source) || !is_readable($source)) {
        throw new RuntimeException('Файл демонстрационного заказа не найден.');
    }

    if (!copy($source, $target)) {
        throw new RuntimeException('Не удалось обновить файл заказа.');
    }
}

function changeDemoItems(): void
{
    replaceOrderWithDemoFile('order2.json');
}

function resetDemoItems(): void
{
    replaceOrderWithDemoFile('order1.json');
}

function shouldShowPaymentButton(array $order): bool
{
    return ($order['currentStatus'] ?? null) === OrderStatusDTO::MATCHED;
}

$printController = new PrintController();
$payController = new PayController();
if (($_GET['action'] ?? '') === 'printInvoice') {
    $printController->printInvoice();
    exit;
}

$actionError = null;
if (
    ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    && ($_GET['action'] ?? '') !== 'generateOrderPayment'
) {
    try {
        $demoAction = (string) ($_POST['demoAction'] ?? '');
        if ($demoAction === 'changeDemoItems') {
            changeDemoItems();
        } elseif ($demoAction === 'resetDemoItems') {
            resetDemoItems();
        } else {
            http_response_code(400);
            throw new RuntimeException('Неизвестное действие.');
        }

        header('Location: ' . ($_SERVER['SCRIPT_NAME'] ?? '/index.php'), true, 303);
        exit;
    } catch (Throwable $exception) {
        $actionError = $exception->getMessage();
    }
}

$controller = new OrderController();

try {
    // Получаем свежие данные при каждом запросе страницы.
    $orderJson = $controller->getOrderJson();
    $order = json_decode($orderJson, true, 512, JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    http_response_code(500);
    $errorMessage = $exception->getMessage();

    if (isset($_GET['format']) && $_GET['format'] === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $errorMessage], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!isset($order) || !is_array($order)) {
    $order = [];
}

if (($_GET['action'] ?? '') === 'generateOrderPayment') {
    header('Content-Type: application/json; charset=utf-8');

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Используйте POST-запрос.'], JSON_UNESCAPED_UNICODE);
    } elseif (isset($errorMessage)) {
        echo json_encode(['success' => false, 'error' => $errorMessage], JSON_UNESCAPED_UNICODE);
    } elseif (!shouldShowPaymentButton($order)) {
        http_response_code(409);
        echo json_encode(['success' => false, 'error' => 'Заказ ещё не готов к оплате.'], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['success' => $payController->generateOrderPayment()]);
    }
    exit;
}

if (isset($_GET['format']) && $_GET['format'] === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    echo $orderJson;
    exit;
}

$escape = static fn ($value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$money = static function ($kopecks, string $currency) use ($escape): string {
    if (!is_numeric($kopecks)) {
        return '—';
    }

    return number_format(((float) $kopecks) / 100, 2, ',', ' ')
        . ' ' . $escape($currency);
};
$statusLabels = [
    'new' => 'Новый',
    'pending' => 'Ожидает подбора',
    'matched' => 'Сопоставлен',
    'closed' => 'Закрыт',
    'refunded' => 'Возврат',
];
$currentStatus = (string) ($order['currentStatus'] ?? 'new');
$statusLabel = $statusLabels[$currentStatus] ?? $currentStatus;
$items = is_array($order['items'] ?? null) ? $order['items'] : [];
$invoice = is_array($order['invoice'] ?? null) ? $order['invoice'] : [];
$payer = is_array($order['payer'] ?? null) ? $order['payer'] : [];
$currency = (string) ($order['currency'] ?? 'RUB');
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Личный кабинет — заказ №<?= $escape($order['number'] ?? '') ?></title>
    <link rel="stylesheet" href="style.css">
    <script src="payment.js" defer></script>
</head>
<body>
<main class="page">
    <div class="topbar"><span class="brand-mark">К</span><span class="brand">Кабинет покупателя</span></div>

    <?php if ($actionError !== null): ?>
        <section class="error" role="alert"><?= $escape($actionError) ?></section>
    <?php endif; ?>

    <?php if (isset($errorMessage)): ?>
        <section class="error" role="alert">Не удалось загрузить заказ: <?= $escape($errorMessage) ?></section>
    <?php else: ?>
        <header class="heading">
            <div>
                <div class="eyebrow">Информация о заказе</div>
                <h1>Заказ №<?= $escape($order['number'] ?? '—') ?></h1>
                <p class="subtitle">Состав заказа и актуальное состояние обработки</p>
                <div class="summary">
                    <span class="badge <?= $escape($currentStatus) ?>"><?= $escape($statusLabel) ?></span>
                    <span>Оплата: <b><?= $escape($order['paymentStatus'] ?? '—') ?></b></span>
                    <span>Обработано: <b><?= $escape($order['processedCount'] ?? '—') ?> из <?= $escape($order['totalCount'] ?? count($items)) ?></b></span>
                </div>
            </div>
            <aside class="invoice-card" aria-label="Счёт">
                <div class="eyebrow">Счёт</div>
                <strong>№<?= $escape($invoice['number'] ?? '—') ?></strong>
                <div class="actions">
                    <?php if ($printController->checkInvoice()): ?>
                        <a class="download" href="?action=printInvoice" download="invoice-demo.pdf">Скачать pdf</a>
                    <?php else: ?>
                        <p class="invoice-missing" role="status">Файл не найден</p>
                    <?php endif; ?>
                </div>
            </aside>
        </header>

        <section class="card" aria-labelledby="items-title">
            <div class="card-heading">
                <h2 id="items-title">Товары</h2>
                <span class="count"><?= count($items) ?> позиций</span>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>№</th>
                        <th>Товар</th>
                        <th>Предложение поставщика</th>
                        <th>Артикул</th>
                        <th>Кол-во</th>
                        <th>Цена</th>
                        <th>Сумма</th>
                        <th>Срок поставки</th>
                        <th>Статус</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($items === []): ?>
                        <tr><td colspan="9">В заказе пока нет товаров.</td></tr>
                    <?php else: ?>
                        <?php foreach ($items as $item): ?>
                            <?php
                            $item = is_array($item) ? $item : [];
                            $itemStatus = (string) ($item['status'] ?? '');
                            $itemStatusLabel = $statusLabels[$itemStatus] ?? ($itemStatus !== '' ? $itemStatus : '—');
                            ?>
                            <tr>
                                <td class="numeric"><?= $escape($item['id'] ?? '—') ?></td>
                                <td class="product-name"><?= $escape($item['clientName'] ?? '—') ?></td>
                                <td class="supplier"><?= $escape($item['supplierName'] ?? '—') ?></td>
                                <td class="sku"><?= $escape($item['supplierSku'] ?? '—') ?></td>
                                <td class="numeric"><?= $escape($item['quantity'] ?? '—') ?> <?= $escape($item['unit'] ?? '') ?></td>
                                <td class="numeric"><?= $money($item['unitPriceKopecks'] ?? null, $currency) ?></td>
                                <td class="numeric"><?= $money($item['lineTotalKopecks'] ?? null, $currency) ?></td>
                                <td><?= $escape($item['shippingEta'] ?? '—') ?></td>
                                <td><span class="item-status <?= $escape($itemStatus) ?>"><?= $escape($itemStatusLabel) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="total-row"><span>Итого по заказу</span><strong><?= $money($order['totalKopecks'] ?? null, $currency) ?></strong></div>
        </section>

        <?php if (shouldShowPaymentButton($order)): ?>
            <div class="payment-actions">
                <button
                    class="demo-button payment-button"
                    id="payment-button"
                    type="button"
                    data-payment-url="?action=generateOrderPayment"
                >Перейти к оплате</button>
                <span class="payment-feedback" id="payment-feedback" role="status" aria-live="polite"></span>
            </div>
        <?php endif; ?>

        <section class="details-grid" aria-label="Данные заказа и покупателя">
            <article class="card details-card">
                <h2>Покупатель</h2>
                <div class="detail-line"><span>Организация</span><span><?= $escape($payer['name'] ?? '—') ?></span></div>
                <div class="detail-line"><span>ИНН / КПП</span><span><?= $escape($payer['inn'] ?? '—') ?> / <?= $escape($payer['kpp'] ?? '—') ?></span></div>
                <div class="detail-line"><span>Адрес</span><span><?= $escape($payer['address'] ?? '—') ?></span></div>
                <div class="detail-line"><span>Email</span><span><?= $escape($payer['email'] ?? '—') ?></span></div>
            </article>
            <article class="card details-card">
                <h2>Состояние заказа</h2>
                <div class="detail-line"><span>Текущий статус</span><span><?= $escape($statusLabel) ?></span></div>
                <div class="detail-line"><span>Статус оплаты</span><span><?= $escape($order['paymentStatus'] ?? '—') ?></span></div>
                <div class="detail-line"><span>Валюта заказа</span><span><?= $escape($currency) ?></span></div>
                <?php if (!empty($order['processingNote'])): ?>
                    <div class="detail-line"><span>Комментарий</span><span><?= $escape($order['processingNote']) ?></span></div>
                <?php endif; ?>
            </article>
        </section>

        <?php if (!empty($invoice['note']) || !empty($payer['note'])): ?>
            <div class="notice"><?= $escape($invoice['note'] ?? $payer['note']) ?></div>
        <?php endif; ?>

        <div class="demo-actions" aria-label="Управление демонстрационным заказом">
            <form method="post">
                <input type="hidden" name="demoAction" value="changeDemoItems">
                <button class="demo-button" type="submit">Обновить позиции</button>
            </form>
            <form method="post">
                <input type="hidden" name="demoAction" value="resetDemoItems">
                <button class="demo-button secondary" type="submit">Вернуть к начальным настройкам</button>
            </form>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
