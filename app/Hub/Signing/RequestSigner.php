<?php

namespace App\Hub\Signing;

/**
 * Signs the calls the hub makes to a shop module.
 *
 * The same scheme is verified on the shop by prestashop/zwhub/classes/ZwhubSignature.php:
 * the two must change together.
 */
class RequestSigner
{
    public const VERSION = 'v1';

    public const HEADER_TIMESTAMP = 'X-Zwhub-Timestamp';

    public const HEADER_NONCE = 'X-Zwhub-Nonce';

    public const HEADER_SIGNATURE = 'X-Zwhub-Signature';

    /**
     * @return array<string, string>
     */
    public function headers(#[\SensitiveParameter] string $secret, string $body, ?int $timestamp = null, ?string $nonce = null): array
    {
        $timestamp ??= time();
        $nonce ??= bin2hex(random_bytes(16));

        return [
            self::HEADER_TIMESTAMP => (string) $timestamp,
            self::HEADER_NONCE => $nonce,
            self::HEADER_SIGNATURE => $this->signature($secret, $timestamp, $nonce, $body),
        ];
    }

    public function signature(#[\SensitiveParameter] string $secret, int $timestamp, string $nonce, string $body): string
    {
        return hash_hmac('sha256', implode("\n", [self::VERSION, $timestamp, $nonce, $body]), $secret);
    }
}
