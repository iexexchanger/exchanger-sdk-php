<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Integration;

use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Exchanger;
use IEXExchanger\Sdk\Exception\ApiException;
use IEXExchanger\Sdk\Input;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Upload;
use IEXExchanger\Sdk\Webhooks\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use SensitiveParameter;
use SplFileObject;

/**
 * Exercises signed reads and writes against an explicitly opted-in synthetic exchange installation.
 * Use a fresh synthetic partner for each full run because approval advances the seeded card order.
 *
 * @phpstan-type SandboxData array{
 *     partner: string, apiKey: string, secret: string, routeId: int, cardOrder: string,
 *     currencyId: int, fieldId: int, fieldKey: string, endpointId: string, webhookSecret: string
 * }
 */
final class SandboxScenarioTest extends TestCase
{
    /**
     * Runs each workflow through public SDK methods against the synthetic installation.
     *
     * @param 'read'|'exchange'|'verification'|'payout'|'webhook' $workflow
     * @return void
     */
    #[TestWith(['read'])]
    #[TestWith(['exchange'])]
    #[TestWith(['verification'])]
    #[TestWith(['payout'])]
    #[TestWith(['webhook'])]
    public function testPartnerSandboxScenario(string $workflow): void
    {
        $origin = getenv('IEX_SDK_TEST_SCENARIO_ORIGIN');
        if ($origin === false || $origin === '') {
            self::markTestSkipped('Set IEX_SDK_TEST_SCENARIO_ORIGIN to opt in to the synthetic write scenario.');
        }

        $origin = rtrim($origin, '/');
        self::assertMatchesRegularExpression('~\Ahttps?://(?:127\.0\.0\.1|\[::1\])(?::[0-9]+)?\z~D', $origin);
        $credentialsPath = $this->setting('IEX_SDK_TEST_SCENARIO_CREDENTIALS_FILE');
        $operator = $this->setting('IEX_SDK_TEST_SCENARIO_CONTROL');
        self::assertFileExists($operator);
        $fixtureDirectory = dirname($operator);
        $data = $this->credentials($credentialsPath);

        $client = new Exchanger(
            new Configuration(
                origin: $origin,
                credentials: new Credentials(apiKey: $data['apiKey'], secret: $data['secret']),
                allowLocalHttp: true,
            ),
        );

        $run = bin2hex(random_bytes(9));
        match ($workflow) {
            'read' => $this->read($client),
            'exchange' => $this->exchangeAndReceipt($client, $data, $fixtureDirectory, $run),
            'verification' => $this->identityAndCardPayment($client, $data, $fixtureDirectory, $operator),
            'payout' => $this->payout($client, $data['currencyId'], $run),
            'webhook' => $this->webhook($client, $data, $operator, $run),
        };
    }

    /**
     * Checks that the configured partner can read structured platform and account responses.
     *
     * @param Exchanger $client
     * @return void
     */
    private function read(Exchanger $client): void
    {
        $publicPing = $client->system->check();
        $privatePing = $client->system->authenticate();
        self::assertSame('ok', $publicPing->data->status);
        self::assertSame($publicPing->data->siteName, $privatePing->data->siteName);
        self::assertNotEmpty($client->registry->publicContracts()->data);
        self::assertNotEmpty($client->registry->contracts()->data);
        self::assertSame(200, $client->system->usage()->meta->httpStatus);
        self::assertSame(200, $client->account->profile()->meta->httpStatus);
    }

