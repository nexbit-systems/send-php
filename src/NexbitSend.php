<?php

declare(strict_types=1);

namespace Nexbit\Send;

use Nexbit\Send\Resources\Audiences;
use Nexbit\Send\Resources\Broadcasts;
use Nexbit\Send\Resources\Domains;
use Nexbit\Send\Resources\Inbound;
use Nexbit\Send\Resources\Messages;
use Nexbit\Send\Resources\Stats;
use Nexbit\Send\Resources\Suppressions;
use Nexbit\Send\Resources\Templates;
use Nexbit\Send\Resources\Webhooks;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * The Nexbit Send client.
 *
 *     $send = new NexbitSend(getenv('NEXBIT_SEND_API_KEY'));
 *     $send->messages->send(['from' => 'orders@kolade.example', 'to' => 'ada@example.com', 'subject' => 'Hi', 'text' => 'Hello']);
 *
 * Any PSR-18 client works: pass http_client with request_factory and stream_factory. Without them the client uses
 * Guzzle when it is installed.
 */
final class NexbitSend
{
    public const DEFAULT_BASE_URL = 'https://api.send.getnexbit.com';

    public readonly Messages $messages;
    public readonly Domains $domains;
    public readonly Templates $templates;
    public readonly Audiences $audiences;
    public readonly Broadcasts $broadcasts;
    public readonly Suppressions $suppressions;
    public readonly Webhooks $webhooks;
    public readonly Inbound $inbound;
    public readonly Stats $stats;
    /** @internal */
    public readonly Transport $transport;

    /**
     * @param array{base_url?: string, timeout?: float, max_retries?: int, account?: string, http_client?: ClientInterface, request_factory?: RequestFactoryInterface, stream_factory?: StreamFactoryInterface} $options
     */
    public function __construct(?string $apiKey = null, array $options = [])
    {
        $key = $apiKey ?? (getenv('NEXBIT_SEND_API_KEY') ?: null);
        if ($key === null || $key === '') {
            throw new \InvalidArgumentException('Nexbit Send: an API key is required (argument or NEXBIT_SEND_API_KEY).');
        }
        $base = rtrim($options['base_url'] ?? (getenv('NEXBIT_SEND_API_URL') ?: self::DEFAULT_BASE_URL), '/');
        $timeout = $options['timeout'] ?? 30.0;
        $http = $options['http_client'] ?? null;
        $requests = $options['request_factory'] ?? null;
        $streams = $options['stream_factory'] ?? null;
        if ($http === null && class_exists(\GuzzleHttp\Client::class)) {
            $http = new \GuzzleHttp\Client(['timeout' => $timeout, 'connect_timeout' => min(10.0, $timeout), 'http_errors' => false]);
        }
        if (($requests === null || $streams === null) && class_exists(\GuzzleHttp\Psr7\HttpFactory::class)) {
            $f = new \GuzzleHttp\Psr7\HttpFactory();
            $requests ??= $f;
            $streams ??= $f;
        }
        if ($http === null || $requests === null || $streams === null) {
            throw new \LogicException('Nexbit Send: no HTTP client. Run "composer require guzzlehttp/guzzle", or pass http_client, request_factory and stream_factory (any PSR-18 / PSR-17 implementation).');
        }
        $this->transport = new Transport($key, $base, $http, $requests, $streams, max(0, $options['max_retries'] ?? 2), $options['account'] ?? null);
        $this->messages = new Messages($this->transport);
        $this->domains = new Domains($this->transport);
        $this->templates = new Templates($this->transport);
        $this->audiences = new Audiences($this->transport);
        $this->broadcasts = new Broadcasts($this->transport);
        $this->suppressions = new Suppressions($this->transport);
        $this->webhooks = new Webhooks($this->transport);
        $this->inbound = new Inbound($this->transport);
        $this->stats = new Stats($this->transport);
    }
}
