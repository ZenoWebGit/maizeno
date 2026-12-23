<?php

namespace Tests\Unit\Hub;

use App\Hub\Signing\RequestSigner;
use PHPUnit\Framework\TestCase;
use ZwhubSignature;

require_once __DIR__.'/../../../prestashop/zwhub/classes/ZwhubSignature.php';

/**
 * The hub signs, the shop module verifies: the two implementations must agree.
 */
class SignatureTest extends TestCase
{
    private const SECRET = 'test-secret-test-secret-test-secret-0001';

    public function test_module_accepts_a_request_signed_by_the_hub(): void
    {
        $body = '{"action":"eventi","after":0}';
        $headers = (new RequestSigner)->headers(self::SECRET, $body);

        $this->assertNull($this->reject($headers, $body));
    }

    public function test_module_rejects_a_tampered_body(): void
    {
        $headers = (new RequestSigner)->headers(self::SECRET, '{"action":"eventi"}');

        $this->assertSame('signature_mismatch', $this->reject($headers, '{"action":"stato","active":true}'));
    }

    public function test_module_rejects_a_different_secret(): void
    {
        $body = '{"action":"salute"}';
        $headers = (new RequestSigner)->headers('another-secret-another-secret-another-01', $body);

        $this->assertSame('signature_mismatch', $this->reject($headers, $body));
    }

    public function test_module_rejects_an_old_request(): void
    {
        $body = '{"action":"salute"}';
        $headers = (new RequestSigner)->headers(self::SECRET, $body, time() - 301);

        $this->assertSame('expired', $this->reject($headers, $body));
    }

    public function test_module_rejects_malformed_headers(): void
    {
        $body = '{"action":"salute"}';
        $headers = (new RequestSigner)->headers(self::SECRET, $body);

        $this->assertSame('bad_nonce', $this->reject([...$headers, RequestSigner::HEADER_NONCE => 'not-hex'], $body));
        $this->assertSame('bad_timestamp', $this->reject([...$headers, RequestSigner::HEADER_TIMESTAMP => 'now'], $body));
        $this->assertSame('bad_signature', $this->reject([...$headers, RequestSigner::HEADER_SIGNATURE => 'short'], $body));
    }

    public function test_module_refuses_to_work_without_a_long_secret(): void
    {
        $body = '{"action":"salute"}';
        $headers = (new RequestSigner)->headers('short', $body);

        $this->assertSame('secret_not_configured', ZwhubSignature::reject(
            'short',
            $headers[RequestSigner::HEADER_TIMESTAMP],
            $headers[RequestSigner::HEADER_NONCE],
            $headers[RequestSigner::HEADER_SIGNATURE],
            $body,
        ));
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function reject(array $headers, string $body): ?string
    {
        return ZwhubSignature::reject(
            self::SECRET,
            $headers[RequestSigner::HEADER_TIMESTAMP],
            $headers[RequestSigner::HEADER_NONCE],
            $headers[RequestSigner::HEADER_SIGNATURE],
            $body,
        );
    }
}