    /**
     * Quotes the route, submits a scoped file token, and replays the original order and receipt writes.
     *
     * @param Exchanger $client
     * @param SandboxData $data
     * @param string $fixtureDirectory
     * @param string $run
     * @return void
     */
    private function exchangeAndReceipt(
        Exchanger $client,
        #[SensitiveParameter] array $data,
        string $fixtureDirectory,
        string $run,
    ): void {
        $route = Input\Route::id($data['routeId']);
        self::assertSame($data['routeId'], $client->catalog->resolve($route)->data->route->id);
        self::assertSame($data['routeId'], $client->catalog->capabilities($route)->data->routeId);
        $quoteRequest = new Input\Quote(amount: '10', route: $route);
        $quote = $client->exchange->quote($quoteRequest)->data;
        self::assertSame('12.5', $quote->quote->amounts->receive);

        $field = $client->files->attachField(
            $data['routeId'],
            'in',
            $data['fieldId'],
            $this->upload($fixtureDirectory, 'order-field.csv', 'text/csv'),
        )->data;
        self::assertNotSame('', $field->token);
        $request = new Input\NewOrder(
            quote: $quoteRequest,
            incomeAccount: 'SDK-PHP-SOURCE',
            outcomeAccount: 'SDK-PHP-DESTINATION',
            snapshot: $quote->snapshot,
            fieldsIn: [$data['fieldKey'] => [$field->token]],
        );

        $preflight = $client->exchange->preflight($request)->data;
        self::assertTrue($preflight->allowed);
        self::assertSame($quote->quote->amounts->receive, $preflight->quote->amounts->receive);

        $body = $request->json();
        $key = 'sdk-php-order-'.$run;
        $original = $client->exchange->submit($body, $key);
        $changed = $request->fields();
        $changed['outcome_account'] = 'SDK-PHP-OTHER-DESTINATION';
        $this->assertApiRejection(
            fn () => $client->exchange->submit(json_encode($changed, JSON_THROW_ON_ERROR), $key),
            409,
            'idempotency_conflict',
        );
        $replay = $client->exchange->submit($body, $key);
        self::assertSame(201, $original->meta->httpStatus);
        self::assertFalse($original->meta->idempotencyReplayed);
        self::assertNotSame($original->meta->requestId, $replay->meta->requestId);
        self::assertSame($original->data->id, $replay->data->id);
        self::assertSame('12.5', $original->data->amounts->receive);
        self::assertTrue($replay->meta->idempotencyReplayed);
        $order = $original->data->trackingId ?? $original->data->publicId;
        self::assertSame($original->data->id, $client->orders->find($order)->data->id);

        $upload = $this->upload($fixtureDirectory, 'receipt.pdf', 'application/pdf');
        $receiptKey = 'sdk-php-receipt-'.$run;
        $receipt = $client->payments->attachReceipt($order, $upload, $receiptKey);
        $secondUpload = new Upload($upload->name, $upload->bytes."\n", $upload->mediaType);
        $this->assertApiRejection(
            fn () => $client->payments->attachReceipt($order, $secondUpload, $receiptKey),
            409,
            'idempotency_conflict',
        );
        $receiptReplay = $client->payments->attachReceipt($order, $upload, $receiptKey);
        self::assertSame(201, $receipt->meta->httpStatus);
        self::assertSame($receipt->data->id, $receiptReplay->data->id);
        self::assertTrue($receiptReplay->meta->idempotencyReplayed);

        $second = $client->payments->attachReceipt($order, $secondUpload, 'sdk-php-receipt-second-'.$run)->data;
        self::assertGreaterThan($receipt->data->id, $second->id);
        $page = $client->payments->receipts($order, limit: 1)->data;
        self::assertCount(1, $page->receipts);
        self::assertSame($receipt->data->id, $page->receipts[0]->id);
        self::assertSame($receipt->data->id, $page->nextAfterId);
        $last = $client->payments->receipts($order, afterId: $page->nextAfterId, limit: 1)->data;
        self::assertCount(1, $last->receipts);
        self::assertSame($second->id, $last->receipts[0]->id);
        self::assertNull($last->nextAfterId);
        self::assertFalse($client->payments->status($order)->data->payment->providerConfirmed);
    }

