<?php

declare(strict_types=1);

namespace Nexbit\Send\Resources;

/** /v1/inbound/messages. Ids may be the resource id; options: ['idempotency_key' => ..., 'account' => 'acc_...']. */
final class InboundMessages extends Resource
{
    public function list(array $query = [], array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/inbound/messages', $query, null, false, $options);
    }

    /** Every item across pages. */
    public function iterate(array $query = [], array $options = []): \Iterator
    {
        return $this->t->paginate('/v1/inbound/messages', $query, $options);
    }

    public function get(string $id, array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/inbound/messages' . '/' . self::seg($id), [], null, false, $options);
    }

    /** The original message (RFC 5322) as a string. */
    public function raw(string $id, array $options = []): string
    {
        return $this->t->request('GET', '/v1/inbound/messages/' . self::seg($id) . '/raw', [], null, false, $options, true);
    }
}
