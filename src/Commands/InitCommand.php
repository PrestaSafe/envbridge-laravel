<?php

namespace PrestaSafe\EnvBridge\Commands;

class InitCommand extends BaseCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'envbridge:init {project?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Initialize a new or existing EnvBridge project';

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

        if (! $projectName) {
            $projectName = $this->ask('Project name', basename(getcwd()));
        }

        $this->info('🚀 Initializing project: '.$projectName);

        try {
            // Check if project exists
            $response = $this->getHttpClient()
                ->get($this->getApiUrl().'/api/projects', [
                    'name' => $projectName,
                ]);

            if ($response->successful()) {
                $projects = $response->json('data', []);
                $project = collect($projects)->firstWhere('name', $projectName);

                if ($project) {
                    $this->info('Project already exists. Connecting to existing project...');
                } else {
                    // Create new project
                    $this->info('Creating new project...');

                    $createResponse = $this->getHttpClient()
                        ->post($this->getApiUrl().'/api/projects', [
                            'id' => (string) \Illuminate\Support\Str::uuid(),
                            'name' => $projectName,
                        ]);

                    if (! $createResponse->successful()) {
                        $errorMessage = $createResponse->json('message') ?: $createResponse->json('error') ?: 'Unknown error';

                        if ($createResponse->status() === 422) {
                            $errors = $createResponse->json('errors', []);
                            if (! empty($errors)) {
                                $this->error('Validation errors:');
                                foreach ($errors as $field => $messages) {
                                    foreach ((array) $messages as $message) {
                                        $this->error("  - {$field}: {$message}");
                                    }
                                }
                            } else {
                                $this->error('Failed to create project: '.$errorMessage);
                            }
                        } else {
                            $this->error('Failed to create project: '.$errorMessage);
                        }

                        return self::FAILURE;
                    }

                    $project = $createResponse->json('project') ?: $createResponse->json('data') ?: $createResponse->json();

                    if (! isset($project['id'])) {
                        $this->error('Invalid response from server. Project creation may have failed.');

                        return self::FAILURE;
                    }
                }

                // Update config with current project
                $config['current_project'] = [
                    'id' => $project['id'],
                    'name' => $project['name'],
                ];

                $this->saveConfig($config);

                $this->info('✅ Project initialized successfully!');
                $this->info('Project ID: '.$project['id']);
                $this->info('Project Name: '.$project['name']);
                $this->newLine();
                $this->info('You can now push and pull files using:');
                $this->info('  php artisan envbridge:push <file>');
                $this->info('  php artisan envbridge:pull <file>');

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
}
