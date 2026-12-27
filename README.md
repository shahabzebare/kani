# Kani

Kani is an open-source learning management system for universities, with Kurdish (Badini, Sorani, Kurmanji), Arabic and English as equal first languages.

It is in early development and not ready for use.

## Requirements

- PHP 8.4.1 or newer with the `bcmath`, `intl`, `pdo_pgsql`, `pcntl` and `redis` extensions
- PostgreSQL 16 or newer with its standard contrib extensions. Kani creates `citext`, `ltree` and `pg_trgm` itself, so its database user must own the database
- Redis 7 or newer
- Node.js 22 or newer, to build the interface

## Development

```sh
docker compose up -d   # PostgreSQL and Redis, skip this if you run your own
composer setup         # packages, .env, database tables and the interface
composer dev           # web server, queue workers, logs and Vite
```

The tests use a second database, `kani_testing`:

```sh
docker compose exec postgres createdb -U kani kani_testing
composer test          # everything CI runs for PHP
composer lint          # fix code style
npm run test:lint && npm run test:types
```

| Command | Checks |
| --- | --- |
| `composer test:arch` | Module boundaries and code rules, in about a second |
| `composer test:lint` | Pint and Rector |
| `composer test:types` | PHPStan at the highest level |
| `composer test:type-coverage` | Every parameter, property and return value has a type |
| `composer test:unit` | All tests, with every line covered |

## Running it

`docker compose --profile app up -d --build` runs the web server (Laravel Octane on FrankenPHP), the queue workers (Horizon) and the scheduler. Set `APP_KEY` first (`php artisan key:generate --show`) and create the tables with `docker compose exec app php artisan migrate --force`. Then `docker compose exec app php artisan kani:setup` creates the university and the first site admin, and prints a temporary password.

Kani also runs on an ordinary PHP-FPM server with `public/` as the web root. It then needs `php artisan horizon` as a service and `php artisan schedule:run` every minute.

## Documentation

- [Architecture](docs/architecture.md): modules, how they talk to each other, performance rules
- [Quizzes and exams](docs/exams.md): how answers are kept safe, server setup, load test
- [Question import](docs/question-import.md): what comes in from Moodle files, safety, limits
- [Uploading people](docs/user-upload.md): accounts from a CSV file, what real files look like, safety
- [Feature specs](docs/specs/README.md)
