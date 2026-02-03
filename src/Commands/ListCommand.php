<?php

namespace PrestaSafe\EnvBridge\Commands;

use Illuminate\Support\Facades\Http;

class ListCommand extends BaseCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'envbridge:list {--files : List files in current project}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'List available projects or files';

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

        if ($this->option('files')) {
            return $this->listFiles($config);
        }

        return $this->listProjects($config);
    }

    /**
     * List all projects
     */
    protected function listProjects(array $config)
    {
        $this->info('📁 Available Projects:');
        $this->newLine();

        try {
            $response = Http::withOptions($this->getHttpOptions())
                ->withToken($config['token'])
                ->get($this->getApiUrl().'/api/projects');

            if ($response->successful()) {
                $projects = $response->json('data', []);

                if (empty($projects)) {
                    $this->info('No projects found. Create one with: php artisan envbridge:init <project-name>');

                    return self::SUCCESS;
                }

                $currentProjectId = $config['current_project']['id'] ?? null;

                foreach ($projects as $project) {
                    $marker = $project['id'] === $currentProjectId ? '→ ' : '  ';
                    $this->line($marker.$project['name']);
                    $this->line('    ID: '.$project['id']);
                    $this->line('    Files: '.($project['files_count'] ?? 0));
                    $this->line('    Created: '.$project['created_at']);
                    $this->newLine();
                }

                return self::SUCCESS;
            } else {
                $this->error('Failed to fetch projects: '.$response->json('message', 'Unknown error'));

                return self::FAILURE;
            }
        } catch (\Exception $e) {
            $this->error('Error: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * List files in current project
     */
    protected function listFiles(array $config)
    {
        if (! isset($config['current_project'])) {
            $this->error('No project initialized. Please run: php artisan envbridge:init');

            return self::FAILURE;
        }

        $this->info('📄 Files in project: '.$config['current_project']['name']);
        $this->newLine();

        try {
            $response = Http::withOptions($this->getHttpOptions())
                ->withToken($config['token'])
                ->get($this->getApiUrl().'/api/projects/'.$config['current_project']['id'].'/files');

            if ($response->successful()) {
                $files = $response->json('data', []);

                if (empty($files)) {
                    $this->info('No files found. Push one with: php artisan envbridge:push <file>');

                    return self::SUCCESS;
                }

                foreach ($files as $file) {
                    $this->line('• '.$file['filename']);
                    $this->line('  Hash: '.substr($file['hash'], 0, 16).'...');
                    $this->line('  Updated: '.$file['updated_at']);
                    $this->newLine();
                }

                return self::SUCCESS;
            } else {
                $this->error('Failed to fetch files: '.$response->json('message', 'Unknown error'));

                return self::FAILURE;
            }
        } catch (\Exception $e) {
            $this->error('Error: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
