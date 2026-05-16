# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

**sym-api** is a Symfony 8.0 application using the MicroKernelTrait pattern. It's a fresh project initialized with core Symfony components including the framework bundle, console, routing, and caching.

**Tech Stack:**
- PHP 8.4+
- Symfony 8.0.* (Framework Bundle, Console, Routing, YAML, DotEnv)
- PSR-4 autoloading via Composer

## Directory Structure

```
project-root/
├── bin/                    # Executable entry points (console CLI)
├── config/                 # Configuration files (YAML and PHP)
│   ├── bundles.php         # Bundle registration
│   ├── packages/           # Package-specific config (framework, routing, cache)
│   ├── routes/             # Route definitions
│   ├── services.yaml       # Service container configuration
│   └── preload.php         # OPcache preloading
├── public/                 # Web root (index.php)
├── src/                    # Application source code (App\ namespace)
│   └── Kernel.php          # HTTP kernel definition
├── var/                    # Runtime cache and logs
├── vendor/                 # Composer dependencies
├── composer.json           # Project dependencies
├── .env                    # Environment variables (defaults)
└── .env.dev                # Dev environment overrides (local)
```

**Key Directories:**
- **src/** — Application code. Uses PSR-4 autoloading under the `App\` namespace. Controllers, services, and domain logic go here.
- **config/services.yaml** — Primary service container configuration. Enables autowiring and autoconfiguring by default. All classes in `src/` are auto-registered as services.
- **config/routes.yaml** — Route entry point. Auto-discovers routes via `#[Route]` attributes on controllers.
- **config/packages/** — Bundle-specific configuration. Framework, routing, cache, and other bundle settings.

## Development Commands

**Setup & Installation:**
```bash
composer install                # Install dependencies
php bin/console cache:clear     # Clear application cache
```

**Running the Application:**
```bash
# Development server (includes debug toolbar, detailed error pages)
php -S localhost:8000 -t public/

# Or via Symfony CLI (if installed globally)
symfony serve
```

**Useful Console Commands:**
```bash
php bin/console debug:router              # List all registered routes
php bin/console debug:container           # Inspect service container
php bin/console debug:config framework    # View framework configuration
php bin/console list                      # Show all available commands
php bin/console cache:clear               # Clear dev cache
php bin/console cache:clear --env=prod    # Clear prod cache
```

**Code Standards & Testing:**
Currently, the project has no configured testing framework or linting. If adding tests or validators:
- Tests should go in `tests/` with PSR-4 namespace `App\Tests\`
- PHP 8.4 is required; leverage typed properties, match expressions, and modern PHP features

## Architecture Notes

**Service Container & Autowiring:**
- Symfony's dependency injection is enabled by default (`autowire: true`).
- All classes in `src/` are registered as services with their fully-qualified class name as the service ID.
- Constructor injection is the standard pattern for dependencies.

**Routing:**
- Routes are discovered via `#[Route]` attributes on controller methods.
- The configuration in `config/routes.yaml` points to a routing configuration under `routing.controllers` (which will be created as controllers are added).
- Debug routes with `php bin/console debug:router`.

**Configuration Management:**
- Environment variables come from `.env` (defaults) and `.env.$APP_ENV` (overrides).
- `.env.dev` provides development-specific overrides.
- Sensitive production data should never be in committed files; use secrets management.
- The `APP_SHARE_DIR` points to `var/share` for shared assets or uploads.

## Common Patterns & Conventions

**Controllers:**
Create in `src/Controller/` with the `#[Route]` attribute. Example:
```php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/')]
    public function index(): Response
    {
        return new Response('Hello World');
    }
}
```

**Services:**
Services are auto-registered and can be injected via constructor. Explicitly configure in `config/services.yaml` only if special handling is needed.

**Configuration:**
Package-specific config goes in `config/packages/` with filename matching the bundle (e.g., `framework.yaml` for FrameworkBundle). Use YAML for readability.

## Environment Variables

Key variables (see `.env`):
- `APP_ENV` — `dev`, `test`, or `prod` (affects bundle loading, error handling, caching)
- `APP_SECRET` — Secret key for signed URLs, CSRF tokens, etc. Must be set; use strong random value in production
- `APP_DEBUG` — Boolean; enables detailed error pages and profiler (only in dev/test)
- `DEFAULT_URI` — Base URI for route generation in non-HTTP contexts (CLI commands, etc.)
- `APP_SHARE_DIR` — Directory for shared files (default: `var/share`)

## Performance & Deployment

**Caching:**
- In dev: cache is auto-cleared before each request for fast development feedback.
- In prod: cache is persisted and must be manually cleared after deploys (`php bin/console cache:clear --env=prod`).

**Preloading:**
- `config/preload.php` can specify files for PHP OPcache preloading in production.

**Environment:**
- Ensure `APP_ENV=prod` and `APP_DEBUG=false` in production.
- Use a production `.env` or environment variables directly (not committed files).
