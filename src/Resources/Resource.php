<?php

declare(strict_types=1);

namespace Nexbit\Send\Resources;

use Nexbit\Send\Transport;

/** @internal */
abstract class Resource
{
    public function __construct(protected readonly Transport $t)
    {
    }

    protected static function seg(string $s): string
    {
        return rawurlencode($s);
    }
}
