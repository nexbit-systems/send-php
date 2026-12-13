<?php

declare(strict_types=1);

namespace Nexbit\Send\Resources;

/** /v1/suppressions. Ids may be the resource id; options: ['idempotency_key' => ..., 'account' => 'acc_...']. */
final class Suppressions extends Resource
{
    public function list(array $query = [], array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/suppressions', $query, null, false, $options);
    }

    /** Every item across pages. */
    public function iterate(array $query = [], array $options = []): \Iterator
    {
        return $this->t->paginate('/v1/suppressions', $query, $options);
    }

    public function create(array $params, array $options = []): mixed
    {
        return $this->t->request('POST', '/v1/suppressions', [], $params, true, $options);
    }

    public function delete(string $id, array $options = []): mixed
    {
        return $this->t->request('DELETE', '/v1/suppressions' . '/' . self::seg($id), [], null, false, $options);
    }
}
