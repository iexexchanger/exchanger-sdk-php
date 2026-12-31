<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Integration;

use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Exchanger;
use IEXExchanger\Sdk\Exception\ApiException;
use IEXExchanger\Sdk\Input;
use IEXExchanger\Sdk\Model\VerificationSubmissions;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Page;
use IEXExchanger\Sdk\Upload;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use SensitiveParameter;

/**
 * Exercises the remaining mutation routes against the isolated test installation.
 * Use a fresh partner because the seeded card and review orders each accept one submission.
 *
 * @phpstan-type FixtureData array{
 *     partner: string, apiKey: string, secret: string,
 *     routeId: int, cardOrder: string, reviewOrder: string
 * }
 */
final class SandboxAdditionalOperationsTest extends TestCase
{
    /**
     * Runs one workflow using a numeric-loopback origin and synthetic credentials.
     *
     * @param 'order'|'verification'|'review'|'webhook' $workflow
     * @return void
     */
    #[TestWith(['order'])]
    #[TestWith(['verification'])]
    #[TestWith(['review'])]
    #[TestWith(['webhook'])]
    public function testAdditionalSandboxOperations(string $workflow): void
    {
        $origin = getenv('IEX_SDK_TEST_SCENARIO_ORIGIN');
        if ($origin === false || $origin === '') {
            self::markTestSkipped('Set IEX_SDK_TEST_SCENARIO_ORIGIN to opt in to synthetic writes.');
        }

        $origin = rtrim($origin, '/');
        self::assertMatchesRegularExpression('~\Ahttp://127\.0\.0\.1:[0-9]+\z~D', $origin);
        $control = $this->setting('IEX_SDK_TEST_SCENARIO_CONTROL');
        self::assertFileExists($control);
        $data = $this->readFixture($this->setting('IEX_SDK_TEST_SCENARIO_CREDENTIALS_FILE'));
        $client = new Exchanger(
            new Configuration(
                origin: $origin,
                credentials: new Credentials($data['apiKey'], $data['secret']),
                allowLocalHttp: true,
            ),
        );

        $run = bin2hex(random_bytes(9));
        match ($workflow) {
            'order' => $this->simulateAndCancel($client, $data['routeId'], $run),
            'verification' => $this->submitCardForOrder($client, $data['cardOrder'], dirname($control)),
            'review' => $this->submitReview($client, $data['reviewOrder'], $run),
            'webhook' => $this->manageWebhook($client, $data['partner'], $control, $run),
        };
    }

    /**
     * Checks simulation, both cancellation routes and the separate unpaid confirmation flow.
     *
     * @param Exchanger $client
     * @param int $routeId
     * @param string $run
     * @return void
     */
    private function simulateAndCancel(Exchanger $client, int $routeId, string $run): void
    {
        $before = $client->history->list()->meta->pagination?->total;
        self::assertIsInt($before);
        $request = new Input\NewOrder(
            quote: new Input\Quote(amount: '10', route: Input\Route::id($routeId)),
            incomeAccount: 'SDK-PHP-SYNTHETIC-SOURCE',
            outcomeAccount: 'SDK-PHP-SYNTHETIC-DESTINATION',
        );
        $simulation = $client->exchange->simulate($request)->data;
        self::assertFalse($simulation->willCreateOrder);
        self::assertTrue($simulation->preflight->allowed);
        self::assertSame('12.5', $simulation->preflight->quote->amounts->receive);
        self::assertSame($before, $client->history->list()->meta->pagination?->total);

        $first = $client->exchange->submit($request, 'sdk-cancel-post-'.$run)->data;
        $second = $client->exchange->submit($request, 'sdk-cancel-delete-'.$run)->data;
        self::assertNotSame($first->id, $second->id);

        $firstTracking = $first->trackingId ?? $first->publicId;
        $secondTracking = $second->trackingId ?? $second->publicId;
        $canceledByPost = $client->orders->cancel($firstTracking);
        $canceledByDelete = $client->orders->cancelByDelete($secondTracking);
        self::assertSame(200, $canceledByPost->meta->httpStatus);
        self::assertSame(200, $canceledByDelete->meta->httpStatus);
        self::assertSame($first->id, $canceledByPost->data->id);
        self::assertSame($second->id, $canceledByDelete->data->id);
        self::assertSame('canceled_by_user', $client->orders->find($firstTracking)->data->status->key);
        self::assertSame('canceled_by_user', $client->orders->find($secondTracking)->data->status->key);

        $third = $client->exchange->submit($request, 'sdk-unpaid-'.$run)->data;
        $order = $third->trackingId ?? $third->publicId;
        $declined = $client->orders->confirm($order, 'unpaid')->data;
        self::assertSame($third->id, $declined->id);
        self::assertSame('expired', $declined->status->key);
        self::assertTrue($declined->status->isFinal);
        self::assertSame('expired', $client->orders->confirm($order, 'unpaid')->data->status->key);
        $instructions = $client->payments->instructions($order)->data;
        self::assertSame('expired', $instructions->status);
        self::assertNull($instructions->details);

        $this->assertCanceledHistory($client, $first->id, $second->id);
    }

