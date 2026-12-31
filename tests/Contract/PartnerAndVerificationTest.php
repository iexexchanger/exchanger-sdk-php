<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response as HttpResponse;
use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Exchanger;
use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Input;
use IEXExchanger\Sdk\Model;
use IEXExchanger\Sdk\Resources\Payouts;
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
        $client = $this->payouts([
            $this->receipt(201, $receipt + ['replayed' => false]),
            $this->receipt(200, $receipt + ['replayed' => true]),
        ], $requests);

        $input = new Input\Payout(7, 'destination', '13.340000000000000001');
        $first = $client->request($input, 'payout-attempt-72');
        $replay = $client->request($input->json(), 'payout-attempt-72');

        self::assertSame(201, $first->meta->httpStatus);
        self::assertSame(200, $replay->meta->httpStatus);
        self::assertSame($first->data->payout->id, $replay->data->payout->id);
        self::assertSame('13.340000000000000001', $replay->data->payout->amount->base);
        self::assertTrue($replay->data->replayed);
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
        self::assertSame(['currency_id' => 7, 'wallet' => 'destination'], new Input\Payout(7, 'destination')->fields());

        $this->expectException(InputException::class);

        new Input\Payout(7, 'destination', '');
    }

    /**
     * The API accepts omission and an explicit null for a full-balance preview.
     * Preserve the caller's spelling even when the wallet contains punctuation
     * that resembles another object member.
     *
     * @return void
     */
    public function testFullBalancePreviewsKeepTheirOriginalBytes(): void
    {
        $preview = ['preview' => [
            'amount' => ['requested' => '12.30', 'base' => '14.00', 'base_currency' => 'USDT'],
            'currency' => ['id' => 7, 'code' => 'USD'],
            'fees' => ['percent' => '0', 'fixed' => '1.70'],
            'precision' => 2,
            'confirmation_required' => false,
            'calculated_at' => '2026-12-05T10:00:00Z',
        ]];
        $history = [];
        $payouts = $this->payouts([$this->receipt(200, $preview), $this->receipt(200, $preview)], $history);
        $bodies = [
            '{"currency_id":7,"wallet":"address:123"}',
            '{ "currency_id":7, "wallet":"address:123", "amount":null }',
        ];
        foreach ($bodies as $index => $body) {
            $result = $payouts->preview($body);
            self::assertSame($body, (string) $history[$index]->getBody());
            self::assertSame('14.00', $result->data->amount->base);
            self::assertSame('12.30', $result->data->amount->requested);
        }
    }

    /**
     * Preserves an explicit empty section as a JSON object alongside evidence.
     * Form-defined answer names and document keys pass through unchanged.
     *
     * @return void
     */
    public function testEmptyFormMapsRemainJsonObjects(): void
    {
        $answers = new Input\Identity(fields: ['full_name' => 'Synthetic'], fileIntentsByField: []);
        self::assertSame('{"fields":{"full_name":"Synthetic"},"file_intents_by_field":{}}', $answers->json());

        $document = '70df4c90-2e0c-4f51-bf22-675fb00c6210';
        $files = new Input\Identity(fields: [], fileIntentsByField: ['document' => [$document]]);
        self::assertSame('{"fields":{},"file_intents_by_field":{"document":["'.$document.'"]}}', $files->json());
    }

    /**
     * Decodes the documented empty verification result without turning it into a record.
     *
     * @return void
     */
    public function testEmptySubmissionRemainsAList(): void
    {

        $current = (object) ['key' => 'not_submitted', 'label' => '', 'is_final_approved' => false];
        $rules = (object) ['required' => false, 'current' => $current, 'create_endpoint' => '/private/verifications'];
        $result = Model\VerificationResult::decode((object) [
            'submitted' => [],
            'requirements' => (object) ['identity' => $rules, 'card' => $rules],
        ]);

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
        $review = new Input\Review('Synthetic', 'Example', orderId: 12);

        self::assertSame(['name' => 'Synthetic', 'text' => 'Example', 'order_id' => '12'], $review->fields());
    }

    /**
     * Constructs the service with a Guzzle handler that captures each outgoing request.
     *
     * @param list<HttpResponse> $responses
     * @param list<RequestInterface> $requests
     * @param-out list<RequestInterface> $requests
     * @return Payouts
     */
    private function payouts(array $responses, array &$requests): Payouts
    {
        $handler = HandlerStack::create(new MockHandler($responses));
        $handler->push(Middleware::mapRequest(static function (RequestInterface $request) use (&$requests): RequestInterface {
            $requests[] = $request;

            return $request;
        }));

        return new Exchanger(new Configuration(
            'https://example.test',
            new Credentials('1|synthetic-test-token', 'synthetic-hmac-secret'),
            http: new Client(['handler' => $handler]),
        ))->payouts;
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
