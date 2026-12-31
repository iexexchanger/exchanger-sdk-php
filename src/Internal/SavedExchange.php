<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Input\Handover;
use SensitiveParameter;
use stdClass;

/**
 * Checks the decoded view of a persisted quote or order before replay. The
 * signed bytes stay with the caller. Rejecting unrecognized top-level fields
 * prevents two spellings of the same financial instruction from competing.
 * Dynamic form keys and server-issued snapshot extensions remain opaque.
 *
 * @internal
 */
final class SavedExchange
{
    /**
     * The pricing engine must receive every selected fee, including on replay.
     */
    public const int MAX_SELECTED_FEES = 128;

    /**
     * @var list<string> Selectors and pricing terms shared by quotes and orders.
     */
    private const array QUOTE_FIELDS = [
        'route_id', 'from', 'from_currency_id', 'to', 'to_currency_id', 'amount',
        'city_id', 'type_rate', 'selected_fees', 'checkbox_agreements',
        'card_verification_required', 'promo_code',
    ];

    /**
     * @var list<string> An order extends its quoted terms with form answers and the original snapshot.
     */
    private const array ORDER_FIELDS = [
        ...self::QUOTE_FIELDS,
        'income_account', 'outcome_account', 'snapshot', 'outcome_amount', 'country',
        'handover', 'fields_in', 'fields_out', 'direction_fields', 'user_fields',
        'extra_out', 'device_type',
    ];

    /**
     * Verifies the selected operation's field set, money and pricing choices.
     * A direct route or a snapshot provides an expected response identifier.
     *
     * @param stdClass $body Temporary view of the exact JSON document to send.
     * @param bool $order Whether the operation accepts checkout fields.
     * @return int|null Expected route ID, or null for a currency pair without a snapshot.
     *
     * @throws InputException If the document cannot represent a current quote or order.
     */
    public static function validate(#[SensitiveParameter] stdClass $body, bool $order): ?int
    {
        $fields = (array) $body;
        $allowed = $order ? self::ORDER_FIELDS : self::QUOTE_FIELDS;
        if (array_diff(array_keys($fields), $allowed) !== []) {
            throw new InputException('Unexpected field in the saved exchange request.');
        }

        self::selector($body);
        Guard::amount($body->amount ?? null);
        Guard::optionalText($body->promo_code ?? null, 64);
        if (isset($body->city_id) && (!is_int($body->city_id) || $body->city_id < 1)) {
            throw new InputException('Expected a positive city identifier.');
        }
        if (isset($body->card_verification_required) && !is_bool($body->card_verification_required)) {
            throw new InputException('Expected a boolean card verification flag.');
        }
        if (property_exists($body, 'checkbox_agreements')) {
            Guard::agreements($body->checkbox_agreements);
        }
        Guard::rateMode($body->type_rate ?? null);
        if (property_exists($body, 'selected_fees')) {
            self::fees($body->selected_fees);
        }
        if ($order) {
            self::orderFields($body);
        }

        return Guard::routeId($fields);
    }

    /**
     * Checks the checkout fields and the shape of form groups. The route
     * decides which nested keys are needed and how to interpret their values.
     *
     * @param stdClass $body
     * @return void
     *
     * @throws InputException If a supplied checkout field does not match its wire type or limit.
     */
    private static function orderFields(#[SensitiveParameter] stdClass $body): void
    {
        Guard::optionalText($body->income_account ?? null, 255);
        Guard::optionalText($body->outcome_account ?? null, 255);
        Guard::optionalText($body->device_type ?? null, 32);
        Guard::country($body->country ?? null);
        if (isset($body->outcome_amount)) {
            Guard::amount($body->outcome_amount);
        }
        if (isset($body->handover)) {
            self::handover($body->handover);
        }
        foreach (['fields_in', 'fields_out', 'direction_fields', 'user_fields', 'extra_out'] as $group) {
            if (isset($body->{$group}) && !$body->{$group} instanceof stdClass) {
                throw new InputException('Expected an object for each order form group.');
            }
        }
    }

    /**
     * Validates the selected handover method using the same constraints as the
     * typed request. Reject additional fields so a saved courier address cannot
     * travel with an office pickup. The original JSON remains the request body.
     *
     * @param mixed $value Handover selection from the saved order.
     * @return void
     *
     * @throws InputException If the fields do not belong to exactly one delivery method.
     */
    private static function handover(#[SensitiveParameter] mixed $value): void
    {
        if (!$value instanceof stdClass) {
            throw new InputException('Expected a handover selection.');
        }
        $method = $value->method ?? null;
        $selection = match (true) {
            $method === 'office' && is_int($value->office_id ?? null) => Handover::office($value->office_id),
            $method === 'courier' && is_string($value->address ?? null) => Handover::courier($value->address),
            $method === 'agreement' => Handover::agreement(),
            default => throw new InputException('Invalid handover method or missing delivery details.'),
        };
        if (array_diff_key((array) $value, $selection->fields()) !== []) {
            throw new InputException('Unexpected field for the selected handover method.');
        }
    }

    /**
     * Requires one route ID or exactly one identifier on each currency side.
     * A code on one side can be paired with an integer on the other.
     *
     * @param stdClass $body Saved pricing fields before snapshot matching.
     * @return void
     *
     * @throws InputException If a selector is missing, ambiguous or malformed.
     */
    private static function selector(#[SensitiveParameter] stdClass $body): void
    {
        $direct = property_exists($body, 'route_id');
        if ($direct && !is_int($body->route_id)) {
            throw new InputException('Expected an integer route identifier.');
        }
        foreach (['from', 'to'] as $side) {
            $id = $side.'_currency_id';
            $hasCode = property_exists($body, $side);
            $hasId = property_exists($body, $id);
            if ($direct && ($hasCode || $hasId)) {
                throw new InputException('Select a route by ID or by currency pair.');
            }
            if (!$direct && $hasCode === $hasId) {
                throw new InputException('Select each currency by one code or ID.');
            }
            if ($hasCode) {
                if (!is_string($body->{$side})) {
                    throw new InputException('Expected a currency code.');
                }
                Guard::text($body->{$side}, 64);
            }
            if ($hasId && (!is_int($body->{$id}) || $body->{$id} < 1)) {
                throw new InputException('Expected a positive currency identifier.');
            }
        }
    }

    /**
     * Each selected fee refers to a published option, optionally within a
     * particular scope. Only id and scope identify a fee, and the server
     * determines its charge. A JSON object with numeric keys is still a map.
     *
     * @param mixed $fees Decoded selected_fees value.
     * @return void
     *
     * @throws InputException If the selection is malformed or exceeds the typed input limit.
     */
    private static function fees(#[SensitiveParameter] mixed $fees): void
    {
        if (!is_array($fees) || !array_is_list($fees) || count($fees) > self::MAX_SELECTED_FEES) {
            throw new InputException('Expected a list of at most 128 fee selections.');
        }
        foreach ($fees as $fee) {
            if (!$fee instanceof stdClass || !is_int($fee->id ?? null) || $fee->id < 1) {
                throw new InputException('Expected a positive fee identifier.');
            }
            if (array_diff(array_keys((array) $fee), ['id', 'scope']) !== []) {
                throw new InputException('Unexpected field in a saved fee selection.');
            }
            if (property_exists($fee, 'scope') && !in_array($fee->scope, ['common', 'individual'], true)) {
                throw new InputException('Unsupported fee scope.');
            }
        }
    }
}
