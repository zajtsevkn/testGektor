<?php

declare(strict_types=1);

/** Проверяет наличие счёта и отдаёт PDF для скачивания. */
final class PrintController
{
    private string $invoiceFile;

    public function __construct(?string $invoiceFile = null)
    {
        $this->invoiceFile = $invoiceFile ?? dirname(__DIR__) . '/invoice-demo.pdf';
    }

    public function checkInvoice(): bool
    {
        return is_file($this->invoiceFile);
    }

    /** Отправляет файл счёта браузеру как вложение. */
    public function printInvoice(): void
    {
        if (!$this->checkInvoice() || !is_readable($this->invoiceFile)) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Файл не найден';
            return;
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="invoice-demo.pdf"');
        header('Content-Length: ' . (string) filesize($this->invoiceFile));
        header('X-Content-Type-Options: nosniff');
        readfile($this->invoiceFile);
    }
}
