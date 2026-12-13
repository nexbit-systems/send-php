<?php

declare(strict_types=1);

namespace Nexbit\Send\Tests;

use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/** An in-process PSR-18 stand-in for the Send API: queue answers, read back the requests. */
final class Fake implements ClientInterface
{
    /** @var list<RequestInterface> */
    public array $seen = [];
    /** @var list<ResponseInterface|\Throwable> */
    public array $queue = [];
    /** @var list<float> */
    public array $slept = [];

    public function answer(ResponseInterface|\Throwable ...$a): void
    {
        array_push($this->queue, ...$a);
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->seen[] = $request;
        $a = array_shift($this->queue) ?? new Response(404, [], '{"error":{"type":"not_found","code":"none_queued","message":"none"}}');
        if ($a instanceof \Throwable) {
            throw $a;
        }
        return $a;
    }

    /** @param array<string, mixed>|list<mixed> $json */
    public static function json(int $status, array $json = [], array $headers = []): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'] + $headers, json_encode($json === [] ? new \stdClass() : $json));
    }

    public static function networkError(string $msg, RequestInterface $req): NetworkExceptionInterface
    {
        return new class ($msg, $req) extends \RuntimeException implements NetworkExceptionInterface {
            public function __construct(string $m, private RequestInterface $r)
            {
                parent::__construct($m);
            }

            public function getRequest(): RequestInterface
            {
                return $this->r;
            }
        };
    }
}