    /**
     * Approves the synthetic KYC records and distinguishes client confirmation from provider acceptance.
     *
     * @param Exchanger $client
     * @param SandboxData $data
     * @param string $fixtureDirectory
     * @param string $operator
     * @return void
     */
    private function identityAndCardPayment(
        Exchanger $client,
        #[SensitiveParameter] array $data,
        string $fixtureDirectory,
        string $operator,
    ): void {
        self::assertSame(200, $client->verification->identityForm()->meta->httpStatus);
        $identity = $client->verification->submitIdentity(new Input\Identity(
            fields: ['full_name' => 'Synthetic PHP SDK Applicant'],
        ))->data;
        self::assertSame('manual_kyc', $identity->source);
        self::assertNotSame('', $identity->uuid);
        $this->operate($operator, 'approve-identity', $data['partner'], $identity->uuid);
        self::assertSame('approved', $client->verification->identity($identity->uuid)->data->status->key);
        self::assertSame(200, $client->verification->identityActions($identity->uuid)->meta->httpStatus);

        $order = $data['cardOrder'];
        $blocked = $client->payments->instructions($order)->data;
        self::assertSame('verification_required', $blocked->status);
        self::assertNull($blocked->details);
        $actions = $client->orders->actions($order)->data->allowedActions;
        self::assertFalse($actions['confirm_paid']->allowed);
        self::assertFalse($actions['prepare_payment']->allowed);
        self::assertSame('verification_required', $actions['prepare_payment']->reason);
        $this->assertApiRejection(fn () => $client->orders->confirm($order, 'paid'), 422, 'validation_failed');
        self::assertSame('pending_payment', $client->orders->summary($order)->data->status->key);

        $intent = $client->files->begin(new Input\Intent(purpose: 'card_verification'))->data;
        self::assertSame('card_verification', $intent->purpose);
        $committed = $client->files->commit(
            $intent->uuid,
            $this->upload($fixtureDirectory, 'card.jpg', 'image/jpeg'),
        )->data;
        self::assertSame($intent->uuid, $committed->uuid);
        self::assertNotNull($committed->committedAt);
        self::assertSame($intent->uuid, $client->files->status($intent->uuid)->data->uuid);
        $card = $client->verification->submitCard(new Input\Card(
            cardNumber: '4111 1111 1111 1111',
            fileIntent: $intent->uuid,
            order: $order,
            name: 'Synthetic Cardholder',
        ))->data;
        $this->operate($operator, 'approve-card', $data['partner'], $order);
        $cardId = $card->uuid ?? $card->id;
        self::assertSame('approved', $client->verification->card($cardId)->data->status->key);
        self::assertSame(200, $client->verification->cardActions($cardId)->meta->httpStatus);

        $prepared = $client->payments->prepare($order)->data;
        self::assertNull($prepared->details);
        $instructions = $client->payments->instructions($order)->data;
        self::assertSame($prepared->trackingId, $instructions->trackingId);
        self::assertSame('ready', $instructions->status);
        self::assertSame('requisites', $instructions->mode);
        self::assertNotNull($instructions->details);
        self::assertSame('sandbox-local-account', $instructions->details->account);
        self::assertTrue($client->orders->actions($order)->data->allowedActions['confirm_paid']->allowed);

        $reported = $client->orders->confirm($order, 'paid')->data;
        self::assertSame('waiting_handle', $reported->status->key);
        self::assertSame($reported->id, $client->orders->confirm($order, 'paid')->data->id);
        self::assertSame('waiting_handle', $client->orders->summary($order)->data->status->key);
        $pending = $client->payments->status($order)->data->payment;
        self::assertFalse($pending->providerConfirmed);
        self::assertNull($pending->providerConfirmedAt);

        $this->operate($operator, 'accept-payment', $data['partner'], $order);
        $accepted = $client->payments->status($order)->data->payment;
        self::assertTrue($accepted->providerConfirmed);
        self::assertNotNull($accepted->providerConfirmedAt);
        $paid = $client->orders->find($order)->data;
        self::assertSame($reported->id, $paid->id);
        self::assertSame('paid', $paid->status->key);
        $summary = $client->orders->summary($order)->data;
        self::assertSame($paid->publicId, $summary->order->publicId);
        self::assertSame($paid->status->key, $summary->status->key);
        $actions = $client->orders->actions($order)->data->allowedActions;
        self::assertFalse($actions['prepare_payment']->allowed);
        self::assertFalse($actions['cancel']->allowed);

        $this->operate($operator, 'drain-webhooks');
        $paymentEvents = 0;
        foreach ($this->verifiedNotifications($client, $data) as $notification) {
            if ($notification->type !== 'order.payment_received') {
                continue;
            }

            self::assertFalse($notification->test);
            self::assertSame('order', $notification->data->resource->type);
            self::assertSame($order, $notification->data->resource->id);
            $paymentEvents++;
        }
        self::assertSame(1, $paymentEvents, 'Only the provider acceptance should publish a payment event.');
    }

