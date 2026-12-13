<?php

declare(strict_types=1);

namespace Nexbit\Send\Resources;

/** /v1/templates. Ids may be the resource id or the alias; options: ['idempotency_key' => ..., 'account' => 'acc_...']. */
final class Templates extends Resource
{
    public function create(array $params, array $options = []): mixed
    {
        return $this->t->request('POST', '/v1/templates', [], $params, true, $options);
    }

    public function list(array $query = [], array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/templates', $query, null, false, $options);
    }

    /** Every item across pages. */
    public function iterate(array $query = [], array $options = []): \Iterator
    {
        return $this->t->paginate('/v1/templates', $query, $options);
    }

    public function get(string $id, array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/templates' . '/' . self::seg($id), [], null, false, $options);
    }

    public function update(string $id, array $params, array $options = []): mixed
    {
        return $this->t->request('PATCH', '/v1/templates' . '/' . self::seg($id), [], $params, false, $options);
    }

    public function delete(string $id, array $options = []): mixed
    {
        return $this->t->request('DELETE', '/v1/templates' . '/' . self::seg($id), [], null, false, $options);
    }

    public function createVersion(string $id, array $params, array $options = []): mixed
    {
        return $this->t->request('POST', '/v1/templates' . '/' . self::seg($id) . '/versions', [], $params, true, $options);
    }

    /** Fills the template with ['data' => [...], 'version' => n] without sending anything. */
    public function render(string $id, array $params = [], array $options = []): mixed
    {
        return $this->t->request('POST', '/v1/templates' . '/' . self::seg($id) . '/render', [], $params === [] ? new \stdClass() : $params, false, $options);
    }
}
