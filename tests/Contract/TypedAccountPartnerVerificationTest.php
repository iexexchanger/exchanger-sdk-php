<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Tests\Contract;

use IEXExchanger\Sdk\Api\Account\AccountBalance;
use IEXExchanger\Sdk\Api\Account\ClientProfile;
use IEXExchanger\Sdk\Api\Account\Review;
use IEXExchanger\Sdk\Api\Exception\ProtocolException;
use IEXExchanger\Sdk\Api\Partner\PartnerExchange;
use IEXExchanger\Sdk\Api\Partner\PartnerIdentity;
use IEXExchanger\Sdk\Api\Partner\PartnerProfile;
use IEXExchanger\Sdk\Api\Partner\PartnerProgram;
use IEXExchanger\Sdk\Api\Partner\PartnerReferral;
use IEXExchanger\Sdk\Api\ResponseMetadata;
use IEXExchanger\Sdk\Api\Verification\UploadIntent;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Exercises the stable nested response types using synthetic API wire values.
 */
final class TypedAccountPartnerVerificationTest extends TestCase
{
    /**
     * Confirms that a scoped profile exposes typed counters and exact balance strings.
     *
     * @return void
     */
    public function testClientProfileDecodesNestedValues(): void
    {
        $profile = ClientProfile::fromPayload(self::object([
            'id' => 17,
            'name' => 'Example',
            'email' => 'example@example.test',
            'phone' => null,
            'locale' => 'en',
            'is_email_verified' => true,
            'is_account_verified' => false,
            'created_at' => null,
            'last_activity_at' => null,
            'balance' => ['available' => '123.000000000000000001', 'hold' => '0', 'currency' => 'USDT'],
            'orders' => ['total' => 3, 'completed' => 1, 'rejected' => 1, 'active' => 1, 'last_order_at' => null],
            'api_token' => [
                'id' => 5,
                'name' => 'SDK test',
                'scopes' => ['public-api:client:read'],
                'scope_details' => [],
                'security' => ['hmac_required' => true, 'hmac_verified' => true, 'signature_algorithm' => 'hmac-sha256-v2'],
                'last_used_at' => null,
                'expires_at' => null,
            ],
        ]), self::metadata());

        self::assertNotNull($profile->balance);
        self::assertSame('123.000000000000000001', $profile->balance->available);
        self::assertSame(1, $profile->orders->active);
        self::assertNotNull($profile->apiToken);
        self::assertTrue($profile->apiToken->security->hmacVerified);
        self::assertSame(['public-api:client:read'], $profile->apiToken->scopes);
    }

    /**
     * Confirms that review order details and timestamps use separate nested types.
     *
     * @return void
     */
    public function testReviewSeparatesOwnerOrderFromPublicTimestamps(): void
    {
        $review = Review::fromPayload(self::object([
            'id' => 42,
            'status' => ['id' => 1, 'name' => 'published', 'is_published' => true],
            'name' => 'Example',
            'text' => 'Synthetic review',
            'rating' => 5,
            'order' => [
                'id' => 83,
                'public_id' => 'public-83',
                'tracking_id' => null,
                'amounts' => ['give' => '5.100000000000000001', 'receive' => '10.25'],
            ],
            'timestamps' => ['created_at' => '2026-12-05T00:00:00Z', 'updated_at' => null],
        ]), self::metadata());

        self::assertNotNull($review->order);
        self::assertSame('5.100000000000000001', $review->order->amounts->give);
        self::assertNull($review->order->trackingId);
        self::assertSame('2026-12-05T00:00:00Z', $review->timestamps->createdAt);
    }

    /**
     * Covers all four partner statistic groups, including mixed payout currencies.
     *
     * @return void
     */
    public function testPartnerProfileDecodesStatistics(): void
    {
        $profile = PartnerProfile::fromPayload(self::object([
            'partner' => ['id' => 2, 'name' => 'Partner', 'email' => 'partner@example.test', 'method' => 1, 'personal_percent' => 12.5, 'max_percent' => 20],
            'referral_link' => ['id' => null, 'code' => null, 'url' => null, 'created_at' => null],
            'program' => null,
            'balance' => ['available' => '12.000000000000000001', 'hold' => '2', 'currency' => 'USDT'],
            'statistics' => [
                'referrals' => ['total' => 3, 'with_bonus_orders' => 2, 'active_last_30_days' => 1],
                'exchanges' => [
                    'bonus_orders' => 4,
                    'bonus_orders_in_currency' => 2,
                    'currency' => 'USDT',
                    'total_bonus' => '0.000000000000000001',
                    'avg_bonus' => '0.0000000000000000005',
                    'by_currency' => [['currency' => 'USDT', 'bonus_sum' => '0.000000000000000001', 'confirmed_accruals' => 2]],
                    'first_bonus_at' => null,
                    'last_bonus_at' => null,
                ],
                'payouts' => [
                    'total' => 2, 'paid' => 1, 'pending' => 1, 'rejected' => 0,
                    'paid_amount' => '1.25', 'pending_amount' => '2.75',
                    'paid_currency' => null, 'pending_currency' => null,
                    'by_currency' => [['currency' => 'USDT', 'paid_amount' => '1.25', 'pending_amount' => '2.75']],
                ],
                'ledger' => [
                    'referral_total_earned' => '20.01', 'referral_total_withdrawn' => '1.25',
                    'total_earned' => '30.01', 'total_withdrawn' => '2.50',
                ],
            ],
        ]), self::metadata());

        self::assertSame(1, $profile->statistics->referrals->activeLast30Days);
        self::assertSame('0.000000000000000001', $profile->statistics->exchanges->byCurrency[0]->bonusSum);
        self::assertSame('2.75', $profile->statistics->payouts->byCurrency[0]->pendingAmount);
        self::assertSame('20.01', $profile->statistics->ledger->referralTotalEarned);
    }

