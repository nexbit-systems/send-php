<?php

declare(strict_types=1);

namespace Nexbit\Send\Resources;

/** Sending statistics. */
final class Stats extends Resource
{
    /** @param array{from?: string, to?: string, interval?: 'hour'|'day', group_by?: 'tag'|'domain'|'stream'|'provider'} $query */
    public function get(array $query = [], array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/stats', $query, null, false, $options);
    }
}
