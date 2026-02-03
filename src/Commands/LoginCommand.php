<?php

namespace PrestaSafe\EnvBridge\Commands;

use Illuminate\Support\Facades\Http;

class LoginCommand extends BaseCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'envbridge:login';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Authenticate with EnvBridge cloud service';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('EnvBridge Authentication');
        $this->newLine();

        $email = $this->ask('Email');
        $password = $this->secret('Password');

        $this->info('Authenticating...');

        try {
            $client = Http::accept('application/json');

            if (! config('envbridge.verify_ssl', true)) {
                $client = $client->withoutVerifying();
            }

            $response = $client->post($this->getApiUrl().'/api/auth/login', [
                'email' => $email,
                'password' => $password,
            ]);

            if ($response->successful()) {
                $data = $response->json();

                if (! $data || ! isset($data['token'])) {
                    $this->error('Invalid response from server. Login may have failed.');

                    return self::FAILURE;
                }

                $config = [
                    'token' => $data['token'],
                    'sync_key' => $data['sync_key'] ?? '',
                    'user' => $data['user'] ?? [],
                    'expires_at' => now()->addDays(config('envbridge.token_expiration_days', 30))->toISOString(),
                ];

                $this->saveConfig($config);

                $userName = $data['user']['name'] ?? 'Unknown';
                $this->info('Successfully authenticated as '.$userName);
                $this->info('Token saved to database');

                return self::SUCCESS;
            }

            $this->error('Authentication failed: '.$response->json('message', 'Invalid credentials'));

            return self::FAILURE;
        } catch (\Exception $e) {
            $this->error('Connection error: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
