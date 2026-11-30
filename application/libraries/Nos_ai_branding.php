<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Public NOS AI branding and provider projection helpers. */
class Nos_ai_branding
{
    public static function engineLabel(): string
    {
        return 'NOS AI Engine';
    }

    public static function managedLabel(): string
    {
        return 'NOS Managed AI Cloud (Rekomendasi)';
    }

    public static function internalProvider($provider): string
    {
        $provider = strtolower(trim((string)$provider));
        if (in_array($provider, ['nos_managed', 'nos-managed', 'managed'], true)) return 'mantahost';
        return $provider;
    }

    public static function publicProvider($provider): string
    {
        $provider = trim((string)$provider);
        $normalized = strtolower($provider);
        if ($normalized === 'mantahost') return 'nos_managed';
        if (in_array($normalized, ['nos_managed', 'nos-managed', 'managed', 'openai', 'gemini', 'deepseek', 'groq', 'openrouter', 'custom'], true)) return $normalized;
        return $provider;
    }

    public static function isManagedProvider($provider): bool
    {
        return self::internalProvider($provider) === 'mantahost';
    }

    public static function providerLabel($provider): string
    {
        $provider = self::internalProvider($provider);
        $labels = [
            'mantahost' => self::managedLabel(),
            'nos_managed' => self::managedLabel(),
            'openai' => 'OpenAI',
            'gemini' => 'Google Gemini',
            'deepseek' => 'DeepSeek',
            'groq' => 'Groq',
            'openrouter' => 'OpenRouter',
            'custom' => 'Custom OpenAI-Compatible',
        ];
        return $labels[$provider] ?? ($provider !== '' ? ucfirst($provider) : self::engineLabel());
    }

    public static function modelLabel($provider, $model): string
    {
        $model = trim((string)$model);
        if (in_array($model, ['NOS Flash AI', 'NOS Pro AI', self::engineLabel()], true)) return $model;
        $managedModels = [
            'gpt-5-6-terra' => 'NOS Flash AI',
            'gpt-6-luna' => 'NOS Pro AI',
            'gpt-4o-mini' => 'NOS Flash AI',
            'gpt-4.1-mini' => 'NOS Flash AI',
            'gemini-2.5-flash' => 'NOS Flash AI',
            'gemini-2.0-flash' => 'NOS Flash AI',
            'gpt-4o' => 'NOS Pro AI',
            'gpt-4.1' => 'NOS Pro AI',
            'gemini-2.5-pro' => 'NOS Pro AI',
        ];
        if (self::isManagedProvider($provider)) {
            return $managedModels[$model] ?? self::engineLabel();
        }
        if ($provider === null || $provider === '') {
            $legacyManagedModels = ['gpt-5-6-terra' => 'NOS Flash AI', 'gpt-6-luna' => 'NOS Pro AI'];
            return $legacyManagedModels[$model] ?? self::sanitizeText($model);
        }
        return self::sanitizeText($model);
    }

