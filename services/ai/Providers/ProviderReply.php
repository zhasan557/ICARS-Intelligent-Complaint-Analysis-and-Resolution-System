<?php
declare(strict_types=1);

namespace Icars\AI\Providers;

/** The provider-independent part of a successful chat completion. */
final class ProviderReply
{
    /** @param string $finishReason normalised: stop | length | content_filter | other */
    public function __construct(
        public readonly string $text,
        public readonly string $finishReason,
        public readonly ?int $inputTokens = null,
        public readonly ?int $outputTokens = null
    ) {
    }
}
