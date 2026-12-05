<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response as HttpResponse;
use IEXExchanger\Sdk\Api\Account\ReviewCreateRequest;
use IEXExchanger\Sdk\Api\Partner\PartnerClient;
use IEXExchanger\Sdk\Api\Partner\PartnerPayoutCreateRequest;
use IEXExchanger\Sdk\Api\Verification\IdentityVerificationCreateRequest;
use IEXExchanger\Sdk\Api\Verification\OrderVerificationSubmission;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Internal\Http\Executor;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * Covers sensitive request semantics that are invisible to method and path checks.
 */
final class PartnerAndVerificationTest extends TestCase
{
    /**
     * Checks exact payout amounts, stable retry keys and body bytes, and a fresh nonce.
     *
     * @return void
     */
    public function testPayoutRepeatUsesTheSameKeyAndExactJsonWithANewNonce(): void
    {
        $requests = [];
        $receipt = [
            'payout' => [
                'id' => 72,
                'status' => 'pending',
                'amount' => ['requested' => '12.340000000000000001', 'base' => '13.340000000000000001', 'base_currency' => 'USDT'],
                'currency' => null,
                'wallet' => 'destination',
                'created_at' => '2026-12-05T10:00:00Z',
            ],
            'confirmation_required' => true,
        ];
        $client = $this->partner([
            $this->receipt(201, $receipt + ['replayed' => false]),
            $this->receipt(200, $receipt + ['replayed' => true]),
        ], $requests);

        $input = new PartnerPayoutCreateRequest(7, 'destination', '13.340000000000000001');
        $first = $client->createPayout($input, 'payout-attempt-72');
        $replay = $client->createPayout($input, 'payout-attempt-72');

        self::assertSame(201, $first->metadata->httpStatus);
        self::assertSame(200, $replay->metadata->httpStatus);
        self::assertSame($first->result->payout->id, $replay->result->payout->id);
        self::assertSame('13.340000000000000001', $replay->result->payout->amount->base);
        self::assertTrue($replay->result->replayed);
        self::assertCount(2, $requests);
        self::assertSame('payout-attempt-72', $requests[0]->getHeaderLine('Idempotency-Key'));
        self::assertSame($requests[0]->getHeaderLine('Idempotency-Key'), $requests[1]->getHeaderLine('Idempotency-Key'));
        self::assertSame('{"currency_id":7,"wallet":"destination","amount":"13.340000000000000001"}', (string) $requests[0]->getBody());
        self::assertSame((string) $requests[0]->getBody(), (string) $requests[1]->getBody());
        self::assertNotSame($requests[0]->getHeaderLine('X-Api-Nonce'), $requests[1]->getHeaderLine('X-Api-Nonce'));
    }

    /**
     * Ensures that an empty amount is rejected instead of requesting the full balance.
     *
     * @return void
     */
    public function testEmptyAmountCannotBecomeAnOmittedAmount(): void
    {
        self::assertSame(['currency_id' => 7, 'wallet' => 'destination'], new PartnerPayoutCreateRequest(7, 'destination')->toPayload());

        $this->expectException(InvalidArgumentException::class);

        new PartnerPayoutCreateRequest(7, 'destination', '');
    }

    /**
     * Checks that keyed empty identity fields encode as objects.
     *
     * @return void
     */
    public function testEmptyFormMapsRemainJsonObjects(): void
    {
        $form = new IdentityVerificationCreateRequest(fields: [], fileIntentsByField: []);

        self::assertSame('{"fields":{},"file_intents_by_field":{}}', json_encode($form->toPayload(), JSON_THROW_ON_ERROR));
    }

    /**
     * Decodes the documented empty verification result without turning it into a record.
     *
     * @return void
     */
    public function testEmptySubmissionRemainsAList(): void
    {
        $metadata = new \IEXExchanger\Sdk\Api\ResponseMetadata(200, []);
        $current = (object) ['key' => 'not_submitted', 'label' => '', 'is_final_approved' => false];
        $rules = (object) ['required' => false, 'current' => $current, 'create_endpoint' => '/private/verifications'];
        $result = OrderVerificationSubmission::fromPayload((object) [
            'submitted' => [],
            'requirements' => (object) ['identity' => $rules, 'card' => $rules],
        ], $metadata);

        self::assertSame([], $result->submitted);
        self::assertSame('not_submitted', $result->requirements->identity->current->key);
    }

    /**
     * Preserves numeric order IDs as strings in the documented review request.
     *
     * @return void
     */
    public function testReviewSerializesOneOrderReference(): void
    {
        $review = new ReviewCreateRequest('Synthetic', 'Example', orderId: 12);

        self::assertSame(['name' => 'Synthetic', 'text' => 'Example', 'order_id' => '12'], $review->toPayload());
    }

    /**
     * Constructs the service with a PSR-18 transport that captures each outgoing request.
     *
     * @param list<HttpResponse> $responses
     * @param list<RequestInterface> $requests
     * @param-out list<RequestInterface> $requests
     * @return PartnerClient
     */
    private function partner(array $responses, array &$requests): PartnerClient
    {
        $handler = HandlerStack::create(new MockHandler($responses));
        $handler->push(Middleware::mapRequest(static function (RequestInterface $request) use (&$requests): RequestInterface {
            $requests[] = $request;

            return $request;
        }));

        return new PartnerClient(new Executor(
            new Config('https://example.test', new Credentials('1|synthetic-test-token', 'synthetic-hmac-secret')),
            new Client(['handler' => $handler]),
            new HttpFactory(),
        ));
    }

    /**
     * Builds the payout success envelope expected at the wire boundary.
     *
     * @param int $status
     * @param array<string, mixed> $result
     * @return HttpResponse
     */
    private function receipt(int $status, array $result): HttpResponse
    {
        return new HttpResponse($status, [
            'Content-Type' => 'application/json',
            'X-Request-Id' => 'payout-request',
            'X-Correlation-Id' => 'payout-run',
        ], json_encode([
            'state' => 0,
            'message' => 'OK',
            'result' => $result,
            'meta' => [
                'request_id' => 'payout-request',
                'correlation_id' => 'payout-run',
                'timestamp' => '2026-12-05T10:00:00Z',
            ],
        ], JSON_THROW_ON_ERROR));
    }
}