    /**
     * Rejects a program percentage whose valid JSON exponent overflows a PHP float.
     *
     * @return void
     */
    public function testPartnerProgramRejectsOverflowedJsonPercentage(): void
    {
        $payload = json_decode(
            '{"id":2,"name":null,"title":null,"description":null,"percent":1e999,"minimum_accrual":"0"}',
            false,
            512,
            JSON_THROW_ON_ERROR,
        );
        self::assertInstanceOf(stdClass::class, $payload);

        $this->expectException(ProtocolException::class);
        $this->expectExceptionMessage('The API result has an invalid percent field.');

        PartnerProgram::fromPayload($payload, self::metadata());
    }

    /**
     * Rejects a partner percentage whose valid JSON exponent overflows to negative infinity.
     *
     * @return void
     */
    public function testPartnerIdentityRejectsOverflowedJsonPercentage(): void
    {
        $payload = json_decode(
            '{"id":2,"name":"Partner","email":"partner@example.test","method":1,"personal_percent":-1e999,"max_percent":20}',
            false,
            512,
            JSON_THROW_ON_ERROR,
        );
        self::assertInstanceOf(stdClass::class, $payload);

        $this->expectException(ProtocolException::class);
        $this->expectExceptionMessage('The API result has an invalid personal_percent field.');

        PartnerIdentity::fromPayload($payload, self::metadata());
    }

    /**
     * Confirms that nullable referral identity and historical order data remain typed.
     *
     * @return void
     */
    public function testPartnerReferralAndExchangeDecodeNestedRecords(): void
    {
        $referral = PartnerReferral::fromPayload(self::object([
            'id' => 9,
            'client' => ['id' => 10, 'name' => 'Referred', 'email' => 'referred@example.test', 'created_at' => null],
            'orders' => ['total' => 3, 'completed' => 2, 'last_completed_at' => null],
            'created_at' => null,
        ]), self::metadata());
        $exchange = PartnerExchange::fromPayload(self::object([
            'id' => 12,
            'status' => 'confirmed',
            'is_reversal' => false,
            'reversal_of_id' => null,
            'bonus' => ['amount' => '0.000000000000000001', 'currency' => 'USDT', 'percent' => '2.5'],
            'order' => ['id' => 13, 'public_id' => 'public-13', 'status_id' => 3, 'amount_in' => '1.01', 'amount_out' => '2.02', 'rate' => null],
            'client' => ['id' => 10, 'name' => 'Referred', 'email' => 'referred@example.test'],
            'available_at' => null,
            'confirmed_at' => null,
            'reversed_at' => null,
            'created_at' => null,
        ]), self::metadata());

        self::assertSame(2, $referral->orders->completed);
        self::assertSame('referred@example.test', $referral->client?->email);
        self::assertSame('1.01', $exchange->order?->amountIn);
        self::assertSame(10, $exchange->client?->id);
    }

    /**
     * Distinguishes an empty upload intent from one with committed file metadata.
     *
     * @return void
     */
    public function testUploadIntentDecodesNullableFileMetadata(): void
    {
        $intent = UploadIntent::fromPayload(self::object([
            'id' => 15,
            'uuid' => 'synthetic-intent',
            'purpose' => 'identity_verification',
            'resource_type' => null,
            'resource_id' => null,
            'field_key' => null,
            'status' => 'pending',
            'allowed_extensions' => ['pdf'],
            'max_bytes' => 1000000,
            'file' => ['path' => null, 'original_name' => null, 'mime' => null, 'size' => null, 'checksum' => null],
            'expires_at' => null,
            'committed_at' => null,
            'consumed_at' => null,
        ]), self::metadata());

        self::assertNull($intent->file->size);
        self::assertSame(['pdf'], $intent->allowedExtensions);
    }

    /**
     * Rejects a JSON number in a monetary field rather than silently rounding it.
     *
     * @return void
     */
    public function testAccountBalanceRejectsNumericMoney(): void
    {
        $this->expectException(ProtocolException::class);

        AccountBalance::fromPayload(self::object([
            'available' => 1.25,
            'hold' => '0',
            'currency' => 'USDT',
        ]), self::metadata());
    }

    /**
     * Builds a decoded JSON object so each nested map has its actual wire type.
     *
     * @param array<string, mixed> $fields
     * @return stdClass
     */
    private static function object(array $fields): stdClass
    {
        $decoded = json_decode(json_encode($fields, JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);
        self::assertInstanceOf(stdClass::class, $decoded);

        return $decoded;
    }

    /**
     * Supplies response context for protocol errors in these synthetic vectors.
     *
     * @return ResponseMetadata
     */
    private static function metadata(): ResponseMetadata
    {
        return new ResponseMetadata(200, []);
    }
}
