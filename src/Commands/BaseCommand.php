<?php

namespace PrestaSafe\EnvBridge\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use PrestaSafe\EnvBridge\Models\EnvBridgeToken;

abstract class BaseCommand extends Command
{
    /**
     * Get the API URL.
     */
    protected function getApiUrl(): string
    {
        return rtrim(config('envbridge.api_url'), '/');
    }

    /**
     * Check if the user is authenticated.
     */
    protected function checkAuth(): bool
    {
        $token = EnvBridgeToken::current();

        return $token !== null && ! $token->isExpired();
    }

    /**
     * Load the configuration from database.
     */
    protected function loadConfig(): ?array
    {
        $token = EnvBridgeToken::current();

        if (! $token) {
            return null;
        }

        return [
            'token' => $token->token,
            'sync_key' => $token->sync_key,
            'user' => $token->user,
            'current_project' => $token->current_project,
            'expires_at' => $token->expires_at?->toISOString(),
        ];
    }

    /**
     * Save the configuration to database.
     */
    protected function saveConfig(array $config): void
    {
        $token = EnvBridgeToken::current();

        $data = [
            'token' => $config['token'] ?? $token?->token,
            'sync_key' => $config['sync_key'] ?? $token?->sync_key,
            'user' => $config['user'] ?? $token?->user,
            'current_project' => $config['current_project'] ?? $token?->current_project,
            'expires_at' => isset($config['expires_at'])
                ? now()->parse($config['expires_at'])
                : $token?->expires_at,
        ];

        if ($token) {
            $token->update($data);
        } else {
            EnvBridgeToken::store($data);
        }
    }

    /**
     * Get HTTP options for requests.
     */
    protected function getHttpOptions(): array
    {
        $options = [];

        if (! config('envbridge.verify_ssl', true)) {
            $options['verify'] = false;
        }

        return $options;
    }

    /**
     * Get authenticated HTTP client.
     */
    protected function getHttpClient()
    {
        $token = EnvBridgeToken::current();

        if (! $token) {
            throw new \Exception('No authentication token found. Please login first.');
        }

        $client = Http::accept('application/json');

        if (! config('envbridge.verify_ssl', true)) {
            $client = $client->withoutVerifying();
        }

        return $client->withToken($token->token);
    }

    /**
     * Validate and sanitize a filename to prevent path traversal.
     * Only allows filenames within the application base path.
     *
     * @throws \InvalidArgumentException
     */
    protected function validateFilename(string $filename): string
    {
        // Get the basename to strip any directory components
        $sanitized = basename($filename);

        // Check for empty filename after sanitization
        if (empty($sanitized)) {
            throw new \InvalidArgumentException('Invalid filename provided.');
        }

        // Only allow safe characters: alphanumeric, dots, dashes, underscores
        if (! preg_match('/^[a-zA-Z0-9._-]+$/', $sanitized)) {
            throw new \InvalidArgumentException('Filename contains invalid characters. Only alphanumeric, dots, dashes, and underscores are allowed.');
        }

        // Prevent hidden files that aren't .env files
        if (str_starts_with($sanitized, '.') && ! str_starts_with($sanitized, '.env')) {
            throw new \InvalidArgumentException('Hidden files are not allowed except .env files.');
        }

        return $sanitized;
    }

    /**
     * Get the full path for a validated filename.
     */
    protected function getSecureFilePath(string $filename): string
    {
        $sanitized = $this->validateFilename($filename);

        return base_path($sanitized);
    }
}
