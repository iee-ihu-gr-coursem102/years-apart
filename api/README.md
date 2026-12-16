# Years Apart — API (Laravel 13)

Laravel RESTful API, Sanctum SPA auth and (later) the Filament admin panel,
served by FrankenPHP in Classic Mode.

This app has **no `.env` of its own**: configuration comes from the single
root `.env` via Docker Compose (`env_file`). See the [root README](../README.md)
for setup; run all commands through the container, e.g.:

```bash
docker compose exec api php artisan migrate
docker compose exec api composer require vendor/package
```
