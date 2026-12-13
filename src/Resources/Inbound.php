<?php

declare(strict_types=1);

namespace Nexbit\Send\Resources;

use Nexbit\Send\Transport;

/** Inbound routes and the mail they received. */
final class Inbound
{
    public readonly InboundRoutes $routes;
    public readonly InboundMessages $messages;

    public function __construct(Transport $t)
    {
        $this->routes = new InboundRoutes($t);
        $this->messages = new InboundMessages($t);
    }
}
