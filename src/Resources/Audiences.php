<?php

declare(strict_types=1);

namespace Nexbit\Send\Resources;

use Nexbit\Send\Transport;

/** /v1/audiences, with their contacts under ->contacts. */
final class Audiences extends Resource
{
    public readonly Contacts $contacts;

    public function __construct(Transport $t)
    {
        parent::__construct($t);
        $this->contacts = new Contacts($t);
    }

    public function create(array $params, array $options = []): mixed
    {
        return $this->t->request('POST', '/v1/audiences', [], $params, true, $options);
    }

    public function list(array $query = [], array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/audiences', $query, null, false, $options);
    }

    public function iterate(array $query = [], array $options = []): \Iterator
    {
        return $this->t->paginate('/v1/audiences', $query, $options);
    }

    public function get(string $id, array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/audiences/' . self::seg($id), [], null, false, $options);
    }

    public function update(string $id, array $params, array $options = []): mixed
    {
        return $this->t->request('PATCH', '/v1/audiences/' . self::seg($id), [], $params, false, $options);
    }

    public function delete(string $id, array $options = []): mixed
    {
        return $this->t->request('DELETE', '/v1/audiences/' . self::seg($id), [], null, false, $options);
    }
}