    /**
     * Verifies exact decimal payout amounts and a single synthetic debit on replay.
     *
     * @param Exchanger $client
     * @param int $currencyId
     * @param string $run
     * @return void
     */
    private function payout(Exchanger $client, int $currencyId, string $run): void
    {
        $initial = $client->payouts->methods()->data;
        self::assertTrue($initial->balance->canRequest);
        self::assertMatchesRegularExpression('/\A100(?:\.0+)?\z/', $initial->balance->available);
        $request = new Input\Payout($currencyId, 'SANDBOX-PHP-PAYOUT', '3.125');
        $preview = $client->payouts->preview($request)->data;
        self::assertSame('3.125', $preview->amount->requested);
        self::assertSame('3.125', $preview->amount->base);
        self::assertSame($initial->balance->available, $client->payouts->methods()->data->balance->available);

        $key = 'sdk-php-payout-'.$run;
        $created = $client->payouts->request($request, $key);
        $balance = $client->payouts->methods()->data->balance->available;
        self::assertMatchesRegularExpression('/\A96\.8750*\z/', $balance);
        $changed = new Input\Payout($currencyId, 'SANDBOX-PHP-PAYOUT', '3.126');
        $this->assertApiRejection(
            fn () => $client->payouts->request($changed, $key),
            409,
            'idempotency_conflict',
        );
        $replay = $client->payouts->request($request->json(), $key);
        self::assertSame(201, $created->meta->httpStatus);
        self::assertFalse($created->meta->idempotencyReplayed);
        self::assertFalse($created->data->replayed);
        self::assertSame($created->data->payout->id, $replay->data->payout->id);
        self::assertSame($preview->amount->base, $replay->data->payout->amount->base);
        self::assertTrue($replay->meta->idempotencyReplayed);
        self::assertSame($balance, $client->payouts->methods()->data->balance->available);
        self::assertSame($created->data->payout->id, $client->payouts->get($created->data->payout->id)->data->payout->id);
    }

