<?php
declare(strict_types=1);
namespace VigiRaiva\Support;

final class ApiError extends \RuntimeException
{
    public function __construct(public int $status, public string $errorCode, string $message, public array $fields = [], public ?int $retryAfter = null)
    {
        parent::__construct($message);
    }
}
