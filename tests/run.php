<?php

declare(strict_types=1);

// A small test runner (no framework needed): php tests/run.php. Exit code 1 on any failure.
require __DIR__ . '/bootstrap.php';

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Nexbit\Send\ConnectionException;
use Nexbit\Send\NexbitSend;
use Nexbit\Send\NexbitSendException;
use Nexbit\Send\Tests\Fake;
use Nexbit\Send\Transport;
use Nexbit\Send\Webhook;
use Nexbit\Send\WebhookVerificationException;

$failures = 0;
$count = 0;
function check(bool $ok, string $what): void
{
    global $failures, $count;
    $count++;
    if (!$ok) {
        $failures++;
        fwrite(STDERR, "FAIL: {$what}\n");
    }
}
function client(Fake $fake, array $opts = []): NexbitSend
{
    $f = new HttpFactory();
    $c = new NexbitSend('nbk_test_abc', $opts + ['base_url' => 'https://send.test', 'http_client' => $fake, 'request_factory' => $f, 'stream_factory' => $f]);
    $c->transport->sleep = static function (float $s) use ($fake): void {
        $fake->slept[] = $s;
    };
    return $c;
}
function body(Fake $f, int $i = -1): array
{
    $r = $i < 0 ? $f->seen[count($f->seen) + $i] : $f->seen[$i];
    return json_decode((string) $r->getBody(), true);
}
function throws(callable $fn): ?\Throwable
{
    try {
        $fn();
    } catch (\Throwable $e) {
        return $e;
    }
    return null;
}

$accepted = ['id' => 'msg_1', 'object' => 'message', 'status' => 'queued', 'recipients' => [['id' => 'rcp_1', 'address' => 'ada@example.test', 'status' => 'queued']]];
$busy = ['error' => ['type' => 'rate_limited', 'code' => 'rate_limited', 'message' => 'Slow down', 'request_id' => 'req_7']];
$msg = ['from' => 'a@b.example', 'to' => 'c@d.example', 'text' => 'x'];

// send: headers and body
$f = new Fake();
$f->answer(Fake::json(202, $accepted));
$r = client($f)->messages->send(['from' => 'Kolade <hi@kolade.example>', 'to' => 'ada@example.test', 'subject' => 'Hi', 'text' => 'Hello ₦']);
$s = $f->seen[0];
check($r['id'] === 'msg_1', 'send result');
check($s->getMethod() === 'POST' && (string) $s->getUri() === 'https://send.test/v1/messages', 'send path');
check($s->getHeaderLine('Authorization') === 'Bearer nbk_test_abc', 'auth header');
check(str_starts_with($s->getHeaderLine('User-Agent'), 'nexbit-send-php/'), 'user agent');
check(strlen($s->getHeaderLine('Idempotency-Key')) >= 16, 'automatic idempotency key');
check(body($f) === ['from' => 'Kolade <hi@kolade.example>', 'to' => 'ada@example.test', 'subject' => 'Hi', 'text' => 'Hello ₦'], 'send body');

// own key and sub-account
$f = new Fake();
$f->answer(Fake::json(202, $accepted));
client($f)->messages->send($msg, ['idempotency_key' => 'order-42', 'account' => 'acc_9']);
check($f->seen[0]->getHeaderLine('Idempotency-Key') === 'order-42' && $f->seen[0]->getHeaderLine('Nexbit-Account') === 'acc_9', 'own key and account');

// retries
$cases = [
    '503 then ok' => [[Fake::json(503), Fake::json(202, $accepted)], null, 2],
    '429 Retry-After' => [[Fake::json(429, $busy, ['Retry-After' => '1']), Fake::json(202, $accepted)], null, 2],
    'gives up' => [[Fake::json(429, $busy), Fake::json(429, $busy), Fake::json(429, $busy)], 'rate_limited', 3],
    '422 not retried' => [[Fake::json(422, ['error' => ['type' => 'invalid_request', 'code' => 'missing_field', 'message' => 'The field "to" is required.', 'param' => 'to']])], 'missing_field', 1],
    'non-JSON error' => [[new Response(400, [], '<html>')], 'http_400', 1],
];
foreach ($cases as $name => [$answers, $code, $n]) {
    $f = new Fake();
    $f->answer(...$answers);
    $e = throws(fn () => client($f)->messages->send($msg));
    check($code === null ? $e === null : ($e instanceof NexbitSendException && $e->getErrorCode() === $code), "retries {$name}: error");
    check(count($f->seen) === $n, "retries {$name}: attempts " . count($f->seen));
    check(count(array_unique(array_map(fn ($r) => $r->getHeaderLine('Idempotency-Key'), $f->seen))) === 1, "retries {$name}: same key");
    if ($name === '429 Retry-After') {
        check($f->slept === [1.0], 'waited Retry-After');
    }
}