    public static function presets(): array
    {
        return [
            'nos_managed' => [
                'label' => self::managedLabel(),
                'url' => '',
                'default_model' => 'NOS Flash AI',
                'models' => ['NOS Flash AI', 'NOS Pro AI'],
                'key_placeholder' => 'Dikelola oleh NOS',
                'requires_api_key' => false,
                'managed' => true,
                'notes' => 'Aktifkan NOS AI Engine tanpa mengelola endpoint atau API key sendiri.',
            ],
            'openai' => [
                'label' => 'OpenAI',
                'url' => 'https://api.openai.com/v1/chat/completions',
                'default_model' => 'gpt-4o-mini',
                'models' => ['gpt-4o-mini', 'gpt-4o', 'gpt-4.1-mini', 'gpt-4.1'],
                'key_placeholder' => 'sk-proj-...',
                'requires_api_key' => true,
                'managed' => false,
                'notes' => 'Gunakan API key dari platform.openai.com.',
            ],
            'gemini' => [
                'label' => 'Google Gemini',
                'url' => 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions',
                'default_model' => 'gemini-2.5-flash',
                'models' => ['gemini-2.5-flash', 'gemini-2.5-pro', 'gemini-2.0-flash'],
                'key_placeholder' => 'AIzaSy...',
                'requires_api_key' => true,
                'managed' => false,
                'notes' => 'Gunakan API key dari Google AI Studio (aistudio.google.com).',
            ],
            'deepseek' => [
                'label' => 'DeepSeek',
                'url' => 'https://api.deepseek.com/chat/completions',
                'default_model' => 'deepseek-chat',
                'models' => ['deepseek-chat', 'deepseek-reasoner'],
                'key_placeholder' => 'sk-...',
                'requires_api_key' => true,
                'managed' => false,
                'notes' => 'API resmi dari platform.deepseek.com.',
            ],
            'groq' => [
                'label' => 'Groq',
                'url' => 'https://api.groq.com/openai/v1/chat/completions',
                'default_model' => 'llama-3.3-70b-versatile',
                'models' => ['llama-3.3-70b-versatile', 'llama-3.1-8b-instant', 'qwen/qwen3-32b'],
                'key_placeholder' => 'gsk_...',
                'requires_api_key' => true,
                'managed' => false,
                'notes' => 'Inferensi cepat dari console.groq.com.',
            ],
            'openrouter' => [
                'label' => 'OpenRouter',
                'url' => 'https://openrouter.ai/api/v1/chat/completions',
                'default_model' => 'openai/gpt-4o-mini',
                'models' => ['openai/gpt-4o-mini', 'google/gemini-2.5-flash', 'anthropic/claude-3.5-sonnet', 'deepseek/deepseek-chat'],
                'key_placeholder' => 'sk-or-v1-...',
                'requires_api_key' => true,
                'managed' => false,
                'notes' => 'Satu API key untuk akses berbagai model di openrouter.ai.',
            ],
            'custom' => [
                'label' => 'Custom OpenAI-Compatible',
                'url' => 'http://127.0.0.1:11434/v1/chat/completions',
                'default_model' => 'llama3.1',
                'models' => ['llama3.1', 'qwen2.5:14b', 'gemma3:12b'],
                'key_placeholder' => 'Opsional untuk LLM lokal',
                'requires_api_key' => false,
                'managed' => false,
                'notes' => 'Untuk server AI pribadi atau provider lain yang kompatibel dengan OpenAI Chat Completions.',
            ],
        ];
    }

    public static function sanitizeText($text): string
    {
        $text = (string)$text;
        $text = preg_replace('~https?://api\.mantahost\.com[^\s\"\'<>]*~i', self::managedLabel(), $text) ?? $text;
        $text = preg_replace('/\bsk-mh-[A-Za-z0-9_-]+\b/i', self::managedLabel(), $text) ?? $text;
        $replacements = [
            'MantaHost AI (Default)' => self::managedLabel(),
            'MantaHost AI' => self::engineLabel(),
            'MantaHost' => self::engineLabel(),
            'mantahost' => self::engineLabel(),
            'gpt-5-6-terra' => 'NOS Flash AI',
            'gpt-6-luna' => 'NOS Pro AI',
        ];
        return strtr($text, $replacements);
    }

    public static function project($value, ?string $key = null, ?string $provider = null)
    {
        if (is_array($value)) {
            if (isset($value['provider']) && is_string($value['provider'])) $provider = $value['provider'];
            $projected = [];
            foreach ($value as $childKey => $childValue) {
                $projected[$childKey] = self::project($childKey === 'provider' ? self::publicProvider($childValue) : $childValue, (string)$childKey, $provider);
            }
            return $projected;
        }
        if (is_object($value)) {
            $projected = new stdClass();
            foreach (get_object_vars($value) as $childKey => $childValue) {
                $projected->$childKey = self::project($childKey === 'provider' ? self::publicProvider($childValue) : $childValue, (string)$childKey, $provider);
            }
            return $projected;
        }
        if (!is_string($value)) return $value;
        if ($key === 'provider') return self::publicProvider($value);
        if ($key === 'model') return self::modelLabel($provider, $value);
        return self::sanitizeText($value);
    }
}
