# Contributing to gTask

Thank you for contributing to **gTask**!

## Development Setup

1. Fork and clone the repository.
2. Install PHP and Node dependencies:
   ```bash
   composer install
   npm install
   ```
3. Copy `.env.example` to `.env`, generate an app key, and configure local settings:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Run migrations (and optional seeder after setting `GTASK_SEED_PASSWORD` in `.env`):
   ```bash
   php artisan migrate --seed
   ```
5. Start Vite dev mode or build assets:
   ```bash
   npm run dev
   ```

## Code Standards & Verification

- Keep all secrets and credentials out of tracked source files; read configuration from `config/*.php` backed by `.env`.
- Format PHP code with Laravel Pint before submitting changes:
  ```bash
  ./vendor/bin/pint
  ```
- Ensure all automated tests and production asset builds pass:
  ```bash
  npm run build
  php artisan test
  ```