    /**
     * Verifies that the server rejected a write with the expected API error and a trace identifier.
     *
     * @param callable(): object $attempt
     * @param int $status
     * @param string $code
     * @return void
     */
    private function assertApiRejection(#[SensitiveParameter] callable $attempt, int $status, string $code): void
    {
        try {
            $attempt();
            self::fail('The sandbox unexpectedly accepted the write.');
        } catch (ApiException $error) {
            self::assertSame($status, $error->meta->httpStatus);
            self::assertSame($code, $error->errorCode);
            self::assertNotEmpty($error->meta->requestId);
        }
    }

    /**
     * Dispatches a test notification and verifies the bytes captured by the synthetic receiver.
     *
     * @param Exchanger $client
     * @param SandboxData $data
     * @param string $operator
     * @param string $run
     * @return void
     */
    private function webhook(
        Exchanger $client,
        #[SensitiveParameter] array $data,
        string $operator,
        string $run,
    ): void {
        $test = $client->subscriptions->test(
            new Input\TestNotification(endpointId: $data['endpointId'], eventType: 'order.payment_received'),
            new Options(idempotencyKey: 'sdk-php-webhook-'.$run),
        )->data;
        self::assertCount(1, $test->deliveries);
        self::assertSame('v2', $test->deliveries[0]->payloadVersion);
        $this->operate($operator, 'drain-webhooks');

        $event = $client->notifications->event($test->event->id)->data;
        self::assertNotNull($event->deliveries);
        self::assertCount(1, $event->deliveries);
        self::assertSame('succeeded', $event->deliveries[0]->status);
        self::assertSame('v2', $event->deliveries[0]->signatureVersion);

        foreach ($this->verifiedNotifications($client, $data) as $notification) {
            if ($notification->id !== $event->id) {
                continue;
            }

            self::assertTrue($notification->test);
            self::assertSame('api.test', $notification->type);
            self::assertSame('order.payment_received', $notification->sampleOf);
            self::assertSame('v2', $notification->payloadVersion);

            return;
        }

        self::fail('The synthetic receiver did not capture the expected signed event.');
    }

    /**
     * Authenticate the captured bytes before inspecting the event type or its order reference.
     * The receiver stores deliveries in arrival order, which can differ from the business timeline.
     *
     * @param Exchanger $client
     * @param SandboxData $data
     * @return \Generator<int, Notification>
     */
    private function verifiedNotifications(Exchanger $client, #[SensitiveParameter] array $data): \Generator
    {
        $storage = dirname($this->setting('IEX_SDK_TEST_SCENARIO_CREDENTIALS_FILE'));
        $capture = new SplFileObject($storage.'/webhooks/'.$data['partner'].'-v2.ndjson');
        $verifier = $client->notifications->verifier($data['webhookSecret']);
        foreach ($capture as $line) {
            if (!is_string($line) || trim($line) === '') {
                continue;
            }

            $message = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            self::assertIsArray($message);
            self::assertIsString($message['body'] ?? null);
            $headers = $this->headers($message['headers'] ?? null);
            $notification = $verifier->verify($headers, $message['body']);
            self::assertNotNull($notification, 'A captured delivery did not verify.');
            self::assertTrue($verifier->verify($headers, $message['body'].' ') === null);
            yield $notification;
        }
    }

    /**
     * Reads and validates only the fixture fields used by this scenario.
     *
     * @param string $path
     * @return SandboxData
     */
    private function credentials(#[SensitiveParameter] string $path): array
    {
        self::assertFileIsReadable($path);
        $contents = file_get_contents($path);
        self::assertIsString($contents);
        $fixture = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($fixture);
        self::assertIsInt($fixture['route_id'] ?? null);
        self::assertIsInt($fixture['payout_currency_id'] ?? null);
        self::assertIsInt($fixture['route_field_id'] ?? null);
        $webhooks = $fixture['webhooks'] ?? null;
        self::assertIsArray($webhooks);
        $endpoint = $webhooks['v2'] ?? null;
        self::assertIsArray($endpoint);
        self::assertIsString($fixture['partner'] ?? null);
        self::assertMatchesRegularExpression('/\A[a-z0-9][a-z0-9-]{1,30}\z/D', $fixture['partner']);
        self::assertIsString($fixture['bearer_token'] ?? null);
        self::assertIsString($fixture['hmac_secret'] ?? null);
        self::assertIsString($fixture['card_order_tracking_id'] ?? null);
        self::assertIsString($fixture['route_field_key'] ?? null);
        self::assertIsString($endpoint['id'] ?? null);
        self::assertIsString($endpoint['secret'] ?? null);

        return [
            'partner' => $fixture['partner'],
            'apiKey' => $fixture['bearer_token'],
            'secret' => $fixture['hmac_secret'],
            'routeId' => $fixture['route_id'],
            'cardOrder' => $fixture['card_order_tracking_id'],
            'currencyId' => $fixture['payout_currency_id'],
            'fieldId' => $fixture['route_field_id'],
            'fieldKey' => $fixture['route_field_key'],
            'endpointId' => $endpoint['id'],
            'webhookSecret' => $endpoint['secret'],
        ];
    }

    /**
     * Converts a synthetic capture's header map to the verifier's supported representation.
     *
     * @param mixed $values
     * @return array<string, list<string>>
     */
    private function headers(mixed $values): array
    {
        self::assertIsArray($values);
        $headers = [];
        foreach ($values as $name => $entries) {
            self::assertIsString($name);
            self::assertIsArray($entries);
            self::assertTrue(array_is_list($entries));
            foreach ($entries as $entry) {
                self::assertIsString($entry);
                $headers[$name][] = $entry;
            }
        }

        return $headers;
    }

    /**
     * Reads one of the synthetic files without modifying its bytes.
     *
     * @param string $directory
     * @param string $name
     * @param string $contentType
     * @return Upload
     */
    private function upload(string $directory, string $name, string $contentType): Upload
    {
        $path = $directory.'/fixture-'.$name;
        self::assertFileIsReadable($path);
        $bytes = file_get_contents($path);
        self::assertIsString($bytes);

        return new Upload($name, $bytes, $contentType);
    }

    /**
     * Runs a synthetic operator transition using argument separation and a quiet process.
     *
     * @param string $control
     * @param string ...$arguments
     * @return void
     */
    private function operate(string $control, string ...$arguments): void
    {
        $null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $process = proc_open(['python3', $control, 'operator', ...array_values($arguments)], [
            0 => ['file', $null, 'r'],
            1 => ['file', $null, 'w'],
            2 => ['file', $null, 'w'],
        ], $pipes);
        self::assertIsResource($process);
        self::assertSame(0, proc_close($process), 'A synthetic operator transition failed.');
    }

    /**
     * Reads an explicit non-empty scenario setting.
     *
     * @param string $name
     * @return string
     */
    private function setting(string $name): string
    {
        $value = getenv($name);
        self::assertIsString($value, 'Missing sandbox configuration '.$name);
        self::assertNotSame('', $value, 'Empty sandbox configuration '.$name);

        return $value;
    }
}
