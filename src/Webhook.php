<?php

declare(strict_types=1);

namespace Nexbit\Send;

/**
 * Webhook signature checks (CONTRACTS 11.6): Nexbit-Signature is t=<unix>,v1=<hex>[,v1=<hex>] where each v1 is
 * HMAC-SHA256(secret, "<t>.<raw body>").
 */
final class Webhook
{
    public const SIGNATURE_HEADER = 'Nexbit-Signature';
    public const DEFAULT_TOLERANCE = 300;

    /**
     * Checks the header against the raw body and returns the decoded event. Pass the raw body exactly as received
     * (file_get_contents('php://input'), $request->getContent()). While you rotate a secret pass both: [$new, $old].
     *
     * @param string|list<string> $secret
     * @return array<string, mixed>
     * @throws WebhookVerificationException
     */
    public static function verify(string $payload, ?string $header, string|array $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): array
    {
        if ($header === null || $header === '' || strlen($header) > 4096) {
            throw new WebhookVerificationException('malformed', 'Missing or malformed Nexbit-Signature header');
        }
        $ts = -1;
        $sigs = [];
        foreach (explode(',', $header) as $part) {
            $part = trim($part);
            $i = strpos($part, '=');
            if ($i === false) {
                throw new WebhookVerificationException('malformed', 'Malformed Nexbit-Signature header');
            }
            $k = substr($part, 0, $i);
            $v = substr($part, $i + 1);
            if ($k === 't') {
                if (preg_match('/^[0-9]{1,15}$/', $v) !== 1) {
                    throw new WebhookVerificationException('malformed', 'Malformed timestamp in Nexbit-Signature');
                }
                $ts = (int) $v;
            } elseif ($k === 'v1') {
                if (preg_match('/^[0-9a-fA-F]{64}$/', $v) !== 1) {
                    throw new WebhookVerificationException('malformed', 'Malformed signature in Nexbit-Signature');
                }
                $sigs[] = strtolower($v);
            }
        }
        if ($ts < 0 || $sigs === []) {
            throw new WebhookVerificationException('malformed', 'Nexbit-Signature has no timestamp or signature');
        }
        $now ??= time();
        if (abs($now - $ts) > $tolerance) {
            throw new WebhookVerificationException('expired', 'Webhook timestamp is outside the tolerance');
        }
        foreach ((array) $secret as $s) {
            if (!is_string($s) || $s === '') {
                continue;
            }
            $mac = hash_hmac('sha256', $ts . '.' . $payload, $s);
            foreach ($sigs as $sig) {
                if (hash_equals($mac, $sig)) {
                    $event = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
                    return is_array($event) ? $event : [];
                }
            }
        }
        throw new WebhookVerificationException('no_match', 'No signature matches the webhook secret');
    }
}
