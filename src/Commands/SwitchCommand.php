<?php

namespace PrestaSafe\EnvBridge\Commands;

class SwitchCommand extends BaseCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'envbridge:switch {name? : Project name to switch to} {--id= : Project ID to switch to}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Switch to an existing EnvBridge project';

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

        $this->info('🔄 Switching EnvBridge project');
        $this->newLine();

        try {
            // Fetch all user projects
            $response = $this->getHttpClient()
                ->get($this->getApiUrl().'/api/projects');

            if (! $response->successful()) {
                $this->error('Failed to fetch projects: '.$response->json('message', 'Unknown error'));

                return self::FAILURE;
            }

            $projects = $response->json('data', []);

            if (empty($projects)) {
                $this->info('No projects found. Create one with: php artisan envbridge:init');

                return self::SUCCESS;
            }

            $selectedProject = null;
            $projectId = $this->option('id');
            $projectName = $this->argument('name');

            // Selection by ID
            if ($projectId) {
                $selectedProject = collect($projects)->firstWhere('id', $projectId);
                if (! $selectedProject) {
                    $this->error('Project with ID '.$projectId.' not found.');

                    return self::FAILURE;
                }
            }
            // Selection by name
            elseif ($projectName) {
                $selectedProject = collect($projects)->firstWhere('name', $projectName);
                if (! $selectedProject) {
                    $this->error('Project "'.$projectName.'" not found.');

                    return self::FAILURE;
                }
            }
            // Interactive selection
            else {
                $this->info('Available projects:');
                $this->newLine();

                $choices = [];
                foreach ($projects as $index => $project) {
                    $current = isset($config['current_project']) &&
                              $config['current_project']['id'] === $project['id'] ? ' (current)' : '';

                    $choice = ($index + 1).'. '.$project['name'].' - '.$project['files_count'].' files'.$current;
                    $choices[] = $choice;
                    $this->line($choice);
                }

                $this->newLine();
                $selection = $this->ask('Select a project (1-'.count($projects).')');

                if (! is_numeric($selection) || $selection < 1 || $selection > count($projects)) {
                    $this->error('Invalid selection.');

                    return self::FAILURE;
                }

                $selectedProject = $projects[$selection - 1];
            }

            // Update config with selected project
            $config['current_project'] = [
                'id' => $selectedProject['id'],
                'name' => $selectedProject['name'],
            ];

            // Clear local file tracking when switching projects
            unset($config['files']);

            $this->saveConfig($config);

            $this->info('✅ Switched to project: '.$selectedProject['name']);
            $this->info('Project ID: '.$selectedProject['id']);
            $this->info('Files available: '.$selectedProject['files_count']);
            $this->newLine();
            $this->info('Next steps:');
            $this->info('  • php artisan envbridge:list --files  # List project files');
            $this->info('  • php artisan envbridge:pull .env     # Pull your .env file');

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error('Error: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
