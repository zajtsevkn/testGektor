<?php

declare(strict_types=1);

/**
 * Допустимые статусы заказа.
 */
final class OrderStatusDTO
{
    public const NEW = 'new';
    public const PENDING = 'pending';
    public const MATCHED = 'matched';
    public const CLOSED = 'closed';
    public const REFUNDED = 'refunded';

    /** @return list<string> */
    public static function all(): array
    {
        return [
            self::NEW,
            self::PENDING,
            self::MATCHED,
            self::CLOSED,
            self::REFUNDED,
        ];
    }
}
