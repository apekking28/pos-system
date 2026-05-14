<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LoggingService
{
    protected string $channel = 'daily';
    protected array $context = [];

    public function __construct()
    {
        $this->context = [
            'request_id' => (string) Str::uuid(),
            'user_id' => auth()->id(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ];
    }

    public function logTransaction(string $action, array $data = []): void
    {
        Log::info("Transaction: {$action}", array_merge($this->context, $data));
    }

    public function logInventory(string $action, array $data = []): void
    {
        Log::info("Inventory: {$action}", array_merge($this->context, $data));
    }

    public function logProduct(string $action, array $data = []): void
    {
        Log::info("Product: {$action}", array_merge($this->context, $data));
    }

    public function logCustomer(string $action, array $data = []): void
    {
        Log::info("Customer: {$action}", array_merge($this->context, $data));
    }

    public function logError(string $action, \Throwable $exception, array $data = []): void
    {
        Log::error("Error: {$action}", array_merge($this->context, [
            'error_message' => $exception->getMessage(),
            'error_code' => $exception->getCode(),
            'error_file' => $exception->getFile(),
            'error_line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
        ], $data));
    }

    public function logApiCall(string $endpoint, string $method, array $data = []): void
    {
        Log::info("API Call: {$method} {$endpoint}", array_merge($this->context, $data));
    }

    public function logSecurity(string $action, array $data = []): void
    {
        Log::warning("Security: {$action}", array_merge($this->context, $data));
    }

    public function logPerformance(string $action, float $duration, array $data = []): void
    {
        Log::info("Performance: {$action}", array_merge($this->context, [
            'duration_ms' => $duration * 1000,
        ], $data));
    }

    public function logAudit(string $action, array $data = []): void
    {
        Log::info("Audit: {$action}", array_merge($this->context, $data));
    }
}
