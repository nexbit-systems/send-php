# nexbit/send (PHP)

The official PHP client for [Nexbit Send](https://send.getnexbit.com): send email, manage domains, templates,
audiences, broadcasts, suppressions, webhooks and inbound mail, and verify webhook signatures. PHP 8.1+, any PSR-18
HTTP client (Guzzle is used automatically when installed), MIT.

Using Laravel? Install [`nexbit/send-laravel`](../nexbit-send-laravel) and set `MAIL_MAILER=nexbit`.

## Quick start

```sh
composer require nexbit/send guzzlehttp/guzzle
```

```php
use Nexbit\Send\NexbitSend;

$send = new NexbitSend(getenv('NEXBIT_SEND_API_KEY'));
$msg = $send->messages->send(['from' => 'Kolade Market <orders@kolade.example>', 'to' => 'ada@example.com', 'subject' => 'Your order is on its way', 'html' => '<p>It ships today.</p>']);
echo $msg['id'];
```

Keep API keys on your server.

## What it does for you

- **Retries safely**: 429, 5xx and network errors are retried twice with back-off, waiting as long as `Retry-After`
  asks. Every send carries an `Idempotency-Key`, so a retry never sends twice; pass
  `['idempotency_key' => 'order-A-20391']` as the second argument to make your own retries safe too.
- **Typed errors**: `NexbitSendException` has `status`, `type`, `getErrorCode()` (stable), `getMessage()` (safe to
  show), `param`, `requestId` and `retryAfter`. No answer at all throws `ConnectionException`.
- **Pages**: `->list([...])` is one page; `->iterate([...])` walks every page, fetching each as you go.
- **Timeouts**: 30 seconds (`['timeout' => 10.0]`) when the client creates Guzzle for you; with your own PSR-18
  client, set the timeout on that client.

```php
$send->messages->send(['from' => 'orders@kolade.example', 'to' => 'ada@example.com', 'template_id' => 'order-receipt', 'template_data' => ['first_name' => 'Ada', 'total' => '₦25,000']]);
$send->messages->batch($messages); // up to 500, each with its own template_data
foreach ($send->suppressions->iterate(['reason' => 'hard_bounce']) as $s) { echo $s['address'], "\n"; }
$send->messages->send($params, ['account' => 'acc_...']); // a sub-account
```

## Webhooks

```php
use Nexbit\Send\Webhook;
use Nexbit\Send\WebhookVerificationException;

try {
    $event = Webhook::verify(file_get_contents('php://input'), $_SERVER['HTTP_NEXBIT_SIGNATURE'] ?? null, getenv('NEXBIT_SEND_WEBHOOK_SECRET'));
} catch (WebhookVerificationException) {
    http_response_code(400);
    exit;
}
// $event['id'] is unique: store it and skip events you have already handled.
http_response_code(204);
```

While you rotate a secret, pass both: `[$new, $old]`.

## Tests

`composer install && composer test` (no network: an in-process PSR-18 fake answers).
