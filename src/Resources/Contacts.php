<?php

declare(strict_types=1);

namespace Nexbit\Send\Resources;

/** Contacts of an audience. */
final class Contacts extends Resource
{
    /**
     * Adds or updates contacts by email: one contact array, or a list of up to 1000.
     *
     * @param array<string, mixed>|list<array<string, mixed>> $contacts
     */
    public function upsert(string $audienceId, array $contacts, array $options = []): mixed
    {
        $body = array_is_list($contacts) ? ['contacts' => $contacts] : $contacts;
        return $this->t->request('POST', '/v1/audiences/' . self::seg($audienceId) . '/contacts', [], $body, true, $options);
    }

    public function list(string $audienceId, array $query = [], array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/audiences/' . self::seg($audienceId) . '/contacts', $query, null, false, $options);
    }

    public function iterate(string $audienceId, array $query = [], array $options = []): \Iterator
    {
        return $this->t->paginate('/v1/audiences/' . self::seg($audienceId) . '/contacts', $query, $options);
    }

    public function get(string $audienceId, string $contact, array $options = []): mixed
    {
        return $this->t->request('GET', '/v1/audiences/' . self::seg($audienceId) . '/contacts/' . self::seg($contact), [], null, false, $options);
    }

    public function update(string $audienceId, string $contact, array $params, array $options = []): mixed
    {
        return $this->t->request('PATCH', '/v1/audiences/' . self::seg($audienceId) . '/contacts/' . self::seg($contact), [], $params, false, $options);
    }

    public function delete(string $audienceId, string $contact, array $options = []): mixed
    {
        return $this->t->request('DELETE', '/v1/audiences/' . self::seg($audienceId) . '/contacts/' . self::seg($contact), [], null, false, $options);
    }
}
