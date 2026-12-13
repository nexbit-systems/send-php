<?php

declare(strict_types=1);

namespace Nexbit\Send\Resources;

/** /v1/webhooks. Ids may be the resource id; options: ['idempotency_key' => ..., 'account' => 'acc_...']. */
final class Webhooks extends Resource
{
    public function create(array $params, array $options = []): mixed
    {
        return $this->t->request('POST', '/v1/webhooks', [], $params, true, $options);
    }

    public function list(array $query = [], array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/webhooks', $query, null, false, $options);
    }

    /** Every item across pages. */
    public function iterate(array $query = [], array $options = []): \Iterator
    {
        return $this->t->paginate('/v1/webhooks', $query, $options);
    }

    public function get(string $id, array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/webhooks' . '/' . self::seg($id), [], null, false, $options);
    }

    public function update(string $id, array $params, array $options = []): mixed
    {
        return $this->t->request('PATCH', '/v1/webhooks' . '/' . self::seg($id), [], $params, false, $options);
    }

    public function delete(string $id, array $options = []): mixed
    {
        return $this->t->request('DELETE', '/v1/webhooks' . '/' . self::seg($id), [], null, false, $options);
    }

    /** Sends a test event (['type' => 'message.delivered']). */
    public function test(string $id, array $params = [], array $options = []): mixed
    {
        return $this->t->request('POST', '/v1/webhooks' . '/' . self::seg($id) . '/test', [], $params === [] ? new \stdClass() : $params, false, $options);
    }

    /** A new secret; the old one keeps working for 24 hours. */
    public function rotateSecret(string $id, array $options = []): mixed
    {
        return $this->t->request('POST', '/v1/webhooks' . '/' . self::seg($id) . '/rotate-secret', [], null, false, $options);
    }

    public function deliveries(string $id, array $query = [], array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/webhooks/' . self::seg($id) . '/deliveries', $query, null, false, $options);
    }

    public function retryDelivery(string $id, string $delivery, array $options = []): mixed
    {
        return $this->t->request('POST', '/v1/webhooks/' . self::seg($id) . '/deliveries/' . self::seg($delivery) . '/retry', [], null, false, $options);
    }
}
