<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal\Http;

use CurlHandle;
use GuzzleHttp\Handler\CurlFactory;
use GuzzleHttp\Handler\CurlFactoryInterface;
use GuzzleHttp\Handler\EasyHandle;
use Psr\Http\Message\RequestInterface;
use RuntimeException;
use SensitiveParameter;
use Throwable;

/**
 * Wraps Guzzle's cURL factory with an early incoming-header guard.
 *
 * The debug callback runs before Guzzle's own header callback. All other
 * cURL behavior remains delegated to Guzzle, including its connection
 * options and response parser. The request-local guard retains no raw lines.
 *
 * @internal
 */
final class BoundedCurlFactory implements CurlFactoryInterface
{
    private CurlFactory $delegate;

    /** @var array<int, array{easy: EasyHandle, guard: CurlHeaderGuard}> */
    private array $active = [];

    /**
     * Retains Guzzle's small connection pool for successful requests.
     */
    public function __construct()
    {
        $this->delegate = new CurlFactory(3);
    }

    /**
     * Installs a checked callback before enabling cURL verbose events.
     *
     * @param RequestInterface $request
     * @param array<array-key, mixed> $options
     * @return EasyHandle
     */
    public function create(#[SensitiveParameter] RequestInterface $request, #[SensitiveParameter] array $options): EasyHandle
    {
        $guard = $options['iex_response_header_guard'] ?? null;
        if (!$guard instanceof CurlHeaderGuard) {
            throw new RuntimeException('The response-header guard is missing.');
        }

        unset($options['iex_response_header_guard']);
        $easy = $this->delegate->create($request, $options);
        $handleId = spl_object_id($easy);
        $this->active[$handleId] = ['easy' => $easy, 'guard' => $guard];

        try {
            $handle = $easy->handle;
            if (!$handle instanceof CurlHandle) {
                throw new RuntimeException('The response-header guard requires a PHP cURL handle.');
            }

            $callback = static function (CurlHandle $_handle, int $type, #[SensitiveParameter] string $data) use ($guard): void {
                if ($type === CURLINFO_HEADER_IN && $guard->observe($data)) {
                    throw new ResponseHeaderLimitExceeded();
                }
            };

            if (!curl_setopt($handle, CURLOPT_DEBUGFUNCTION, $callback)) {
                throw new RuntimeException('The response-header guard could not be configured.');
            }

            if (!curl_setopt($handle, CURLOPT_VERBOSE, true)) {
                throw new RuntimeException('The response-header guard could not be enabled.');
            }
        } catch (Throwable) {
            $this->discard($handleId);

            throw new RuntimeException('The response-header guard could not be configured.');
        }

        return $easy;
    }

    /**
     * Clears the debug callback before Guzzle resets a reusable handle.
     *
     * @param EasyHandle $easy
     * @return void
     */
    public function release(#[SensitiveParameter] EasyHandle $easy): void
    {
        $handleId = spl_object_id($easy);
        $handle = $easy->handle;
        if (!$handle instanceof CurlHandle
            || !curl_setopt($handle, CURLOPT_VERBOSE, false)
            || !curl_setopt($handle, CURLOPT_DEBUGFUNCTION, null)) {
            $this->discard($handleId);

            throw new RuntimeException('The response-header guard could not be cleared.');
        }

        unset($this->active[$handleId]);
        $this->delegate->release($easy);
    }

    /**
     * Discards the handle for a request whose curl_exec() threw.
     *
     * CurlHandler does not call its factory's release method when curl_exec()
     * throws, so the transport calls this method after the stack unwinds.
     *
     * @param CurlHeaderGuard $guard
     * @return void
     */
    public function discardAborted(CurlHeaderGuard $guard): void
    {
        foreach ($this->active as $handleId => $entry) {
            if ($entry['guard'] === $guard) {
                $this->discard($handleId);
            }
        }
    }

    /**
     * Removes all references to an aborted cURL handle without pooling it.
     *
     * @param int $handleId
     * @return void
     */
    private function discard(int $handleId): void
    {
        $entry = $this->active[$handleId] ?? null;
        unset($this->active[$handleId]);
        if ($entry === null) {
            return;
        }

        $handle = $entry['easy']->handle;
        if ($handle instanceof CurlHandle) {
            curl_setopt($handle, CURLOPT_VERBOSE, false);
            curl_setopt($handle, CURLOPT_DEBUGFUNCTION, null);
        }

        // PHP 8.5 releases CurlHandle when its final reference disappears;
        // curl_close() is deprecated and no longer closes the object.
        unset($entry['easy']->handle);
    }
}
