# Job Board API

Symfony 8.0 REST API for a Job Board platform.

**Stack:** PHP 8.4 · Symfony 8.0 · PostgreSQL 16 · Redis 7 · JWT Auth

---

## Prerequisites

- PHP 8.4+
- Composer
- Docker Desktop

---

## First-time Setup

```bash
# 1. Install PHP dependencies
composer install

# 2. Generate JWT key pair
#    On Windows use Git Bash:
openssl genpkey -algorithm RSA -out config/jwt/private.pem -pkeyopt rsa_keygen_bits:4096 -aes256 -pass pass:change_this_passphrase
openssl rsa -pubout -in config/jwt/private.pem -out config/jwt/public.pem -passin pass:change_this_passphrase

# 3. Copy env and adjust if needed
cp .env .env.local

# 4. Start Docker services
docker compose up -d

# 5. Run database migrations
php bin/console doctrine:migrations:migrate --no-interaction
```

---

## Daily Usage

```bash
# Start all services (PostgreSQL, Redis, pgAdmin, Redis Commander)
docker compose up -d

# Start the Symfony dev server
symfony serve

# Stop services (data is preserved)
docker compose stop

# Destroy everything including database volumes
docker compose down -v
```

---

## Services

| Service         | URL / Port             | Credentials                              |
|-----------------|------------------------|------------------------------------------|
| Symfony API     | http://localhost:8000  | —                                        |
| PostgreSQL      | localhost:5432         | user: `app` · password: `!ChangeMe!` · db: `jobboard` |
| Redis           | localhost:6379         | no auth                                  |
| pgAdmin         | http://localhost:5050  | `admin@jobboard.dev` / `admin`           |
| Redis Commander | http://localhost:8081  | no auth                                  |

### Connecting pgAdmin to the database

1. Open http://localhost:5050
2. Log in with `admin@jobboard.dev` / `admin`
3. The server **"jobboard (local)"** is pre-registered under the *Docker* group
4. Click it → enter password `!ChangeMe!` → Save

---

## API Endpoints

Base URL: `http://localhost:8000/api/v1`

### Auth

| Method | Endpoint            | Auth required | Description                              |
|--------|---------------------|:-------------:|------------------------------------------|
| POST   | `/auth/register`    | No            | Create account, returns JWT immediately  |
| POST   | `/auth/login`       | No            | Login, returns JWT + refresh token       |
| POST   | `/auth/refresh`     | No            | Exchange refresh token for a new JWT     |
| POST   | `/auth/logout`      | No            | Invalidate a refresh token               |
| GET    | `/auth/me`          | Yes           | Return current user profile              |

### Request / Response examples

**POST /api/v1/auth/register**
```json
// Request
{
  "email": "john@example.com",
  "password": "secret123",
  "firstName": "John",
  "lastName": "Doe",
  "role": "ROLE_JOBSEEKER"
}

// Response 201
{
  "token": "<jwt>",
  "refreshToken": "<refresh-token>",
  "user": {
    "id": 1,
    "email": "john@example.com",
    "firstName": "John",
    "lastName": "Doe",
    "roles": ["ROLE_JOBSEEKER", "ROLE_USER"],
    "createdAt": "2026-05-17T00:00:00+00:00"
  }
}
```

**POST /api/v1/auth/login**
```json
// Request
{
  "email": "john@example.com",
  "password": "secret123"
}

// Response 200 — same shape as register
```

**POST /api/v1/auth/refresh**
```json
// Request
{ "refreshToken": "<refresh-token>" }

// Response 200 — same shape as login
```

**POST /api/v1/auth/logout**
```json
// Request
{ "refreshToken": "<refresh-token>" }

// Response 204 No Content
```

**GET /api/v1/auth/me**
```
// Header
Authorization: Bearer <jwt>

// Response 200
{
  "id": 1,
  "email": "john@example.com",
  "firstName": "John",
  "lastName": "Doe",
  "roles": ["ROLE_JOBSEEKER", "ROLE_USER"],
  "createdAt": "2026-05-17T00:00:00+00:00"
}
```

### Available roles

| Value             | Description  |
|-------------------|--------------|
| `ROLE_JOBSEEKER`  | Job seeker   |
| `ROLE_EMPLOYER`   | Employer     |

### Authentication

Protected endpoints require a JWT in the `Authorization` header:

```
Authorization: Bearer <token>
```

Tokens expire in **15 minutes**. Use `/auth/refresh` with your refresh token (valid **7 days**) to get a new JWT without re-logging in.

---

## Database Migrations

```bash
# Generate a new migration after changing entities
php bin/console doctrine:migrations:diff

# Apply pending migrations
php bin/console doctrine:migrations:migrate --no-interaction

# Check migration status
php bin/console doctrine:migrations:status
```

---

## Useful Commands

```bash
# List all routes
php bin/console debug:router

# Clear cache
php bin/console cache:clear

# Check service wiring
php bin/console debug:container <ServiceClass>

# Open a psql shell
docker exec -it sym-api-database-1 psql -U app -d jobboard

# Open a Redis CLI
docker exec -it sym-api-redis-1 redis-cli
```

---

## Project Structure

```
src/
├── Controller/       HTTP handlers — thin, delegate to Services
├── Service/          Business logic
├── Entity/           Doctrine ORM entities (User, RefreshToken)
├── Repository/       Database queries
├── DTO/
│   ├── Request/      Input payloads with validation constraints
│   └── Response/     Output shapes
└── Enum/             UserRole (ROLE_JOBSEEKER, ROLE_EMPLOYER)

config/
├── jwt/              RSA key pair (gitignored)
├── packages/         Bundle configuration
├── services.yaml     Dependency injection
└── routes.yaml       Route imports

migrations/           Doctrine migration files
docker/
└── pgadmin/
    └── servers.json  Pre-configured pgAdmin server
```

---

## Environment Variables

| Variable           | Default                                    | Description              |
|--------------------|--------------------------------------------|--------------------------|
| `DATABASE_URL`     | `postgresql://app:!ChangeMe!@127.0.0.1:5432/jobboard` | PostgreSQL connection    |
| `REDIS_URL`        | `redis://127.0.0.1:6379`                   | Redis connection         |
| `JWT_SECRET_KEY`   | `%kernel.project_dir%/config/jwt/private.pem` | JWT private key path  |
| `JWT_PUBLIC_KEY`   | `%kernel.project_dir%/config/jwt/public.pem`  | JWT public key path   |
| `JWT_PASSPHRASE`   | `change_this_passphrase`                   | Passphrase for JWT keys  |
| `CORS_ALLOW_ORIGIN`| `^https?://(localhost\|127\.0\.0\.1)(:[0-9]+)?$` | Allowed CORS origins |

Override any of these by creating `.env.local` (never commit secrets).
