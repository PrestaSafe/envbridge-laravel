<?php

namespace PrestaSafe\EnvBridge\Commands;

use Illuminate\Support\Facades\Http;

class DeleteCommand extends BaseCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'envbridge:delete {file} {--project : Delete the entire project}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete a file or project from EnvBridge cloud';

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

        if ($this->option('project')) {
            return $this->deleteProject($config);
        }

        return $this->deleteFile($config);
    }

    /**
     * Delete a file from the project
     */
    protected function deleteFile(array $config)
    {
        $filename = $this->argument('file');

        $this->warn('⚠️  You are about to delete: '.$filename);
        if (! $this->confirm('Are you sure you want to delete this file from the cloud?')) {
            $this->info('Deletion cancelled.');

            return self::SUCCESS;
        }

        try {
            $response = Http::withOptions($this->getHttpOptions())
                ->withToken($config['token'])
                ->delete($this->getApiUrl().'/api/projects/'.$config['current_project']['id'].'/files', [
                    'filename' => basename($filename),
                ]);

            if ($response->successful()) {
                $this->info('✅ File deleted successfully: '.$filename);

                // Remove from local tracking
                if (isset($config['files'][$filename])) {
                    unset($config['files'][$filename]);
                    $this->saveConfig($config);
                }

                return self::SUCCESS;
            } else {
                $this->error('Failed to delete file: '.$response->json('message', 'Unknown error'));

                return self::FAILURE;
            }
        } catch (\Exception $e) {
            $this->error('Error: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * Delete the entire project
     */
    protected function deleteProject(array $config)
    {
        $this->error('⚠️  WARNING: You are about to delete the entire project!');
        $this->error('Project: '.$config['current_project']['name']);
        $this->error('This will delete all files associated with this project.');

        if (! $this->confirm('Are you absolutely sure?')) {
            $this->info('Deletion cancelled.');

            return self::SUCCESS;
        }

        $confirmName = $this->ask('Type the project name to confirm deletion');

        if ($confirmName !== $config['current_project']['name']) {
            $this->error('Project name does not match. Deletion cancelled.');

            return self::FAILURE;
        }

        try {
            $response = Http::withOptions($this->getHttpOptions())
                ->withToken($config['token'])
                ->delete($this->getApiUrl().'/api/projects/'.$config['current_project']['id']);

            if ($response->successful()) {
                $this->info('✅ Project deleted successfully: '.$config['current_project']['name']);

                // Clear current project from config
                unset($config['current_project']);
                $config['files'] = [];
                $this->saveConfig($config);

                return self::SUCCESS;
            } else {
                $this->error('Failed to delete project: '.$response->json('message', 'Unknown error'));

                return self::FAILURE;
            }
        } catch (\Exception $e) {
            $this->error('Error: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
