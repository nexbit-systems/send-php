<?php

declare(strict_types=1);

namespace Nexbit\Send;

/** A webhook delivery whose Nexbit-Signature does not check out. $reason is malformed, expired or no_match. */
class WebhookVerificationException extends \RuntimeException
{
    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }
}
