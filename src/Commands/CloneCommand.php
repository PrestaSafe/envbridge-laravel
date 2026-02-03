<?php

namespace PrestaSafe\EnvBridge\Commands;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use PrestaSafe\EnvBridge\Services\EncryptionService;

class CloneCommand extends BaseCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'envbridge:clone {project} {--all : Clone all files from the project}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clone a project and pull its files';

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
        $projectName = $this->argument('project');

        $this->info('🔄 Cloning project: '.$projectName);

        try {
            // First, switch to the project
            $response = Http::withOptions($this->getHttpOptions())
                ->withToken($config['token'])
                ->get($this->getApiUrl().'/api/projects', [
                    'name' => $projectName,
                ]);

            if (! $response->successful()) {
                $this->error('Failed to fetch projects: '.$response->json('message', 'Unknown error'));

                return self::FAILURE;
            }

            $projects = $response->json('data', []);
            $project = collect($projects)->firstWhere('name', $projectName);

            if (! $project) {
                $this->error('Project not found: '.$projectName);

                return self::FAILURE;
            }

            // Update current project
            $config['current_project'] = [
                'id' => $project['id'],
                'name' => $project['name'],
            ];
            $config['files'] = [];
            $this->saveConfig($config);

            $this->info('✅ Connected to project: '.$project['name']);

            // Get all files from the project
            $filesResponse = Http::withOptions($this->getHttpOptions())
                ->withToken($config['token'])
                ->get($this->getApiUrl().'/api/projects/'.$project['id'].'/files');

            if (! $filesResponse->successful()) {
                $this->error('Failed to fetch files: '.$filesResponse->json('message', 'Unknown error'));

                return self::FAILURE;
            }

            $files = $filesResponse->json('files', []);

            if (empty($files)) {
                $this->info('No files found in project.');

                return self::SUCCESS;
            }

            if (! $this->option('all')) {
                $this->info('Found '.count($files).' file(s) in project:');
                foreach ($files as $file) {
                    $this->line('  • '.$file['filename']);
                }

                if (! $this->confirm('Pull all files?')) {
                    $this->info('Clone cancelled. Project switched but no files pulled.');

                    return self::SUCCESS;
                }
            }

            // Pull each file
            foreach ($files as $file) {
                try {
                    $sanitizedFilename = $this->validateFilename($file['filename']);
                    $filePath = base_path($sanitizedFilename);
                } catch (\InvalidArgumentException $e) {
                    $this->warn('Skipping invalid filename: '.$file['filename']);

                    continue;
                }

                $this->info('Pulling: '.$sanitizedFilename);

                // Decrypt content
                $decryptedContent = $this->encryption->decrypt($file['encrypted_content'], $config['sync_key']);

                // Backup existing file if it exists
                if (File::exists($filePath)) {
                    File::copy($filePath, $filePath.'.backup.'.now()->format('YmdHis'));
                }

                // Write file
                File::put($filePath, $decryptedContent);

                // Update tracking
                $config['files'][$sanitizedFilename] = [
                    'hash' => $file['hash'],
                    'last_pull' => now()->toISOString(),
                ];
            }

            $this->saveConfig($config);

            $this->info('✅ Project cloned successfully!');
            $this->info('Pulled '.count($files).' file(s)');

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Error: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
