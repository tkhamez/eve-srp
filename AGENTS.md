# Project instructions

**Project language**: English (British spelling).

## Tests

All tests must be executed inside the Docker container. Running them directly on the host is not allowed.

With the Compose services running, execute the full test suite from the repository root with:

```bash
docker compose exec -u www-data eve_srp_php vendor/bin/phpunit
```

The test database connection is configured through `EVE_SRP_DB_TEST_URL` in `config/.env`.
