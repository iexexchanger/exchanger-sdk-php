<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Input;

use IEXExchanger\Sdk\Exception\InputException;
use IEXExchanger\Sdk\Internal\Body;
use IEXExchanger\Sdk\Internal\Guard;
use SensitiveParameter;

/**
 * Registers a destination for signed v2 deliveries of the selected event types.
 * The server performs the final destination and network policy checks.
 */
final readonly class Subscription extends Body
{
    /**
     * Requires a complete initial configuration and selects the current protocol.
     *
     * @param string $name Label that distinguishes this receiver from other destinations.
     * @param string $url HTTPS endpoint to receive signed events.
     * @param non-empty-list<string> $events
     *
     * @throws InputException For an invalid destination, blank name or empty event list.
     */
    public function __construct(
        #[SensitiveParameter] string $name,
        #[SensitiveParameter] string $url,
        #[SensitiveParameter] array $events,
    ) {
        parent::__construct([
            'name' => Guard::text($name, 80),
            'url' => self::destination($url),
            'events' => self::events($events),
            'payload_version' => 'v2',
        ]);
    }

    /**
     * Checks the HTTPS URL locally without contacting the receiver.
     *
     * @param string $url Absolute address to preserve in a new or updated subscription.
     *
     * @internal
     * @return string The supplied destination without rewriting its path or query.
     *
     * @throws InputException For malformed URLs, plaintext HTTP or more than 500 characters.
     */
    public static function destination(#[SensitiveParameter] string $url): string
    {
        if (filter_var(Guard::text($url, 500), FILTER_VALIDATE_URL) === false || strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https') {
            throw new InputException('Supply a valid HTTPS notification destination.');
        }

        return $url;
    }

    /**
     * Validates the list while allowing future event names to pass through.
     *
     * @internal
     * @param list<string> $events
     * @return list<string>
     *
     * @throws InputException If the event selection is empty or contains invalid names.
     */
    public static function events(#[SensitiveParameter] array $events): array
    {
        if ($events === []) {
            throw new InputException('Subscribe to at least one event.');
        }

        return Guard::strings($events);
    }
}
