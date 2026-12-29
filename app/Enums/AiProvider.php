<?php

namespace App\Enums;

enum AiProvider: string
{
    case Anthropic = 'anthropic';
    case OpenAi = 'openai';
    case Google = 'google';
    case Bedrock = 'amazon-bedrock';
    case CloudflareWorkersAi = 'cloudflare-workers-ai';
    case OpenRouter = 'openrouter';
    case Mistral = 'mistral';
    case Groq = 'groq';
    case XAi = 'xai';
    case DeepSeek = 'deepseek';

    public function label(): string
    {
        return match ($this) {
            self::Anthropic => 'Claude (Anthropic API key)',
            self::OpenAi => 'OpenAI',
            self::Google => 'Gemini',
            self::Bedrock => 'AWS Bedrock',
            self::CloudflareWorkersAi => 'Cloudflare Workers AI (uses your Cloudflare connection)',
            self::OpenRouter => 'OpenRouter',
            self::Mistral => 'Mistral',
            self::Groq => 'Groq',
            self::XAi => 'xAI',
            self::DeepSeek => 'DeepSeek',
        };
    }

    public function keyVariable(): ?string
    {
        return match ($this) {
            self::Anthropic => 'ANTHROPIC_API_KEY',
            self::OpenAi => 'OPENAI_API_KEY',
            self::Google => 'GOOGLE_GENERATIVE_AI_API_KEY',
            self::Bedrock => 'AWS_BEARER_TOKEN_BEDROCK',
            self::OpenRouter => 'OPENROUTER_API_KEY',
            self::Mistral => 'MISTRAL_API_KEY',
            self::Groq => 'GROQ_API_KEY',
            self::XAi => 'XAI_API_KEY',
            self::DeepSeek => 'DEEPSEEK_API_KEY',
            self::CloudflareWorkersAi => null,
        };
    }

    public function needsKey(): bool
    {
        return $this->keyVariable() !== null;
    }

    public function needsRegion(): bool
    {
        return $this === self::Bedrock;
    }

    /** @return list<array{value: string, label: string, needsKey: bool, needsRegion: bool}> */
    public static function options(): array
    {
        return array_map(fn (self $provider) => [
            'value' => $provider->value,
            'label' => $provider->label(),
            'needsKey' => $provider->needsKey(),
            'needsRegion' => $provider->needsRegion(),
        ], self::cases());
    }
}
