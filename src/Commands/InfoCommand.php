<?php

namespace PrestaSafe\EnvBridge\Commands;

class InfoCommand extends BaseCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'envbridge:info';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Display information about the current EnvBridge configuration';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('EnvBridge Information');
        $this->newLine();

        $this->info('API Configuration:');
        $this->line('  URL: '.$this->getApiUrl());
        $this->line('  SSL Verification: '.(config('envbridge.verify_ssl', true) ? 'Enabled' : 'Disabled'));
        $this->line('  Storage: Database (envbridge_tokens table)');
        $this->newLine();

        $this->info('Authentication:');
        if ($this->checkAuth()) {
            $config = $this->loadConfig();
            $this->line('  Status: <info>Authenticated</info>');
            $this->line('  User: '.$config['user']['name'].' ('.$config['user']['email'].')');
            $this->line('  Token Expires: '.$config['expires_at']);

            if (isset($config['current_project'])) {
                $this->newLine();
                $this->info('Current Project:');
                $this->line('  Name: '.$config['current_project']['name']);
                $this->line('  ID: '.$config['current_project']['id']);
            }
        } else {
            $this->line('  Status: <error>Not authenticated</error>');
            $this->line('  Run "php artisan envbridge:login" to authenticate');
        }

        $this->newLine();
        $this->info('Package Version:');
        $this->line('  prestasafe/envbridge-laravel: 1.0.0');

        return self::SUCCESS;
    }
}
