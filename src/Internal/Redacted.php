<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

/**
 * Avoids accidental logging of payloads and credentials by debug and JSON loggers.
 * Explicit reads of data properties still return their original values.
 *
 * @internal
 */
trait Redacted
{
    /**
     * Keeps diagnostic dumps independent of caller and server data. Native
     * debug tools can inspect this marker without traversing nested payloads.
     *
     * @return array{redacted:true}
     */
    public function __debugInfo(): array
    {
        return ['redacted' => true];
    }

    /**
     * Withholds private values even if a logger encodes the entire instance.
     * Request assembly and explicit response reads use separate accessors.
     *
     * @return array{redacted:true}
     */
    public function jsonSerialize(): array
    {
        return ['redacted' => true];
    }
}
