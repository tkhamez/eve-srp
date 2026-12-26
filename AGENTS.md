# AGENTS.md

EVE-SRP: Web application for Ship Replacement Requests in EVE Online.

**Project language**: English (British spelling).

## Stack

- **Backend:** PHP ^8.1, Slim 4, Doctrine ORM 3, Twig 3, PHP-DI 7
- **Frontend:** Webpack 5, Bootstrap 5, SASS
- **Tests:** PHPUnit 10.5
- **DB:** MySQL/MariaDB 10.11+ or PostgreSQL 13
- **Node:** >= 20.14

## Structure

```
src/
  Controller/     # Slim controllers (Traits: TwigResponse, RequestParameter)
  Model/          # Doctrine entities (attribute mapping)
  Repository/     # EntityRepository extensions
  Service/        # Business logic
  Provider/       # ProviderInterface + EsiProvider, NeucoreProvider
  Migrations/     # Doctrine migrations (MySQL/, PostgreSQL/)
  Bootstrap.php   # App entry point, middleware, routes
  Container.php   # DI container definitions
config/
  routes.php      # Route definitions
  config.php      # Settings from env vars
  .env.dist       # Environment variables template
templates/        # Twig templates
tests/            # PHPUnit tests (Namespace: Test\)
web/              # Document root, index.php
```

## Code Style

- PHP style: PER CS
- `declare(strict_types=1);` in all src files
- 4 spaces, LF, UTF-8, max. 120 characters (`.editorconfig`)
- Namespace `EveSrp\` (src), `Test\` (tests) — PSR-4
- Entities: Doctrine attribute mapping `#[ORM\Entity]` etc.
- Repositories: `extends EntityRepository`, QueryBuilder for custom queries
- Services: Constructor property promotion (`private`)
- Controllers: Use traits `TwigResponse`, `RequestParameter`
- Dates: Always UTC
- DB: snake_case (tables/columns), PHP: camelCase

## Setup & Commands

All commands must be executed inside Docker containers, not on the host.

```bash
# PHP commands (container: eve_srp_php, user: www-data)
docker compose exec -u www-data eve_srp_php composer install
docker compose exec -u www-data eve_srp_php vendor/bin/doctrine-migrations migrations:migrate --no-interaction
docker compose exec -u www-data eve_srp_php composer test
docker compose exec -u www-data eve_srp_php bin/doctrine orm:validate-schema

# Node commands (container: eve_srp_node, user: node)
docker compose exec -u node eve_srp_node npm ci
docker compose exec -u node eve_srp_node npm run build
docker compose exec -u node eve_srp_node npm run watch
```

## Configuration

All settings via environment variables (`EVE_SRP_*`), loaded in `config/config.php`.
Key variables: `EVE_SRP_DB_URL`, `EVE_SRP_SSO_CLIENT_ID/SECRET/REDIRECT_URI`,
`EVE_SRP_PROVIDER`, `EVE_SRP_ENV` (dev/prod), `EVE_SRP_MODIFIER_CALCULATION`.

## Important Pitfalls

- ESI base URL: **no trailing slash** (`https://esi.evetech.net`)
- Clear Twig cache in prod: `rm -R storage/compilation_cache/*`
- Never hard-delete modifiers — use `setVoidedTime()` + `setVoidedUser()`
- Recalculate payout after changes (logic in `RequestController::setPayout`)
- Permission checks in Service layer, not just in controllers
- Status transitions only via `RequestService::getAllowedNewStatuses()`
- Base payout: `''` = remove, `'0'` = valid, `null` = unchanged
