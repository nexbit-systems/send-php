<?php

declare(strict_types=1);

namespace Nexbit\Send;

/** Any error answered by the Send API (CONTRACTS 11.2). getErrorCode() is stable; getMessage() is safe to show people. */
class NexbitSendException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly string $type,
        public readonly string $errorCode,
        public readonly ?string $param = null,
        public readonly ?string $requestId = null,
        public readonly ?float $retryAfter = null,
    ) {
        parent::__construct($message, $status);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}
