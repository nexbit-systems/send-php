<?php

declare(strict_types=1);

namespace Nexbit\Send\Resources;

/** /v1/domains. Ids may be the resource id; options: ['idempotency_key' => ..., 'account' => 'acc_...']. */
final class Domains extends Resource
{
    public function create(array $params, array $options = []): mixed
    {
        return $this->t->request('POST', '/v1/domains', [], $params, true, $options);
    }

    public function list(array $query = [], array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/domains', $query, null, false, $options);
    }

    /** Every item across pages. */
    public function iterate(array $query = [], array $options = []): \Iterator
    {
        return $this->t->paginate('/v1/domains', $query, $options);
    }

    public function get(string $id, array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/domains' . '/' . self::seg($id), [], null, false, $options);
    }

    public function update(string $id, array $params, array $options = []): mixed
    {
        return $this->t->request('PATCH', '/v1/domains' . '/' . self::seg($id), [], $params, false, $options);
    }

    public function delete(string $id, array $options = []): mixed
    {
        return $this->t->request('DELETE', '/v1/domains' . '/' . self::seg($id), [], null, false, $options);
    }

    /** Checks the DNS records now. */
    public function verify(string $id, array $options = []): mixed
    {
        return $this->t->request('POST', '/v1/domains' . '/' . self::seg($id) . '/verify', [], null, false, $options);
    }
}
