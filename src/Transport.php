<?php

declare(strict_types=1);

namespace Nexbit\Send;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

/** @internal Sends requests with retries, idempotency keys and typed errors. */
final class Transport
{
    public const VERSION = '0.1.0';

    /** @var \Closure(float): void */
    public \Closure $sleep;
    public float $backoff = 0.5;

    public function __construct(
        private readonly string $apiKey,
        public readonly string $baseUrl,
        private readonly ClientInterface $http,
        private readonly RequestFactoryInterface $requests,
        private readonly StreamFactoryInterface $streams,
        private readonly int $maxRetries,
        private readonly ?string $account,
    ) {
        $this->sleep = static function (float $s): void {
            usleep((int) round($s * 1_000_000));
        };
    }

    /**
     * @param array<string, scalar|null> $query
     * @param array{idempotency_key?: string, account?: string} $options
     */
    public function request(string $method, string $path, array $query = [], mixed $body = null, bool $idempotent = false, array $options = [], bool $raw = false): mixed
    {
        $key = $options['idempotency_key'] ?? ($idempotent ? bin2hex(random_bytes(16)) : null);
        $retryable = in_array($method, ['GET', 'DELETE', 'PATCH'], true) || $key !== null;
        $url = $this->baseUrl . $path;
        $q = [];
        foreach ($query as $k => $v) {
            if ($v === null) {
                continue;
            }
            $q[$k] = is_bool($v) ? ($v ? 'true' : 'false') : (string) $v;
        }
        if ($q !== []) {
            $url .= '?' . http_build_query($q, '', '&', PHP_QUERY_RFC3986);
        }
        $payload = $body === null ? null : json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $account = $options['account'] ?? $this->account;

        for ($attempt = 0; ; $attempt++) {
            $req = $this->requests->createRequest($method, $url)
                ->withHeader('Authorization', 'Bearer ' . $this->apiKey)
                ->withHeader('Accept', 'application/json')
                ->withHeader('User-Agent', 'nexbit-send-php/' . self::VERSION);
            if ($payload !== null) {
                $req = $req->withHeader('Content-Type', 'application/json')->withBody($this->streams->createStream($payload));
            }
            if ($key !== null) {
                $req = $req->withHeader('Idempotency-Key', $key);
            }
            if ($account !== null && $account !== '') {
                $req = $req->withHeader('Nexbit-Account', $account);
            }
            try {
                $res = $this->http->sendRequest($req);
            } catch (ClientExceptionInterface $e) {
                if ($retryable && $attempt < $this->maxRetries) {
                    ($this->sleep)($this->delay($attempt));
                    continue;
                }
                $timedOut = !($e instanceof NetworkExceptionInterface) ? false : (stripos($e->getMessage(), 'timed out') !== false || stripos($e->getMessage(), 'timeout') !== false);
                throw new ConnectionException(($timedOut ? 'Nexbit Send: no answer in time' : 'Nexbit Send: could not reach the API') . ' (' . $e->getMessage() . ')', 0, $e);
            }
            $status = $res->getStatusCode();
            if ($status >= 200 && $status < 300) {
                $text = (string) $res->getBody();
                if ($raw) {
                    return $text;
                }
                return $text === '' ? null : json_decode($text, true, 512, JSON_THROW_ON_ERROR);
            }
            $ra = self::parseRetryAfter($res->getHeaderLine('Retry-After'));
            if (($status === 429 || $status >= 500) && $retryable && $attempt < $this->maxRetries) {
                ($this->sleep)($ra !== null ? min($ra, 60.0) : $this->delay($attempt));
                continue;
            }
            throw self::error($res, $ra);
        }
    }

    /**
     * Every item across pages.
     *
     * @param array<string, scalar|null> $query
     * @param array{account?: string} $options
     * @return \Iterator<int, array<string, mixed>>
     */
    public function paginate(string $path, array $query = [], array $options = []): \Iterator
    {
        for (;;) {
            $page = $this->request('GET', $path, $query, null, false, $options);
            foreach ($page['data'] ?? [] as $item) {
                yield $item;
            }
            if (empty($page['has_more']) || empty($page['next_cursor'])) {
                return;
            }
            $query['cursor'] = $page['next_cursor'];
        }
    }

    public static function parseRetryAfter(string $v, ?int $now = null): ?float
    {
        $v = trim($v);
        if ($v === '') {
            return null;
        }
        if (preg_match('/^[0-9]+$/', $v) === 1) {
            return (float) $v;
        }
        $at = strtotime($v);
        if ($at === false) {
            return null;
        }
        return (float) max(0, $at - ($now ?? time()));
    }

    private function delay(int $attempt): float
    {
        $base = $this->backoff * (2 ** $attempt);
        return min(8.0, $base / 2 + (mt_rand() / mt_getrandmax()) * $base / 2);
    }

    private static function error(ResponseInterface $res, ?float $ra): NexbitSendException
    {
        $status = $res->getStatusCode();
        $e = [];
        try {
            $env = json_decode((string) $res->getBody(), true, 512, JSON_THROW_ON_ERROR);
            if (is_array($env) && is_array($env['error'] ?? null)) {
                $e = $env['error'];
            }
        } catch (\JsonException) {
            // Not JSON (a proxy's page): fall back to the status.
        }
        $rid = $e['request_id'] ?? ($res->getHeaderLine('Request-Id') ?: null);
        return new NexbitSendException(
            (string) ($e['message'] ?? "Nexbit Send answered {$status}"),
            $status,
            (string) ($e['type'] ?? ($status >= 500 ? 'internal' : 'invalid_request')),
            (string) ($e['code'] ?? "http_{$status}"),
            isset($e['param']) ? (string) $e['param'] : null,
            $rid !== null ? (string) $rid : null,
            $ra,
        );
    }
}
