<?php

namespace PrestaSafe\EnvBridge\Commands;

use Illuminate\Support\Facades\File;
use PrestaSafe\EnvBridge\Services\EncryptionService;

class StatusCommand extends BaseCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'envbridge:status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Show the status of tracked files';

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

        $this->info('📊 EnvBridge Status');
        $this->newLine();
        $this->info('Project: '.$config['current_project']['name']);
        $this->info('Project ID: '.$config['current_project']['id']);
        $this->info('User: '.$config['user']['name'].' ('.$config['user']['email'].')');
        $this->newLine();

        $this->info('📁 Tracked Files:');
        $this->newLine();

        $trackedFiles = $config['files'] ?? [];

        if (empty($trackedFiles)) {
            $this->info('No files tracked yet.');

            return self::SUCCESS;
        }

        foreach ($trackedFiles as $file => $data) {
            $filePath = base_path($file);
            $status = 'Unknown';
            $statusColor = 'comment';

            if (File::exists($filePath)) {
                $content = File::get($filePath);
                $currentHash = $this->encryption->hash($content);

                if ($currentHash === $data['hash']) {
                    $status = 'Synced';
                    $statusColor = 'info';
                } else {
                    $status = 'Modified';
                    $statusColor = 'warn';
                }
            } else {
                $status = 'Missing';
                $statusColor = 'error';
            }

            $this->line('  '.$file);
            $this->line('    Status: <'.$statusColor.'>'.$status.'</'.$statusColor.'>');
            $this->line('    Hash: '.substr($data['hash'], 0, 16).'...');

            if (isset($data['last_push'])) {
                $this->line('    Last push: '.$data['last_push']);
            }
            if (isset($data['last_pull'])) {
                $this->line('    Last pull: '.$data['last_pull']);
            }

            $this->newLine();
        }

        return self::SUCCESS;
    }
}
