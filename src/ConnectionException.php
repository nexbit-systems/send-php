<?php

declare(strict_types=1);

namespace Nexbit\Send;

/** The request got no answer: network failure or timeout. */
class ConnectionException extends \RuntimeException
{
}