    /**
     * Follows both pagination modes across the same two canceled orders, excluding the expired one.
     *
     * @param Exchanger $client
     * @param int $firstId
     * @param int $secondId
     * @return void
     */
    private function assertCanceledHistory(Exchanger $client, int $firstId, int $secondId): void
    {
        $filter = new Input\OrderFilter(status: 'canceled_by_user', amountMin: '10.00', amountMax: '10.00');
        $queries = [
            new Page(perPage: 1, sort: 'id', filter: $filter),
            Page::cursor(perPage: 1, sort: 'id', filter: $filter),
        ];
        foreach ($queries as $query) {
            $ids = [];
            foreach ($client->history->pages(maxPages: 3, query: $query) as $page) {
                self::assertCount(1, $page->data);
                $order = $page->data[0];
                self::assertSame('canceled_by_user', $order->status->key);
                self::assertTrue($order->status->isFinal);
                $ids[] = $order->id;
            }
            self::assertSame([$firstId, $secondId], $ids);
        }
    }

    /**
     * Commits a real JPEG and submits its order-scoped intent through the combined verification route.
     *
     * @param Exchanger $client
     * @param string $order
     * @param string $fixtureDirectory
     * @return void
     */
    private function submitCardForOrder(Exchanger $client, string $order, string $fixtureDirectory): void
    {
        self::assertTrue($client->verification->forOrder($order)->data->card->required);
        $intent = $client->files->begin(new Input\Intent(
            purpose: 'card_verification',
            resourceType: 'order',
            resourceId: $order,
        ))->data;
        $bytes = file_get_contents($fixtureDirectory.'/fixture-card.jpg');
        self::assertIsString($bytes);
        $committed = $client->files->commit($intent->uuid, new Upload('card.jpg', $bytes, 'image/jpeg'))->data;
        self::assertSame('committed', $committed->status);

        $submission = $client->verification->submit($order, new Input\Verification(
            card: new Input\Card(
                cardNumber: '4111 1111 1111 1111',
                fileIntent: $committed->uuid,
                name: 'Synthetic Cardholder',
            ),
        ));
        self::assertSame(200, $submission->meta->httpStatus);
        $submitted = $submission->data->submitted;
        self::assertInstanceOf(VerificationSubmissions::class, $submitted);
        $card = $submitted->card;
        self::assertNotNull($card);
        self::assertSame('pending', $card->status->key);
        self::assertSame('pending', $client->verification->card($card->uuid ?? $card->id)->data->status->key);
        self::assertSame('consumed', $client->files->status($intent->uuid)->data->status);
    }

    /**
     * Submits a review on the completed synthetic order and verifies its moderation state.
     *
     * @param Exchanger $client
     * @param string $order
     * @param string $run
     * @return void
     */
    private function submitReview(Exchanger $client, string $order, string $run): void
    {
        $response = $client->account->review(
            new Input\Review('Synthetic SDK', 'Synthetic PHP SDK review.', trackingId: $order, rating: 5),
            new Options(idempotencyKey: 'sdk-php-review-'.$run),
        );

        self::assertSame(201, $response->meta->httpStatus);
        self::assertSame(5, $response->data->rating);
        self::assertSame('moderation', $response->data->status->name);
        self::assertFalse($response->data->status->isPublished);
        $published = $client->account->reviews(new Page(filter: ['order_id' => $response->data->order?->id]))->data;
        foreach ($published as $review) {
            self::assertNotSame($response->data->id, $review->id);
        }
    }

