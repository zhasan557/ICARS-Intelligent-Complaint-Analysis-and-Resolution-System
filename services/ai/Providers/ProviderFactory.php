<?php
declare(strict_types=1);

namespace Icars\AI\Providers;

use Icars\AI\AIException;

final class ProviderFactory
{
    public static function make(string $name): ProviderInterface
    {
        return match (strtolower($name)) {
            'openai_compatible', 'openai', 'groq' => new OpenAICompatibleProvider(),
            'anthropic'                   => new AnthropicProvider(),
            default                       => throw new AIException(AIException::CONFIG, 'Unknown AI_PROVIDER "' . substr(preg_replace('/[^\w\-]/', '', $name) ?? '', 0, 40) . '". Use "groq", "openai_compatible" or "anthropic".'),
        };
    }
}
