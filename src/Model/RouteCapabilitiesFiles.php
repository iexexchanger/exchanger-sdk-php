<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Lists supported file purposes and available upload endpoints.
 *
 * Receipt support can differ between routes on the same installation.
 *
 * @see RouteCapabilities
 */
final readonly class RouteCapabilitiesFiles extends Record
{
    /**
     * @var list<string>|null
     */
    public ?array $supportedPurposes;

    public ?string $uploadIntentEndpoint;

    public ?string $orderFieldUploadEndpoint;

    public ?string $receiptsEndpoint;

    public ?bool $receiptsAllowed;

    /**
     * Collects the advertised upload purposes and the endpoints for intents, order
     * fields and receipts.
     *
     * The receipts_allowed flag stays independent of receipts_endpoint because an
     * endpoint address alone cannot authorize an upload.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->supportedPurposes = isset($raw->supported_purposes) ? Value::items($raw->supported_purposes, Value::text(...)) : null;
        $this->uploadIntentEndpoint = isset($raw->upload_intent_endpoint) ? Value::text($raw->upload_intent_endpoint) : null;
        $this->orderFieldUploadEndpoint = isset($raw->order_field_upload_endpoint) ? Value::text($raw->order_field_upload_endpoint) : null;
        $this->receiptsEndpoint = isset($raw->receipts_endpoint) ? Value::text($raw->receipts_endpoint) : null;
        $this->receiptsAllowed = isset($raw->receipts_allowed) ? Value::flag($raw->receipts_allowed) : null;
    }
}
