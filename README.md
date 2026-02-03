# EnvBridge Laravel Package

A Laravel package for synchronizing environment files across teams using the EnvBridge cloud service.

## Installation

### 1. Add the package to your composer.json

Since this is a local package, add it to your `composer.json`:

```json
"repositories": [
    {
        "type": "path",
        "url": "./vendor/prestasafe/envbridge-laravel"
    }
],
"require": {
    "prestasafe/envbridge-laravel": "*"
}
```

Then run:
```bash
composer update
```

### 2. Run the migrations

The package automatically loads its migrations. Run the migrate command to create the required table:

```bash
php artisan migrate
```

This creates the `envbridge_tokens` table which securely stores your authentication tokens.

### 3. Publish the configuration (optional)

```bash
php artisan vendor:publish --tag=envbridge
```

### 4. Configure the API URL

Edit `config/envbridge.php` or set the environment variable:

```env
ENVBRIDGE_API_URL=https://your-envbridge-api.com
ENVBRIDGE_VERIFY_SSL=true
```

## Usage

### Authentication

First, authenticate with the EnvBridge service:

```bash
php artisan envbridge:login
```

### Initialize a Project

Create or connect to a project:

```bash
php artisan envbridge:init [project-name]
```

### Push Files

Push environment files to the cloud:

```bash
php artisan envbridge:push .env
php artisan envbridge:push .env.production --force
```

### Pull Files

Pull environment files from the cloud:

```bash
php artisan envbridge:pull .env
php artisan envbridge:pull .env.production --force
```

### List Projects and Files

List all available projects:

```bash
php artisan envbridge:list
```

List files in current project:

```bash
php artisan envbridge:list --files
```

### Check Status

View the status of tracked files:

```bash
php artisan envbridge:status
```

### Switch Projects

Switch between projects:

```bash
php artisan envbridge:switch project-name
```

### Clone a Project

Clone a project and pull all its files:

```bash
php artisan envbridge:clone project-name --all
```

### Delete Files or Projects

Delete a file from the cloud:

```bash
php artisan envbridge:delete .env
```

Delete an entire project:

```bash
php artisan envbridge:delete --project
```

### Rename a Project

```bash
php artisan envbridge:rename old-name new-name
```

### Get Information

Display current configuration and status:

```bash
php artisan envbridge:info
```

## Security

- All files are encrypted using AES-256-CBC before being sent to the cloud
- Each user has a unique sync key
- Authentication tokens are stored securely in your database (`envbridge_tokens` table)
- No sensitive data is stored in local files that could be accidentally committed

## Configuration

The package configuration file includes:

- `api_url`: The URL of your EnvBridge API server
- `verify_ssl`: SSL verification setting
- `token_expiration_days`: Token expiration period
- `default_files`: Default files to track

## License

MIT