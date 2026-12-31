<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Model;

use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Internal\Record;
use IEXExchanger\Sdk\Internal\Value;
use SensitiveParameter;
use stdClass;

/**
 * Lists the file operations associated with a route.
 *
 * Check whether receipts are allowed before offering proof of payment.
 *
 * @see OperationRules
 */
final readonly class FileRules extends Record
{
    public ?string $createUploadIntentEndpoint;

    public ?string $commitUploadIntentEndpoint;

    public ?string $orderFieldUploadEndpoint;

    public ?string $receiptsEndpoint;

    public ?bool $receiptsAllowed;

    /**
     * Reads the upload-intent creation and commit endpoints separately from the order
     * field upload endpoint.
     *
     * The receipts_allowed flag stays nullable because a receipts URL alone does not
     * establish permission to upload.
     *
     * @param stdClass $raw
     * @throws ProtocolException
     */
    protected function __construct(#[SensitiveParameter] stdClass $raw)
    {
        parent::__construct($raw);
        $this->createUploadIntentEndpoint = isset($raw->create_upload_intent_endpoint) ? Value::text($raw->create_upload_intent_endpoint) : null;
        $this->commitUploadIntentEndpoint = isset($raw->commit_upload_intent_endpoint) ? Value::text($raw->commit_upload_intent_endpoint) : null;
        $this->orderFieldUploadEndpoint = isset($raw->order_field_upload_endpoint) ? Value::text($raw->order_field_upload_endpoint) : null;
        $this->receiptsEndpoint = isset($raw->receipts_endpoint) ? Value::text($raw->receipts_endpoint) : null;
        $this->receiptsAllowed = isset($raw->receipts_allowed) ? Value::flag($raw->receipts_allowed) : null;
    }
}
