<?php

declare(strict_types=1);

require_once __DIR__ . '/../dto/OrderStatusDTO.php';

/** Читает заказ и определяет его агрегированный статус. */
final class OrderController
{
    private string $orderFile;

    public function __construct(?string $orderFile = null)
    {
        $this->orderFile = $orderFile ?? dirname(__DIR__) . '/order.json';
    }

    /**
     * Вычисляет общий статус на основании статусов товарных позиций.
     *
     * @param array<string, mixed> $order
     */
    public function determineStatus(array $order): string
    {
        $items = $order['items'] ?? [];
        if (!is_array($items) || $items === []) {
            return OrderStatusDTO::NEW;
        }

        $itemStatuses = [];
        foreach ($items as $item) {
            $itemStatuses[] = is_array($item) ? ($item['status'] ?? null) : null;
        }

        if (in_array(OrderStatusDTO::PENDING, $itemStatuses, true)) {
            return OrderStatusDTO::PENDING;
        }

        if (count(array_filter(
            $itemStatuses,
            static fn ($status): bool => $status === OrderStatusDTO::MATCHED
        )) === count($items)) {
            return OrderStatusDTO::MATCHED;
        }

        if (count(array_filter(
            $itemStatuses,
            static fn ($status): bool => $status === OrderStatusDTO::CLOSED
        )) === count($items)) {
            return OrderStatusDTO::CLOSED;
        }

        if (count(array_filter(
            $itemStatuses,
            static fn ($status): bool => $status === OrderStatusDTO::REFUNDED
        )) === count($items)) {
            return OrderStatusDTO::REFUNDED;
        }

        // Неизвестный или неполный набор статусов не считается сопоставленным.
        return OrderStatusDTO::PENDING;
    }

    /**
     * Читает order.json, добавляет рассчитанный статус и возвращает JSON.
     */
    public function getOrderJson(): string
    {
        if (!is_readable($this->orderFile)) {
            throw new RuntimeException('Файл заказа не найден или недоступен для чтения.');
        }

        $contents = file_get_contents($this->orderFile);
        if ($contents === false) {
            throw new RuntimeException('Не удалось прочитать файл заказа.');
        }

        try {
            $order = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Файл заказа содержит некорректный JSON.', 0, $exception);
        }

        if (!is_array($order)) {
            throw new RuntimeException('Формат файла заказа некорректен.');
        }

        $order['currentStatus'] = $this->determineStatus($order);

        try {
            return json_encode(
                $order,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new RuntimeException('Не удалось сформировать JSON заказа.', 0, $exception);
        }
    }
}