    /**
     * Creates, reads, updates, rotates, retries, and removes a disposable webhook subscription.
     *
     * The isolated server intercepts the fixed sandbox destination during delivery.
     *
     * @param Exchanger $client
     * @param string $partner
     * @param string $control
     * @param string $run
     * @return void
     */
    private function manageWebhook(Exchanger $client, string $partner, string $control, string $run): void
    {
        $created = $client->subscriptions->subscribe(
            new Input\Subscription(
                name: 'Synthetic PHP webhook',
                url: $this->setting('IEX_SDK_SANDBOX_WEBHOOK_SINK').$partner.'/v2',
                events: ['order.payment_received'],
            ),
            new Options(idempotencyKey: 'sdk-hook-create-'.$run),
        );
        self::assertSame(201, $created->meta->httpStatus);
        $endpoint = $created->data;
        self::assertNotSame('', $endpoint->secret());
        self::assertFalse(property_exists($client->subscriptions->get($endpoint->id)->data->raw, 'secret'));

        $updated = $client->subscriptions->update(
            $endpoint->id,
            new Input\ChangeSubscription(name: 'Updated synthetic PHP webhook'),
        );
        self::assertSame('Updated synthetic PHP webhook', $updated->data->name);

        $rotated = $client->subscriptions->rotateSecret($endpoint->id, new Options(idempotencyKey: 'sdk-hook-rotate-'.$run));
        self::assertSame(200, $rotated->meta->httpStatus);
        // Keep private values out of assertion diffs even if the server returns the old secret.
        self::assertTrue($endpoint->secret() !== $rotated->data->secret(), 'Rotation must issue a new secret.');
        self::assertTrue($endpoint->secretFingerprint !== $rotated->data->secretFingerprint);

        $test = $client->subscriptions->test(new Input\TestNotification(endpointId: $endpoint->id, eventType: 'order.payment_received'))->data;
        self::assertCount(1, $test->deliveries);
        $id = $test->deliveries[0]->id;
        $retry = $client->notifications->retry($id);
        self::assertSame(200, $retry->meta->httpStatus);
        self::assertSame($id, $retry->data->id);
        self::assertSame('queued', $retry->data->status);

        $this->drainWebhooks($control);
        $completed = $client->notifications->delivery($id)->data;
        self::assertSame('succeeded', $completed->status);
        self::assertSame('v2', $completed->signatureVersion);
        $afterSuccess = $client->notifications->retry($id)->data;
        self::assertSame($completed->attempt, $afterSuccess->attempt);
        self::assertSame('succeeded', $afterSuccess->status);

        self::assertTrue($client->subscriptions->unsubscribe($endpoint->id)->data->deleted);
        try {
            $client->subscriptions->get($endpoint->id);
            self::fail('The removed subscription was still visible.');
        } catch (ApiException $error) {
            self::assertSame(404, $error->meta->httpStatus);
        }
    }

    /**
     * Runs the isolated harness operator to deliver pending webhook events.
     *
     * @param string $control
     * @return void
     */
    private function drainWebhooks(string $control): void
    {
        $process = proc_open(['python3', $control, 'operator', 'drain-webhooks'], [
            0 => ['file', '/dev/null', 'r'],
            1 => ['file', '/dev/null', 'w'],
            2 => ['file', '/dev/null', 'w'],
        ], $pipes);
        self::assertIsResource($process);
        self::assertSame(0, proc_close($process), 'The synthetic webhook worker failed.');
    }

    /**
     * Extracts the synthetic credentials and the pre-seeded order references.
     *
     * @param string $path
     * @return FixtureData
     */
    private function readFixture(#[SensitiveParameter] string $path): array
    {
        self::assertFileIsReadable($path);
        $contents = file_get_contents($path);
        self::assertIsString($contents);
        $data = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        self::assertIsString($data['partner'] ?? null);
        self::assertMatchesRegularExpression('/\Asdk-php-[a-f0-9]{6}\z/D', $data['partner']);
        self::assertIsString($data['bearer_token'] ?? null);
        self::assertIsString($data['hmac_secret'] ?? null);
        self::assertIsInt($data['route_id'] ?? null);
        self::assertIsString($data['card_order_tracking_id'] ?? null);
        self::assertIsString($data['review_order_tracking_id'] ?? null);

        return [
            'partner' => $data['partner'],
            'apiKey' => $data['bearer_token'],
            'secret' => $data['hmac_secret'],
            'routeId' => $data['route_id'],
            'cardOrder' => $data['card_order_tracking_id'],
            'reviewOrder' => $data['review_order_tracking_id'],
        ];
    }

    /**
     * Reads required configuration only after the synthetic test is explicitly enabled.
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