// error fields
$f = new Fake();
$f->answer(Fake::json(429, $busy, ['Retry-After' => '3']));
$e = throws(fn () => client($f, ['max_retries' => 0])->messages->get('msg_1'));
check($e instanceof NexbitSendException && $e->status === 429 && $e->type === 'rate_limited' && $e->requestId === 'req_7' && $e->retryAfter === 3.0, 'error fields');

// POST without a key is not retried
$f = new Fake();
$f->answer(Fake::json(503), Fake::json(200));
throws(fn () => client($f)->messages->cancel('msg_1'));
check(count($f->seen) === 1, 'cancel not retried');

// network errors
$f = new Fake();
$req = new Request('GET', 'https://send.test');
$f->answer(Fake::networkError('refused', $req), Fake::networkError('refused', $req), Fake::networkError('Operation timed out', $req));
$e = throws(fn () => client($f)->messages->get('msg_1'));
check($e instanceof ConnectionException && str_contains($e->getMessage(), 'no answer in time') && count($f->seen) === 3, 'connection error after retries');

// batch
$f = new Fake();
$f->answer(Fake::json(202, ['object' => 'list', 'data' => [$accepted, ['id' => 'msg_2'] + $accepted]]));
$r = client($f)->messages->batch([
    ['from' => 'a@b.example', 'to' => 'ada@example.test', 'template_id' => 'welcome', 'template_data' => ['first_name' => 'Ada']],
    ['from' => 'a@b.example', 'to' => 'bisi@example.test', 'template_id' => 'welcome', 'template_data' => ['first_name' => 'Bisi']],
]);
check(array_column($r, 'id') === ['msg_1', 'msg_2'], 'batch result');
check(array_map(fn ($m) => $m['template_data']['first_name'], body($f)['messages']) === ['Ada', 'Bisi'], 'batch body');

// pagination
$f = new Fake();
$f->answer(Fake::json(200, ['data' => [['id' => 'msg_1'], ['id' => 'msg_2']], 'has_more' => true, 'next_cursor' => 'c2']), Fake::json(200, ['data' => [['id' => 'msg_3']], 'has_more' => false]));
$ids = [];
foreach (client($f)->messages->iterate(['status' => 'delivered', 'limit' => 2]) as $m) {
    $ids[] = $m['id'];
}
check($ids === ['msg_1', 'msg_2', 'msg_3'], 'iterate all pages');
check((string) $f->seen[0]->getUri() === 'https://send.test/v1/messages?status=delivered&limit=2', 'page 1 url');
check((string) $f->seen[1]->getUri() === 'https://send.test/v1/messages?status=delivered&limit=2&cursor=c2', 'page 2 url');

// paths
$paths = [
    ['POST', 'https://send.test/v1/domains/dom_1/verify', fn ($c) => $c->domains->verify('dom_1')],
    ['POST', 'https://send.test/v1/templates/order-receipt/render', fn ($c) => $c->templates->render('order-receipt', ['data' => ['total' => '₦25,000']])],
    ['POST', 'https://send.test/v1/templates/tpl_1/versions', fn ($c) => $c->templates->createVersion('tpl_1', ['subject' => 's', 'html' => '<p>h</p>'])],
    ['POST', 'https://send.test/v1/audiences/aud_1/contacts', fn ($c) => $c->audiences->contacts->upsert('aud_1', [['email' => 'a@b.example']])],
    ['DELETE', 'https://send.test/v1/audiences/aud_1/contacts/a%2Bb%40c.example', fn ($c) => $c->audiences->contacts->delete('aud_1', 'a+b@c.example')],
    ['POST', 'https://send.test/v1/broadcasts/bc_1/send', fn ($c) => $c->broadcasts->send('bc_1')],
    ['DELETE', 'https://send.test/v1/suppressions/old%40example.test', fn ($c) => $c->suppressions->delete('old@example.test')],
    ['POST', 'https://send.test/v1/webhooks/wh_1/rotate-secret', fn ($c) => $c->webhooks->rotateSecret('wh_1')],
    ['POST', 'https://send.test/v1/webhooks/wh_1/deliveries/whd_2/retry', fn ($c) => $c->webhooks->retryDelivery('wh_1', 'whd_2')],
    ['POST', 'https://send.test/v1/inbound/routes', fn ($c) => $c->inbound->routes->create(['recipient' => 'support@in.kolade.example', 'actions' => [['type' => 'webhook']]])],
    ['GET', 'https://send.test/v1/stats?interval=day&group_by=tag', fn ($c) => $c->stats->get(['interval' => 'day', 'group_by' => 'tag'])],
    ['GET', 'https://send.test/v1/domains?include_inactive=true', fn ($c) => $c->domains->list(['include_inactive' => true])],
];
foreach ($paths as [$method, $url, $call]) {
    $f = new Fake();
    $f->answer(Fake::json(200));
    $call(client($f));
    check($f->seen[0]->getMethod() === $method && (string) $f->seen[0]->getUri() === $url, "path {$method} {$url} got " . $f->seen[0]->getMethod() . ' ' . $f->seen[0]->getUri());
}
// An empty-body POST that needs a JSON object sends {} (not []).
$f = new Fake();
$f->answer(Fake::json(200));
client($f)->broadcasts->send('bc_1');
check((string) $f->seen[0]->getBody() === '{}', 'empty object body');
$f = new Fake();
$f->answer(Fake::json(200));
client($f)->audiences->contacts->upsert('aud_1', ['email' => 'a@b.example']);
check(body($f) === ['email' => 'a@b.example'], 'single contact body');

