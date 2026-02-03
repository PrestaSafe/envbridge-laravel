<?php

namespace PrestaSafe\EnvBridge\Commands;

use Illuminate\Support\Facades\Http;

class RenameCommand extends BaseCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'envbridge:rename {old_name} {new_name}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rename a project';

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
        $oldName = $this->argument('old_name');
        $newName = $this->argument('new_name');

        $this->info('📝 Renaming project from "'.$oldName.'" to "'.$newName.'"');

        try {
            // Find the project
            $response = Http::withOptions($this->getHttpOptions())
                ->withToken($config['token'])
                ->get($this->getApiUrl().'/api/projects', [
                    'name' => $oldName,
                ]);

            if (! $response->successful()) {
                $this->error('Failed to fetch projects: '.$response->json('message', 'Unknown error'));

                return self::FAILURE;
            }

            $projects = $response->json('data', []);
            $project = collect($projects)->firstWhere('name', $oldName);

            if (! $project) {
                $this->error('Project not found: '.$oldName);

                return self::FAILURE;
            }

            // Rename the project
            $updateResponse = Http::withOptions($this->getHttpOptions())
                ->withToken($config['token'])
                ->put($this->getApiUrl().'/api/projects/'.$project['id'], [
                    'name' => $newName,
                ]);

            if ($updateResponse->successful()) {
                $this->info('✅ Project renamed successfully!');

                // Update local config if this is the current project
                if (isset($config['current_project']) && $config['current_project']['id'] === $project['id']) {
                    $config['current_project']['name'] = $newName;
                    $this->saveConfig($config);
                    $this->info('Local configuration updated.');
                }

                return self::SUCCESS;
            } else {
                $this->error('Failed to rename project: '.$updateResponse->json('message', 'Unknown error'));

                return self::FAILURE;
            }
        } catch (\Exception $e) {
            $this->error('Error: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
