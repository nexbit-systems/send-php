<?php

declare(strict_types=1);

namespace Nexbit\Send\Resources;

/** /v1/broadcasts. Ids may be the resource id; options: ['idempotency_key' => ..., 'account' => 'acc_...']. */
final class Broadcasts extends Resource
{
    public function create(array $params, array $options = []): mixed
    {
        return $this->t->request('POST', '/v1/broadcasts', [], $params, true, $options);
    }

    public function list(array $query = [], array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/broadcasts', $query, null, false, $options);
    }

    /** Every item across pages. */
    public function iterate(array $query = [], array $options = []): \Iterator
    {
        return $this->t->paginate('/v1/broadcasts', $query, $options);
    }

    public function get(string $id, array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/broadcasts' . '/' . self::seg($id), [], null, false, $options);
    }

    public function update(string $id, array $params, array $options = []): mixed
    {
        return $this->t->request('PATCH', '/v1/broadcasts' . '/' . self::seg($id), [], $params, false, $options);
    }

    public function delete(string $id, array $options = []): mixed
    {
        return $this->t->request('DELETE', '/v1/broadcasts' . '/' . self::seg($id), [], null, false, $options);
    }

    /** Sends now, or at ['scheduled_at' => RFC 3339 time]. */
    public function send(string $id, array $params = [], array $options = []): mixed
    {
        return $this->t->request('POST', '/v1/broadcasts' . '/' . self::seg($id) . '/send', [], $params === [] ? new \stdClass() : $params, true, $options);
    }

    public function cancel(string $id, array $options = []): mixed
    {
        return $this->t->request('POST', '/v1/broadcasts' . '/' . self::seg($id) . '/cancel', [], null, false, $options);
    }
}
