<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Resources;

use Closure;
use IEXExchanger\Sdk\Exception\ProtocolException;
use IEXExchanger\Sdk\Input;
use IEXExchanger\Sdk\Internal\Guard;
use IEXExchanger\Sdk\Internal\Operation;
use IEXExchanger\Sdk\Internal\Session;
use IEXExchanger\Sdk\Internal\Value;
use IEXExchanger\Sdk\Model;
use IEXExchanger\Sdk\Options;
use IEXExchanger\Sdk\Response;
use IEXExchanger\Sdk\Upload;
use SensitiveParameter;

/**
 * The Files resource handles temporary verification uploads and exchange form files.
 * Verification submissions use committed intent UUIDs. Exchange field answers carry expiring
 * tokens scoped to one field.
 *
 * @see \IEXExchanger\Sdk\Exchanger::$files
 */
final readonly class Files
{
    /**
     * Uses the same authenticated integration for allocating upload slots and transferring
     * bytes. The session enforces its upload budget before the transport sends a file.
     *
     * @param Session $session
     *
     * @internal
     */
    public function __construct(#[SensitiveParameter] private Session $session)
    {
    }

    /**
     * Allocates a one-time upload intent for an identity document or card photo.
     *
     * Supply the purpose and any resource or field binding required by the form. Read the
     * returned UUID, allowed extensions, size limit and expiry before uploading. Reserving an
     * intent transfers no file data.
     *
     * @param Input\Intent $input Verification purpose, optional resource binding and requested file
     *     restrictions.
     * @param Options|null $options
     * @return Response<Model\UploadIntent>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The server may reject a purpose or restriction that
     *     does not match the target field.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Files::commit()
     */
    public function begin(
        #[SensitiveParameter] Input\Intent $input,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        $purpose = $input->fields()['purpose'];

        return $this->session->request(
            Operation::FilesBegin,
            Value::field('upload_intent', static function (#[SensitiveParameter] mixed $value) use ($purpose): Model\UploadIntent {
                $intent = Model\UploadIntent::decode($value);
                if ($intent->status !== 'pending' || $intent->purpose !== $purpose) {
                    throw new ProtocolException('Expected a pending upload intent for the requested verification purpose.');
                }

                return $intent;
            }),
            json: $input->json($this->session->maxRequestBodyBytes()),
            options: $options,
        );
    }

    /**
     * Inspects a temporary upload by its intent UUID or numeric ID.
     *
     * Check the reported status, file metadata and commit or consumption timestamps before
     * retrying a transfer. If the intent has expired or been consumed, request an appropriate
     * new slot for new evidence.
     *
     * @param string $intent UUID or positive decimal ID returned at allocation.
     * @param Options|null $options
     * @return Response<Model\UploadIntent>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException Only an accessible upload intent can be inspected.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Files::begin()
     */
    public function status(
        #[SensitiveParameter] string $intent,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::FilesStatus,
            self::intentDecoder($intent),
            path: ['intent' => $intent],
            options: $options,
        );
    }

    /**
     * Sends one file to a reserved upload intent and returns the updated intent.
     *
     * Use the UUID from allocation and respect the published file type, byte limit and expiry.
     * The committed UUID can then be supplied with the appropriate verification. Inspect the
     * intent after a timeout before attempting another upload.
     *
     * @param string $intent UUID or positive decimal ID of the reserved upload slot.
     * @param Upload $upload Original document or photo bytes with the intended filename and media type.
     * @param Options|null $options
     * @return Response<Model\UploadIntent>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException An expired slot or a file outside its allowed
     *     limits can prevent commitment.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException Check the intent state before repeating a
     *     transfer.
     *
     * @see Files::status()
     */
    public function commit(
        #[SensitiveParameter] string $intent,
        #[SensitiveParameter] Upload $upload,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::FilesCommit,
            self::intentDecoder($intent, strlen($upload->bytes)),
            path: ['intent' => $intent],
            upload: $upload,
            options: $options,
        );
    }

    /**
     * Binds a response to the requested slot without altering the signed path.
     * Numeric lookups ignore leading zeroes and UUID lookups ignore letter case.
     *
     * Reads preserve new server states. A successful commit can return a stored
     * file already consumed during recovery. Its size, when present, describes
     * the original file without the multipart framing.
     *
     * @param string $reference Original path segment.
     * @param int|null $uploadBytes Original byte count for a commit, absent for status lookups.
     * @return Closure(mixed): Model\UploadIntent
     */
    private static function intentDecoder(#[SensitiveParameter] string $reference, ?int $uploadBytes = null): Closure
    {
        return Value::field('upload_intent', static function (#[SensitiveParameter] mixed $value) use ($reference, $uploadBytes): Model\UploadIntent {
            $intent = Model\UploadIntent::decode($value);
            $matches = preg_match('/\A[0-9]+\z/', $reference) === 1
                ? ltrim($reference, '0') === (string) $intent->id
                : strcasecmp($reference, $intent->uuid) === 0;
            if (!$matches) {
                throw new ProtocolException('The response belongs to another upload intent.');
            }
            if ($uploadBytes !== null) {
                if (!in_array($intent->status, ['committed', 'consumed'], true)) {
                    throw new ProtocolException('Unexpected upload intent status after commit.');
                }
                if ($intent->file->size !== null && $intent->file->size !== $uploadBytes) {
                    throw new ProtocolException('The stored file size differs from the uploaded byte count.');
                }
            }

            return $intent;
        });
    }

    /**
     * Uploads a file for one route, field group and numeric field ID.
     *
     * Use the upload coordinates published for the field. The response contains a one-time
     * token tied to this integration and field. Supply it in the matching answers before
     * expiry. For a user field, place tokens in a list under the published user field key.
     *
     * @param int $route Direction ID from the field's upload instructions.
     * @param string $group Upload group from the contract, one of in, out, direction or user.
     * @param int $field Numeric upload field ID, distinct from the key used to submit answers.
     * @param Upload $upload File whose extension and size meet this field's restrictions.
     * @param Options|null $options
     * @return Response<Model\OrderFieldUpload>
     *
     * @throws \IEXExchanger\Sdk\Exception\InputException
     * @throws \IEXExchanger\Sdk\Exception\ApiException The installation can reject an obsolete field ID,
     *     mismatched group or unsupported file.
     * @throws \IEXExchanger\Sdk\Exception\ProtocolException
     * @throws \IEXExchanger\Sdk\Exception\TransportException
     *
     * @see Catalog::capabilities()
     */
    public function attachField(
        #[SensitiveParameter] int $route,
        #[SensitiveParameter] string $group,
        #[SensitiveParameter] int $field,
        #[SensitiveParameter] Upload $upload,
        #[SensitiveParameter] ?Options $options = null,
    ): Response {
        return $this->session->request(
            Operation::FilesAttachField,
            Value::field('file', Model\OrderFieldUpload::decode(...)),
            path: ['route' => Guard::positive($route), 'group' => Guard::choice($group, ['in', 'out', 'direction', 'user']), 'field' => Guard::positive($field)],
            upload: $upload,
            options: $options,
        );
    }
}
