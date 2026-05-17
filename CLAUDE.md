# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Symfony 8.0 REST API for a Job Board platform. Currently in early-stage development with core infrastructure being set up.

- **Tech Stack**: PHP 8.4, Symfony 8.0, PostgreSQL, Redis, JWT authentication
- **API Prefix**: /api/v1
- **Frontend**: Separate repository at ../jobboard-frontend

## Development Setup

### Prerequisites
- PHP 8.4+
- Composer
- PostgreSQL (for database)
- Redis (for caching and sessions)

### Initial Setup
```bash
# Install dependencies
composer install

# Generate JWT keys (when JWT bundle is added)
php bin/console lexik:jwt:generate-keypair
```

### Running the Development Server
```bash
# Start the built-in PHP server (for development only)
symfony serve

# Or with explicit port
symfony serve -p 8000
```

### Environment Configuration
- Copy `.env` to `.env.local` for local overrides
- Development secrets: use `.env.dev` for shared dev values
- Production secrets go in `config/secrets/prod/` (not in .env)

## Project Structure

```
src/
├── Controller/          (HTTP request handlers - keep thin, no business logic)
├── Service/             (Business logic and operations)
├── Entity/              (Doctrine ORM entities)
├── Repository/          (Database queries - extend ServiceEntityRepository)
├── DTO/
│   ├── Request/         (Input payloads with validation)
│   └── Response/        (Output payloads)
├── Enum/                (Typed enumerations)
├── Exception/           (Custom exceptions)
└── EventListener/       (Event handlers and subscribers)

config/
├── packages/            (Bundle-specific configuration)
├── services.yaml        (Service container definitions)
└── routes.yaml          (Route definitions)
```

## Coding Standards

All code must follow these standards (apply before submitting code):

### File-Level Requirements
- **Must declare strict types**: `declare(strict_types=1);` at the top of every PHP file
- **Namespace**: All classes in `App\` namespace following PSR-4 structure

### Type Hints & Returns
- All method parameters must have type hints
- All methods must have return type hints (use `void` explicitly)
- Use `readonly` on immutable constructor properties

### Architecture
- **Controllers**: Only route handling and validation - delegate all logic to Services
- **Services**: Where all business logic lives - handle domain operations, validation, data transformation
- **DTOs**: Use for:
  - Request inputs with `#[MapRequestPayload]` attribute for automatic validation
  - Response outputs for consistent API contracts
- **Exceptions**: Create custom exception classes for specific error conditions
- **Repositories**: Only database queries - no business logic

### Example Patterns (see docs/starter-code.md when created)
When that documentation is created, reference it for:
- Entity definition patterns
- DTO structure with validation
- Service layer organization
- Repository query examples

## API Response Format

All API responses follow REST conventions:
- Success: 200 OK with JSON payload
- Created: 201 Created with full resource
- Errors: Appropriate status codes with error details

(Detailed error response format TBD with API design)

## Common Development Tasks

### Creating a New API Endpoint
1. Create DTOs in `src/DTO/{Request,Response}/`
2. Create Service in `src/Service/` with business logic
3. Create Controller in `src/Controller/` that uses the Service
4. Register route in `config/routes.yaml` or use `#[Route]` attributes

### Running Tests
```bash
# When PHPUnit is added to composer.json
composer require --dev phpunit/phpunit
php bin/phpunit
```

### Database Migrations
```bash
# When Doctrine bundle is added
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

### Clear Cache
```bash
php bin/console cache:clear
```

## Project Phases

The project is being built in phases:
- [ ] Core API structure & authentication (JWT setup)
- [ ] Jobs management (CRUD endpoints)
- [ ] Job applications
- [ ] Company profiles
- [ ] File uploads
- [ ] Email notifications

## Key Configuration Files

- `.env` / `.env.local`: Environment variables
- `config/bundles.php`: Enabled Symfony bundles
- `config/services.yaml`: Service container and dependency injection
- `symfony.lock`: Flex recipe lock file (auto-managed)

## Notes for Future Setup

**When adding new features**, ensure:
1. Required bundles are added to `composer.json` and `config/bundles.php`
2. Routes are registered in `config/routes.yaml`
3. Services are configured in `config/services.yaml` if they need special setup
4. Development dependencies (PHPUnit, fixtures, etc.) go in `require-dev`

**Documentation to create** (referenced by current CLAUDE.md placeholders):
- `docs/coding-standards.md` - Detailed coding rules and patterns
- `docs/architecture.md` - DB schema, detailed endpoint specs, data flow
- `docs/starter-code.md` - Copy-paste-ready Entity, DTO, Repository, Service examples