// raw
$f = new Fake();
$f->answer(new Response(200, [], "From: a@b.example\r\n\r\nhi"));
check(str_starts_with(client($f)->inbound->messages->raw('inm_1'), 'From: a@b.example'), 'raw inbound');

// needs a key
putenv('NEXBIT_SEND_API_KEY');
check(throws(fn () => new NexbitSend()) instanceof \InvalidArgumentException, 'needs a key');

// Retry-After parsing
check(Transport::parseRetryAfter('5') === 5.0 && Transport::parseRetryAfter('') === null && Transport::parseRetryAfter('soon') === null, 'retry-after seconds');
check(Transport::parseRetryAfter(gmdate('D, d M Y H:i:s', 13) . ' GMT', 10) === 3.0, 'retry-after date');

// webhooks: the vector was made with the service's own signer (pkg/whsig)
$v = json_decode(file_get_contents(__DIR__ . '/../../../testdata/send-webhook-vector.json'), true);
$ev = Webhook::verify($v['body'], $v['header'], $v['secret'], 300, $v['timestamp']);
check($ev['type'] === 'message.delivered' && $ev['id'] === 'evt_01jd8x6x6p3v1k4m7q9r2s5t8w', 'webhook accepted');
check(Webhook::verify($v['body'], $v['header'], ['whsec_other', $v['old_secret']], 300, $v['timestamp'] + 299)['data']['recipient'] === 'ada@acme.test', 'webhook old secret');
$refusals = [
    'changed body' => [str_replace('ada@', 'eve@', $v['body']), $v['header'], $v['secret'], $v['timestamp'], 'no_match'],
    'wrong secret' => [$v['body'], $v['header'], 'whsec_wrong', $v['timestamp'], 'no_match'],
    'too old' => [$v['body'], $v['header'], $v['secret'], $v['timestamp'] + 301, 'expired'],
    'too new' => [$v['body'], $v['header'], $v['secret'], $v['timestamp'] - 301, 'expired'],
    'no header' => [$v['body'], null, $v['secret'], $v['timestamp'], 'malformed'],
    'no signature' => [$v['body'], 't=1764439445', $v['secret'], $v['timestamp'], 'malformed'],
    'short signature' => [$v['body'], 't=1764439445,v1=abcd', $v['secret'], $v['timestamp'], 'malformed'],
    'negative t' => [$v['body'], 't=-1,v1=' . str_repeat('0', 64), $v['secret'], $v['timestamp'], 'malformed'],
    'part without =' => [$v['body'], $v['header'] . ',junk', $v['secret'], $v['timestamp'], 'malformed'],
    'huge header' => [$v['body'], str_repeat('a', 5000), $v['secret'], $v['timestamp'], 'malformed'],
];
foreach ($refusals as $name => [$b, $h, $sec, $now, $reason]) {
    $e = throws(fn () => Webhook::verify($b, $h, $sec, 300, $now));
    check($e instanceof WebhookVerificationException && $e->reason === $reason, "webhook refuses {$name}");
}

echo "{$count} checks, {$failures} failed\n";
exit($failures === 0 ? 0 : 1);
