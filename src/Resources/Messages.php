<?php

declare(strict_types=1);

namespace Nexbit\Send\Resources;

/**
 * Options on every method: ['idempotency_key' => '...', 'account' => 'acc_...'].
 */
final class Messages extends Resource
{
    /**
     * Sends one message. An Idempotency-Key is added unless you give one, so retries never send twice.
     *
     * @param array<string, mixed> $params from, to, subject, html, text, template_id, template_data, ...
     * @param array{idempotency_key?: string, account?: string} $options
     * @return array<string, mixed>
     */
    public function send(array $params, array $options = []): array
    {
        return $this->t->request('POST', '/v1/messages', [], $params, true, $options);
    }

    /**
     * Sends up to 500 messages, all or nothing; each has its own template_data. Returns the list of results.
     *
     * @param list<array<string, mixed>> $messages
     * @return list<array<string, mixed>>
     */
    public function batch(array $messages, array $options = []): array
    {
        $res = $this->t->request('POST', '/v1/messages/batch', [], ['messages' => array_values($messages)], true, $options);
        return $res['data'] ?? [];
    }

    /** @return array<string, mixed> */
    public function get(string $id, array $options = []): array
    {
        return $this->t->request('GET', '/v1/messages/' . self::seg($id), [], null, false, $options);
    }

    /**
     * One page. Filters: status, to, from, tag, since, until; limit, cursor.
     *
     * @return array<string, mixed>
     */
    public function list(array $query = [], array $options = []): array
    {
        return $this->t->request('GET', '/v1/messages', $query, null, false, $options);
    }

    /** Every message across pages. */
    public function iterate(array $query = [], array $options = []): \Iterator
    {
        return $this->t->paginate('/v1/messages', $query, $options);
    }

    /** @return array<string, mixed> */
    public function events(string $id, array $query = [], array $options = []): array
    {
        return $this->t->request('GET', '/v1/messages/' . self::seg($id) . '/events', $query, null, false, $options);
    }

    /** @return array<string, mixed> */
    public function content(string $id, array $options = []): array
    {
        return $this->t->request('GET', '/v1/messages/' . self::seg($id) . '/content', [], null, false, $options);
    }

    /** Cancels a scheduled message. */
    public function cancel(string $id, array $options = []): array
    {
        return $this->t->request('POST', '/v1/messages/' . self::seg($id) . '/cancel', [], null, false, $options);
    }
}
