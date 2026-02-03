<?php

namespace PrestaSafe\EnvBridge\Commands;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use PrestaSafe\EnvBridge\Services\EncryptionService;

class PushCommand extends BaseCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'envbridge:push {file=.env} {--force : Overwrite existing file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Push a file to EnvBridge cloud';

    protected EncryptionService $encryption;

    public function __construct(EncryptionService $encryption)
    {
        parent::__construct();
        $this->encryption = $encryption;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if (! $this->checkAuth()) {
            $this->error('Not authenticated. Please run: php artisan envbridge:login');

            return self::FAILURE;
        }

        $config = $this->loadConfig();

        if (! isset($config['current_project'])) {
            $this->error('No project initialized. Please run: php artisan envbridge:init');

            return self::FAILURE;
        }

        $file = $this->argument('file');

        try {
            $filePath = $this->getSecureFilePath($file);
        } catch (\InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $sanitizedFilename = basename($file);

        if (! File::exists($filePath)) {
            $this->error('File not found: '.$sanitizedFilename);

            return self::FAILURE;
        }

        $this->info('📤 Pushing file: '.$sanitizedFilename);

        if (! isset($config['sync_key'])) {
            $this->error('No sync key found. Please re-login: php artisan envbridge:login');

            return self::FAILURE;
        }

        try {
            $content = File::get($filePath);
            $encryptedContent = $this->encryption->encrypt($content, $config['sync_key']);
            $hash = $this->encryption->hash($content);

            $response = Http::withOptions($this->getHttpOptions())
                ->withToken($config['token'])
                ->post($this->getApiUrl().'/api/projects/'.$config['current_project']['id'].'/files', [
                    'filename' => $sanitizedFilename,
                    'encrypted_content' => $encryptedContent,
                    'hash' => $hash,
                    'force' => $this->option('force'),
                ]);

            if ($response->successful()) {
                $this->info('✅ File pushed successfully!');
                $this->info('File: '.$sanitizedFilename);
                $this->info('Hash: '.substr($hash, 0, 16).'...');

                // Update local tracking
                if (! isset($config['files'])) {
                    $config['files'] = [];
                }

                $config['files'][$sanitizedFilename] = [
                    'hash' => $hash,
                    'last_push' => now()->toISOString(),
                ];

                $this->saveConfig($config);

                return self::SUCCESS;
            } else {
                $error = $response->json('message', 'Unknown error');

                if ($response->status() === 409) {
                    $this->error('File already exists with different content.');
                    $this->info('Use --force flag to overwrite: php artisan envbridge:push '.$sanitizedFilename.' --force');
                } else {
                    $this->error('Failed to push file: '.$error);
                }

                return self::FAILURE;
            }
        } catch (\Exception $e) {
            $this->error('Error: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
