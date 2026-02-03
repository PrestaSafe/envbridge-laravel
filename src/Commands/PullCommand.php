<?php

namespace PrestaSafe\EnvBridge\Commands;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use PrestaSafe\EnvBridge\Services\EncryptionService;

class PullCommand extends BaseCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'envbridge:pull {file=.env} {--force : Overwrite existing file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pull a file from EnvBridge cloud';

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

        $this->info('📥 Pulling file: '.basename($file));

        // Check if file exists locally
        if (File::exists($filePath) && ! $this->option('force')) {
            if (! $this->confirm('File already exists locally. Overwrite?')) {
                $this->info('Pull cancelled.');

                return self::SUCCESS;
            }
        }

        if (! isset($config['sync_key'])) {
            $this->error('No sync key found. Please re-login: php artisan envbridge:login');

            return self::FAILURE;
        }

        try {
            $response = Http::withOptions($this->getHttpOptions())
                ->withToken($config['token'])
                ->get($this->getApiUrl().'/api/projects/'.$config['current_project']['id'].'/files', [
                    'filename' => basename($file),
                ]);

            if ($response->successful()) {
                $data = $response->json('data');

                if (! $data) {
                    $this->error('File not found on remote: '.basename($file));

                    return self::FAILURE;
                }

                // Decrypt content
                $decryptedContent = $this->encryption->decrypt($data['encrypted_content'], $config['sync_key']);
                $hash = $this->encryption->hash($decryptedContent);

                // Verify hash
                if ($hash !== $data['hash']) {
                    $this->error('Hash mismatch! File may be corrupted.');

                    return self::FAILURE;
                }

                $sanitizedFilename = basename($file);

                // Backup existing file if it exists
                if (File::exists($filePath)) {
                    File::copy($filePath, $filePath.'.backup.'.now()->format('YmdHis'));
                    $this->info('Backup created: '.$sanitizedFilename.'.backup.'.now()->format('YmdHis'));
                }

                // Write file
                File::put($filePath, $decryptedContent);

                $this->info('✅ File pulled successfully!');
                $this->info('File: '.$sanitizedFilename);
                $this->info('Hash: '.substr($hash, 0, 16).'...');

                // Update local tracking
                if (! isset($config['files'])) {
                    $config['files'] = [];
                }

                $config['files'][$sanitizedFilename] = [
                    'hash' => $hash,
                    'last_pull' => now()->toISOString(),
                ];

                $this->saveConfig($config);

                return self::SUCCESS;
            } else {
                $this->error('Failed to pull file: '.$response->json('message', 'Unknown error'));

                return self::FAILURE;
            }
        } catch (\Exception $e) {
            $this->error('Error: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
